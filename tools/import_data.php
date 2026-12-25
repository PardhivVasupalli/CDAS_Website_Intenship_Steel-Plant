<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config.php';

function column_exists($conn, $table, $column) {
    $statement = $conn->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $statement->bind_param('ss', $table, $column);
    $statement->execute();
    return (int)$statement->get_result()->fetch_row()[0] > 0;
}

function source_minutes($value) {
    if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($value), $match)) return null;
    $minutes = isset($match[2]) ? (int)str_pad($match[2], 2, '0') : 0;
    if ($minutes >= 60) return null;
    return (int)$match[1] * 60 + $minutes;
}

function shop_code($value) {
    $value = trim($value);
    return ctype_digit($value) ? str_pad((string)(int)$value, 2, '0', STR_PAD_LEFT) : $value;
}

$example = in_array('--example', $argv, true);
$directory = $example ? __DIR__ . '/../examples' : __DIR__ . '/../data files for projects';
$delayFile = $example ? 'example_delays.csv' : 'sample_delays_data.csv';
$master = fopen($directory . '/equipment_master.csv', 'rb');
$delays = fopen($directory . '/' . $delayFile, 'rb');
if (!$master || !$delays) throw new RuntimeException('The source CSV files are required.');

$conn->query("ALTER TABLE delays_data MODIFY agency VARCHAR(40) NOT NULL, MODIFY entered_by VARCHAR(30) NULL");
if (!column_exists($conn, 'equipment_master', 'is_demo')) {
    $conn->query('ALTER TABLE equipment_master ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0');
    $conn->query("UPDATE equipment_master SET is_demo=1 WHERE
        (shop_code,eqpt_code,sub_eqpt_code) IN (
        ('RMP','CV-101','CV-101-A'),('RMP','CV-101','CV-101-B'),('RMP','CR-201','CR-201-M'),
        ('CO','PMP-110','PMP-110-M'),('SP','STK-001','STK-001-F'),('BF','BLW-001','BLW-001-M'),
        ('SMS','EAF-001','EAF-001-H'),('RM','RM-101','RM-101-M'))");
}
foreach ([
    'source_file' => 'VARCHAR(100) NULL',
    'source_row' => 'INT NULL',
    'source_record' => 'LONGTEXT NULL'
] as $column => $definition) {
    if (!column_exists($conn, 'delays_data', $column)) {
        $conn->query("ALTER TABLE delays_data ADD COLUMN $column $definition");
    }
}
$index = $conn->query("SHOW INDEX FROM delays_data WHERE Key_name='uq_delay_source'");
if (!$index->num_rows) {
    $conn->query('ALTER TABLE delays_data ADD UNIQUE KEY uq_delay_source (source_file, source_row)');
}

$equipment = $conn->prepare(
    'INSERT INTO equipment_master (shop_code,shop_desc,eqpt_code,eqpt_name,sub_eqpt_code,sub_eqpt_name,is_conveyor)
     VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE shop_desc=VALUES(shop_desc),
     eqpt_name=VALUES(eqpt_name),sub_eqpt_name=VALUES(sub_eqpt_name),is_demo=0'
);
$shopNames = [];
$equipmentShops = [];
fgetcsv($master, 0, ',', '"', '');
$masterCount = 0;
$conn->begin_transaction();
try {
    while (($row = fgetcsv($master, 0, ',', '"', '')) !== false) {
        if (count($row) < 4) continue;
        [$shop, $description, $code, $sub] = array_map('trim', $row);
        $shop = shop_code($shop);
        if ($shop === '' || $code === '') continue;
        $shopNames[$shop] ??= $description;
        $equipmentShops[$shop][$code] = $description;
        $conveyor = stripos($code, 'CONV') !== false ? 1 : 0;
        $subName = $sub !== '' ? $sub : null;
        $equipment->bind_param('ssssssi', $shop, $description, $code, $code, $sub, $subName, $conveyor);
        $equipment->execute();
        $masterCount++;
    }
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    throw $error;
}

$insert = $conn->prepare(
    'INSERT INTO delays_data
    (shop_code,shop_desc,eqpt_code,eqpt_name,sub_eqpt_code,sub_eqpt_name,agency,
     delay_from,delay_upto,delay_duration_minutes,delay_desc,entered_by,source_file,source_row,source_record)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
     ON DUPLICATE KEY UPDATE id=id'
);
$header = fgetcsv($delays, 0, ',', '"', '');
$source = $delayFile;
$rowNumber = 1;
$processed = 0;
$skipped = 0;
$conn->begin_transaction();
try {
    while (($row = fgetcsv($delays, 0, ',', '"', '')) !== false) {
        $rowNumber++;
        if (count($row) !== count($header)) { $skipped++; continue; }
        $record = array_combine(array_map('trim', $header), $row);
        $date = DateTimeImmutable::createFromFormat('!d-m-Y', trim($record['DEL_DATE']));
        if (!$date || $date->format('d-m-Y') !== trim($record['DEL_DATE'])) { $skipped++; continue; }
        $shop = shop_code($record['SHOP_CODE']);
        $code = trim($record['EQPT']);
        $sub = trim($record['SUB_EQPT']);
        $description = $equipmentShops[$shop][$code] ?? $shopNames[$shop] ?? ('Shop ' . $shop);
        $code = $code !== '' ? $code : 'Unspecified';
        $subName = $sub !== '' ? $sub : null;
        $agency = trim($record['AGENCY_CODE']) ?: '0';
        $startMinutes = source_minutes($record['DELAY_FROM']) ?? 0;
        $minutes = source_minutes($record['DELAY_DURN']);
        if ($minutes === null) {
            $minutes = is_numeric($record['EFF_DURATION']) ? max(0, (int)round((float)$record['EFF_DURATION'] * 60)) : 0;
        }
        $start = $date->modify("+$startMinutes minutes")->format('Y-m-d H:i:s');
        $end = $date->modify('+' . ($startMinutes + $minutes) . ' minutes')->format('Y-m-d H:i:s');
        $remarks = trim($record['REMARKS']) ?: 'No description supplied';
        $entered = null;
        $raw = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        $insert->bind_param('sssssssssisssis', $shop, $description, $code, $code, $sub, $subName, $agency,
            $start, $end, $minutes, $remarks, $entered, $source, $rowNumber, $raw);
        $insert->execute();
        $processed++;
        if ($processed % 1000 === 0) { $conn->commit(); $conn->begin_transaction(); }
    }
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    throw $error;
} finally {
    fclose($master);
    fclose($delays);
}
echo "Master rows processed: $masterCount; delay rows processed: $processed; skipped: $skipped\n";

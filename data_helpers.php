<?php
function cdas_data_range($conn) {
    $row = $conn->query('SELECT MIN(DATE(delay_from)) first_date, MAX(DATE(delay_from)) last_date FROM delays_data')->fetch_assoc();
    return [$row['first_date'] ?: date('Y-m-01'), $row['last_date'] ?: date('Y-m-d')];
}

function cdas_agency_label($agency) {
    return in_array($agency, ['operations', 'mechanical', 'electrical', 'shutdown'], true)
        ? ucfirst($agency) : 'Code ' . $agency;
}

function cdas_agency_options($conn) {
    $options = ['operations', 'mechanical', 'electrical', 'shutdown'];
    $rows = $conn->query('SELECT DISTINCT agency FROM delays_data ORDER BY agency');
    while ($row = $rows->fetch_assoc()) {
        if (!in_array($row['agency'], $options, true)) $options[] = $row['agency'];
    }
    return $options;
}

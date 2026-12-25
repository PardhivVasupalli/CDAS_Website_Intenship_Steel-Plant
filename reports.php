<?php
require_once 'auth.php';
require_once 'data_helpers.php';
require_login();
[$firstDate, $lastDate] = cdas_data_range($conn);
$from = $_GET['from'] ?? $firstDate;
$to = $_GET['to'] ?? $lastDate;
$shop = trim($_GET['shop'] ?? '');
$shops = $conn->query("SELECT shop_code, GROUP_CONCAT(DISTINCT shop_desc ORDER BY shop_desc SEPARATOR ' / ') shop_desc
    FROM (SELECT shop_code,shop_desc FROM equipment_master WHERE is_demo=0
          UNION SELECT shop_code,shop_desc FROM delays_data) shops GROUP BY shop_code ORDER BY shop_code");
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 100;
$countSql = "SELECT COUNT(*) total FROM delays_data WHERE DATE(delay_from) BETWEEN ? AND ?" . ($shop !== '' ? " AND shop_code=?" : "");
$sql = "SELECT * FROM delays_data WHERE DATE(delay_from) BETWEEN ? AND ?";
$types = 'ss';
$params = [$from, $to];
if ($shop !== '') {
    $sql .= " AND shop_code=?";
    $types .= 's';
    $params[] = $shop;
}
$countStatement = $conn->prepare($countSql);
$countStatement->bind_param($types, ...$params);
$countStatement->execute();
$total = (int)$countStatement->get_result()->fetch_assoc()['total'];
$pages = max(1, (int)ceil($total / $pageSize));
$page = min($page, $pages);
$offset = ($page - 1) * $pageSize;
$sql .= " ORDER BY delay_from DESC, id DESC LIMIT $pageSize OFFSET $offset";
$st = $conn->prepare($sql);
$st->bind_param($types, ...$params);
$st->execute();
$rows = $st->get_result();

$cs = $conn->prepare("SELECT agency, SUM(delay_duration_minutes) mins FROM delays_data WHERE DATE(delay_from) BETWEEN ? AND ?" . ($shop !== '' ? " AND shop_code=?" : "") . " GROUP BY agency ORDER BY mins DESC");
$cs->bind_param($types, ...$params);
$cs->execute();
$cr = $cs->get_result();
$labels = [];
$vals = [];
while ($r = $cr->fetch_assoc()) {
    $labels[] = ucfirst((string)$r['agency']);
    $vals[] = round($r['mins'] / 60, 2);
}
page_start('Reports', 'reports.php');
?>
<div class="page-heading">
  <div>
    <h1>Delay Reports</h1>
    <p>Filter delay records and review downtime by responsible agency.</p>
  </div>
</div>

<section class="panel filter-panel">
  <form class="filters" method="get">
    <div>
      <label for="filterFrom">From date</label>
      <input id="filterFrom" type="date" name="from" value="<?= e($from) ?>">
    </div>
    <div>
      <label for="filterTo">To date</label>
      <input id="filterTo" type="date" name="to" value="<?= e($to) ?>">
    </div>
    <div>
      <label for="filterShop">Shop</label>
      <select id="filterShop" name="shop">
        <option value="">All shops</option>
        <?php while ($s = $shops->fetch_assoc()): ?>
          <option value="<?= e($s['shop_code']) ?>" <?= $shop === $s['shop_code'] ? 'selected' : '' ?>><?= e($s['shop_desc']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn primary" type="submit">Apply filters</button>
    <a class="btn secondary" href="reports.php">Reset</a>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Downtime by agency</h2>
      <p>Hours for selected date range</p>
    </div>
  </div>
  <div class="chart-box report-chart" id="agencyChart"></div>
  <script>window.cdasChart = { labels: <?= json_encode($labels) ?>, values: <?= json_encode($vals) ?> };</script>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Delay register</h2>
      <p><?= number_format($total) ?> records found · Page <?= $page ?> of <?= $pages ?></p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Date / Time</th>
          <th scope="col">Shop</th>
          <th scope="col">Equipment</th>
          <th scope="col">Agency</th>
          <th scope="col">Duration</th>
          <th scope="col">Description</th>
          <th scope="col">Entered by</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows->num_rows): while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td><?= e(date('d M Y H:i', strtotime($r['delay_from']))) ?></td>
            <td><?= e($r['shop_desc']) ?></td>
            <td>
              <?= e($r['eqpt_name']) ?>
              <?php if ($r['sub_eqpt_name']): ?>
                <small class="cell-sub"><?= e($r['sub_eqpt_name']) ?></small>
              <?php endif; ?>
            </td>
              <td><span class="tag agency-<?= e(strtolower((string)$r['agency'])) ?>"><?= e(cdas_agency_label($r['agency'])) ?></span></td>
            <td><?= e(duration_label((int)$r['delay_duration_minutes'])) ?></td>
            <td class="description-cell">
              <?= e($r['delay_desc']) ?>
              <?php if (!empty($r['source_record'])): ?>
                <?php $source = json_decode($r['source_record'], true) ?: []; ?>
                <details>
                  <summary>Source details</summary>
                  <?php foreach (['DELAY_ID', 'MATERIAL', 'RAKE', 'DELAY_FROM', 'DELAY_TO', 'DELAY_DURN', 'CUM_DELAY', 'DELAY_DET_CODE', 'AGENCY_CODE', 'DELAY_FREQ', 'CONTINUED', 'EXPECTED_DOC', 'EFF_DURATION', 'DELAY_REF_ID'] as $field): ?>
                    <?php if (($source[$field] ?? '') !== ''): ?>
                      <div><?= e($field) ?>: <?= e($source[$field]) ?></div>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </details>
              <?php endif; ?>
            </td>
            <td><?= e($r['entered_by'] ?? 'Imported') ?></td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="7" class="empty">No records match these filters.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="form-actions" aria-label="Report pages">
      <?php if ($page > 1): ?>
        <a class="btn secondary" href="?<?= e(http_build_query(['from' => $from, 'to' => $to, 'shop' => $shop, 'page' => $page - 1])) ?>">Previous</a>
      <?php endif; ?>
      <?php if ($page < $pages): ?>
        <a class="btn secondary" href="?<?= e(http_build_query(['from' => $from, 'to' => $to, 'shop' => $shop, 'page' => $page + 1])) ?>">Next</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php page_end(); ?>

<?php
require_once 'auth.php';
require_once 'data_helpers.php';
require_login();
[$firstDate, $lastDate] = cdas_data_range($conn);
$latest = $conn->real_escape_string($lastDate);
$today = $conn->query("SELECT COUNT(*) c, COALESCE(SUM(delay_duration_minutes),0) m FROM delays_data WHERE DATE(delay_from)='$latest'")->fetch_assoc();
$month = $conn->query("SELECT COUNT(*) c FROM delays_data WHERE DATE_FORMAT(delay_from,'%Y-%m')=DATE_FORMAT('$latest','%Y-%m')")->fetch_assoc()['c'];
$equipment = $conn->query("SELECT COUNT(*) c FROM (SELECT DISTINCT shop_code,eqpt_code FROM equipment_master WHERE is_demo=0) equipment")->fetch_assoc()['c'];
$recent = $conn->query("SELECT shop_desc,eqpt_name,agency,delay_duration_minutes,delay_from FROM delays_data ORDER BY delay_from DESC LIMIT 7");
$agency = $conn->query("SELECT agency, SUM(delay_duration_minutes) mins FROM delays_data WHERE delay_from >= DATE_SUB('$latest', INTERVAL 29 DAY) GROUP BY agency ORDER BY mins DESC");
$labels = [];
$values = [];
while ($r = $agency->fetch_assoc()) {
    $labels[] = cdas_agency_label($r['agency']);
    $values[] = round($r['mins'] / 60, 1);
}
page_start('Dashboard', 'dashboard.php');
?>
<div class="page-heading">
  <div>
    <h1>Plant Delay Summary</h1>
    <p>Equipment stoppages and downtime recorded across plant shops.</p>
  </div>
  <a class="btn primary" href="delay_entry.php"><?= cdas_icon('plus') ?><span>New delay entry</span></a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><span>Latest day delays</span><?= cdas_icon('clock') ?></div>
    <strong class="stat-value"><?= (int)$today['c'] ?></strong>
    <small><?= e($lastDate) ?></small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Latest month</span><?= cdas_icon('calendar') ?></div>
    <strong class="stat-value"><?= (int)$month ?></strong>
    <small>Delay incidents</small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Latest day downtime</span><?= cdas_icon('downtime') ?></div>
    <strong class="stat-value"><?= number_format($today['m'] / 60, 1) ?> <em>hrs</em></strong>
    <small>Total delay hours</small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Equipment master</span><?= cdas_icon('equipment') ?></div>
    <strong class="stat-value"><?= (int)$equipment ?></strong>
    <small>Equipment in the master list</small>
  </div>
</div>

<div class="grid-two">
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Recent delay entries</h2>
        <p>Latest recorded equipment stoppages</p>
      </div>
      <a class="panel-link" href="reports.php">View all</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th scope="col">Shop</th>
            <th scope="col">Equipment</th>
            <th scope="col">Agency</th>
            <th scope="col">Duration</th>
            <th scope="col">Recorded</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recent->num_rows): while ($r = $recent->fetch_assoc()): ?>
            <tr>
              <td><?= e($r['shop_desc']) ?></td>
              <td><?= e($r['eqpt_name']) ?></td>
              <td><span class="tag agency-<?= e(strtolower((string)$r['agency'])) ?>"><?= e(cdas_agency_label($r['agency'])) ?></span></td>
              <td><?= e(duration_label((int)$r['delay_duration_minutes'])) ?></td>
              <td><?= e(date('d M, H:i', strtotime($r['delay_from']))) ?></td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="5" class="empty">No delay entries yet. Add the first record.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Downtime by agency</h2>
        <p>30 days ending <?= e($lastDate) ?> · hours</p>
      </div>
    </div>
    <div class="chart-box" id="agencyChart"></div>
    <script>window.cdasChart = { labels: <?= json_encode($labels) ?>, values: <?= json_encode($values) ?> };</script>
  </section>
</div>
<?php page_end(); ?>

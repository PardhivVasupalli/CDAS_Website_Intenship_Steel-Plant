<?php
require_once 'auth.php';
require_once 'data_helpers.php';
require_login();
[$firstDate, $lastDate] = cdas_data_range($conn);
$from = $_GET['from'] ?? $firstDate;
$to = $_GET['to'] ?? $lastDate;
$metrics = [
    'Shop' => 'shop_desc',
    'Equipment' => 'eqpt_name',
    'Agency' => 'agency',
    'Conveyor code match' => 'eqpt_name',
    'Description' => 'delay_desc'
];
$results = [];
foreach ($metrics as $label => $expr) {
    $sql = "SELECT $expr label, COUNT(*) incidents, SUM(delay_duration_minutes) minutes FROM delays_data WHERE DATE(delay_from) BETWEEN ? AND ?" . ($label === 'Conveyor code match' ? " AND (eqpt_code LIKE '%CONV%' OR eqpt_name LIKE '%conveyor%')" : "") . " GROUP BY label ORDER BY minutes DESC LIMIT 10";
    $st = $conn->prepare($sql);
    $st->bind_param('ss', $from, $to);
    $st->execute();
    $results[$label] = $st->get_result();
}
$bands = $conn->prepare("SELECT CASE WHEN delay_duration_minutes<30 THEN 'Under 30 min' WHEN delay_duration_minutes<120 THEN '30–120 min' WHEN delay_duration_minutes<360 THEN '2–6 hours' ELSE 'Over 6 hours' END label, COUNT(*) incidents, SUM(delay_duration_minutes) minutes FROM delays_data WHERE DATE(delay_from) BETWEEN ? AND ? GROUP BY label ORDER BY minutes DESC");
$bands->bind_param('ss', $from, $to);
$bands->execute();
$results['Duration band'] = $bands->get_result();
page_start('Delay Analysis', 'analysis.php');
?>
<div class="page-heading">
  <div>
    <h1>Downtime Breakdown</h1>
    <p>Top contributing shops, equipment, agencies, and duration bands.</p>
  </div>
</div>

<section class="panel filter-panel">
  <form class="filters" method="get">
    <div>
      <label for="analysisFrom">From date</label>
      <input id="analysisFrom" type="date" name="from" value="<?= e($from) ?>">
    </div>
    <div>
      <label for="analysisTo">To date</label>
      <input id="analysisTo" type="date" name="to" value="<?= e($to) ?>">
    </div>
    <button class="btn primary" type="submit">Analyse</button>
  </form>
</section>

<div class="analysis-grid">
  <?php foreach ($results as $label => $res): ?>
    <section class="panel">
      <div class="panel-head">
        <div>
          <h2><?= e($label) ?>-wise delays</h2>
          <p>Top contributors by downtime</p>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th scope="col">#</th>
              <th scope="col"><?= e($label) ?></th>
              <th scope="col">Incidents</th>
              <th scope="col">Downtime</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 0; if ($res->num_rows): while ($r = $res->fetch_assoc()): $i++; ?>
              <tr>
                <td><span class="rank"><?= $i ?></span></td>
                <td><?= e(mb_strimwidth((string)$r['label'], 0, 42, '…')) ?></td>
                <td><?= (int)$r['incidents'] ?></td>
                <td><?= e(duration_label((int)$r['minutes'])) ?></td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="4" class="empty">No data for this period.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endforeach; ?>
</div>
<?php page_end(); ?>

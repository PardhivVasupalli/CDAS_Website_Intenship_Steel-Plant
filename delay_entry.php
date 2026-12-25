<?php
require_once 'auth.php';
require_once 'data_helpers.php';
require_login();
$valid = cdas_agency_options($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $equipmentId = (int)($_POST['equipment_id'] ?? 0);
    $agency = $_POST['agency'] ?? '';
    $from = ($_POST['delay_from'] ?? '') . ' ' . ($_POST['delay_from_time'] ?? '00:00');
    $upto = ($_POST['delay_upto'] ?? '') . ' ' . ($_POST['delay_upto_time'] ?? '00:00');
    $desc = trim($_POST['delay_desc'] ?? '');
    $start = strtotime($from);
    $end = strtotime($upto);
    $st = $conn->prepare("SELECT * FROM equipment_master WHERE id=? AND is_demo=0");
    $st->bind_param('i', $equipmentId);
    $st->execute();
    $eq = $st->get_result()->fetch_assoc();
    if (!$eq || !in_array($agency, $valid, true) || !$desc || !$start || !$end || $end <= $start) {
        flash('Check the equipment, agency, description and date/time range. End must be after start.', 'error');
    } else {
        $minutes = max(1, (int)round(($end - $start) / 60));
        $entered = $_SESSION['emp_no'];
        $ins = $conn->prepare("INSERT INTO delays_data(shop_code,shop_desc,eqpt_code,eqpt_name,sub_eqpt_code,sub_eqpt_name,agency,delay_from,delay_upto,delay_duration_minutes,delay_desc,entered_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->bind_param('sssssssssiss', $eq['shop_code'], $eq['shop_desc'], $eq['eqpt_code'], $eq['eqpt_name'], $eq['sub_eqpt_code'], $eq['sub_eqpt_name'], $agency, $from, $upto, $minutes, $desc, $entered);
        $ins->execute();
        flash('Delay recorded successfully. Duration: ' . duration_label($minutes));
        header('Location: delay_entry.php');
        exit;
    }
}
$shops = $conn->query("SELECT shop_code, GROUP_CONCAT(DISTINCT shop_desc ORDER BY shop_desc SEPARATOR ' / ') shop_desc FROM equipment_master WHERE is_demo=0 GROUP BY shop_code ORDER BY shop_code");
$recent = $conn->prepare("SELECT shop_desc,eqpt_name,agency,delay_duration_minutes,delay_from FROM delays_data WHERE entered_by=? ORDER BY delay_from DESC LIMIT 5");
$recent->bind_param('s', $_SESSION['emp_no']);
$recent->execute();
$recentRows = $recent->get_result();
page_start('Delay Entry', 'delay_entry.php');
?>
<div class="page-heading">
  <div>
    <h1>New Delay Entry</h1>
    <p>Record equipment stoppages in a consistent plant-wide format.</p>
  </div>
</div>

<div class="grid-two">
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Delay details</h2>
        <p>Fields marked * are required</p>
      </div>
    </div>
    <form method="post" id="delayForm" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="form-grid">
        <div class="form-field">
          <label for="shop">Shop / Department *</label>
          <select id="shop" required>
            <option value="">Select shop</option>
            <?php while ($s = $shops->fetch_assoc()): ?>
              <option value="<?= e($s['shop_code']) ?>"><?= e($s['shop_desc']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="equipment">Equipment *</label>
          <select id="equipment" disabled>
            <option value="">Select shop first</option>
          </select>
        </div>
        <div class="form-field">
          <label for="sub_equipment">Sub-equipment *</label>
          <select name="equipment_id" id="sub_equipment" required disabled>
            <option value="">Select equipment first</option>
          </select>
        </div>
        <div class="form-field">
          <label for="agency">Responsible agency *</label>
          <select name="agency" id="agency" required>
            <option value="">Select agency</option>
            <?php foreach ($valid as $agency): ?>
              <option value="<?= e($agency) ?>"><?= e(cdas_agency_label($agency)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="delay_from">Delay from *</label>
          <div class="datetime-pair">
            <input type="date" name="delay_from" id="delay_from" required>
            <input type="time" name="delay_from_time" id="delay_from_time" aria-label="Delay start time" required>
          </div>
        </div>
        <div class="form-field">
          <label for="delay_upto">Delay upto *</label>
          <div class="datetime-pair">
            <input type="date" name="delay_upto" id="delay_upto" required>
            <input type="time" name="delay_upto_time" id="delay_upto_time" aria-label="Delay end time" required>
          </div>
        </div>
        <div class="form-field span-two">
          <label for="delay_desc">Delay description *</label>
          <textarea name="delay_desc" id="delay_desc" rows="4" maxlength="2000" placeholder="Describe the reason for delay..." required></textarea>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn primary" type="submit">Save delay</button>
        <button class="btn secondary" type="reset">Clear form</button>
        <span class="duration-preview" id="durationPreview" aria-live="polite"></span>
      </div>
    </form>
  </section>

  <aside class="panel">
    <div class="panel-head">
      <div>
        <h2>Entry guidelines</h2>
        <p>For accurate plant reporting</p>
      </div>
    </div>
    <ul class="guidelines">
      <li>Select a shop to load its equipment list.</li>
      <li>Select equipment to load sub-equipment.</li>
      <li>Enter actual start and end date and time.</li>
      <li>Duration is calculated and verified on the server.</li>
      <li>Choose the agency responsible for the delay.</li>
    </ul>
    <div class="divider"></div>
    <div class="panel-head">
      <div>
        <h2>My recent entries</h2>
        <p>Your latest records</p>
      </div>
    </div>
    <?php if ($recentRows->num_rows): ?>
      <div class="mini-list">
        <?php while ($r = $recentRows->fetch_assoc()): ?>
          <div>
            <b><?= e($r['eqpt_name']) ?></b>
            <span><?= e($r['shop_desc']) ?> · <?= e(duration_label((int)$r['delay_duration_minutes'])) ?></span>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <p class="empty">No entries submitted by you yet.</p>
    <?php endif; ?>
  </aside>
</div>
<?php page_end(); ?>

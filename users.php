<?php
require_once 'auth.php';
require_admin();
$roles = ['sys_admin', 'dept_admin', 'ppm_admin', 'dept_user', 'ppm_user'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $emp = trim($_POST['emp_no'] ?? '');
        $name = trim($_POST['emp_name'] ?? '');
        $dept = trim($_POST['dept'] ?? '');
        $des = trim($_POST['designation'] ?? '');
        $role = $_POST['role'] ?? 'dept_user';
        $pass = $_POST['password'] ?? '';
        if (!$emp || !$name || !$dept || !$pass || !in_array($role, $roles, true)) {
            flash('Complete all fields with a valid role.', 'error');
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = $conn->prepare("INSERT INTO users(emp_no,password,emp_name,dept,designation,role,active) VALUES(?,?,?,?,?,?,'Yes')");
            try {
                $st->bind_param('ssssss', $emp, $hash, $name, $dept, $des, $role);
                $st->execute();
                flash('User created successfully.');
            } catch (Throwable $e) {
                flash('Could not create user. Employee number may already exist.', 'error');
            }
        }
    } elseif ($action === 'update') {
        $emp = $_POST['emp_no'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? '';
        $active = $_POST['active'] ?? 'Yes';
        $name = trim($_POST['emp_name'] ?? '');
        $dept = trim($_POST['dept'] ?? '');
        $des = trim($_POST['designation'] ?? '');
        $newpass = $_POST['new_password'] ?? '';
        $me = $conn->prepare("SELECT password FROM users WHERE emp_no=?");
        $me->bind_param('s', $_SESSION['emp_no']);
        $me->execute();
        $my = $me->get_result()->fetch_assoc();
        if (!$my || !password_verify($confirm, $my['password'])) {
            flash('Your own password must be confirmed before updating a user.', 'error');
        } elseif (!in_array($role, $roles, true) || !in_array($active, ['Yes', 'No'], true)) {
            flash('Invalid role or status.', 'error');
        } else {
            if ($newpass !== '') {
                $hash = password_hash($newpass, PASSWORD_DEFAULT);
                $st = $conn->prepare("UPDATE users SET emp_name=?,dept=?,designation=?,role=?,active=?,password=? WHERE emp_no=?");
                $st->bind_param('sssssss', $name, $dept, $des, $role, $active, $hash, $emp);
            } else {
                $st = $conn->prepare("UPDATE users SET emp_name=?,dept=?,designation=?,role=?,active=? WHERE emp_no=?");
                $st->bind_param('ssssss', $name, $dept, $des, $role, $active, $emp);
            }
            $st->execute();
            flash('User updated successfully.');
        }
    }
    header('Location: users.php');
    exit;
}
$users = $conn->query("SELECT emp_no,emp_name,dept,designation,role,active FROM users ORDER BY emp_name");
$data = [];
while ($u = $users->fetch_assoc()) {
    $data[] = $u;
}
page_start('User Management', 'users.php');
?>
<div class="page-heading">
  <div>
    <h1>User Management</h1>
    <p>Create employee accounts and manage roles and access status.</p>
  </div>
</div>

<div class="grid-two even">
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Add new user</h2>
        <p>Set up an authorized employee account</p>
      </div>
    </div>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add">
      <div class="form-field">
        <label for="add_emp_no">Employee number *</label>
        <input id="add_emp_no" name="emp_no" required>
      </div>
      <div class="form-field">
        <label for="add_emp_name">Employee name *</label>
        <input id="add_emp_name" name="emp_name" required>
      </div>
      <div class="form-field">
        <label for="add_dept">Department *</label>
        <input id="add_dept" name="dept" required>
      </div>
      <div class="form-field">
        <label for="add_des">Designation</label>
        <input id="add_des" name="designation">
      </div>
      <div class="form-field">
        <label for="add_role">Role *</label>
        <select id="add_role" name="role">
          <?php foreach ($roles as $r): ?>
            <option value="<?= e($r) ?>"><?= e(ucwords(str_replace('_', ' ', $r))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label for="add_pass">Temporary password *</label>
        <input id="add_pass" type="password" name="password" required minlength="8">
      </div>
      <button class="btn primary" type="submit">Create user</button>
    </form>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Update user</h2>
        <p>Re-confirm your own password to save changes</p>
      </div>
    </div>
    <form method="post" class="form" id="updateUserForm">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update">
      <div class="form-field">
        <label for="userSelect">Select employee *</label>
        <select name="emp_no" id="userSelect" required>
          <option value="">Choose user</option>
          <?php foreach ($data as $u): ?>
            <option value="<?= e($u['emp_no']) ?>"><?= e($u['emp_name'] . ' · ' . $u['emp_no']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid">
        <div class="form-field">
          <label for="uName">Name</label>
          <input name="emp_name" id="uName" required>
        </div>
        <div class="form-field">
          <label for="uDept">Department</label>
          <input name="dept" id="uDept" required>
        </div>
        <div class="form-field">
          <label for="uDes">Designation</label>
          <input name="designation" id="uDes">
        </div>
        <div class="form-field">
          <label for="uRole">Role</label>
          <select name="role" id="uRole">
            <?php foreach ($roles as $r): ?>
              <option value="<?= e($r) ?>"><?= e(ucwords(str_replace('_', ' ', $r))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="uActive">Status</label>
          <select name="active" id="uActive">
            <option>Yes</option>
            <option>No</option>
          </select>
        </div>
        <div class="form-field">
          <label for="uNewPass">New password (optional)</label>
          <input id="uNewPass" type="password" name="new_password" minlength="8">
        </div>
      </div>
      <div class="form-field">
        <label for="confirm_password">Your password *</label>
        <input id="confirm_password" type="password" name="confirm_password" required autocomplete="current-password">
      </div>
      <button class="btn primary" type="submit">Confirm & update</button>
    </form>
  </section>
</div>

<script>
const userData = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
document.getElementById('userSelect').addEventListener('change', e => {
  const u = userData.find(x => x.emp_no === e.target.value);
  if (!u) return;
  document.getElementById('uName').value = u.emp_name;
  document.getElementById('uDept').value = u.dept;
  document.getElementById('uDes').value = u.designation;
  document.getElementById('uRole').value = u.role;
  document.getElementById('uActive').value = u.active;
});
</script>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Registered users</h2>
      <p><?= count($data) ?> accounts</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th scope="col">Employee no.</th>
          <th scope="col">Name</th>
          <th scope="col">Department</th>
          <th scope="col">Designation</th>
          <th scope="col">Role</th>
          <th scope="col">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data as $u): ?>
          <tr>
            <td><?= e($u['emp_no']) ?></td>
            <td><?= e($u['emp_name']) ?></td>
            <td><?= e($u['dept']) ?></td>
            <td><?= e($u['designation']) ?></td>
            <td><?= e(str_replace('_', ' ', $u['role'])) ?></td>
            <td><span class="status <?= strtolower((string)$u['active']) ?>"><?= e($u['active']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php page_end(); ?>

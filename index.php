<?php
require_once 'auth.php';
if (!empty($_SESSION['emp_no'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emp = trim($_POST['emp_no'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = $conn->prepare("SELECT emp_no,password,emp_name,dept,designation,role FROM users WHERE emp_no=? AND active='Yes' LIMIT 1");
    $st->bind_param('s', $emp);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if ($row && password_verify($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['emp_no'] = $row['emp_no'];
        $_SESSION['empname'] = $row['emp_name'];
        $_SESSION['dept'] = $row['dept'];
        $_SESSION['designation'] = $row['designation'];
        $_SESSION['role'] = $row['role'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid employee number or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign in · CDAS</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/logo.svg')) ?>">
  <script>(function(){var t=localStorage.getItem("cdas_theme");if(t==="light"||t==="dark")document.documentElement.setAttribute("data-theme",t);})();</script>
  <link rel="stylesheet" href="<?= e(asset_url('assets/style.css')) ?>">
</head>
<body class="login-page">
  <main class="login-shell">
    <div class="login-brand">
      <img class="brand-logo" src="<?= e(asset_url('assets/logo.svg')) ?>" alt="" width="38" height="38">
      <div class="brand-text">
        <span class="brand-title">CDAS</span>
        <span class="brand-sub">Centralized Delay Analysis System</span>
      </div>
    </div>

    <section class="login-card" aria-labelledby="loginHeading">
      <div class="login-org">RINL · Visakhapatnam Steel Plant</div>
      <h1 id="loginHeading">Sign in</h1>
      <p class="muted">Enter your employee credentials to record or review plant delays.</p>

      <?php if ($error): ?>
        <div class="alert error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-field">
          <label for="emp_no">Employee number</label>
          <input id="emp_no" name="emp_no" placeholder="e.g. 104582" autocomplete="username" required autofocus>
        </div>
        <div class="form-field">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" id="togglePassword" aria-controls="password" aria-pressed="false">Show</button>
          </div>
        </div>
        <button class="btn primary full" type="submit">Sign in</button>
      </form>

      <div class="login-foot">Authorized plant personnel only</div>
    </section>

    <footer class="login-copy">© <?= date('Y') ?> Centralized Delay Analysis System</footer>
  </main>
  <script src="<?= e(asset_url('assets/app.js')) ?>"></script>
</body>
</html>

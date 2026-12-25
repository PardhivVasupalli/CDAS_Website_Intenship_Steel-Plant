<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}
require_once __DIR__ . '/config.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function asset_url(string $path): string {
    $full = __DIR__ . '/' . ltrim($path, '/');
    $ver = is_file($full) ? (string)filemtime($full) : '1';
    return $path . '?v=' . $ver;
}

function require_login(): void {
    if (empty($_SESSION['emp_no'])) { header('Location: index.php'); exit; }
}

function is_admin(): bool {
    return in_array($_SESSION['role'] ?? '', ['sys_admin','dept_admin','ppm_admin'], true);
}

function require_admin(): void {
    require_login();
    if (!is_admin()) { http_response_code(403); exit('You do not have permission to access this page.'); }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Your form expired. Go back and try again.');
    }
}

function flash(string $message, string $type='success'): void { $_SESSION['flash'] = [$message,$type]; }

function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        [$m,$t] = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="alert '.e($t).'" role="status">'.e($m).'</div>';
    }
}

function cdas_icon(string $name, int $size = 18): string {
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'reports'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8M8 9h2"/>',
        'analysis'  => '<path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-6"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'downtime'  => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
        'equipment' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'      => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'theme'     => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
    ];
    $d = $paths[$name] ?? '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
}

function page_start(string $title, string $active=''): void {
    require_login();
    $name = $_SESSION['empname'] ?? $_SESSION['emp_no'];
    $role = str_replace('_', ' ', $_SESSION['role'] ?? '');
    $initial = strtoupper(substr((string)$name, 0, 1));

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' · CDAS</title>';
    echo '<link rel="icon" type="image/svg+xml" href="'.e(asset_url('assets/logo.svg')).'">';
    echo '<script>(function(){var t=localStorage.getItem("cdas_theme");if(t==="light"||t==="dark")document.documentElement.setAttribute("data-theme",t);})();</script>';
    echo '<link rel="stylesheet" href="'.e(asset_url('assets/style.css')).'">';
    echo '</head><body><div class="app-shell">';

    echo '<aside class="sidebar" id="sidebar" aria-label="Primary navigation">';
    echo '<a class="brand" href="dashboard.php"><img class="brand-logo" src="'.e(asset_url('assets/logo.svg')).'" alt="" width="34" height="34"><span class="brand-text"><span class="brand-title">CDAS</span><span class="brand-sub">Vizag Steel Plant</span></span></a>';

    echo '<nav class="nav-group" aria-label="Workspace"><div class="nav-label">Workspace</div>';
    $nav = [
        'dashboard.php'   => ['dashboard', 'Dashboard'],
        'delay_entry.php' => ['plus',      'Delay Entry'],
        'reports.php'     => ['reports',   'Reports'],
        'analysis.php'    => ['analysis',  'Delay Analysis'],
    ];
    foreach ($nav as $url => [$icon, $label]) {
        $isActive = $active === $url;
        echo '<a class="nav-link'.($isActive ? ' active' : '').'" href="'.$url.'"'.($isActive ? ' aria-current="page"' : '').'>'.cdas_icon($icon).'<span>'.e($label).'</span></a>';
    }
    echo '</nav>';

    if (is_admin()) {
        $isUsers = $active === 'users.php';
        echo '<nav class="nav-group" aria-label="Administration"><div class="nav-label">Administration</div>';
        echo '<a class="nav-link'.($isUsers ? ' active' : '').'" href="users.php"'.($isUsers ? ' aria-current="page"' : '').'>'.cdas_icon('users').'<span>User Management</span></a></nav>';
    }

    echo '<div class="sidebar-bottom">';
    echo '<div class="avatar" aria-hidden="true">'.e($initial).'</div>';
    echo '<div class="user-mini"><span>'.e($name).'</span><small>'.e($role).'</small></div>';
    echo '<a class="logout-btn" href="logout.php" title="Sign out" aria-label="Sign out">'.cdas_icon('logout').'</a>';
    echo '</div></aside>';

    echo '<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>';

    echo '<main class="main">';
    echo '<header class="topbar">';
    echo '<button class="mobile-menu" id="menuToggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="sidebar">'.cdas_icon('menu').'</button>';
    echo '<div class="topbar-title"><span class="topbar-org">RINL · Visakhapatnam Steel Plant</span><strong>'.e($title).'</strong></div>';
    echo '<div class="top-right"><span class="top-date">'.date('d M Y').'</span>';
    echo '<button class="btn icon-only" id="themeToggle" type="button" title="Toggle color theme" aria-label="Toggle color theme">'.cdas_icon('theme').'</button>';
    echo '</div></header>';
    echo '<section class="content">';
    show_flash();
}

function page_end(): void {
    echo '</section></main></div><script src="'.e(asset_url('assets/app.js')).'"></script></body></html>';
}

function duration_label(int $minutes): string {
    $h = intdiv($minutes, 60); $m = $minutes % 60;
    return $h ? $h.'h '.$m.'m' : $m.'m';
}

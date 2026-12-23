<?php
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
require_once __DIR__.'/config.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'SweetCrumbs\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $map = [
        'Domain/Entities' => __DIR__.'/src/Domain/Entities.php',
        'Gateways/PaymentGateway' => __DIR__.'/src/Gateways/PaymentGateway.php',
        'Gateways/TestPaymentGatewayAdapter' => __DIR__.'/src/Gateways/PaymentGateway.php',
        'Repositories/ProductRepository' => __DIR__.'/src/Repositories/Repositories.php',
        'Repositories/CakeRequestRepository' => __DIR__.'/src/Repositories/Repositories.php',
        'Repositories/OrderRepository' => __DIR__.'/src/Repositories/Repositories.php',
        'Services/CakeWorkflowService' => __DIR__.'/src/Services/Services.php',
        'Services/OrderPaymentService' => __DIR__.'/src/Services/Services.php',
    ];
    if (isset($map[$rel]) && file_exists($map[$rel])) require_once $map[$rel];
});

function user(): ?array { return $_SESSION['user'] ?? null; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function need(?string $role = null): void {
    if (!user()) { header('Location: login.php'); exit; }
    if ($role && user()['role'] !== $role) { http_response_code(403); exit('Not allowed'); }
}
function q(string $sql, array $p = []): PDOStatement { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function token(): string { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function field(): string { return '<input type="hidden" name="t" value="'.token().'">'; }
function check(): void {
    if (!hash_equals(token(), $_POST['t'] ?? '')) { http_response_code(400); exit('Expired form, reload the page.'); }
}
function logout_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
function top(string $title): void {
    $role = user()['role'] ?? '';
    $current = basename($_SERVER['PHP_SELF']);
    $nav = [
        'index.html' => 'Home',
        'menu.html' => 'Our Menu',
        'custom.html' => 'Custom Cakes',
        'about.html' => 'Our Story',
        'contact.html' => 'Contact',
        'cart.html' => 'Cart',
        'account.php' => 'My account',
        'orders.php' => 'Orders',
    ];
    if ($role === 'admin') {
        $nav['admin.php'] = 'Admin';
    }
    $navLinks = '';
    foreach ($nav as $href => $label) {
        $active = ($current === $href) ? ' aria-current="page"' : '';
        $navLinks .= '<a href="'.$href.'"'.$active.'>'.$label.'</a>';
    }
    $navLinks .= user()
        ? '<a href="login.php?logout=1">Log out</a>'
        : '<a href="login.php"'.($current === 'login.php' ? ' aria-current="page"' : '').'>Log in</a>';

    echo '<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>'.e($title).' | Our Bakery</title>
  <link href="https://fonts.googleapis.com" rel="preconnect"/>
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Playfair+Display:wght@500;600;700&amp;display=swap" rel="stylesheet"/>
  <link href="style.css" rel="stylesheet"/>
  <style>
    /* Keep PHP nav links highlighted like .html links */
    nav a[aria-current="page"] { color:var(--orange); text-decoration:underline; text-underline-offset:7px; }
    nav { gap:22px; }
    .php-page { max-width:1050px; min-height:65vh; margin:60px auto; padding:0 24px; }
    .php-page h1 { font:600 clamp(34px,4.2vw,52px)/1.12 "Playfair Display",serif; letter-spacing:-1.5px; margin:0 0 10px; }
    .php-page h2 { font:600 26px "Playfair Display",serif; margin:32px 0 14px; }
    .php-card { background:#fff; border:1px solid #eadfd4; border-radius:8px; padding:24px; overflow-x:auto; margin:20px 0 28px; }
    .php-page table { width:100%; border-collapse:collapse; }
    .php-page th { font-size:11px; letter-spacing:.12em; text-transform:uppercase; color:#887a70; border-bottom:1px solid #eadfd4; padding:12px 14px; text-align:left; }
    .php-page td { padding:14px; border-bottom:1px solid #f2e8de; font-size:14px; }
    .php-page tr:last-child td { border-bottom:0; }
    .php-page input, .php-page select { border:1px solid #d8c3b4; border-radius:4px; background:#fffaf5; padding:12px 14px; margin:6px 6px 6px 0; color:#45362d; }
    .php-actions { display:flex; gap:24px; align-items:center; flex-wrap:wrap; margin-top:20px; }
    .status-pill { display:inline-block; background:#f6e8dc; color:var(--ink); border-radius:30px; padding:5px 12px; font-size:12px; font-weight:700; text-transform:capitalize; }
  </style>
</head>
<body>
  <div class="announcement">
    BAKED FRESH, MADE WITH LOVE
    <span>✦</span>
    A LITTLE SWEETNESS IN EVERY BITE
  </div>
  <header class="header">
    <a class="logo" href="index.html">
      <span class="logo-mark">✳</span>
      our bakery
      <span class="logo-dot">.</span>
    </a>
    <button aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation" class="mobile-menu" type="button">☰</button>
    <nav id="nav">'.$navLinks.'</nav>
    <a aria-label="Go to shopping cart" class="cart-trigger" href="cart.html" id="open-cart">
      Bag
      <span id="cart-count">0</span>
    </a>
  </header>
  <main class="php-page">
    <div class="eyebrow">SWEET CRUMBS ACCOUNT</div>
    <h1>'.e($title).'</h1>';
}

function bottom(): void {
    echo '
  </main>
  <footer>
    <a class="logo" href="index.html">
      <span class="logo-mark">✳</span>
      our bakery
      <span class="logo-dot">.</span>
    </a>
    <p>Little moments. Big happiness. ♡</p>
    <small>© 2026 Our Bakery — Web &amp; Networking student project.</small>
  </footer>
  <script src="app.js"></script>
</body>
</html>';
}
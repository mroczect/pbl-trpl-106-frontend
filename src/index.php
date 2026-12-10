<?php

require_once __DIR__ . '/lib/auth.php';

$routes = [
    'home' => ['file' => 'home.php', 'layout' => 'public'],
    '404' => ['file' => '404.php', 'layout' => 'public'],
    'auth/login' => ['file' => 'auth/login.php', 'layout' => 'public'],
    'auth/register-user' => ['file' => 'auth/register-user.php', 'layout' => 'public'],
    'auth/register-agent' => ['file' => 'auth/register-agent.php', 'layout' => 'public'],
    'auth/logout' => ['file' => 'auth/logout.php', 'layout' => 'blank'],

    'customer/dashboard' => ['file' => 'customer/dashboard.php', 'layout' => 'customer'],
    'customer/profile' => ['file' => 'customer/profile.php', 'layout' => 'customer'],
    'customer/products' => ['file' => 'customer/products.php', 'layout' => 'customer'],
    'customer/cart' => ['file' => 'customer/cart.php', 'layout' => 'customer'],
    'customer/checkout' => ['file' => 'customer/checkout.php', 'layout' => 'customer'],
    'customer/orders' => ['file' => 'customer/orders.php', 'layout' => 'customer'],
    'customer/history' => ['file' => 'customer/history.php', 'layout' => 'customer'],
    'customer/invoice' => ['file' => 'customer/invoice.php', 'layout' => 'customer'],
    'customer/contact-agent' => ['file' => 'customer/contact-agent.php', 'layout' => 'customer'],
    'customer/reminder' => ['file' => 'customer/reminder.php', 'layout' => 'customer'],

    'company/create' => ['file' => 'company/create.php', 'layout' => 'customer'],
    'company/dashboard' => ['file' => 'company/dashboard.php', 'layout' => 'customer'],
    'company/browse' => ['file' => 'company/browse.php', 'layout' => 'customer'],

    'agent/dashboard' => ['file' => 'agent/dashboard.php', 'layout' => 'agent'],
    'agent/orders' => ['file' => 'agent/orders.php', 'layout' => 'agent'],
    'agent/products' => ['file' => 'agent/products.php', 'layout' => 'agent'],
    'agent/stock' => ['file' => 'agent/stock.php', 'layout' => 'agent'],
    'agent/profile-depot' => ['file' => 'agent/profile-depot.php', 'layout' => 'agent'],

    'admin/dashboard' => ['file' => 'admin/dashboard.php', 'layout' => 'admin'],
    'admin/customers' => ['file' => 'admin/customers.php', 'layout' => 'admin'],
    'admin/agents' => ['file' => 'admin/agents.php', 'layout' => 'admin'],
    'admin/companies' => ['file' => 'admin/companies.php', 'layout' => 'admin'],
];

$page = $_GET['page'] ?? $_POST['page'] ?? 'home';

$isProtectedRoute = str_starts_with($page, 'customer/') || str_starts_with($page, 'agent/') || str_starts_with($page, 'admin/');

if ($isProtectedRoute) {
    require_login();
    $userRole = $_SESSION['role'] ?? 'guest';
    $requiredRole = explode('/', $page)[0];
    if ($userRole !== $requiredRole) {
        header("Location: /index.php?page={$userRole}/dashboard");
        exit;
    }
}

if (in_array($page, ['auth/login', 'auth/register-user', 'auth/register-agent'], true) && is_logged_in()) {
    $userRole = $_SESSION['role'] ?? 'customer';
    header("Location: /index.php?page={$userRole}/dashboard");
    exit;
}


if (!isset($routes[$page])) {
    http_response_code(404);
    $page = '404';
}

$layout      = $routes[$page]['layout'];
$isDashboard = in_array($layout, ['customer', 'agent', 'admin'], true);
$file        = __DIR__ . '/pages/' . $routes[$page]['file'];

$pageTitles = [
    'home' => 'Galonku',
    '404' => 'Halaman Tidak Ditemukan',
    'auth/login' => 'Masuk',
    'auth/register-user' => 'Daftar Konsumen',
    'auth/register-agent' => 'Daftar Agent Depot',
    'customer/dashboard' => 'Dashboard Konsumen',
    'customer/profile' => 'Profil',
    'customer/products' => 'Katalog Produk',
    'customer/cart' => 'Keranjang',
    'customer/checkout' => 'Konfirmasi Pesanan',
    'customer/orders' => 'Pesanan Saya',
    'customer/history' => 'Riwayat Pesanan',
    'customer/invoice' => 'Invoice',
    'customer/contact-agent' => 'Hubungi Agent',
    'customer/reminder' => 'Reminder',
    'agent/dashboard' => 'Dashboard Agent',
    'agent/orders' => 'Pesanan Masuk',
    'agent/products' => 'Kelola Produk',
    'agent/stock' => 'Kelola Stok',
    'agent/profile-depot' => 'Profil Depot',
    'admin/dashboard' => 'Ringkasan Sistem',
    'admin/customers' => 'Data Konsumen',
    'admin/agents' => 'Data Agent',
];
$pageTitle = $pageTitles[$page] ?? 'Galonku';

$centeredPages = ['home', '404', 'auth/login', 'auth/register-user', 'auth/register-agent'];
$isCentered    = in_array($page, $centeredPages, true);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($layout === 'blank') {
    if (file_exists($file)) {
        include $file;
    }
    exit;
}

include __DIR__ . '/components/head.php';

$currentUser = current_user();

include __DIR__ . '/components/navbar.php';

$renderFlash = function () use ($flash) {
    if (!$flash) {
        return;
    }
    echo '<div class="notification" role="status" aria-live="polite">'
        . htmlspecialchars($flash, ENT_QUOTES, 'UTF-8')
        . '</div>';
};

if ($isDashboard) {
    echo '<div class="app-layout">';
    include __DIR__ . "/components/sidebar-{$layout}.php";
    echo '<main id="main-content" class="app-main">';
    echo '<h1 class="sr-only">' . htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . '</h1>';
    echo '<div class="app-main-inner">';
    $renderFlash();
    if (file_exists($file)) {
        include $file;
    } else {
        echo '<p>Halaman tidak ditemukan.</p>';
    }
    echo '</div></main></div>';
} else {
    $mainClass = 'app-main' . ($isCentered ? ' app-main--centered' : '');
    echo '<main id="main-content" class="' . $mainClass . '">';
    echo '<h1 class="sr-only">' . htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . '</h1>';
    echo '<div class="app-main-inner">';
    $renderFlash();
    if (file_exists($file)) {
        include $file;
    } else {
        echo '<p>Halaman tidak ditemukan.</p>';
    }
    echo '</div></main>';
}

include __DIR__ . '/components/footer.php';

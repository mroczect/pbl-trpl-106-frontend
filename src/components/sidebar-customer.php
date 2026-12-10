<?php
$currentPage = $_GET['page'] ?? '';
$items = [
    ['customer/dashboard',     'Dashboard'],
    ['customer/profile',       'Profil'],
    ['customer/products',      'Produk'],
    ['customer/cart',          'Keranjang'],
    ['customer/orders',        'Pesanan'],
    ['customer/history',       'Riwayat'],
    ['customer/reminder',      'Reminder'],
    ['customer/contact-agent', 'Hubungi Agent'],
    ['company/browse',         'Cari Perusahaan'], // BARU
    ['company/create',         'Buat Perusahaan'], // BARU
    ['company/dashboard',      'Dashboard Perusahaan'], // BARU
];
?>
<aside class="app-sidebar" aria-label="Menu Konsumen">
    <details class="app-sidebar-toggle" data-sidebar-toggle>
        <summary>Menu Navigasi</summary>
        <ul class="tree-view">
            <?php foreach ($items as [$page, $label]): ?>
                <?php $active = $currentPage === $page; ?>
                <li>
                    <a href="/index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
</aside>
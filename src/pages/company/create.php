<?php
require_once __DIR__ . '/../../lib/api.php';
require_once __DIR__ . '/../../lib/auth.php';

// Pastikan user sudah login
require_login();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'name'        => trim($_POST['name'] ?? ''),
        'slug'        => trim($_POST['slug'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'address'     => trim($_POST['address'] ?? ''),
        'phone'       => trim($_POST['phone'] ?? ''),
        'email'       => trim($_POST['email'] ?? ''),
    ];

    $res = api_request('POST', '/company/', $payload, current_token());

    if ($res['status'] === 200 || $res['status'] === 201) {
        $success = 'Perusahaan berhasil dibuat! Mengalihkan ke dashboard...';
        // Redirect setelah 1.5 detik
        header("Refresh: 1.5; url=/index.php?page=company/dashboard");
    } else {
        $error = $res['body']['error']['message'] ?? 'Gagal membuat perusahaan. Periksa kembali data Anda.';
    }
}
?>

<div class="window">
    <div class="title-bar">
        <div class="title-bar-text">Buat Perusahaan / Depot Baru</div>
    </div>
    <div class="window-body">

        <?php if ($error): ?>
            <div class="notification" style="background-color: #ffebee; border-color: #ef9a9a; color: #c62828;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="notification" style="background-color: #e8f5e9; border-color: #a5d6a7; color: #2e7d32;">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="field-row-stacked">
                <label for="name">Nama Perusahaan / Depot <span style="color:red">*</span></label>
                <input id="name" type="text" name="name" required placeholder="Contoh: PT Air Segar Jaya">
            </div>

            <div class="field-row-stacked mt-3">
                <label for="slug">Slug (URL Identifier) <span style="color:red">*</span></label>
                <input id="slug" type="text" name="slug" required pattern="[a-z0-9\-]+" title="Hanya huruf kecil, angka, dan tanda hubung (-)" placeholder="Contoh: pt-air-segar-jaya">
                <small style="color: var(--color-accent); font-size: 12px;">Digunakan untuk URL, hanya boleh huruf kecil, angka, dan tanda hubung (-).</small>
            </div>

            <div class="field-row-stacked mt-3">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3" placeholder="Deskripsi singkat tentang perusahaan Anda..."></textarea>
            </div>

            <div class="field-row-stacked mt-3">
                <label for="address">Alamat Lengkap</label>
                <textarea id="address" name="address" rows="2" placeholder="Jl. Contoh No. 123, Kota..."></textarea>
            </div>

            <div class="flex-row mt-3">
                <div class="field-row-stacked" style="flex: 1;">
                    <label for="phone">No. Telepon</label>
                    <input id="phone" type="tel" name="phone" placeholder="08123456789">
                </div>
                <div class="field-row-stacked" style="flex: 1;">
                    <label for="email">Email Perusahaan</label>
                    <input id="email" type="email" name="email" placeholder="info@perusahaan.com">
                </div>
            </div>

            <div class="form-actions split mt-3">
                <a class="btn btn-ghost" href="/index.php?page=customer/dashboard">Batal</a>
                <button type="submit">Buat Perusahaan</button>
            </div>
        </form>
    </div>
</div>
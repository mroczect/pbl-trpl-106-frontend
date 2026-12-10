<?php
require_once __DIR__ . '/../../lib/api.php';
require_once __DIR__ . '/../../lib/auth.php';

$success = '';
$error = '';

// Handle Apply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_company_id'])) {
    $companyId = (int)$_POST['apply_company_id'];
    $message = trim($_POST['message'] ?? '');

    $res = api_request('POST', '/company/' . $companyId . '/apply', [
        'message' => $message
    ], current_token());

    if ($res['status'] === 200) {
        $success = 'Berhasil melamar ke perusahaan. Menunggu persetujuan owner.';
    } else {
        $error = $res['body']['error']['message'] ?? 'Gagal melamar.';
    }
}

// Fetch perusahaan (Asumsi backend punya GET /companies yang mengembalikan list approved)
// Jika belum ada di Rust, ini akan kosong.
$res = api_request('GET', '/companies', [], current_token());
$companies = $res['body']['items'] ?? [];
?>

<h2 class="page-title">Cari Perusahaan / Depot</h2>

<?php if ($success): ?>
    <div class="notification" style="background-color: #e8f5e9; border-color: #a5d6a7; color: #2e7d32;"><?= $success ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="notification" style="background-color: #ffebee; border-color: #ef9a9a; color: #c62828;"><?= $error ?></div>
<?php endif; ?>

<div class="sunken-panel mt-3">
    <table class="data-grid">
        <thead>
            <tr>
                <th scope="col">Nama Perusahaan</th>
                <th scope="col">Deskripsi</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($companies)): ?>
                <tr>
                    <td colspan="3" class="empty-state">Belum ada perusahaan terverifikasi.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($companies as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= htmlspecialchars($c['description'] ?? '-') ?></td>
                    <td>
                        <form method="POST" class="flex-row">
                            <input type="hidden" name="apply_company_id" value="<?= $c['id'] ?>">
                            <input type="text" name="message" placeholder="Pesan lamaran (opsional)" style="width:150px;">
                            <button type="submit" class="btn-sm">Lamar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
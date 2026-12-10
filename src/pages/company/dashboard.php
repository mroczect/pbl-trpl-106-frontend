<?php
require_once __DIR__ . '/../../lib/api.php';
require_once __DIR__ . '/../../lib/auth.php';

// Simulasi data dari backend (karena endpoint GET Company belum dibuat di Rust)
// Kamu harus menambahkan endpoint GET /company/my di Rust untuk production.
$companyName = "PT Air Segar Jaya"; // Dummy
$companyStatus = "approved";       // Dummy

// Handle Approve/Reject Lamaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appId = $_POST['app_id'] ?? 0;

    if ($action === 'approve' && $appId > 0) {
        api_request('POST', '/company/applications/' . $appId . '/approve', [], current_token());
    } elseif ($action === 'reject' && $appId > 0) {
        api_request('POST', '/company/applications/' . $appId . '/reject', [], current_token());
    }

    header('Location: /index.php?page=company/dashboard');
    exit;
}
?>

<h2 class="page-title">Dashboard Perusahaan</h2>

<div class="flex-row mt-3 mb-4">
    <div class="metric-box">
        <div class="metric-value"><?= htmlspecialchars($companyName) ?></div>
        <div class="metric-label">Nama Perusahaan</div>
    </div>
    <div class="metric-box">
        <div class="metric-value <?= $companyStatus === 'approved' ? 'status-success' : 'status-pending' ?>">
            <?= htmlspecialchars(ucfirst($companyStatus)) ?>
        </div>
        <div class="metric-label">Status Verifikasi</div>
    </div>
</div>

<fieldset>
    <legend>Lamaran Bergabung (Pending)</legend>
    <table class="data-grid">
        <thead>
            <tr>
                <th scope="col">Nama Pelamar</th>
                <th scope="col">Pesan</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <!-- Dummy Row: Di production, loop data dari API GET /company/{id}/applications -->
            <tr>
                <td>Andi Agent</td>
                <td>Saya ingin bergabung sebagai kurir depot.</td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="app_id" value="1">
                        <button type="submit" name="action" value="approve" class="btn-sm">Terima</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="app_id" value="1">
                        <button type="submit" name="action" value="reject" class="btn-sm btn-outline" style="color:red;border-color:red;">Tolak</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td colspan="3" class="empty-state">Belum ada lamaran baru.</td>
            </tr>
        </tbody>
    </table>
</fieldset>
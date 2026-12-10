<?php
require_once __DIR__ . '/../../lib/api.php';
require_once __DIR__ . '/../../lib/auth.php';

// Handle POST actions untuk Approve/Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $companyId = $_POST['company_id'] ?? 0;

    if ($action === 'approve' && $companyId > 0) {
        api_request('POST', '/admin/companies/' . $companyId . '/approve', [], current_token());
    } elseif ($action === 'reject' && $companyId > 0) {
        api_request('POST', '/admin/companies/' . $companyId . '/reject', [], current_token());
    }

    header('Location: /index.php?page=admin/companies');
    exit;
}

// Fetch list companies dari API Backend
$res = api_request('GET', '/admin/companies', [], current_token());
$companies = $res['body']['items'] ?? [];
?>

<h2 class="page-title">Verifikasi Perusahaan</h2>
<p>Setujui atau tolak pendaftaran perusahaan/depot baru.</p>

<div class="sunken-panel mt-3">
    <table class="data-grid">
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">Nama Perusahaan</th>
                <th scope="col">Slug</th>
                <th scope="col">Status</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($companies)): ?>
                <tr>
                    <td colspan="5" class="empty-state">Belum ada perusahaan yang mendaftar.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($companies as $c): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$c['id']) ?></td>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= htmlspecialchars($c['slug']) ?></td>
                    <td>
                        <?php if ($c['status'] === 'approved'): ?>
                            <span class="status-success">Approved</span>
                        <?php elseif ($c['status'] === 'rejected'): ?>
                            <span class="status-danger">Rejected</span>
                        <?php else: ?>
                            <span class="status-pending">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($c['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="action" value="approve" class="btn-sm">Setujui</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="action" value="reject" class="btn-sm btn-outline" style="color:red;border-color:red;">Tolak</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
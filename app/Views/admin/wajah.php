<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Persetujuan Wajah - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
    <h4 class="mt-2">Persetujuan pendaftaran wajah</h4>

    <?php if (session()->getFlashdata('ok')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('ok')) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white align-middle">
        <thead class="table-light">
            <tr><th>NIM</th><th>Nama</th><th>Kelas</th><th>Persetujuan (consent)</th><th>Status</th><th style="width:170px">Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (! $rows): ?>
            <tr><td colspan="6" class="text-center text-muted">Belum ada pendaftaran.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <?php $warna = ['menunggu' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger'][$r['status']]; ?>
            <tr>
                <td><?= esc($r['nim']) ?></td>
                <td><?= esc($r['nama']) ?></td>
                <td><?= esc($r['kelas']) ?></td>
                <td><?= esc($r['consent_at']) ?></td>
                <td><span class="badge text-bg-<?= $warna ?>"><?= esc($r['status']) ?></span></td>
                <td>
                    <form method="post" action="<?= site_url('admin/wajah/' . $r['id'] . '/setujui') ?>" class="d-inline">
                        <?= csrf_field() ?><button class="btn btn-sm btn-success" <?= $r['status'] === 'disetujui' ? 'disabled' : '' ?>>Setujui</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/wajah/' . $r['id'] . '/tolak') ?>" class="d-inline">
                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" <?= $r['status'] === 'ditolak' ? 'disabled' : '' ?>>Tolak</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>

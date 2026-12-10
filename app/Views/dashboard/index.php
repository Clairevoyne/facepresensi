<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand">FacePresensi</span>
        <span class="text-white me-3 ms-auto"><?= esc($nama) ?> (<?= esc($user['role']) ?>)</span>
        <form method="post" action="<?= site_url('logout') ?>" class="m-0">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-light" type="submit">Keluar</button>
        </form>
    </div>
</nav>

<div class="container mt-4">
    <h4>Selamat datang, <?= esc($nama) ?></h4>
    <p class="text-muted">Anda login sebagai <strong><?= esc($user['role']) ?></strong>.</p>

    <div class="row g-3">
        <?php if ($user['role'] === 'admin'): ?>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('master') ?>"><div class="card-body">Master data</div></a></div>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('admin/wajah') ?>"><div class="card-body">Persetujuan wajah</div></a></div>
        <?php elseif ($user['role'] === 'dosen'): ?>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('sesi') ?>"><div class="card-body">Sesi presensi</div></a></div>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('izin') ?>"><div class="card-body">Pengajuan izin / sakit</div></a></div>
            <div class="col-md-4"><div class="card"><div class="card-body">Rekap kehadiran (segera hadir)</div></div></div>
        <?php elseif ($user['role'] === 'kaprodi'): ?>
            <div class="col-md-4"><div class="card"><div class="card-body">Laporan prodi (segera hadir)</div></div></div>
        <?php else: ?>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('wajah/daftar') ?>"><div class="card-body">Daftar wajah</div></a></div>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('presensi') ?>"><div class="card-body">Presensi</div></a></div>
            <div class="col-md-4"><a class="card text-decoration-none" href="<?= site_url('izin/saya') ?>"><div class="card-body">Izin / sakit</div></a></div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

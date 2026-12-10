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

<div class="container py-4">
    <h4>Selamat datang, <?= esc($nama) ?></h4>
    <p class="text-muted">Anda login sebagai <strong><?= esc($user['role']) ?></strong>.</p>

<?php if ($user['role'] === 'mahasiswa'): ?>

    <?php foreach ($kehadiran as $k): ?>
        <?php if ($k['rendah']): ?>
            <div class="alert alert-danger py-2">
                <strong>Peringatan:</strong> kehadiran <?= esc($k['mk']) ?> hanya <?= esc($k['persen']) ?>%
                (batas minimal <?= (int) $batas ?>% untuk ikut UAS).
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('presensi') ?>"><div class="card-body">Presensi</div></a></div>
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('wajah/daftar') ?>"><div class="card-body">Daftar wajah</div></a></div>
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('izin/saya') ?>"><div class="card-body">Izin / sakit</div></a></div>
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('riwayat') ?>"><div class="card-body">Riwayat presensi</div></a></div>
    </div>

    <h6>Persentase kehadiran per mata kuliah</h6>
    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white align-middle">
        <thead class="table-light"><tr><th>Mata kuliah</th><th>Hadir</th><th>Izin/Sakit</th><th>Alpa</th><th>Total sesi</th><th style="min-width:160px">Persentase</th></tr></thead>
        <tbody>
        <?php if (! $kehadiran): ?><tr><td colspan="6" class="text-center text-muted">Belum ada sesi yang selesai.</td></tr><?php endif; ?>
        <?php foreach ($kehadiran as $k): ?>
            <tr>
                <td><?= esc($k['mk']) ?></td><td><?= (int) $k['hadir'] ?></td><td><?= (int) $k['izin'] ?></td>
                <td><?= (int) $k['alpa'] ?></td><td><?= (int) $k['total'] ?></td>
                <td>
                    <div class="progress" style="height:18px">
                        <div class="progress-bar bg-<?= $k['rendah'] ? 'danger' : 'success' ?>" style="width:<?= (float) $k['persen'] ?>%"><?= esc($k['persen']) ?>%</div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

<?php else: ?>

    <div class="row g-3 mb-4">
        <?php if ($user['role'] === 'admin'): ?>
            <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('master') ?>"><div class="card-body">Master data</div></a></div>
            <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('admin/wajah') ?>"><div class="card-body">Persetujuan wajah</div></a></div>
        <?php elseif ($user['role'] === 'dosen'): ?>
            <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('sesi') ?>"><div class="card-body">Sesi presensi</div></a></div>
            <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('izin') ?>"><div class="card-body">Pengajuan izin / sakit</div></a></div>
        <?php endif; ?>
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('rekap') ?>"><div class="card-body">Rekap kehadiran</div></a></div>
        <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= site_url('laporan') ?>"><div class="card-body">Laporan &amp; ekspor</div></a></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted">Hadir hari ini</div>
                <div class="display-5 fw-bold"><?= (int) $hadirHariIni ?></div>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted mb-1">Sesi sedang berlangsung (<?= count($berlangsung) ?>)</div>
                <?php if (! $berlangsung): ?>
                    <div class="text-muted">Tidak ada sesi yang dibuka.</div>
                <?php endif; ?>
                <?php foreach ($berlangsung as $s): ?>
                    <div>
                        <?php if ($user['role'] === 'dosen'): ?>
                            <a href="<?= site_url('sesi/' . $s['id']) ?>"><?= esc($s['mk']) ?> - <?= esc($s['kelas']) ?>, pertemuan <?= (int) $s['pertemuan_ke'] ?></a>
                        <?php else: ?>
                            <?= esc($s['mk']) ?> - <?= esc($s['kelas']) ?>, pertemuan <?= (int) $s['pertemuan_ke'] ?>
                        <?php endif; ?>
                        <span class="small text-muted">(tutup otomatis <?= esc(substr($s['ditutup'], 11, 5)) ?>)</span>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div>
    </div>

    <div class="card"><div class="card-body">
        <h6>Kehadiran per minggu (8 minggu terakhir)</h6>
        <?php if (! $grafik['label']): ?>
            <p class="text-muted mb-0">Belum ada data presensi untuk ditampilkan.</p>
        <?php else: ?>
            <canvas id="grafik" height="110"></canvas>
        <?php endif; ?>
    </div></div>

    <?php if ($grafik['label']): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.js"></script>
    <script>
    const g = <?= json_encode($grafik, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    new Chart(document.getElementById('grafik'), {
        type: 'bar',
        data: { labels: g.label, datasets: [
            { label: 'Hadir', data: g.hadir, backgroundColor: '#198754' },
            { label: 'Izin/Sakit', data: g.izin, backgroundColor: '#0dcaf0' },
            { label: 'Alpa', data: g.alpa, backgroundColor: '#dc3545' },
        ]},
        options: { responsive: true, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
    });
    </script>
    <?php endif; ?>

<?php endif; ?>
</div>
</body>
</html>

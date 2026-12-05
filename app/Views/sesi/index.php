<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Presensi - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
    <h4 class="mt-2">Sesi presensi</h4>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <h6 class="mt-4">Jadwal mengajar</h6>
    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white align-middle">
        <thead class="table-light">
            <tr><th>Mata kuliah</th><th>Kelas</th><th>Jadwal</th><th>Ruang</th><th>Pertemuan</th><th style="min-width:250px">Aksi</th></tr>
        </thead>
        <tbody>
        <?php if (! $jadwal): ?><tr><td colspan="6" class="text-center text-muted">Belum ada jadwal.</td></tr><?php endif; ?>
        <?php foreach ($jadwal as $j): ?>
            <tr>
                <td><?= esc($j['mk']) ?></td>
                <td><?= esc($j['kelas']) ?></td>
                <td><?= esc($j['hari']) ?> <?= esc(substr($j['jam_mulai'], 0, 5)) ?>-<?= esc(substr($j['jam_selesai'], 0, 5)) ?></td>
                <td><?= esc($j['ruang']) ?></td>
                <td><?= (int) $j['jumlah_sesi'] ?> / 16</td>
                <td>
                <?php if ($j['sesi_terbuka']): ?>
                    <a class="btn btn-sm btn-success" href="<?= site_url('sesi/' . $j['sesi_terbuka']) ?>">Sesi berlangsung: buka layar</a>
                <?php else: ?>
                    <form method="post" action="<?= site_url('sesi/buka') ?>" class="d-flex gap-2 m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="jadwal_id" value="<?= (int) $j['id'] ?>">
                        <input type="number" name="durasi" value="90" min="10" max="240" class="form-control form-control-sm" style="width:80px" title="Durasi (menit)">
                        <button class="btn btn-sm btn-primary text-nowrap">Buka pertemuan <?= (int) $j['jumlah_sesi'] + 1 ?></button>
                    </form>
                <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h6 class="mt-4">Riwayat sesi</h6>
    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white">
        <thead class="table-light"><tr><th>Mata kuliah</th><th>Kelas</th><th>Pertemuan</th><th>Dibuka</th><th>Ditutup</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (! $riwayat): ?><tr><td colspan="7" class="text-center text-muted">Belum ada sesi.</td></tr><?php endif; ?>
        <?php foreach ($riwayat as $r): ?>
            <tr>
                <td><?= esc($r['mk']) ?></td><td><?= esc($r['kelas']) ?></td><td><?= (int) $r['pertemuan_ke'] ?></td>
                <td><?= esc($r['dibuka']) ?></td><td><?= esc($r['ditutup']) ?></td>
                <td><span class="badge text-bg-<?= $r['status'] === 'terbuka' ? 'success' : 'secondary' ?>"><?= esc($r['status']) ?></span></td>
                <td><a href="<?= site_url('sesi/' . $r['id']) ?>">Lihat</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>

<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Laporan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php
$warna = ['Hadir' => 'success', 'Terlambat' => 'warning', 'Izin' => 'info', 'Sakit' => 'info', 'Alpa' => 'danger'];
$huruf = ['Hadir' => 'H', 'Terlambat' => 'T', 'Izin' => 'I', 'Sakit' => 'S', 'Alpa' => 'A'];
$qs = http_build_query(array_filter(['jadwal' => $jadwalId, 'dari' => $dari, 'sampai' => $sampai]));
?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Laporan kehadiran</h4>

<form method="get" action="<?= site_url('laporan') ?>" class="card card-body mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label mb-1" for="jadwal">Kelas dan mata kuliah</label>
            <select class="form-select" id="jadwal" name="jadwal">
                <option value="">- pilih untuk melihat daftar hadir -</option>
                <?php foreach ($daftar as $j): ?>
                    <option value="<?= (int) $j['id'] ?>" <?= $jadwalId === (int) $j['id'] ? 'selected' : '' ?>>
                        <?= esc($j['kelas']) ?> - <?= esc($j['mk']) ?> (<?= esc($j['prodi']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label mb-1" for="dari">Dari tanggal</label>
            <input class="form-control" type="date" id="dari" name="dari" value="<?= esc($dari ?? '') ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label mb-1" for="sampai">Sampai tanggal</label>
            <input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($sampai ?? '') ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-fill">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('laporan') ?>">Reset</a>
        </div>
    </div>
</form>

<h6>Ringkasan per kelas (periode terpilih)</h6>
<div class="table-responsive mb-4">
<table class="table table-sm table-bordered bg-white align-middle">
    <thead class="table-light"><tr><th>Prodi</th><th>Kelas</th><th>Mata kuliah</th><th>Sesi selesai</th><th>Mahasiswa</th><th>Rata-rata hadir</th><th>Di bawah 75%</th><th></th></tr></thead>
    <tbody>
    <?php if (! $ringkasan): ?><tr><td colspan="8" class="text-center text-muted">Belum ada jadwal.</td></tr><?php endif; ?>
    <?php foreach ($ringkasan as $r): ?>
        <tr>
            <td><?= esc($r['prodi']) ?></td><td><?= esc($r['kelas']) ?></td><td><?= esc($r['mk']) ?></td>
            <td><?= (int) $r['sesi'] ?></td><td><?= (int) $r['mhs'] ?></td>
            <td><?= $r['rata'] === null ? '-' : esc($r['rata']) . '%' ?></td>
            <td><?= (int) $r['rendah'] ?></td>
            <td><a href="<?= site_url('laporan?' . http_build_query(array_filter(['jadwal' => $r['id'], 'dari' => $dari, 'sampai' => $sampai]))) ?>">Daftar hadir</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($detail): ?>
    <?php $j = $detail['j']; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h6 class="m-0">Daftar hadir: <?= esc($j['mk']) ?> - <?= esc($j['kelas']) ?> (<?= esc($detail['periode']) ?>)</h6>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-success" href="<?= site_url('laporan/excel?' . $qs) ?>">Unduh Excel (.xlsx)</a>
            <a class="btn btn-sm btn-danger" target="_blank" href="<?= site_url('laporan/pdf?' . $qs) ?>">Buka PDF (siap cetak)</a>
        </div>
    </div>
    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white align-middle text-center">
        <thead class="table-light">
            <tr><th>No</th><th class="text-start">NIM</th><th class="text-start">Nama</th>
                <?php foreach ($detail['sesi'] as $s): ?><th>P<?= (int) $s['pertemuan_ke'] ?></th><?php endforeach; ?>
                <th>Hadir</th><th>%</th></tr>
        </thead>
        <tbody>
        <?php if (! $detail['baris']): ?><tr><td colspan="<?= count($detail['sesi']) + 5 ?>" class="text-muted">Tidak ada mahasiswa.</td></tr><?php endif; ?>
        <?php foreach ($detail['baris'] as $i => $b): ?>
            <tr>
                <td><?= $i + 1 ?></td><td class="text-start"><?= esc($b['nim']) ?></td><td class="text-start"><?= esc($b['nama']) ?></td>
                <?php foreach ($detail['sesi'] as $s): ?>
                    <?php $st = $b['sel'][$s['id']]; ?>
                    <td><?php if ($st): ?><span class="badge text-bg-<?= $warna[$st] ?>"><?= $huruf[$st] ?></span><?php else: ?>-<?php endif; ?></td>
                <?php endforeach; ?>
                <td><?= (int) $b['hadir'] ?>/<?= (int) $detail['total'] ?></td>
                <td class="fw-semibold <?= ($b['persen'] !== null && $b['persen'] < 75) ? 'text-danger' : '' ?>"><?= $b['persen'] === null ? '-' : esc($b['persen']) . '%' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

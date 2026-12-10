<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Rekap <?= esc($j['mk']) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php $warna = ['Hadir' => 'success', 'Terlambat' => 'warning', 'Izin' => 'info', 'Sakit' => 'info', 'Alpa' => 'danger']; ?>
<a href="<?= site_url('rekap') ?>">&larr; Daftar rekap</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-2">
    <h4 class="m-0"><?= esc($j['mk']) ?> - <?= esc($j['kelas']) ?></h4>
    <a class="btn btn-sm btn-outline-success" href="<?= site_url('rekap/' . (int) $j['id'] . '/csv') ?>">Ekspor CSV (Excel)</a>
</div>
<p class="text-muted small">
    Dosen: <?= esc($j['dosen']) ?> &middot; sesi selesai: <?= (int) $total ?> &middot;
    Keterangan: H hadir, T terlambat, I izin, S sakit, A alpa. Persentase = (H+T) dibagi sesi selesai. Merah = di bawah 75%.
</p>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white align-middle text-center">
    <thead class="table-light">
        <tr>
            <th class="text-start">NIM</th><th class="text-start">Nama</th>
            <?php foreach ($sesi as $s): ?><th title="<?= esc($s['status']) ?>">P<?= (int) $s['pertemuan_ke'] ?><?= $s['status'] === 'terbuka' ? '*' : '' ?></th><?php endforeach; ?>
            <th>Hadir</th><th>%</th>
        </tr>
    </thead>
    <tbody>
    <?php if (! $baris): ?><tr><td colspan="<?= count($sesi) + 4 ?>" class="text-muted">Belum ada mahasiswa di kelas ini.</td></tr><?php endif; ?>
    <?php foreach ($baris as $b): ?>
        <tr>
            <td class="text-start"><?= esc($b['nim']) ?></td><td class="text-start"><?= esc($b['nama']) ?></td>
            <?php foreach ($sesi as $s): ?>
                <?php $st = $b['sel'][$s['id']]; ?>
                <td><?php if ($st): ?><span class="badge text-bg-<?= $warna[$st] ?>"><?= $huruf[$st] ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
            <?php endforeach; ?>
            <td><?= (int) $b['hadir'] ?>/<?= (int) $total ?></td>
            <td class="fw-semibold <?= ($b['persen'] !== null && $b['persen'] < 75) ? 'text-danger' : '' ?>"><?= $b['persen'] === null ? '-' : esc($b['persen']) . '%' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($baris && $sesi): ?>
    <tfoot class="table-light">
        <tr>
            <th class="text-start" colspan="2">Hadir (H+T) per pertemuan</th>
            <?php foreach ($sesi as $s): ?><th><?= (int) ($ringkas[$s['id']]['Hadir'] + $ringkas[$s['id']]['Terlambat']) ?></th><?php endforeach; ?>
            <th colspan="2"></th>
        </tr>
    </tfoot>
    <?php endif; ?>
</table>
</div>
<p class="small text-muted">* sesi masih terbuka, belum dihitung dalam persentase.</p>
<?= $this->endSection() ?>

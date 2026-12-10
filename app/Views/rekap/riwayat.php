<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Riwayat presensi<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php $warna = ['Hadir' => 'success', 'Terlambat' => 'warning', 'Izin' => 'info', 'Sakit' => 'info', 'Alpa' => 'danger', 'Belum' => 'secondary']; ?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Riwayat presensi</h4>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white">
    <thead class="table-light"><tr><th>Mata kuliah</th><th>Pertemuan</th><th>Tanggal</th><th>Status</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php if (! $rows): ?><tr><td colspan="5" class="text-center text-muted">Belum ada sesi.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <?php $st = $r['status'] ?? ($r['status_sesi'] === 'terbuka' ? 'Belum' : 'Alpa'); ?>
        <tr>
            <td><?= esc($r['mk']) ?></td><td><?= (int) $r['pertemuan_ke'] ?></td><td><?= esc(substr($r['dibuka'], 0, 10)) ?></td>
            <td><span class="badge text-bg-<?= $warna[$st] ?>"><?= esc($st) ?></span></td>
            <td class="small text-muted"><?= esc($r['alasan_koreksi'] ?? '') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>

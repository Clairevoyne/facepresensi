<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Rekap kehadiran<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Rekap kehadiran per mata kuliah</h4>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white align-middle">
    <thead class="table-light"><tr><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Jadwal</th><th>Sesi</th><th></th></tr></thead>
    <tbody>
    <?php if (! $rows): ?><tr><td colspan="6" class="text-center text-muted">Belum ada jadwal.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= esc($r['mk']) ?></td><td><?= esc($r['kelas']) ?></td><td><?= esc($r['dosen']) ?></td>
            <td><?= esc($r['hari']) ?> <?= esc(substr($r['jam_mulai'], 0, 5)) ?>-<?= esc(substr($r['jam_selesai'], 0, 5)) ?></td>
            <td><?= (int) $r['sesi'] ?></td>
            <td><a class="btn btn-sm btn-primary" href="<?= site_url('rekap/' . $r['id']) ?>">Lihat rekap</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Pengajuan izin<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Pengajuan izin / sakit mahasiswa</h4>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white align-middle">
    <thead class="table-light">
        <tr><th>NIM</th><th>Nama</th><th>Mata kuliah</th><th>Pert.</th><th>Jenis</th><th>Diajukan</th><th>Bukti</th><th>Status</th><th style="width:170px">Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (! $rows): ?><tr><td colspan="9" class="text-center text-muted">Belum ada pengajuan.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <?php $w = ['menunggu' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger'][$r['status']]; ?>
        <tr>
            <td><?= esc($r['nim']) ?></td><td><?= esc($r['nama']) ?></td><td><?= esc($r['mk']) ?></td>
            <td><?= (int) $r['pertemuan_ke'] ?></td><td><?= esc($r['jenis']) ?></td><td><?= esc($r['created_at']) ?></td>
            <td><a href="<?= site_url('izin/bukti/' . $r['id']) ?>" target="_blank">Lihat</a></td>
            <td><span class="badge text-bg-<?= $w ?>"><?= esc($r['status']) ?></span></td>
            <td>
            <?php if ($r['status'] === 'menunggu'): ?>
                <form method="post" action="<?= site_url('izin/' . $r['id'] . '/setujui') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-success">Setujui</button></form>
                <form method="post" action="<?= site_url('izin/' . $r['id'] . '/tolak') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Tolak</button></form>
            <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>

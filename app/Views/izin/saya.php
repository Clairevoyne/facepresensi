<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Izin / Sakit<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Pengajuan izin / sakit</h4>

<div class="card mb-4"><div class="card-body">
    <?php if (! $sesi): ?>
        <p class="mb-0 text-muted">Tidak ada sesi yang bisa diajukan (sesi 30 hari terakhir yang belum Anda hadiri dan belum diajukan).</p>
    <?php else: ?>
    <form method="post" action="<?= site_url('izin/ajukan') ?>" enctype="multipart/form-data" style="max-width:520px">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="sesi_id">Pertemuan</label>
            <select class="form-select" id="sesi_id" name="sesi_id" required>
                <?php foreach ($sesi as $s): ?>
                    <option value="<?= (int) $s['id'] ?>"><?= esc($s['mk']) ?> - pertemuan <?= (int) $s['pertemuan_ke'] ?> (<?= esc(substr($s['dibuka'], 0, 10)) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="jenis">Jenis</label>
            <select class="form-select" id="jenis" name="jenis" required>
                <option value="Izin">Izin</option>
                <option value="Sakit">Sakit</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="bukti">Bukti (PDF atau JPG, maksimal 2 MB)</label>
            <input class="form-control" type="file" id="bukti" name="bukti" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg" required>
        </div>
        <button class="btn btn-primary">Kirim pengajuan</button>
    </form>
    <?php endif; ?>
</div></div>

<h6>Riwayat pengajuan</h6>
<div class="table-responsive">
<table class="table table-sm table-bordered bg-white">
    <thead class="table-light"><tr><th>Mata kuliah</th><th>Pertemuan</th><th>Jenis</th><th>Diajukan</th><th>Status</th><th>Bukti</th></tr></thead>
    <tbody>
    <?php if (! $riwayat): ?><tr><td colspan="6" class="text-center text-muted">Belum ada pengajuan.</td></tr><?php endif; ?>
    <?php foreach ($riwayat as $r): ?>
        <?php $w = ['menunggu' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger'][$r['status']]; ?>
        <tr>
            <td><?= esc($r['mk']) ?></td><td><?= (int) $r['pertemuan_ke'] ?></td><td><?= esc($r['jenis']) ?></td>
            <td><?= esc($r['created_at']) ?></td>
            <td><span class="badge text-bg-<?= $w ?>"><?= esc($r['status']) ?></span></td>
            <td><a href="<?= site_url('izin/bukti/' . $r['id']) ?>" target="_blank">Lihat</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?><?= esc($c['judul']) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('master') ?>">&larr; Master data</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-3">
    <h4 class="m-0"><?= esc($c['judul']) ?> <span class="badge text-bg-secondary"><?= count($rows) ?></span></h4>
    <div class="d-flex gap-2">
        <input id="cari" class="form-control form-control-sm" placeholder="Cari..." style="width:180px">
        <?php if (! empty($c['impor'])): ?>
            <a class="btn btn-sm btn-outline-primary text-nowrap" href="<?= site_url('master/' . $e . '/impor') ?>">Impor CSV</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-primary text-nowrap" href="<?= site_url('master/' . $e . '/baru') ?>">+ Tambah</a>
    </div>
</div>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white align-middle" id="tabel">
    <thead class="table-light">
        <tr>
            <?php foreach ($c['kolom'] as $label): ?><th><?= esc($label) ?></th><?php endforeach; ?>
            <th style="width:140px">Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php if (! $rows): ?>
        <tr><td colspan="<?= count($c['kolom']) + 1 ?>" class="text-center text-muted">Belum ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
            <?php foreach (array_keys($c['kolom']) as $k): ?><td><?= esc($r[$k] ?? '') ?></td><?php endforeach; ?>
            <td class="text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('master/' . $e . '/' . $r['id'] . '/ubah') ?>">Ubah</a>
                <form method="post" action="<?= site_url('master/' . $e . '/' . $r['id'] . '/hapus') ?>" class="d-inline"
                      onsubmit="return confirm('Hapus data ini? Data terkait (misalnya presensi) ikut terhapus.');">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<script>
document.getElementById('cari').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tabel tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
<?= $this->endSection() ?>

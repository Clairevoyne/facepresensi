<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Impor mahasiswa<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('master/mahasiswa') ?>">&larr; Mahasiswa</a>
<h4 class="mt-2 mb-3">Impor mahasiswa dari CSV</h4>

<div class="card mb-3"><div class="card-body">
    <p class="mb-2">Format file <strong>.csv</strong> dengan baris pertama sebagai header:</p>
    <pre class="bg-light p-2 border rounded mb-2">nim,nama,kelas,password</pre>
    <ul class="small mb-2">
        <li><code>kelas</code> harus sama dengan nama kelas di master Kelas (misalnya TK-3A).</li>
        <li><code>password</code> boleh kosong; password awal otomatis sama dengan NIM.</li>
        <li>Dari Excel: <em>Save As</em> &rarr; CSV. Pemisah koma atau titik koma sama-sama diterima.</li>
    </ul>
    <a href="<?= site_url('master/mahasiswa/contoh') ?>">Unduh contoh CSV</a>
</div></div>

<form method="post" action="<?= site_url('master/mahasiswa/impor') ?>" enctype="multipart/form-data" class="mb-4" style="max-width:480px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <input class="form-control" type="file" name="berkas" accept=".csv" required>
    </div>
    <button class="btn btn-primary">Impor</button>
</form>

<?php if ($hasil): ?>
    <?php if (isset($hasil['fatal'])): ?>
        <div class="alert alert-danger"><?= esc($hasil['fatal']) ?></div>
    <?php else: ?>
        <div class="alert alert-<?= $hasil['gagal'] ? 'warning' : 'success' ?>">
            Berhasil: <strong><?= (int) $hasil['sukses'] ?></strong> &middot; Gagal: <strong><?= count($hasil['gagal']) ?></strong>
        </div>
        <?php if ($hasil['gagal']): ?>
            <ul class="small">
                <?php foreach (array_slice($hasil['gagal'], 0, 50) as $g): ?><li><?= esc($g) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>

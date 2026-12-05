<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?>Master data<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
<h4 class="mt-2 mb-3">Master data</h4>

<div class="row g-3">
    <?php foreach ($semua as $kode => $c): ?>
        <div class="col-6 col-md-4">
            <a class="card text-decoration-none h-100" href="<?= site_url('master/' . $kode) ?>">
                <div class="card-body"><?= esc($c['judul']) ?></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<p class="text-muted small mt-3">Urutan pengisian yang disarankan: Program Studi, Kelas, Mata Kuliah, Dosen, Mahasiswa, lalu Jadwal.</p>
<?= $this->endSection() ?>

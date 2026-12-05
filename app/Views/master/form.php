<?= $this->extend('layout/admin') ?>

<?= $this->section('judul') ?><?= $row ? 'Ubah' : 'Tambah' ?> <?= esc($c['judul']) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<a href="<?= site_url('master/' . $e) ?>">&larr; <?= esc($c['judul']) ?></a>
<h4 class="mt-2 mb-3"><?= $row ? 'Ubah' : 'Tambah' ?> <?= esc($c['judul']) ?></h4>

<form method="post" action="<?= site_url('master/' . $e . '/simpan') ?>" style="max-width:560px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $row ? (int) $row['id'] : 0 ?>">

    <?php foreach ($c['fields'] as $f): ?>
        <?php $nilai = old($f['n'], $row[$f['n']] ?? ''); ?>
        <div class="mb-3">
            <label class="form-label" for="f_<?= esc($f['n']) ?>"><?= esc($f['l']) ?></label>

            <?php if ($f['t'] === 'select'): ?>
                <select class="form-select" id="f_<?= esc($f['n']) ?>" name="<?= esc($f['n']) ?>" <?= empty($f['opsional']) ? 'required' : '' ?>>
                    <option value="">- pilih -</option>
                    <?php foreach ($opsi[$f['n']] as $o): ?>
                        <option value="<?= (int) $o['v'] ?>" <?= (string) $nilai === (string) $o['v'] ? 'selected' : '' ?>><?= esc($o['t']) ?></option>
                    <?php endforeach; ?>
                </select>

            <?php elseif ($f['t'] === 'enum'): ?>
                <select class="form-select" id="f_<?= esc($f['n']) ?>" name="<?= esc($f['n']) ?>" required>
                    <?php foreach ($f['opsi'] as $o): ?>
                        <option value="<?= esc($o) ?>" <?= $nilai === $o ? 'selected' : '' ?>><?= esc($o) ?></option>
                    <?php endforeach; ?>
                </select>

            <?php elseif ($f['t'] === 'time'): ?>
                <input class="form-control" type="time" id="f_<?= esc($f['n']) ?>" name="<?= esc($f['n']) ?>"
                       value="<?= esc(substr((string) $nilai, 0, 5)) ?>" required>

            <?php elseif ($f['t'] === 'number'): ?>
                <input class="form-control" type="number" id="f_<?= esc($f['n']) ?>" name="<?= esc($f['n']) ?>"
                       min="<?= (int) ($f['min'] ?? 0) ?>" max="<?= (int) ($f['mx'] ?? 1000000) ?>" value="<?= esc($nilai) ?>" required>

            <?php else: ?>
                <input class="form-control" type="text" id="f_<?= esc($f['n']) ?>" name="<?= esc($f['n']) ?>"
                       maxlength="<?= (int) ($f['max'] ?? 100) ?>" value="<?= esc($nilai) ?>" required>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if (isset($c['user'])): ?>
        <div class="mb-3">
            <label class="form-label" for="f_password"><?= $row ? 'Password baru (kosongkan jika tidak diubah)' : 'Password awal (kosongkan = sama dengan ' . esc($c['user']['identitas']) . ')' ?></label>
            <input class="form-control" type="text" id="f_password" name="password" minlength="6" autocomplete="new-password">
        </div>
    <?php endif; ?>

    <button class="btn btn-primary">Simpan</button>
    <a class="btn btn-outline-secondary" href="<?= site_url('master/' . $e) ?>">Batal</a>
</form>
<?= $this->endSection() ?>

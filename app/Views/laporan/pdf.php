<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
        h2 { text-align: center; margin: 0 0 2px 0; font-size: 14px; }
        .sub { text-align: center; margin-bottom: 10px; font-size: 10px; }
        table.info td { padding: 1px 6px 1px 0; font-size: 10px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #000; padding: 3px 4px; text-align: center; }
        table.data th { background: #e9ecef; }
        table.data td.kiri { text-align: left; }
        .rendah { color: #b00020; font-weight: bold; }
        .ttd { margin-top: 24px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 10px; }
    </style>
</head>
<body>
    <h2>DAFTAR HADIR MAHASISWA</h2>
    <div class="sub">POLITEKNIK NUSANTARA &middot; <?= esc($j['prodi']) ?></div>

    <table class="info">
        <tr><td>Mata kuliah</td><td>: <?= esc($j['mk']) ?></td><td>Kelas</td><td>: <?= esc($j['kelas']) ?></td></tr>
        <tr><td>Dosen pengampu</td><td>: <?= esc($j['dosen']) ?></td><td>Periode</td><td>: <?= esc($periode) ?></td></tr>
        <tr><td>Jadwal</td><td>: <?= esc($j['hari']) ?>, <?= esc(substr($j['jam_mulai'], 0, 5)) ?>-<?= esc(substr($j['jam_selesai'], 0, 5)) ?> (<?= esc($j['ruang']) ?>)</td><td>Sesi selesai</td><td>: <?= (int) $total ?></td></tr>
    </table>

    <table class="data">
        <thead>
            <tr><th>No</th><th>NIM</th><th>Nama</th>
                <?php foreach ($sesi as $s): ?><th>P<?= (int) $s['pertemuan_ke'] ?></th><?php endforeach; ?>
                <th>Hadir</th><th>%</th></tr>
        </thead>
        <tbody>
        <?php foreach ($baris as $i => $b): ?>
            <tr>
                <td><?= $i + 1 ?></td><td class="kiri"><?= esc($b['nim']) ?></td><td class="kiri"><?= esc($b['nama']) ?></td>
                <?php foreach ($sesi as $s): ?>
                    <?php $st = $b['sel'][$s['id']]; ?>
                    <td><?= $st ? $huruf[$st] : '-' ?></td>
                <?php endforeach; ?>
                <td><?= (int) $b['hadir'] ?>/<?= (int) $total ?></td>
                <td class="<?= ($b['persen'] !== null && $b['persen'] < 75) ? 'rendah' : '' ?>"><?= $b['persen'] === null ? '-' : esc($b['persen']) . '%' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top:6px">Keterangan: H hadir, T terlambat, I izin, S sakit, A alpa. Persentase = (H + T) dibagi jumlah sesi selesai. Merah = di bawah 75%.</p>

    <table class="ttd">
        <tr>
            <td></td>
            <td>Dicetak: <?= esc($tanggal) ?><br>Dosen pengampu,<br><br><br><br><u><?= esc($j['dosen']) ?></u></td>
        </tr>
    </table>
</body>
</html>

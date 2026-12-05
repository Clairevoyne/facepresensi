<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Sesi - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #kode { font-size: clamp(3rem, 12vw, 7rem); letter-spacing: .15em; font-weight: 700; font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <a href="<?= site_url('sesi') ?>">&larr; Daftar sesi</a>
    <h4 class="mt-2"><?= esc($sesi['mk']) ?> - <?= esc($sesi['kelas']) ?>, pertemuan <?= (int) $sesi['pertemuan_ke'] ?></h4>
    <p class="text-muted mb-3">
        Dibuka <?= esc($sesi['dibuka']) ?> &middot; batas otomatis <?= esc($sesi['ditutup']) ?>
        &middot; status: <span id="statusSesi" class="fw-semibold"><?= esc($sesi['status']) ?></span>
    </p>

    <div id="panelKode" class="card text-center mb-3 <?= $sesi['status'] === 'terbuka' ? '' : 'd-none' ?>">
        <div class="card-body">
            <div class="text-muted">Kode sesi (berganti tiap 60 detik)</div>
            <div id="kode">--- ---</div>
            <div class="progress mx-auto" style="height:8px; max-width:420px"><div id="bar" class="progress-bar" style="width:100%"></div></div>
            <div class="small text-muted mt-1">Berganti dalam <span id="sisa">-</span> detik</div>
            <form method="post" action="<?= site_url('sesi/' . (int) $sesi['id'] . '/tutup') ?>" class="mt-3"
                  onsubmit="return confirm('Tutup sesi? Mahasiswa yang belum presensi otomatis tercatat Alpa.');">
                <?= csrf_field() ?>
                <button class="btn btn-danger">Tutup sesi</button>
            </form>
        </div>
    </div>

    <?php if ($sesi['status'] !== 'terbuka'): ?>
        <div class="alert alert-secondary">Sesi sudah ditutup. Mahasiswa yang belum presensi tercatat Alpa.</div>
    <?php endif; ?>

    <div class="d-flex gap-2 flex-wrap mb-2" id="ringkasan"></div>

    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white">
        <thead class="table-light"><tr><th>NIM</th><th>Nama</th><th>Status</th><th>Waktu</th><th>Metode</th></tr></thead>
        <tbody id="daftar"><tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<script>
const ID = <?= (int) $sesi['id'] ?>;
let terbuka = <?= $sesi['status'] === 'terbuka' ? 'true' : 'false' ?>;
let sisa = 0;
const warna = { Hadir: 'success', Terlambat: 'warning', Izin: 'info', Sakit: 'info', Alpa: 'danger', Belum: 'secondary' };

function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

async function ambilKode() {
    if (!terbuka) return;
    const r = await fetch('<?= site_url('api/sesi') ?>/' + ID + '/kode');
    const d = await r.json();
    if (!d.ok) { location.reload(); return; }
    document.getElementById('kode').textContent = d.kode.slice(0, 3) + ' ' + d.kode.slice(3);
    sisa = d.sisa;
}

function detik() {
    if (!terbuka) return;
    sisa--;
    document.getElementById('sisa').textContent = Math.max(sisa, 0);
    document.getElementById('bar').style.width = (Math.max(sisa, 0) / 60 * 100) + '%';
    if (sisa <= 0) ambilKode();
}

async function ambilRekap() {
    const r = await fetch('<?= site_url('api/sesi') ?>/' + ID + '/rekap');
    const d = await r.json();
    if (!d.ok) return;
    if (terbuka && d.status_sesi !== 'terbuka') { location.reload(); return; }
    document.getElementById('ringkasan').innerHTML = Object.entries(d.hitung)
        .map(([k, v]) => `<span class="badge text-bg-${warna[k]} fs-6">${k}: ${v}</span>`).join('');
    document.getElementById('daftar').innerHTML = d.daftar.map(x => {
        const st = x.status ?? 'Belum';
        return `<tr><td>${esc(x.nim)}</td><td>${esc(x.nama)}</td>
            <td><span class="badge text-bg-${warna[st]}">${st}</span></td>
            <td>${esc(x.waktu ?? '-')}</td><td>${esc(x.metode ?? '-')}</td></tr>`;
    }).join('');
}

ambilKode();
ambilRekap();
setInterval(detik, 1000);
setInterval(ambilRekap, 4000);
</script>
</body>
</html>

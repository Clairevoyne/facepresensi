<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Akurasi Wajah - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #wrap { position: relative; display: inline-block; max-width: 100%; }
        video { max-width: 100%; border-radius: 8px; background: #000; transform: scaleX(-1); }
        canvas.ov { position: absolute; left: 0; top: 0; transform: scaleX(-1); }
    </style>
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 960px;">
    <a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
    <h4 class="mt-2">Uji akurasi pengenalan wajah</h4>
    <p class="text-muted">
        Akun: <?= esc($mhs['nama'] ?? '-') ?>. Wajah terdaftar milik akun ini dibandingkan dengan setiap percobaan.
        Ambil sekitar 20 percobaan <strong>sah</strong> (Anda sendiri, variasi cahaya/posisi) dan 20 percobaan <strong>palsu</strong>
        (orang lain duduk di depan kamera memakai akun ini). Hasil disimpan di browser ini.
    </p>

    <?php if (! $punyaWajah): ?>
        <div class="alert alert-warning">Wajah akun ini belum terdaftar atau belum disetujui admin. Daftarkan dan setujui dulu.</div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div id="status" class="alert alert-secondary py-2">Memuat model...</div>
            <div id="wrap">
                <video id="video" autoplay muted playsinline width="400" height="300"></video>
                <canvas class="ov" id="overlay" width="400" height="300"></canvas>
            </div>

            <div class="mt-3">
                <label class="form-label mb-1" for="kondisi">Kondisi saat percobaan (untuk analisis di laporan)</label>
                <select id="kondisi" class="form-select">
                    <option>Normal</option><option>Cahaya redup</option><option>Cahaya terang/silau</option>
                    <option>Pakai kacamata</option><option>Pakai masker</option><option>Wajah miring</option>
                    <option>Jarak jauh</option><option>Foto/layar ponsel</option>
                </select>
            </div>
            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button id="btnSah" class="btn btn-success" disabled>Ambil percobaan SAH</button>
                <button id="btnPalsu" class="btn btn-danger" disabled>Ambil percobaan PALSU</button>
            </div>
            <div class="small text-muted mt-2">Sah: <span id="nSah">0</span> &middot; Palsu: <span id="nPalsu">0</span></div>
        </div>

        <div class="col-lg-6">
            <div class="card"><div class="card-body">
                <label class="form-label" for="ambang">Ambang jarak (cocok bila jarak &lt; ambang): <strong id="ambangTeks">0.50</strong></label>
                <input type="range" class="form-range" id="ambang" min="0.30" max="0.70" step="0.01" value="0.50">
                <div class="row text-center g-2 mt-1">
                    <div class="col-4"><div class="fs-4 fw-bold" id="mAkurasi">-</div><div class="small text-muted">Akurasi</div></div>
                    <div class="col-4"><div class="fs-4 fw-bold" id="mFar">-</div><div class="small text-muted">FAR (palsu diterima)</div></div>
                    <div class="col-4"><div class="fs-4 fw-bold" id="mFrr">-</div><div class="small text-muted">FRR (sah ditolak)</div></div>
                </div>
            </div></div>
            <canvas id="grafik" height="200" class="mt-3"></canvas>
        </div>
    </div>

    <h6 class="mt-4">Hasil per ambang</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered bg-white text-center align-middle">
            <thead class="table-light"><tr><th>Ambang</th><th>Sah diterima</th><th>Sah ditolak</th><th>Palsu diterima</th><th>Palsu ditolak</th><th>FAR</th><th>FRR</th><th>Akurasi</th></tr></thead>
            <tbody id="tabelAmbang"></tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
        <h6 class="m-0">Daftar percobaan</h6>
        <div class="d-flex gap-2">
            <button id="btnCsv" class="btn btn-sm btn-outline-primary">Unduh CSV</button>
            <button id="btnReset" class="btn btn-sm btn-outline-danger">Hapus semua</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered bg-white">
            <thead class="table-light"><tr><th>#</th><th>Jenis</th><th>Kondisi</th><th>Jarak</th><th>Waktu</th></tr></thead>
            <tbody id="tabelPercobaan"><tr><td colspan="5" class="text-center text-muted">Belum ada percobaan.</td></tr></tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.js"></script>
<script>
const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
const KUNCI = 'uji_akurasi_<?= (int) ($mhs['id'] ?? 0) ?>';
const PUNYA_WAJAH = <?= $punyaWajah ? 'true' : 'false' ?>;
let csrf = '<?= csrf_hash() ?>';
let data = [];           // [{jenis, kondisi, jarak, waktu}]
let grafik = null, modelSiap = false, kameraSiap = false, sibuk = false;

const $ = id => document.getElementById(id);
const video = $('video'), overlay = $('overlay');
const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

// ---- Perhitungan metrik (jarak < ambang = diterima) ----
function hitung(daftar, T) {
    const sah = daftar.filter(d => d.jenis === 'sah'), palsu = daftar.filter(d => d.jenis === 'palsu');
    const sahDiterima = sah.filter(d => d.jarak < T).length;
    const palsuDiterima = palsu.filter(d => d.jarak < T).length;
    const total = sah.length + palsu.length;
    return {
        sahDiterima, sahDitolak: sah.length - sahDiterima,
        palsuDiterima, palsuDitolak: palsu.length - palsuDiterima,
        far: palsu.length ? palsuDiterima / palsu.length : null,
        frr: sah.length ? (sah.length - sahDiterima) / sah.length : null,
        akurasi: total ? (sahDiterima + (palsu.length - palsuDiterima)) / total : null,
    };
}
const persen = v => v === null ? '-' : (v * 100).toFixed(1) + '%';

function simpan() { try { localStorage.setItem(KUNCI, JSON.stringify(data)); } catch (e) {} }
function muat() { try { data = JSON.parse(localStorage.getItem(KUNCI) || '[]'); } catch (e) { data = []; } }

function render() {
    $('nSah').textContent = data.filter(d => d.jenis === 'sah').length;
    $('nPalsu').textContent = data.filter(d => d.jenis === 'palsu').length;

    const T = parseFloat($('ambang').value);
    $('ambangTeks').textContent = T.toFixed(2);
    const m = hitung(data, T);
    $('mAkurasi').textContent = persen(m.akurasi);
    $('mFar').textContent = persen(m.far);
    $('mFrr').textContent = persen(m.frr);

    const ambangList = [];
    for (let t = 30; t <= 70; t += 5) ambangList.push(t / 100);
    $('tabelAmbang').innerHTML = ambangList.map(t => {
        const r = hitung(data, t);
        return `<tr class="${Math.abs(t - T) < 0.001 ? 'table-primary' : ''}"><td>${t.toFixed(2)}</td><td>${r.sahDiterima}</td><td>${r.sahDitolak}</td>
                <td>${r.palsuDiterima}</td><td>${r.palsuDitolak}</td><td>${persen(r.far)}</td><td>${persen(r.frr)}</td><td>${persen(r.akurasi)}</td></tr>`;
    }).join('');

    $('tabelPercobaan').innerHTML = data.length ? data.map((d, i) =>
        `<tr><td>${i + 1}</td><td><span class="badge text-bg-${d.jenis === 'sah' ? 'success' : 'danger'}">${d.jenis}</span></td>
         <td>${d.kondisi}</td><td>${d.jarak.toFixed(4)}</td><td>${d.waktu}</td></tr>`).join('')
        : '<tr><td colspan="5" class="text-center text-muted">Belum ada percobaan.</td></tr>';

    const label = ambangList.map(t => t.toFixed(2));
    const far = ambangList.map(t => { const v = hitung(data, t).far; return v === null ? null : v * 100; });
    const frr = ambangList.map(t => { const v = hitung(data, t).frr; return v === null ? null : v * 100; });
    if (!grafik) {
        grafik = new Chart($('grafik'), { type: 'line',
            data: { labels: label, datasets: [
                { label: 'FAR (%)', data: far, borderColor: '#dc3545', backgroundColor: '#dc3545', tension: .2 },
                { label: 'FRR (%)', data: frr, borderColor: '#0d6efd', backgroundColor: '#0d6efd', tension: .2 } ] },
            options: { scales: { y: { min: 0, max: 100, title: { display: true, text: '%' } }, x: { title: { display: true, text: 'Ambang jarak' } } } } });
    } else { grafik.data.datasets[0].data = far; grafik.data.datasets[1].data = frr; grafik.update(); }
}

function setStatus(t, j) { $('status').className = 'alert py-2 alert-' + j; $('status').textContent = t; }
function aktifkanTombol() { const ok = modelSiap && kameraSiap && PUNYA_WAJAH && !sibuk; $('btnSah').disabled = $('btnPalsu').disabled = !ok; }

async function mulai() {
    try {
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
        modelSiap = true;
    } catch (e) { setStatus('Gagal memuat model: ' + e.message, 'danger'); return; }
    try {
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 400, height: 300, facingMode: 'user' } });
    } catch (e) { setStatus('Kamera tidak bisa dibuka: ' + e.name, 'danger'); return; }
    video.addEventListener('play', () => { kameraSiap = true; setStatus('Siap. Pilih kondisi, lalu ambil percobaan.', 'success'); aktifkanTombol(); kotak(); });
}

async function kotak() {
    if (!sibuk) {
        const ctx = overlay.getContext('2d');
        const semua = await faceapi.detectAllFaces(video, opsi);
        ctx.clearRect(0, 0, overlay.width, overlay.height);
        ctx.lineWidth = 3; ctx.strokeStyle = semua.length === 1 ? '#198754' : '#dc3545';
        semua.forEach(d => ctx.strokeRect(d.box.x, d.box.y, d.box.width, d.box.height));
    }
    requestAnimationFrame(kotak);
}

async function ambil(jenis) {
    sibuk = true; aktifkanTombol();
    try {
        const hasil = await faceapi.detectAllFaces(video, opsi).withFaceLandmarks().withFaceDescriptors();
        if (hasil.length !== 1) { setStatus(hasil.length === 0 ? 'Wajah tidak terdeteksi.' : 'Terdeteksi ' + hasil.length + ' wajah; harus satu.', 'warning'); return; }

        const res = await fetch('<?= site_url('api/uji/bandingkan') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ descriptor: Array.from(hasil[0].descriptor) }),
        });
        const d = await res.json();
        if (d.csrf) csrf = d.csrf;
        if (!d.ok) { setStatus(d.msg || 'Gagal.', 'danger'); return; }

        data.push({ jenis, kondisi: $('kondisi').value, jarak: d.jarak, waktu: new Date().toLocaleTimeString('id-ID') });
        simpan(); render();
        setStatus('Tercatat: ' + jenis + ', jarak ' + d.jarak.toFixed(4), jenis === 'sah' ? 'success' : 'info');
    } catch (e) { setStatus('Gagal: ' + e.message, 'danger'); }
    finally { sibuk = false; aktifkanTombol(); }
}

$('btnSah').addEventListener('click', () => ambil('sah'));
$('btnPalsu').addEventListener('click', () => ambil('palsu'));
$('ambang').addEventListener('input', render);
$('btnReset').addEventListener('click', () => { if (confirm('Hapus semua percobaan?')) { data = []; simpan(); render(); } });
$('btnCsv').addEventListener('click', () => {
    const baris = ['no;jenis;kondisi;jarak;waktu'].concat(data.map((d, i) => [i + 1, d.jenis, d.kondisi, String(d.jarak).replace('.', ','), d.waktu].join(';')));
    const url = URL.createObjectURL(new Blob(['﻿' + baris.join('\r\n')], { type: 'text/csv;charset=utf-8' }));
    const a = Object.assign(document.createElement('a'), { href: url, download: 'uji_akurasi_wajah.csv' });
    a.click(); URL.revokeObjectURL(url);
});

muat(); render(); mulai();
</script>
</body>
</html>

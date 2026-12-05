<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Presensi - FacePresensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #wrap { position: relative; display: inline-block; max-width: 100%; }
        video { max-width: 100%; border-radius: 8px; background: #000; transform: scaleX(-1); }
        canvas { position: absolute; left: 0; top: 0; transform: scaleX(-1); }
    </style>
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 720px;">
    <a href="<?= site_url('dashboard') ?>">&larr; Dashboard</a>
    <h4 class="mt-2">Presensi</h4>

    <div id="info" class="alert alert-secondary py-2">Mencari sesi yang sedang dibuka...</div>

    <div id="form" class="d-none">
        <div class="mb-3">
            <label class="form-label" for="kode">Kode sesi (6 digit, lihat layar dosen)</label>
            <input id="kode" class="form-control form-control-lg text-center" inputmode="numeric" maxlength="7" autocomplete="off" placeholder="000 000">
        </div>

        <div id="status" class="alert alert-secondary py-2">Memuat model... (butuh internet, 10-30 detik)</div>

        <div id="wrap">
            <video id="video" autoplay muted playsinline width="480" height="360"></video>
            <canvas id="overlay" width="480" height="360"></canvas>
        </div>
        <p class="small text-muted mt-2">Hadap lurus ke kamera, pastikan cahaya cukup dan hanya ada satu wajah. Kotak hijau = siap.</p>

        <button id="btnKirim" class="btn btn-primary btn-lg w-100" disabled>Presensi sekarang</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
<script>
const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
let csrf = '<?= csrf_hash() ?>';
let sesiId = null, modelSiap = false, kameraSiap = false, selesai = false;

const info = document.getElementById('info');
const form = document.getElementById('form');
const video = document.getElementById('video');
const overlay = document.getElementById('overlay');
const statusEl = document.getElementById('status');
const kodeEl = document.getElementById('kode');
const btn = document.getElementById('btnKirim');
const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

function setStatus(t, j) { statusEl.className = 'alert py-2 alert-' + j; statusEl.textContent = t; }
function perbarui() { btn.disabled = !(modelSiap && kameraSiap && sesiId && !selesai); }

async function cariSesi() {
    const r = await fetch('<?= site_url('api/sesi/aktif') ?>');
    const d = await r.json();
    if (!d.sesi.length) {
        info.className = 'alert alert-warning py-2';
        info.textContent = 'Belum ada sesi presensi yang dibuka dosen untuk kelas Anda.';
        setTimeout(cariSesi, 5000);
        return;
    }
    const s = d.sesi[0];
    sesiId = s.id;
    if (s.status_presensi) {
        info.className = 'alert alert-success py-2';
        info.textContent = s.mata_kuliah + ' pertemuan ' + s.pertemuan_ke + ': Anda sudah tercatat ' + s.status_presensi + '.';
        selesai = true;
        return;
    }
    info.className = 'alert alert-primary py-2';
    info.textContent = 'Sesi terbuka: ' + s.mata_kuliah + ', pertemuan ' + s.pertemuan_ke + '.';
    form.classList.remove('d-none');
    mulaiKamera();
}

async function mulaiKamera() {
    if (modelSiap) return;
    try {
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
        modelSiap = true;
    } catch (e) { setStatus('Gagal memuat model: ' + e.message, 'danger'); return; }
    try {
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 480, height: 360, facingMode: 'user' } });
    } catch (e) { setStatus('Kamera tidak bisa dibuka: ' + e.name + ' (butuh HTTPS atau localhost)', 'danger'); return; }
    video.addEventListener('play', () => { kameraSiap = true; setStatus('Siap. Masukkan kode lalu tekan Presensi.', 'success'); perbarui(); kotak(); });
}

async function kotak() {
    const ctx = overlay.getContext('2d');
    const semua = await faceapi.detectAllFaces(video, opsi);
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    ctx.lineWidth = 3;
    ctx.strokeStyle = semua.length === 1 ? '#198754' : '#dc3545';
    semua.forEach(d => ctx.strokeRect(d.box.x, d.box.y, d.box.width, d.box.height));
    requestAnimationFrame(kotak);
}

btn.addEventListener('click', async () => {
    const kode = kodeEl.value.replace(/\D/g, '');
    if (kode.length !== 6) { setStatus('Kode sesi harus 6 digit.', 'warning'); return; }

    btn.disabled = true;
    setStatus('Memproses wajah...', 'secondary');
    const hasil = await faceapi.detectAllFaces(video, opsi).withFaceLandmarks().withFaceDescriptors();
    if (hasil.length === 0) { setStatus('Wajah tidak terdeteksi. Hadap kamera.', 'warning'); perbarui(); return; }
    if (hasil.length > 1)  { setStatus('Terdeteksi ' + hasil.length + ' wajah. Harus hanya satu wajah.', 'warning'); perbarui(); return; }

    try {
        const res = await fetch('<?= site_url('api/presensi') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ sesi_id: sesiId, kode: kode, descriptor: Array.from(hasil[0].descriptor) }),
        });
        const d = await res.json();
        if (d.csrf) csrf = d.csrf;
        if (d.ok) {
            selesai = true;
            setStatus(d.msg, 'success');
            info.className = 'alert alert-success py-2';
            info.textContent = 'Anda tercatat: ' + d.status + '.';
            video.srcObject?.getTracks().forEach(t => t.stop());
            return;
        }
        setStatus(d.msg || 'Gagal.', d.arahkan_dosen ? 'danger' : 'warning');
        if (d.arahkan_dosen) { selesai = true; }
    } catch (e) { setStatus('Gagal mengirim: ' + e.message, 'danger'); }
    perbarui();
});

cariSesi();
</script>
</body>
</html>

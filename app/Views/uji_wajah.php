<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Wajah - FacePresensi</title>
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
    <h4 class="mt-2">Uji coba pengenalan wajah</h4>
    <p class="text-muted">
        Tujuan: memastikan kamera dan model jalan, lalu melihat jarak antar wajah.
        Ambil Sampel A dan Sampel B dari wajah yang sama; jarak yang baik di bawah 0,5.
    </p>

    <div id="status" class="alert alert-secondary py-2">Memuat model... (butuh internet, 10-30 detik)</div>

    <div id="wrap">
        <video id="video" autoplay muted playsinline width="480" height="360"></video>
        <canvas id="overlay" width="480" height="360"></canvas>
    </div>

    <div class="mt-3 d-flex gap-2 flex-wrap">
        <button id="btnA" class="btn btn-primary" disabled>Ambil Sampel A</button>
        <button id="btnB" class="btn btn-success" disabled>Ambil Sampel B</button>
    </div>

    <pre id="hasil" class="mt-3 p-3 bg-white border rounded small">Belum ada sampel.</pre>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
<script>
const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
const video   = document.getElementById('video');
const overlay = document.getElementById('overlay');
const statusEl = document.getElementById('status');
const hasilEl  = document.getElementById('hasil');
const btnA = document.getElementById('btnA');
const btnB = document.getElementById('btnB');
const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

let sampelA = null, sampelB = null;

function setStatus(teks, jenis) {
    statusEl.className = 'alert py-2 alert-' + jenis;
    statusEl.textContent = teks;
}

async function mulai() {
    try {
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
    } catch (e) {
        setStatus('Gagal memuat model: ' + e.message + '. Cek koneksi internet.', 'danger');
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { width: 480, height: 360, facingMode: 'user' } });
        video.srcObject = stream;
    } catch (e) {
        setStatus('Kamera tidak bisa dibuka: ' + e.name + '. Izinkan akses kamera di browser (alamat harus localhost atau HTTPS).', 'danger');
        return;
    }

    video.addEventListener('play', () => {
        setStatus('Siap. Arahkan wajah ke kamera, lalu klik tombol ambil sampel.', 'success');
        btnA.disabled = btnB.disabled = false;
        gambarKotak();
    });
}

// Menggambar kotak deteksi supaya terlihat wajah terbaca
async function gambarKotak() {
    const ctx = overlay.getContext('2d');
    const deteksi = await faceapi.detectSingleFace(video, opsi);
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    if (deteksi) {
        const b = deteksi.box;
        ctx.strokeStyle = '#198754';
        ctx.lineWidth = 3;
        ctx.strokeRect(b.x, b.y, b.width, b.height);
    }
    requestAnimationFrame(gambarKotak);
}

async function ambilDescriptor() {
    const hasil = await faceapi.detectSingleFace(video, opsi).withFaceLandmarks().withFaceDescriptor();
    return hasil ? Array.from(hasil.descriptor) : null;   // 128 angka
}

async function ambil(nama) {
    const d = await ambilDescriptor();
    if (!d) {
        setStatus('Wajah tidak terdeteksi. Hadap kamera, pastikan cahaya cukup.', 'warning');
        return;
    }
    if (nama === 'A') sampelA = d; else sampelB = d;
    setStatus('Sampel ' + nama + ' tersimpan (' + d.length + ' angka).', 'success');
    tampilkan();
}

function tampilkan() {
    let teks = 'Sampel A: ' + (sampelA ? sampelA.length + ' angka, awal [' + sampelA.slice(0, 3).map(n => n.toFixed(3)).join(', ') + ' ...]' : '-') + '\n';
    teks    += 'Sampel B: ' + (sampelB ? sampelB.length + ' angka, awal [' + sampelB.slice(0, 3).map(n => n.toFixed(3)).join(', ') + ' ...]' : '-') + '\n';
    if (sampelA && sampelB) {
        const jarak = faceapi.euclideanDistance(sampelA, sampelB);
        teks += '\nJarak Euclidean A-B = ' + jarak.toFixed(4) + '\n';
        teks += jarak < 0.5 ? 'KESIMPULAN: wajah yang SAMA (jarak < 0,5)' : 'KESIMPULAN: wajah BERBEDA (jarak >= 0,5)';
    }
    hasilEl.textContent = teks;
}

btnA.addEventListener('click', () => ambil('A'));
btnB.addEventListener('click', () => ambil('B'));
mulai();
</script>
</body>
</html>

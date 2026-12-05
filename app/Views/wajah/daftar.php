<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Wajah - FacePresensi</title>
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
    <h4 class="mt-2">Pendaftaran wajah</h4>
    <p class="text-muted"><?= esc($mhs['nama']) ?> (<?= esc($mhs['nim']) ?>)</p>

    <?php if (session()->getFlashdata('ok')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('ok')) ?></div>
    <?php endif; ?>

    <?php if ($rec): ?>
        <?php $warna = ['menunggu' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger'][$rec['status']]; ?>
        <div class="alert alert-<?= $warna ?> py-2 d-flex justify-content-between align-items-center">
            <span>Status pendaftaran: <strong><?= esc($rec['status']) ?></strong> (<?= esc($rec['tgl_daftar']) ?>)</span>
            <form method="post" action="<?= site_url('wajah/hapus') ?>" class="m-0"
                  onsubmit="return confirm('Hapus semua data wajah Anda? Anda perlu mendaftar ulang untuk presensi wajah.');">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-danger">Hapus data wajah saya</button>
            </form>
        </div>
        <?php if ($rec['status'] === 'disetujui'): ?>
            <p class="small text-muted">Anda dapat mendaftar ulang di bawah. Data lama tetap dipakai sampai pendaftaran baru disetujui admin.</p>
        <?php endif; ?>
    <?php endif; ?>

    <div class="card mb-3"><div class="card-body">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="consent">
            <label class="form-check-label" for="consent">
                Saya menyetujui data wajah saya (berupa 128 angka penanda, bukan foto)
                disimpan dan dipakai hanya untuk presensi perkuliahan. Saya tahu dapat
                menghapusnya kapan saja, dan dapat meminta presensi manual ke dosen bila menolak.
            </label>
        </div>
    </div></div>

    <div id="status" class="alert alert-secondary py-2">Memuat model... (butuh internet, 10-30 detik)</div>

    <div id="wrap">
        <video id="video" autoplay muted playsinline width="480" height="360"></video>
        <canvas id="overlay" width="480" height="360"></canvas>
    </div>

    <p id="petunjuk" class="mt-3 mb-1 fw-semibold"></p>
    <div class="progress mb-3" style="height: 8px;"><div id="bar" class="progress-bar" style="width:0%"></div></div>

    <div class="d-flex gap-2 flex-wrap">
        <button id="btnAmbil" class="btn btn-primary" disabled>Ambil sampel</button>
        <button id="btnUlang" class="btn btn-outline-secondary" disabled>Ulangi</button>
        <button id="btnKirim" class="btn btn-success" disabled>Kirim pendaftaran</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
<script>
const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
const TARGET = 5;
const PETUNJUK = [
    'Sampel 1: hadap lurus ke kamera',
    'Sampel 2: hadap lurus, tersenyum tipis',
    'Sampel 3: putar kepala sedikit ke kiri',
    'Sampel 4: putar kepala sedikit ke kanan',
    'Sampel 5: hadap lurus, dagu sedikit naik',
];
let csrf = '<?= csrf_hash() ?>';
let modelSiap = false, kameraSiap = false;
const sampel = [];

const video = document.getElementById('video');
const overlay = document.getElementById('overlay');
const statusEl = document.getElementById('status');
const petunjukEl = document.getElementById('petunjuk');
const bar = document.getElementById('bar');
const consent = document.getElementById('consent');
const btnAmbil = document.getElementById('btnAmbil');
const btnUlang = document.getElementById('btnUlang');
const btnKirim = document.getElementById('btnKirim');
const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

function setStatus(teks, jenis) { statusEl.className = 'alert py-2 alert-' + jenis; statusEl.textContent = teks; }

function perbarui() {
    bar.style.width = (sampel.length / TARGET * 100) + '%';
    petunjukEl.textContent = sampel.length < TARGET ? PETUNJUK[sampel.length] : 'Semua sampel terkumpul. Klik "Kirim pendaftaran".';
    const siap = modelSiap && kameraSiap && consent.checked;
    btnAmbil.disabled = !siap || sampel.length >= TARGET;
    btnUlang.disabled = sampel.length === 0;
    btnKirim.disabled = !(siap && sampel.length === TARGET);
}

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
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 480, height: 360, facingMode: 'user' } });
    } catch (e) { setStatus('Kamera tidak bisa dibuka: ' + e.name + ' (butuh HTTPS atau localhost)', 'danger'); return; }

    video.addEventListener('play', () => {
        kameraSiap = true;
        setStatus('Siap. Centang persetujuan, lalu ambil 5 sampel.', 'success');
        perbarui();
        gambarKotak();
    });
}

async function gambarKotak() {
    const ctx = overlay.getContext('2d');
    const semua = await faceapi.detectAllFaces(video, opsi);
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    ctx.lineWidth = 3;
    ctx.strokeStyle = semua.length === 1 ? '#198754' : '#dc3545';   // hijau = pas satu wajah
    semua.forEach(d => ctx.strokeRect(d.box.x, d.box.y, d.box.width, d.box.height));
    requestAnimationFrame(gambarKotak);
}

btnAmbil.addEventListener('click', async () => {
    btnAmbil.disabled = true;
    const hasil = await faceapi.detectAllFaces(video, opsi).withFaceLandmarks().withFaceDescriptors();
    if (hasil.length === 0) { setStatus('Wajah tidak terdeteksi. Hadap kamera, pastikan cahaya cukup.', 'warning'); perbarui(); return; }
    if (hasil.length > 1)  { setStatus('Terdeteksi ' + hasil.length + ' wajah. Harus hanya satu wajah di kamera.', 'warning'); perbarui(); return; }
    sampel.push(Array.from(hasil[0].descriptor));
    setStatus('Sampel ' + sampel.length + ' dari ' + TARGET + ' tersimpan.', 'success');
    perbarui();
});

btnUlang.addEventListener('click', () => { sampel.length = 0; setStatus('Sampel dihapus. Mulai lagi.', 'secondary'); perbarui(); });
consent.addEventListener('change', perbarui);

btnKirim.addEventListener('click', async () => {
    btnKirim.disabled = true;
    try {
        const res = await fetch('<?= site_url('api/wajah/daftar') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ consent: consent.checked, descriptors: sampel }),
        });
        const data = await res.json();
        if (data.csrf) csrf = data.csrf;
        if (data.ok) { setStatus(data.msg, 'success'); setTimeout(() => location.reload(), 1500); }
        else { setStatus(data.msg || 'Gagal mengirim.', 'danger'); perbarui(); }
    } catch (e) { setStatus('Gagal mengirim: ' + e.message, 'danger'); perbarui(); }
});

perbarui();
mulai();
</script>
</body>
</html>

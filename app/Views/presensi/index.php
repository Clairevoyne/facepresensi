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

        <div id="tantangan" class="alert alert-primary fs-5 text-center d-none"></div>
        <div id="status" class="alert alert-secondary py-2">Memuat model... (butuh internet, 10-30 detik)</div>

        <div id="wrap">
            <video id="video" autoplay muted playsinline width="480" height="360"></video>
            <canvas id="overlay" width="480" height="360"></canvas>
        </div>
        <p class="small text-muted mt-2">Hadap lurus ke kamera, pastikan cahaya cukup dan hanya ada satu wajah. Kotak hijau = siap.
            Setelah menekan tombol, ikuti perintah di layar (berkedip atau menoleh) untuk membuktikan Anda orang sungguhan.</p>

        <button id="btnKirim" class="btn btn-primary btn-lg w-100" disabled>Presensi sekarang</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
<script>
const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
const DURASI_TANTANGAN_MS = 5000;
let csrf = '<?= csrf_hash() ?>';
let sesiId = null, modelSiap = false, kameraSiap = false, selesai = false, sibuk = false;

const info = document.getElementById('info');
const form = document.getElementById('form');
const video = document.getElementById('video');
const overlay = document.getElementById('overlay');
const statusEl = document.getElementById('status');
const tantanganEl = document.getElementById('tantangan');
const kodeEl = document.getElementById('kode');
const btn = document.getElementById('btnKirim');
const opsi = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

function setStatus(t, j) { statusEl.className = 'alert py-2 alert-' + j; statusEl.textContent = t; }
function perbarui() { btn.disabled = !(modelSiap && kameraSiap && sesiId && !selesai && !sibuk); }
const tunggu = ms => new Promise(r => setTimeout(r, ms));

// ---- Ukuran wajah untuk liveness (dihitung dari 68 titik landmark) ----
function jarakTitik(a, b) { return Math.hypot(a.x - b.x, a.y - b.y); }
function earMata(e) { return (jarakTitik(e[1], e[5]) + jarakTitik(e[2], e[4])) / (2 * jarakTitik(e[0], e[3])); }
function rasioMata(p) { return (earMata(p.slice(36, 42)) + earMata(p.slice(42, 48))) / 2; }   // kecil = mata menutup
function rasioHidung(p) { return (p[30].x - p[0].x) / (p[16].x - p[0].x); }                    // 0,5 = menghadap depan

// P2: ambil lokasi GPS perangkat (butuh izin lokasi; HTTPS atau localhost)
function ambilLokasi() {
    return new Promise(resolve => {
        if (!navigator.geolocation) { resolve(null); return; }
        navigator.geolocation.getCurrentPosition(
            p => resolve({ lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy }),
            () => resolve(null),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });
}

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
    if (sibuk) { requestAnimationFrame(kotak); return; }   // jangan rebutan prosesor saat tantangan
    const ctx = overlay.getContext('2d');
    const semua = await faceapi.detectAllFaces(video, opsi);
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    ctx.lineWidth = 3;
    ctx.strokeStyle = semua.length === 1 ? '#198754' : '#dc3545';
    semua.forEach(d => ctx.strokeRect(d.box.x, d.box.y, d.box.width, d.box.height));
    requestAnimationFrame(kotak);
}

// Menjalankan tantangan liveness dari server; mengembalikan deret [[rasioMata, rasioHidung], ...] atau null bila gagal
async function jalankanTantangan() {
    const t = await (await fetch('<?= site_url('api/liveness/tantangan') ?>')).json();
    if (!t.ok) { setStatus('Gagal mengambil tantangan.', 'danger'); return null; }
    if (!t.wajib) return [];                       // liveness dimatikan di server (mode uji)

    tantanganEl.classList.remove('d-none');
    tantanganEl.textContent = t.teks;
    const seri = [];
    const mulai = performance.now();
    while (performance.now() - mulai < DURASI_TANTANGAN_MS) {
        const sisa = Math.ceil((DURASI_TANTANGAN_MS - (performance.now() - mulai)) / 1000);
        setStatus('Ikuti perintah di atas... ' + sisa + ' detik', 'primary');
        const r = await faceapi.detectSingleFace(video, opsi).withFaceLandmarks();
        if (r) {
            const p = r.landmarks.positions;
            seri.push([rasioMata(p), rasioHidung(p)]);
        }
    }
    tantanganEl.classList.add('d-none');
    return seri.slice(-300);
}

btn.addEventListener('click', async () => {
    const kode = kodeEl.value.replace(/\D/g, '');
    if (kode.length !== 6) { setStatus('Kode sesi harus 6 digit.', 'warning'); return; }

    sibuk = true; perbarui();
    try {
        const konfig = await (await fetch('<?= site_url('api/presensi/konfig') ?>')).json();
        let lokasi = null;
        if (konfig.geofence) {
            setStatus('Mengambil lokasi GPS... izinkan akses lokasi bila diminta.', 'secondary');
            lokasi = await ambilLokasi();
            if (!lokasi) { setStatus('Lokasi tidak bisa diambil. Aktifkan GPS/lokasi dan izinkan akses di browser.', 'warning'); sibuk = false; perbarui(); return; }
        }

        const seri = await jalankanTantangan();
        if (seri === null) { sibuk = false; perbarui(); return; }

        setStatus('Hadap lurus ke kamera, mata terbuka, dan tahan...', 'secondary');
        await tunggu(800);

        // Ambil descriptor hanya saat wajah benar-benar lurus (hidung di tengah, mata terbuka).
        // Setelah menoleh/berkedip wajah belum tentu lurus, dan itu membuat jarak membesar.
        let hasil = [];
        const batas = performance.now() + 6000;
        while (performance.now() < batas) {
            const cek = await faceapi.detectAllFaces(video, opsi).withFaceLandmarks().withFaceDescriptors();
            if (cek.length > 1) { hasil = cek; break; }
            if (cek.length === 1) {
                const p = cek[0].landmarks.positions;
                const lurus = Math.abs(rasioHidung(p) - 0.5) <= 0.06;
                hasil = cek;
                if (lurus) break;
            }
            await tunggu(150);
        }
        if (hasil.length === 0) { setStatus('Wajah tidak terdeteksi. Hadap kamera lalu ulangi.', 'warning'); sibuk = false; perbarui(); return; }
        if (hasil.length > 1)  { setStatus('Terdeteksi ' + hasil.length + ' wajah. Harus hanya satu wajah.', 'warning'); sibuk = false; perbarui(); return; }

        setStatus('Mengirim ke server...', 'secondary');
        const res = await fetch('<?= site_url('api/presensi') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ sesi_id: sesiId, kode: kode, descriptor: Array.from(hasil[0].descriptor), liveness: seri, lokasi: lokasi }),
        });
        const d = await res.json();
        if (d.csrf) csrf = d.csrf;
        if (d.ok) {
            selesai = true;
            setStatus(d.msg, 'success');
            info.className = 'alert alert-success py-2';
            info.textContent = 'Anda tercatat: ' + d.status + '.';
            video.srcObject?.getTracks().forEach(t => t.stop());
        } else {
            setStatus(d.msg || 'Gagal.', d.arahkan_dosen ? 'danger' : 'warning');
            if (d.arahkan_dosen) selesai = true;
        }
    } catch (e) {
        setStatus('Gagal: ' + e.message, 'danger');
    }
    sibuk = false;
    perbarui();
});

cariSesi();
</script>
</body>
</html>

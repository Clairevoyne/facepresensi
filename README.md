# FacePresensi

Sistem presensi kuliah berbasis pengenalan wajah untuk Program Studi D3 Teknik Komputer.
Proyek Akhir Mata Kuliah Pemrograman Web.

Mahasiswa melakukan presensi lewat browser (ponsel atau laptop): memasukkan kode sesi 6 digit dari dosen,
membuktikan dirinya hidup (berkedip atau menoleh), lalu wajahnya dicocokkan **di server** dengan data
yang didaftarkan sebelumnya. Lokasi GPS juga diperiksa agar presensi hanya sah dari area kampus.

## Fitur

| Kode | Fitur | Keterangan |
|---|---|---|
| F01 | Login dan hak akses per peran | Admin, dosen, kaprodi, mahasiswa; halaman dijaga filter peran |
| F02 | Master data | CRUD prodi, kelas, mata kuliah, dosen, mahasiswa, jadwal; impor mahasiswa dari CSV |
| F03 | Pendaftaran wajah | 5 sampel, persetujuan (consent) tercatat, disetujui admin, bisa daftar ulang dan hapus data sendiri |
| F04 | Sesi presensi | Dosen membuka/menutup sesi, kode 6 digit berganti tiap 60 detik, batas waktu otomatis |
| F05 | Presensi wajah | Pencocokan jarak Euclidean di server (ambang 0,5), tolak bila 0 atau lebih dari 1 wajah |
| F06 | Koreksi manual | Dosen mengubah status dengan alasan wajib, tercatat di tabel `log_koreksi` |
| F07 | Izin / sakit | Mahasiswa mengunggah bukti (PDF/JPG, maks 2 MB), dosen menyetujui atau menolak |
| F08 | Rekap | Per pertemuan dan per mata kuliah, persentase tiap mahasiswa |
| F09 | Peringatan | Alert bila kehadiran suatu mata kuliah di bawah 75% |
| F10 | Dashboard | Sesi berlangsung, hadir hari ini, grafik kehadiran 8 minggu |
| F11 | Laporan | Per kelas/prodi/periode; ekspor Excel (.xlsx) dan PDF format daftar hadir; CSV di halaman rekap |
| F12 | Keamanan presensi | Rate limit 5 percobaan/menit, 3 kali gagal diarahkan ke dosen, semua percobaan dicatat di `log_percobaan` |
| P1 | Liveness detection | Tantangan acak dari server (kedip atau toleh), pola diperiksa di server |
| P2 | Geofencing | Presensi ditolak bila lokasi GPS lebih dari radius (bawaan 100 m) dari kampus; jarak dihitung di server (Haversine) |

## Teknologi

- Backend: PHP 8.2, CodeIgniter 4.7, MySQL/MariaDB
- Frontend: HTML, Bootstrap 5.3, JavaScript, Chart.js 4.4
- Pengenalan wajah: face-api.js (`@vladmandic/face-api` 1.7.13), model dimuat dari CDN jsDelivr
- Ekspor: PhpSpreadsheet (Excel), Dompdf (PDF)

## Cara menjalankan (lokal, XAMPP)

Prasyarat: PHP 8.1+ dengan ekstensi `intl`, `gd`, `zip`, `mbstring`; Composer; MySQL.
Aktifkan ekstensi dengan menghapus tanda `;` di depannya pada `php.ini`.

```
git clone https://github.com/Clairevoyne/facepresensi.git
cd facepresensi
composer install
```

1. Salin `env` menjadi `.env`, lalu isi:
   ```
   CI_ENVIRONMENT = development
   database.default.hostname = localhost
   database.default.database = facepresensi
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```
2. Buat database dan tabel. Pilih salah satu:
   - Struktur saja: impor `database/schema.sql` (sudah termasuk tabel `log_koreksi`; `sql/migrasi_f06.sql` hanya untuk database lama yang dibuat sebelum F06).
   - Struktur beserta data contoh (40 mahasiswa, 4 kelas, 8 pertemuan): impor `database/facepresensi_contoh.sql`.
3. Bila memakai struktur saja, isi data awal (urutan ini, masing-masing sekali):
   ```
   php spark db:seed AkunUjiSeeder
   php spark db:seed DataAjarSeeder
   php spark db:seed DataContohSeeder
   ```
4. Jalankan: `php spark serve`, lalu buka `http://localhost:8080`.

Kamera dan GPS di browser hanya berfungsi di `localhost` atau alamat **HTTPS**.

### Pengaturan opsional di `.env`

```
presensi.liveness = true          # false untuk mematikan tantangan kedip/toleh (hanya untuk uji)
presensi.geofence = true          # aktifkan pembatasan lokasi
presensi.kampus_lat = -6.200000
presensi.kampus_lng = 106.816666
presensi.radius_m = 100
```

## Akun uji

| Peran | Username | Password |
|---|---|---|
| Admin akademik | `admin` | `admin123` |
| Dosen (TK-3A, TK-3B) | `dosen1` | `dosen123` |
| Dosen (TI-3A, TI-3B) | `dosen2` | `dosen123` |
| Kaprodi | `kaprodi1` | `kaprodi123` |
| Mahasiswa | `2024001` | `mhs123` |
| Mahasiswa dummy | NIM (mulai `2024200`) | sama dengan NIM |

Akun-akun ini hanya untuk demo dan penilaian.

## Alur demo singkat

1. Mahasiswa: **Daftar wajah** (centang persetujuan, ambil 5 sampel). Admin: **Persetujuan wajah**, klik Setujui.
2. Dosen: **Sesi presensi**, **Buka pertemuan**; layar menampilkan kode 6 digit.
3. Mahasiswa: **Presensi**, isi kode, ikuti perintah kedip/toleh, hadap lurus. Status muncul di layar dosen secara langsung.
4. Dosen: **Tutup sesi** (yang belum presensi otomatis Alpa), koreksi manual bila perlu, lihat **Rekap** dan **Laporan**.

## Dokumentasi API

Semua endpoint membutuhkan login (sesi cookie). Permintaan POST menyertakan header `X-CSRF-TOKEN`;
setiap respons JSON POST memuat `csrf` berisi token baru untuk permintaan berikutnya.

| Metode | Endpoint | Peran | Fungsi |
|---|---|---|---|
| POST | `/api/wajah/daftar` | mahasiswa | Kirim pendaftaran wajah |
| GET | `/api/sesi/aktif` | mahasiswa | Sesi terbuka untuk kelas sendiri |
| GET | `/api/sesi/{id}/kode` | dosen pengampu | Kode sesi saat ini dan sisa detik |
| GET | `/api/sesi/{id}/rekap` | dosen pengampu | Daftar hadir waktu nyata |
| GET | `/api/presensi/konfig` | mahasiswa | Fitur keamanan yang aktif (liveness, geofence) |
| GET | `/api/liveness/tantangan` | mahasiswa | Tantangan acak: `kedip` atau `toleh` |
| POST | `/api/presensi` | mahasiswa | Kirim presensi |

**POST `/api/wajah/daftar`**

```json
{ "consent": true, "descriptors": [[128 angka], [128 angka], [128 angka], [128 angka], [128 angka]] }
```
Sukses: `{ "ok": true, "msg": "...", "csrf": "..." }`. Gagal: `422` dengan `msg` (format salah, sampel tidak konsisten, tanpa consent).

**POST `/api/presensi`**

```json
{
  "sesi_id": 12,
  "kode": "154306",
  "descriptor": [128 angka],
  "liveness": [[0.31, 0.50], [0.29, 0.51], "..."],
  "lokasi": { "lat": -6.2, "lng": 106.8, "akurasi": 12 }
}
```
- `liveness`: deret `[rasio_mata, rasio_hidung]` selama tantangan; `lokasi` hanya diperlukan bila geofencing aktif.
- Sukses (`200`): `{ "ok": true, "status": "Hadir" | "Terlambat", "jarak": 0.31, "msg": "..." }`
- Gagal: `422` (kode salah, liveness gagal, wajah tidak cocok, di luar radius), `409` (sesi tutup atau sudah tercatat),
  `403` (wajah belum disetujui), `429` (rate limit). Setelah 3 kali gagal pada satu sesi, respons memuat `"arahkan_dosen": true`.

## Keamanan

- Password disimpan dengan `password_hash()`; ID sesi diganti setelah login.
- Query memakai Query Builder / parameter terikat (bebas SQL injection); keluaran view di-escape (`esc()`).
- Perlindungan CSRF untuk semua form dan permintaan POST.
- Akses halaman dan API dibatasi per peran oleh `AuthFilter`; dosen hanya melihat sesinya sendiri.
- Pencocokan wajah, pemeriksaan liveness, dan jarak lokasi **semuanya dihitung di server**; browser hanya mengirim angka.
- Foto wajah **tidak disimpan**, hanya descriptor 128 angka. Consent dicatat (`consent_at`) dan mahasiswa dapat menghapus data wajahnya sendiri.
- Berkas bukti izin disimpan di luar folder publik dengan nama acak, dan hanya bisa dibuka pemilik, dosen pengampu, atau admin.
- Rate limit 5 percobaan per menit per akun; setiap percobaan (cocok, tidak cocok, kode salah, sesi tutup) dicatat beserta IP.

## Keputusan desain

- Wajah dianggap cocok bila jarak Euclidean terkecil terhadap 5 sampel tersimpan **kurang dari 0,5**.
- Status **Terlambat**: presensi lebih dari 15 menit setelah dosen membuka sesi.
- **Persentase kehadiran** = (Hadir + Terlambat) dibagi jumlah sesi yang sudah ditutup. Izin dan Sakit tidak dihitung hadir.
- Kode sesi diturunkan dari rahasia per sesi dengan HMAC per 60 detik; kode menit sebelumnya masih diterima untuk toleransi mengetik.
- Geofencing menolak GPS dengan akurasi lebih kasar dari 150 m.

## Keterbatasan

- Liveness dan lokasi dikirim dari browser sehingga pada akhirnya dapat dipalsukan oleh pihak yang menguasai perangkatnya.
  Fitur ini mencegah foto, layar, dan titip absen pada pemakaian wajar, bukan pertahanan penuh.
- Impor mahasiswa mendukung CSV (dari Excel: Save As CSV); impor langsung `.xlsx` belum ada.
- Model pengenalan wajah dimuat dari CDN sehingga butuh internet saat halaman dibuka.
- Pengujian otomatis (unit test) belum dikerjakan; pengujian dilakukan manual (lihat laporan).
- Uji akurasi awal (21 percobaan sah, 10 percobaan palsu, kondisi cahaya normal) pada ambang 0,5 menghasilkan
  FRR 0% dan FAR 80%: wajah milik pemilik akun selalu diterima, tetapi sebagian besar wajah orang lain juga lolos.
  Jarak wajah palsu (rata-rata 0,46) berdekatan dengan jarak wajah sah (rata-rata 0,32). Hasil ini berasal dari sampel
  kecil dan sedikit orang, sehingga perlu diuji ulang lebih luas. Ambang dapat diturunkan (misalnya 0,4) untuk menekan
  FAR dengan risiko FRR naik. Karena itu pencocokan wajah dipadukan dengan kode sesi, liveness, dan geofencing.
- URL publik HTTPS: _isi setelah deploy_.

## Pembagian tugas

| Anggota | Bagian | Cakupan |
| --- | --- | --- |
| Tiur (NIM: _isi_) | Proses bisnis dan pengujian | Alur presensi, aturan bisnis, pengujian black-box, laporan |
| Reva (NIM: _isi_) | Basis data | Perancangan tabel dan relasi, skema SQL, data contoh |
| Dhito / Yandhito Siagian (NIM: _isi_) | Backend | CodeIgniter, API, pencocokan wajah di server, liveness, geofencing |

Seluruh anggota mengerjakan, menguji, dan mampu menjelaskan keseluruhan aplikasi pada sesi tanya-jawab.

## Catatan penggunaan AI

Pengerjaan dibantu asisten AI Claude (Anthropic) untuk menyusun rancangan, kode program, skema basis data, dan
dokumentasi, serta membantu menelusuri kesalahan. Seluruh kode dijalankan dan diuji di lingkungan lokal
(XAMPP, PHP 8.2), hasil uji akurasi diambil dari percobaan nyata, dan kode disesuaikan oleh anggota kelompok.
Setiap anggota bertanggung jawab menjelaskan kode tersebut.

# Pengujian black-box FacePresensi

Kolom **Hasil aktual** dan **Status** diisi dari pengujian nyata. Isi `Belum diuji` diganti setelah fitur dicoba. Status: Lulus, Gagal, atau Belum diuji. Baris Gagal ditulis bersama perbaikannya.

| ID | Fitur | Skenario | Data uji | Hasil diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- | --- | --- | --- |
| F01-01 | F01 Login | Login dengan username dan password benar | admin / admin123 | Masuk ke dashboard sesuai peran | Masuk ke dashboard sesuai peran. | Lulus |
| F01-02 | F01 Login | Login dengan password salah | admin / salah | Ditolak dengan pesan galat | Pesan 'Username atau password salah.' tampil. | Lulus |
| F01-03 | F01 Login | Buka halaman admin tanpa login | URL /master tanpa session | Dialihkan ke halaman login |  | Belum diuji |
| F01-04 | F01 Login | Mahasiswa membuka halaman admin | login 2024001, buka /master | Halaman 403 |  | Belum diuji |
| F01-05 | F01 Login | Logout | klik Logout | Session hancur, kembali ke login |  | Belum diuji |
| F02-01 | F02 Master | Tambah, ubah, hapus data prodi | nama prodi baru | Data tersimpan, berubah, terhapus |  | Belum diuji |
| F02-02 | F02 Master | Impor mahasiswa dari CSV valid | file contoh dengan 2 baris baru | Ringkasan berhasil, data tampil |  | Belum diuji |
| F02-03 | F02 Master | Impor CSV dengan NIM ganda | NIM yang sudah ada | Baris ganda ditolak, dilaporkan |  | Belum diuji |
| F03-01 | F03 Wajah | Daftar wajah 5 sampel setelah consent | mahasiswa 2024001 | Tersimpan berstatus menunggu | Lima sampel terkirim, status menunggu persetujuan. | Lulus |
| F03-02 | F03 Wajah | Daftar tanpa mencentang consent | tombol tanpa persetujuan | Tidak bisa melanjutkan |  | Belum diuji |
| F03-03 | F03 Wajah | Admin menyetujui pendaftaran | klik setuju | Status disetujui | Status berubah menjadi disetujui, wajah dapat dipakai presensi. | Lulus |
| F03-04 | F03 Wajah | Mahasiswa menghapus data wajahnya | klik Hapus data wajah saya | Data wajah terhapus |  | Belum diuji |
| F04-01 | F04 Sesi | Dosen membuka sesi | jadwal TK301, pertemuan ke-1 | Kode 6 digit tampil dan berganti tiap 60 detik | Layar dosen menampilkan kode enam digit (contoh: 154 306). | Lulus |
| F04-02 | F04 Sesi | Buka pertemuan yang sama dua kali | jadwal dan pertemuan sama | Ditolak (UNIQUE jadwal dan pertemuan) |  | Belum diuji |
| F04-03 | F04 Sesi | Dosen menutup sesi | klik Tutup sesi | Mahasiswa yang belum presensi menjadi Alpa |  | Belum diuji |
| F05-01 | F05 Presensi | Presensi dengan kode benar dan wajah sendiri | kode sesi, wajah sah | Status Hadir tercatat | Status Hadir tercatat dan tampil di layar dosen. | Lulus |
| F05-02 | F05 Presensi | Presensi dengan kode salah | kode 000000 | Ditolak, tercatat kode_salah |  | Belum diuji |
| F05-03 | F05 Presensi | Presensi dengan wajah orang lain | wajah teman | Ditolak (jarak 0,5 atau lebih) |  | Belum diuji |
| F05-04 | F05 Presensi | Presensi saat tidak ada wajah | kamera tertutup | Pesan wajah tidak terdeteksi |  | Belum diuji |
| F05-05 | F05 Presensi | Presensi saat ada dua wajah | dua orang di kamera | Ditolak, harus satu wajah |  | Belum diuji |
| F05-06 | F05 Presensi | Presensi setelah 15 menit sesi dibuka | presensi terlambat | Status Terlambat |  | Belum diuji |
| F05-07 | F05 Presensi | Presensi pada sesi yang sudah ditutup | sesi ditutup | Ditolak, tercatat sesi_tutup |  | Belum diuji |
| F05-08 | F05 Presensi | Presensi dua kali di sesi yang sama | presensi ulang | Ditolak, tidak tercatat ganda |  | Belum diuji |
| F06-01 | F06 Koreksi | Dosen mengoreksi status dengan alasan | Alpa menjadi Izin, alasan diisi | Status berubah, tercatat di log_koreksi |  | Belum diuji |
| F06-02 | F06 Koreksi | Koreksi tanpa alasan | alasan kosong | Ditolak, alasan wajib |  | Belum diuji |
| F07-01 | F07 Izin | Ajukan izin dengan PDF atau JPG di bawah 2 MB | file bukti valid | Pengajuan tersimpan berstatus menunggu |  | Belum diuji |
| F07-02 | F07 Izin | Unggah file bukan PDF atau JPG | file .exe diganti nama .jpg | Ditolak (cek isi file) |  | Belum diuji |
| F07-03 | F07 Izin | Unggah file di atas 2 MB | file 3 MB | Ditolak |  | Belum diuji |
| F07-04 | F07 Izin | Dosen menyetujui izin | klik Setujui | Status presensi menjadi Izin |  | Belum diuji |
| F08-01 | F08 Rekap | Lihat rekap per mata kuliah dan ekspor CSV | mata kuliah TK301 | Matriks tampil, CSV terunduh |  | Belum diuji |
| F09-01 | F09 Peringatan | Mahasiswa dengan kehadiran di bawah 75% | akun mahasiswa kehadiran rendah | Peringatan tampil di dashboard |  | Belum diuji |
| F10-01 | F10 Dashboard | Dashboard dosen atau admin | login dosen1 | Sesi berlangsung, hadir hari ini, grafik mingguan tampil |  | Belum diuji |
| F11-01 | F11 Laporan | Ekspor Excel per kelas dan periode | pilih kelas TK-3A | File .xlsx terunduh dan dapat dibuka |  | Belum diuji |
| F11-02 | F11 Laporan | Ekspor PDF per kelas dan periode | pilih kelas TK-3A | File PDF terunduh dan terbaca |  | Belum diuji |
| F12-01 | F12 Keamanan | Lebih dari 5 percobaan dalam semenit | 6 kali berturut-turut | Ditolak, tercatat rate_limit |  | Belum diuji |
| F12-02 | F12 Keamanan | Gagal 3 kali pada satu sesi | 3 kali gagal | Mahasiswa diarahkan menemui dosen | Muncul pesan 'Gagal N kali. Silakan menemui dosen untuk presensi manual.' | Lulus |
| F12-03 | F12 Keamanan | Lihat log percobaan | buka log | Waktu, hasil, jarak, dan IP tampil |  | Belum diuji |
| P1-01 | P1 Liveness | Presensi dengan mengikuti tantangan | kedip atau toleh sesuai perintah | Lolos tantangan |  | Belum diuji |
| P1-02 | P1 Liveness | Presensi tanpa bergerak | diam saja | Ditolak |  | Belum diuji |
| P1-03 | P1 Liveness | Presensi dengan foto di layar | foto wajah sah ditampilkan ke kamera | Ditolak |  | Belum diuji |
| P2-01 | P2 Geofence | Presensi dari luar radius 100 m | lokasi 2288 m dari kampus | Ditolak dengan jarak ditampilkan | Pesan 'Anda berada 2288 m dari kampus (maksimal 100 m)' tampil, presensi ditolak. | Lulus |
| P2-02 | P2 Geofence | Presensi dari dalam radius 100 m | lokasi di area kampus | Lolos |  | Belum diuji |

## Ringkasan

- Total kasus: 42
- Lulus: 8
- Belum diuji: 34

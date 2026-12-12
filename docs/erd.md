# ERD FacePresensi

Database `facepresensi` memiliki 13 tabel. Diagram di bawah tampil otomatis di GitHub.

```mermaid
erDiagram
    users ||--o| mahasiswa : "punya akun"
    users ||--o| dosen : "punya akun"
    prodi ||--o{ kelas : "memiliki"
    prodi ||--o{ dosen : "homebase (opsional)"
    kelas ||--o{ mahasiswa : "beranggota"
    mata_kuliah ||--o{ jadwal : "diajarkan"
    kelas ||--o{ jadwal : "mengikuti"
    dosen ||--o{ jadwal : "mengampu"
    jadwal ||--o{ sesi_presensi : "dibuka per pertemuan"
    sesi_presensi ||--o{ presensi : "mencatat"
    mahasiswa ||--o{ presensi : "melakukan"
    mahasiswa ||--o{ wajah_mahasiswa : "mendaftarkan"
    mahasiswa ||--o{ pengajuan_izin : "mengajukan"
    sesi_presensi ||--o{ pengajuan_izin : "untuk sesi"
    mahasiswa ||--o{ log_percobaan : "mencoba"
    sesi_presensi ||--o{ log_percobaan : "pada sesi"
    presensi ||--o{ log_koreksi : "dikoreksi"
    users ||--o{ log_koreksi : "oleh"
    users ||--o{ presensi : "dikoreksi_oleh"
```

## Penjelasan relasi

| Relasi | Jenis | Keterangan |
| --- | --- | --- |
| users - mahasiswa / dosen | 1 ke 0..1 | Satu akun login menunjuk paling banyak satu mahasiswa atau satu dosen. Kaprodi disimpan di tabel `dosen` dengan `prodi_id` terisi. |
| prodi - kelas | 1 ke banyak | Satu prodi punya banyak kelas. |
| kelas - mahasiswa | 1 ke banyak | Satu kelas berisi banyak mahasiswa. |
| mata_kuliah, kelas, dosen - jadwal | banyak ke 1 | Jadwal menggabungkan satu mata kuliah, satu kelas, dan satu dosen pada hari dan jam tertentu. |
| jadwal - sesi_presensi | 1 ke banyak | Satu jadwal punya banyak pertemuan. Pasangan `jadwal_id` dan `pertemuan_ke` bersifat UNIQUE. |
| sesi_presensi - presensi | 1 ke banyak | Pasangan `sesi_id` dan `mahasiswa_id` bersifat UNIQUE, jadi satu mahasiswa hanya tercatat sekali per sesi. |
| mahasiswa - wajah_mahasiswa | 1 ke banyak | Riwayat pendaftaran wajah. Hanya status `disetujui` dipakai untuk pencocokan. |
| presensi - log_koreksi | 1 ke banyak | Setiap koreksi manual dosen menambah satu baris log. |

## Aturan penghapusan (foreign key)

- `ON DELETE CASCADE`: data turunan ikut terhapus, misalnya presensi, wajah, pengajuan izin, dan log percobaan bila induknya dihapus.
- `ON DELETE SET NULL`: `dosen.prodi_id`, `presensi.dikoreksi_oleh`, dan `log_koreksi.oleh` menjadi kosong bila induknya dihapus, sehingga riwayat tidak hilang.
- Tanpa aturan (RESTRICT): `kelas`, `mahasiswa.kelas_id`, dan `jadwal` tidak bisa menghapus induk yang masih dipakai.

## Logbook Tugas Akhir PBO

Proyek: Web Manajemen Kos-kosan
Mata Kuliah: Pemrograman Berorientasi Objek (PBO)
Kelas: A
Dosen Pengampu: Asrarul Ikram Abu Uwais

## Anggota Kelompok

- Khoirul fadlin, NIM: 60200125049
- Ahmad Afif, NIM: 60200125078
- Regina Anugrah Faizma, NIM: 60200125151

## Deskripsi Proyek

Proyek ini membangun aplikasi manajemen kos-kosan berbasis REST API menggunakan Laravel, dengan pengujian endpoint memakai Apidog dan tampilan web sebagai fitur tambahan (bonus). Aplikasi mengelola data kamar, penghuni, tagihan bulanan, dan pembayaran, dengan dua peran pengguna: admin dan penghuni. Proyek menerapkan konsep OOP seperti Abstraction, Inheritance, Polymorphism, Encapsulation, Association, dan pemisahan logika bisnis ke dalam Service.

## Tahapan Pengerjaan dan Status (per 1 Desember 2026)

- Tahap 0: Setup Laravel, API, tes /ping. Status: selesai.
- Tahap 1: Database dan migration. Status: selesai.
- Tahap 2: Enum, abstract Kamar, KamarStandar, KamarVIP. Status: selesai.
- Tahap 3: Model Penghuni dan relasi ke Kamar. Status: selesai.
- Tahap 3: Model Tagihan, Pembayaran, dan relasi. Status: belum.
- Tahap 4: Service (check-in/check-out, denda, tagihan, jatuh tempo). Status: sebagian (PenghuniService selesai).
- Tahap 5: Controller, route, autentikasi 2 peran. Status: belum.
- Tahap 6: Seeder dan pengujian Apidog. Status: belum.
- Tahap 7: Web (bonus). Status: belum.

## Pembagian Tugas

Prinsipnya, satu orang memegang satu modul dari model sampai endpoint, supaya file yang diubah tidak bentrok dan setiap anggota bisa menjelaskan modulnya secara utuh.

Irul (ketua) - modul Kamar dan Akun
Pekerjaan: finalisasi Tahap 2, KamarController (CRUD kamar), login dan role admin/penghuni, review dan merge.
Konsep OOP: Abstraction, Inheritance, Polymorphism, Encapsulation.

Ahmad Afif - modul Penghuni
Pekerjaan: model Penghuni dan relasi ke Kamar, PenghuniService (check-in, check-out, ubah status kamar), PenghuniController.
Konsep OOP: Association, Encapsulation, pemisahan Service.

Regina Anugrah Faizma - modul Tagihan dan Pembayaran
Pekerjaan: model Tagihan dan Pembayaran, TagihanService (terbitkan tagihan bulanan, denda, status terlambat), PembayaranController, kuitansi.
Konsep OOP: Polymorphism ringan pada perhitungan, Enum StatusBayar, Service.

## Urutan Kerja

Tagihan butuh Penghuni, dan Penghuni butuh Kamar. Maka:

1. Ketua mem-push fondasi dan Tahap 2 terlebih dahulu.
2. Afif dan Regina bisa mulai paralel karena tabel sudah ada di migration. Regina memakai data penghuni dummy lewat seeder tanpa menunggu kode Afif.
3. Seluruh anggota bertemu sebentar untuk menyepakati nama method antar-modul, contohnya Penghuni::tagihans() dan Tagihan::pembayarans().

## Aturan Kerja Git

- Tidak ada yang commit langsung ke main. Setiap anggota memakai branch masing-masing: feat/kamar (Irul), feat/penghuni (Afif), feat/tagihan-pembayaran (Regina).
- Sebelum mulai bekerja setiap hari, jalankan git pull origin main.
- Selesai satu fitur: push branch, buka Pull Request di GitHub, lalu ketua me-review dan merge.
- Titik rawan konflik adalah routes/api.php. Tambahkan route di blok masing-masing dengan komentar pemisah, dan jangan mengubah baris milik orang lain.
- Pesan commit memakai awalan feat:, fix:, atau chore:.

## Catatan Kegiatan

1. 23 November 2026 - Menentukan topik dan fitur aplikasi manajemen kos-kosan. Dikerjakan: semua anggota. Hasil: topik dan daftar fitur disepakati.

2. 24 November 2026 - Setup Laravel, API, dan tes /ping (Tahap 0). Dikerjakan: Irul. Hasil: setup selesai.

3. 24 November 2026 - Perancangan database dan migration (Tahap 1). Dikerjakan: Irul. Hasil: migration berhasil dijalankan.

4. 24 November 2026 - Diskusi pembagian modul, aturan Git, dan aturan paham kode; menyiapkan kode Tahap 2 (Enum, abstract Kamar, KamarStandar, KamarVIP). Dikerjakan: semua anggota. Hasil: pembagian modul dan alur kerja disepakati, kode Tahap 2 siap dipasang. Kendala: kode Tahap 2 perlu dipasang dan diuji sebelum di-push.

5. 26 November 2026 - Implementasi fondasi OOP kamar dan model Penghuni (Tahap 2 & 3 sebagian). Dikerjakan: Irul. Hasil: `Kamar` abstrak, `KamarStandar`, `KamarVIP`, enum (`StatusKamar`, `TipeKamar`, `StatusBayar`), migration, dan model `Penghuni` beserta relasi ke kamar tersimpan di `main`.

6. 28 November 2026 - Pengerjaan modul Penghuni oleh Afif (branch `feat/penghuni`). Dikerjakan: Ahmad Afif (dengan bantuan AI assistant). Hasil: dibuat `app/Services/PenghuniService.php` dengan `checkIn()` dan `checkOut()`; kamar diambil lewat `Kamar::cari()`; perubahan status lewat `tandaiTerisi()`/`tandaiTersedia()` (encapsulation); tiap operasi memakai DB transaction.

7. 28 November 2026 - Pengujian PenghuniService via Tinker. Dikerjakan: Ahmad Afif. Hasil tes lolos: check-in kamar tersedia berhasil & status jadi `Terisi`; check-in ulang ke kamar sama ditolak + rollback; `$penghuni->kamar` mengembalikan `KamarStandar`/`KamarVIP`; check-out mengembalikan `Tersedia`; check-out dua kali ditolak.

8. 28 November 2026 - Perbaikan tambahan dari review teman kelompok. Dikerjakan: Ahmad Afif. Hasil: `checkIn()` sekarang menolak id kamar tidak ada (mis. 999) dengan `InvalidArgumentException` pesan jelas "Kamar dengan id ... tidak ditemukan." dan rollback bersih, bukan fatal PHP. Tes tambahan lolos.

9. 28 November 2026 - PR modul Penghuni dibuka. Dikerjakan: Ahmad Afif. Hasil: PR #1 (`feat/penghuni` -> `main`) dibuka, menunggu review/merge Irul. Backup lokal dibuat (`kos-app-backup`, tag `backup/pre-afif`).

## Bukti Pendukung
- Tautan repository GitHub: (https://github.com/khoirulfadlin41-commits/kos-app)

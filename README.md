# backend-encrypt-main2

Web tool sederhana untuk:
1) upload PDF,
2) menambahkan watermark tile pada setiap halaman,
3) mengenkripsi PDF dengan password,
4) mengunduh hasil akhir.

Project ini memakai arsitektur ringan: **frontend HTML+JS** (`index.php`) + **backend PHP** (`encrypt.php`).

---

## Tujuan Project

- Menambahkan watermark visual ke semua halaman PDF.
- Menjaga output tetap bisa dibuka normal, dengan opsi proteksi password.
- Memberi UX yang jelas lewat progress bar saat proses berjalan.

---

## Stack & Dependency

### Frontend (client-side)
- `pdf.js` (render halaman PDF ke canvas)
- `jsPDF` (membangun ulang PDF hasil watermark)
- `Bootstrap 5` (UI)

### Backend (server-side)
- PHP
- `tecnickcom/tcpdf`
- `setasign/fpdi`

Dependensi backend didefinisikan di `composer.json`.

---

## Struktur File Penting

- `index.php` → UI, upload PDF, proses watermark, progress bar, kirim ke backend.
- `encrypt.php` → menerima PDF sementara dari frontend, menyalin halaman via FPDI, menerapkan password protection, lalu return PDF.
- `watermark.png` → aset watermark yang di-tile ke seluruh halaman.
- `watermark_example.png` → contoh target tampilan watermark (referensi visual).

---

## Alur Kerja End-to-End

1. User pilih file PDF di `index.php`.
2. `pdf.js` memuat dokumen dan jumlah halaman.
3. Tiap halaman dirender ke `<canvas>`.
4. Watermark `watermark.png` digambar berulang (tile) sesuai `WATERMARK_STYLE`.
5. Canvas dikonversi ke JPEG terkompresi.
6. `jsPDF` menyusun halaman-halaman hasil menjadi PDF baru.
7. PDF sementara dikirim via `fetch` POST ke `encrypt.php`.
8. `encrypt.php` menyalin isi PDF (FPDI), lalu set protection (jika password diisi).
9. Backend mengembalikan blob PDF terenkripsi untuk didownload user.

---

## Konfigurasi yang Sering Dituning

### 1) Watermark style (`index.php`)
Objek: `WATERMARK_STYLE`

- `widthRatio` → ukuran watermark relatif ke lebar halaman.
- `gapXRatio` / `gapYRatio` → jarak antar tile (horizontal/vertikal).
- `opacity` → transparansi watermark (`0` s/d `1`).
- `angleDeg` → sudut rotasi tile watermark.
- `offsetXRatio` / `offsetYRatio` → geser titik awal pola tile.
- `staggerRows` → geser selang-seling baris (pola zig-zag).

### 2) Output PDF compression (`index.php`)
Objek: `PDF_OUTPUT_STYLE`

- `renderScale` → skala render halaman (lebih kecil = file lebih kecil).
- `imageType` → format image (`JPEG`).
- `imageQuality` → kualitas JPEG (`0..1`).
- `imageCompression` → mode kompresi `jsPDF` (`FAST`/`MEDIUM`/`SLOW`).

> Catatan: Ukuran file output paling dipengaruhi oleh `renderScale` dan `imageQuality`.

---

## Endpoint Contract

### `POST /encrypt.php`

#### FormData input
- `pdf` (required): file PDF sementara dari frontend.
- `password` (optional): password user PDF.
- `filename` (optional): nama dasar file output.

#### Response
- `200 application/pdf` (blob file hasil)
- `4xx/5xx text/plain` saat error

---

## Cara Menjalankan Lokal

1. Install dependency PHP:
   ```bash
   composer install
   ```
2. Jalankan web server PHP dari root project:
   ```bash
   php -S localhost:8000
   ```
3. Buka:
   ```
   http://localhost:8000/index.php
   ```

---

## Catatan AI Agent (Penting)

Jika kamu AI agent yang akan mengubah project ini:

- Fokus perubahan UI/proses klien di `index.php`.
- Fokus enkripsi/proses output server di `encrypt.php`.
- Jangan ubah contract `FormData` (`pdf`, `password`, `filename`) tanpa update kedua sisi.
- Jaga kompatibilitas `fetch(...).blob()` dan header PDF response di backend.
- Saat tuning ukuran file, ubah `PDF_OUTPUT_STYLE` dulu sebelum menyentuh flow backend.
- Saat tuning pola watermark, ubah `WATERMARK_STYLE` dulu sebelum mengubah algoritma tile.

### Invariant yang harus tetap benar
- File tetap bisa didownload setelah proses selesai.
- Progress bar tetap update dari awal sampai 100%.
- Jika password kosong dan opsi password nonaktif, backend tidak memaksa proteksi.
- Jika terjadi error backend, frontend menampilkan pesan error (bukan silent fail).

---

## Troubleshooting Cepat

- **Output PDF membesar drastis**
  - Turunkan `renderScale` (mis. `1.0 -> 0.9`)
  - Turunkan `imageQuality` (mis. `0.72 -> 0.60`)
  - Naikkan `imageCompression` ke `SLOW`

- **Watermark terlalu menumpuk**
  - Naikkan `gapXRatio`/`gapYRatio`
  - Nonaktifkan `staggerRows`

- **Watermark terlalu samar/tegas**
  - Ubah `opacity`.

- **Upload gagal / file kosong di backend**
  - Cek batas `post_max_size` dan `upload_max_filesize` di `php.ini`.

---

## Improvement Backlog (opsional)

- Preset kualitas output: `High Quality`, `Balanced`, `Small Size`.
- ETA di progress bar.
- Preview live pengaturan watermark sebelum proses final.
- Pemisahan JS dari `index.php` ke file `assets/app.js` untuk maintainability.


# MyFlipbook

MyFlipbook adalah aplikasi flipbook interaktif berbasis web untuk kebutuhan pengelolaan dan distribusi dokumen digital di lingkungan internal kantor. Aplikasi mengubah PDF menjadi buku digital interaktif serta mendukung audio dan video yang disimpan secara lokal pada server.

## Fitur Utama

- Login, register, dashboard, dan manajemen folder serta buku.
- Upload PDF, thumbnail, dan flipbook reader dengan efek membalik halaman.
- Anotasi, drawing tools, undo, dan redo.
- Proteksi buku menggunakan password.
- Pengaturan izin download PDF.
- Audio hotspot MP3 dengan drag and drop.
- Video hotspot MP4 lokal dengan drag and drop dan pengaturan ukuran.
- Share link, regenerate link, dan embed iframe.
- Shared reader tanpa menu editor.

## Tech Stack

| Teknologi | Keterangan |
| --- | --- |
| Laravel 10 | Backend |
| PHP 8.1.10 | Versi pengembangan |
| MySQL | Database |
| Blade & Bootstrap 5 | Antarmuka |
| JavaScript & Vite | Frontend dan asset bundling |
| PDF.js (`pdfjs-dist`) | Rendering PDF |
| StPageFlip (`page-flip`) | Efek flipbook |

## Prasyarat

Pastikan sudah tersedia:

- PHP 8.1 atau versi kompatibel dengan `composer.lock`.
- Composer 2.
- MySQL atau MariaDB yang kompatibel.
- Node.js dan npm yang kompatibel dengan versi Vite pada `package.json`.
- Git.
- Laragon, XAMPP, atau lingkungan PHP lokal lainnya (opsional).
- Ekstensi PHP yang diperlukan Composer/Laravel, termasuk PDO MySQL, OpenSSL, Fileinfo, Mbstring, XML, dan GD untuk pemeriksaan thumbnail.

## Petunjuk Instalasi

### 1. Clone repository

Ganti URL berikut dengan URL repository MyFlipbook yang sebenarnya.

```bash
git clone https://github.com/IrghimKurniawan/myflipbook.git
cd myflipbook
```

### 2. Install dependency

```bash
composer install
npm ci
```

Jika repository belum memiliki `package-lock.json`, gunakan `npm install` sebagai pengganti `npm ci`.

### 3. Buat file environment

Windows (Command Prompt):

```cmd
copy .env.example .env
```

Windows (PowerShell):

```powershell
Copy-Item .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

### 4. Generate application key

```bash
php artisan key:generate
```

Lakukan pada instalasi baru. Jangan mengganti application key server yang sudah digunakan tanpa memahami dampaknya terhadap sesi dan data terenkripsi.

### 5. Konfigurasi database

Aktifkan MySQL, lalu buat database bernama `flipbook` melalui phpMyAdmin, HeidiSQL, atau SQL:

```sql
CREATE DATABASE flipbook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan konfigurasi `.env`:

```dotenv
APP_NAME=MyFlipbook
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipbook
DB_USERNAME=root
DB_PASSWORD=
```

Port, username, dan password di atas hanya contoh konfigurasi lokal. Gunakan konfigurasi database masing-masing.

### 6. Jalankan migration

```bash
php artisan migrate
```

Jangan menggunakan `migrate:fresh` pada database yang sudah berisi data karena perintah tersebut menghapus seluruh tabel. Buat akun pertama melalui halaman Register.

### 7. Siapkan PDF.js worker

Pastikan file `public/vendor/pdfjs/pdf.worker.min.mjs` tersedia. Jika belum, salin worker dari dependency `pdfjs-dist` yang sudah terpasang.

Windows (PowerShell):

```powershell
New-Item -ItemType Directory -Force public/vendor/pdfjs
Copy-Item node_modules/pdfjs-dist/build/pdf.worker.min.mjs public/vendor/pdfjs/pdf.worker.min.mjs -Force
```

Linux/macOS:

```bash
mkdir -p public/vendor/pdfjs
cp node_modules/pdfjs-dist/build/pdf.worker.min.mjs public/vendor/pdfjs/pdf.worker.min.mjs
```

Versi worker harus sama dengan versi PDF.js yang digunakan aplikasi. Jika nama atau lokasi file berbeda, periksa versi dependency dan sesuaikan dengan konfigurasi `workerSrc` pada `flipbook.js` dan `shared-reader.js`.

Pastikan juga `public/css/studio.css`, `public/css/shared-reader.css`, dan `public/favicon.svg` tersedia pada repository.

### 8. Bersihkan cache Laravel

```bash
php artisan optimize:clear
```

### 9. Jalankan aplikasi

Buka dua terminal dari folder project.

Terminal 1 — Laravel:

```bash
php artisan serve
```

Terminal 2 — Vite:

```bash
npm run dev
```

Akses aplikasi melalui `http://127.0.0.1:8000`.

## Konfigurasi Upload File

Periksa lokasi konfigurasi PHP dengan `php --ini`. Sesuaikan `php.ini` yang digunakan server web agar batas upload memenuhi kebutuhan aplikasi. Contoh untuk PDF hingga 1 GiB dan audio/video hingga 100 MiB:

```ini
upload_max_filesize = 1024M
post_max_size = 1100M
max_execution_time = 300
max_input_time = 300
```

Restart PHP/server setelah mengubah konfigurasi. Batas aktual mengikuti validasi Laravel, konfigurasi PHP, dan batas request web server. Gunakan MP4 dengan codec H.264/AAC untuk kompatibilitas browser yang baik.

## Private Storage

PDF, audio, video, dan thumbnail disimpan pada disk lokal Laravel, bukan folder publik.

```text
storage/app/private/
├── books/
├── book-thumbnails/
├── book-audios/
└── book-videos/
```

Pastikan proses PHP memiliki izin membaca dan menulis ke `storage/` serta `bootstrap/cache/`. Tidak perlu membuat symbolic link publik untuk file privat tersebut. Akses file harus melalui controller dengan pemeriksaan izin, password, dan share token.

## Cara Penggunaan

1. Register dan login ke MyFlipbook.
2. Buat folder bila diperlukan, kemudian upload PDF.
3. Buka Studio dan tunggu proses rendering buku selesai.
4. Atur password dan izin download sesuai kebutuhan.
5. Tambahkan audio MP3 atau video MP4 pada halaman yang diinginkan.
6. Aktifkan Edit Hotspot Position untuk menggeser ikon, lalu nonaktifkan untuk memutar media.
7. Buka menu Share, aktifkan Share Link, lalu salin link atau embed code.
8. Uji link melalui jendela Incognito untuk memastikan akses pengunjung berfungsi.

## Akses Melalui Jaringan Lokal Kantor

Untuk pengujian LAN, cari IP komputer server dengan `ipconfig` (Windows) atau perintah jaringan sesuai sistem operasi. Contoh IP: `192.168.1.10`.

Ubah `.env`:

```dotenv
APP_URL=http://192.168.1.10:8000
```

Hentikan Vite development server, kemudian jalankan:

```bash
npm run build
php artisan optimize:clear
php artisan serve --host=0.0.0.0 --port=8000
```

Jika `public/hot` tertinggal setelah Vite dihentikan, hapus file tersebut. Pastikan firewall hanya mengizinkan akses dari jaringan yang dikehendaki. Buka Studio menggunakan alamat LAN agar link yang dihasilkan dapat diakses oleh komputer lain.

Akses dari komputer lain pada jaringan yang sama: `http://192.168.1.10:8000` (ganti dengan IP server yang sebenarnya).

Untuk deployment production, gunakan Apache/Nginx dengan document root `public/`, HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, kredensial database yang aman, dan pembatasan akses jaringan kantor/VPN. Jangan gunakan `php artisan serve` sebagai server production.

## Embed Flipbook

Aktifkan Share Link di Studio, kemudian salin kode iframe yang dihasilkan. Contoh:

```html
<iframe
    src="https://flipbook.kantor.example/share/TOKEN_BUKU"
    width="100%"
    height="650"
    style="border: 0;"
    loading="lazy"
    allowfullscreen>
</iframe>
```

Secara default, embedding hanya diizinkan dari origin yang sama. Jika portal kantor memiliki origin berbeda, sesuaikan allowlist pada `.env`:

```dotenv
MYFLIPBOOK_FRAME_ANCESTORS="'self' https://portal.kantor.example"
```

Ganti domain contoh dengan alamat portal sebenarnya, lalu jalankan `php artisan optimize:clear`. Uji session cookie dan password dalam iframe; browser dapat membatasi cookie lintas situs. Jangan menonaktifkan CSRF.

## Troubleshooting

| Masalah | Solusi |
| --- | --- |
| Route atau view tidak ditemukan | Jalankan `php artisan optimize:clear` dan periksa route/nama file. |
| Database connection refused | Pastikan MySQL aktif dan konfigurasi `.env` sesuai. |
| Vite manifest not found | Jalankan `npm run dev` atau `npm run build`. |
| PDF worker gagal dimuat | Periksa file worker dan kesesuaian versi `pdfjs-dist`. |
| Shared reader berantakan | Pastikan `public/css/shared-reader.css` tersedia dan berhasil dimuat. |
| Upload gagal karena ukuran | Periksa validasi Laravel, `php.ini`, dan batas web server. |
| Video tidak dapat diputar | Periksa file MP4, codec, dan endpoint media. |
| Share link tidak dapat diakses komputer lain | Gunakan IP/domain server, bukan localhost, dan periksa firewall. |

## Catatan Keamanan dan Performa

- Jangan commit `.env`, kredensial, atau dokumen internal kantor ke Git.
- Share link memberikan akses kepada pemegang link yang dapat menjangkau server. Gunakan password dan pembatasan jaringan untuk dokumen sensitif.
- Menonaktifkan download membatasi endpoint unduhan resmi, bukan mencegah seluruh bentuk penyalinan atau tangkapan layar.
- Audio dan video disimpan lokal; untuk mode offline penuh, pastikan seluruh asset Studio yang masih menggunakan CDN juga dipindahkan ke lokal.
- PDF dengan ratusan halaman dapat membutuhkan waktu dan memori yang cukup besar karena reader saat ini merender seluruh halaman. Lazy rendering merupakan pengembangan berikutnya.
- Cadangkan database dan private storage secara berkala.

---

**MyFlipbook — Internal Interactive Digital Publishing Platform**

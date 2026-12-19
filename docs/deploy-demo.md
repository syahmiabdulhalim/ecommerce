# Deploy demo ke ecommerce.syahmilab.my

Panduan deploy kedai demo (mod `demo`). Semua nilai di bawah ialah contoh; gantikan dengan nilai sebenar di pelayan. Jangan commit `.env`.

## Keperluan pelayan

- PHP 8.3 dengan sambungan: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` (dengan sokongan WebP), `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL atau MariaDB (database kosong + pengguna khas).
- Composer 2.
- Node.js (LTS) dan npm, untuk `npm run build` sahaja.
- Web server (Nginx/Apache) dengan document root ke folder `public/`.
- HTTPS aktif (lihat bahagian HTTPS).

## Pemasangan kali pertama

1. Salin kod ke pelayan dan masuk ke folder aplikasi.
2. Salin `.env.example` ke `.env`, kemudian isi:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ecommerce.syahmilab.my

STORE_MODE=demo

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<nama_database>
DB_USERNAME=<pengguna_database>
DB_PASSWORD=<kata_laluan_database>

QUEUE_CONNECTION=sync
SESSION_DRIVER=database
CACHE_STORE=database

# IP reverse proxy yang dipercayai (senarai dipisah koma, atau *); kosong jika tiada proxy
TRUSTED_PROXIES=<ip_proxy>
```

Email tidak diperlukan (tiada notifikasi email); `MAIL_*` boleh dibiarkan lalai.

3. Pasang dependency dan bina aset:

```sh
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate   # kali pertama sahaja; jangan jalankan lagi selepas itu
```

4. Database dan data:

```sh
php artisan migrate --force
php artisan db:seed --class=TemplateStoreSeeder
php artisan storage:link
```

5. Akaun platform (halaman peribadi `/platform` untuk pemilik agensi):

```sh
php artisan platform:admin you@example.com
```

Arahan ini minta kata laluan (minimum panjang dikuatkuasakan). Guna `--generate` untuk jana kata laluan rawak yang dipaparkan sekali:

```sh
php artisan platform:admin you@example.com --generate
```

Menjalankan semula untuk email sama mengemas kini pengguna yang sama.

6. Cron (jalankan penjadual setiap minit; `demo:prune` berjalan setiap jam dan memadam kedai demo tamat 24 jam):

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

7. Cache untuk produksi:

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Nota: mod (`STORE_MODE`) dibekukan semasa `route:cache`. Cache route mesti dibuat selepas `.env` muktamad pada pelayan ini.

## HTTPS

Pasang sijil (contoh Let's Encrypt) dan paksa HTTP ke HTTPS di web server. Jika di belakang reverse proxy/CDN, isi `TRUSTED_PROXIES` supaya IP klien dan skema `https` dikesan betul (had kadar dan URL bertandatangan bergantung pada ini). `APP_URL` mesti `https://`.

## Kemas kini

```sh
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jangan jalankan semula `key:generate` atau `TemplateStoreSeeder` kecuali memang mahu set semula kedai templat.

## Semakan

Semakan manual pada telefon Android sebenar (Chrome, DevTools throttling "Slow 3G") dan WhatsApp sebenar. Dilakukan oleh manusia; lajur hasil dibiarkan kosong sehingga disemak.

| # | Keadaan UI (Req 21) | Apa disemak | Hasil | Tarikh | Catatan |
|---|---|---|---|---|---|
| 1 | Loading | Skeleton/penunjuk muncul pada Slow 3G, tiada halaman kosong | | | |
| 2 | Empty | Troli kosong, kategori kosong, tiada order | | | |
| 3 | No results + 404 | Carian tiada hasil; URL tidak wujud papar 404 mesra | | | |
| 4 | Error | Ralat borang di sebelah medan; rangkaian dimatikan semasa checkout, cuba semula tanpa order berganda | | | |
| 5 | Success | Order berjaya, halaman order placed dan redirect WhatsApp | | | |
| 6 | Out of stock / disabled | Produk habis stok / butang dinyahaktif dengan mesej jelas | | | |
| 7 | Payment pending | Order belum disahkan papar status menunggu bayaran dalam Track Order | | | |
| 8 | Pratonton pautan WhatsApp | Tampal `/` dan satu halaman produk dalam WhatsApp: gambar + tajuk keluar | | | |

# Design: Demo Gambia atas enjin core

**Tarikh:** 19 Disember 2026
**Status:** Menunggu kelulusan Syahmi (semakan builder selesai)
**Keperluan penuh:** `docs/requirements/2026-12-18-full-requirements.md` (dirujuk sebagai "Req §N"). Bila design ini bercanggah dengan dokumen keperluan, design ini menang untuk fasa ini.

## 1. Tujuan dan sebab

Bina enjin ecommerce core (Req §5.1) dan jadikan demo Gambia pertama di atasnya. Demo ini alat jualan: Syahmi hantar satu pautan melalui WhatsApp kepada pemilik kedai di Gambia, dan mereka cuba sendiri di telefon tanpa penerangan. Belum ada klien. Kejayaan diukur dengan satu soalan: adakah pemilik kedai yakin untuk membayar selepas mencuba?

Demo dibina atas enjin sebenar, bukan mockup. Semua kerja demo terus menjadi core yang akan dipasang untuk klien pertama.

## 2. Matlamat, bukan matlamat, anti-matlamat

**Matlamat**
- Semua core Req §5.1, untuk pasaran Gambia (GMD, English, zon Greater Banjul/Kombo contoh, COD/Wave/Afrimoney/QMoney/bank sebagai arahan manual).
- Prospek buka pautan dan dapat kedai demo sendiri yang bersih: storefront dan admin yang boleh dicuba sepenuhnya (tambah produk, ubah stok, tukar status order, ubah settings), tanpa nampak perubahan prospek lain.
- Advantage Req §4 nampak dalam demo, tanpa menamakan pesaing.

**Bukan matlamat (fasa ini)**
- Kedai Malaysia / RM, Bahasa Melayu, dan togol dua pasaran (Req §3.4, §23 togol). Config mesti membolehkan kedai RM ditambah kemudian tanpa ubah kod teras, tetapi tiada kedai RM dibina sekarang.
- Semua ciri grow dan later (Req §5.2, §5.3): Mod B, Mod C, kupon, invois PDF, review sebenar, import CSV, notifikasi email.
- Pemasangan untuk klien sebenar, deploy skrip klien, handover.

**Anti-matlamat (gagal walaupun berfungsi)**
- Prospek nampak atau ubah data kedai demo prospek lain.
- Demo boleh dikelirukan dengan kedai sebenar: order sampai ke nombor WhatsApp sebenar, nombor bayaran nampak sebenar, review/rating rekaan tanpa label.
- Berat atau lambat atas 3G dan Android murah.
- Pratonton pautan WhatsApp kosong (tiada gambar/tajuk) bila Syahmi atau prospek kongsi pautan.

## 3. Kekangan

- Stack: Laravel, MySQL, Vue. Seorang pembangun menyelenggara.
- Wang integer unit terkecil; harga/stok/jumlah dikira server; snapshot order (Req §6).
- Semua jadual teras ada `store_id` (Req §24).
- Demo diterbit ke pautan awam hanya selepas Syahmi luluskan versi tersebut (Req §23).
- Projek bermula dari folder kosong; demo GMD/RM terdahulu yang disebut dalam Req tidak digunakan sebagai asas.

## 4. Pendekatan yang dipertimbang

### 4.1 Kedai berasingan untuk setiap prospek

| Pendekatan | Untung | Rugi |
| --- | --- | --- |
| **A. Satu database, setiap kedai demo dibezakan dengan `store_id` unik dan ref code** — dipilih Syahmi | Sejajar dengan rancangan multi-tenant; join antara jadual mudah; satu database untuk diurus | Setiap query mesti ditapis ikut `store_id`; satu tapisan terlepas boleh bocorkan data prospek lain; salin data contoh merentas jadual berkait perlu teliti |
| B. Satu database untuk setiap prospek | Kod enjin kekal satu kedai; padam = buang database; risiko bocor rendah | Server perlu kebenaran cipta database; logik tukar sambungan |
| C. Demo frontend sahaja (data dalam pelayar) | Paling murah | Bukan enjin sebenar, kerja dibuang; bercanggah dengan tujuan |

**Dipilih: A**, oleh Syahmi, kerana ia sama dengan arah multi-tenant dalam Req dan memudahkan join. Kawalan risiko bocor di §5.2.

### 4.2 Storefront

| Pendekatan | Untung | Rugi |
| --- | --- | --- |
| Vue SPA + API (ikut Req §25) | Satu gaya frontend | Pratonton WhatsApp/Open Graph tidak berfungsi tanpa HTML server; SEO lemah; JS berat atas 3G |
| Inertia + Vue dengan SSR | Semua Vue; pratonton berfungsi | Perlu proses Node di server |
| **Blade server-rendered + sedikit Vue (troli, quick add, varian, checkout)**; admin Vue penuh — dipilih Syahmi | Paling ringan atas 3G; Open Graph dan SEO terus berfungsi; hosting murah memadai | Dua gaya templat (Blade untuk storefront, Vue untuk admin) |

**Dipilih: Blade + sedikit Vue untuk storefront, Vue penuh untuk admin.** Ini menggantikan "Vue.js storefront" dalam Req §25.

## 5. Bagaimana — keputusan

### 5.1 Diputuskan Syahmi
- Demo Gambia dahulu; Malaysia kemudian.
- Prospek terima pautan WhatsApp dan cuba sendiri; demo mesti faham tanpa penerangan.
- Admin boleh dicuba sepenuhnya, menggunakan akaun test.
- Setiap prospek dapat kedai bersih sendiri.
- Satu database; kedai dibezakan dengan id unik (`store_id`) dan ref code.
- Skop demo pertama: semua core Req §5.1.
- Storefront Blade + sedikit Vue; admin Vue.
- **Order WhatsApp demo pergi ke nombor prospek sendiri.** Selepas "Order melalui WhatsApp", demo papar pratonton mesej order dengan satu medan: "Masukkan nombor WhatsApp anda untuk terima order ini seperti owner kedai". Nombor disimpan ke settings kedai demo itu, kemudian `wa.me` dibuka ke nombor tersebut (mesej kepada diri sendiri). Tiada order ke nombor SyahmiLab atau nombor sebenar lain. Order tetap direkod dalam admin kedai demo.
- **Jejak prospek ringan.** Pautan yang Syahmi hantar boleh membawa tag `?p=<nama>`, disimpan pada kedai demo yang dicipta. Satu halaman super-admin SyahmiLab (dilindungi log masuk SyahmiLab, berasingan daripada akaun Owner demo) menyenaraikan setiap kedai demo: tag, ref code, masa dicipta, aktiviti terakhir, bilangan produk dan bilangan order — dikira terus daripada data sedia ada, tiada sistem penjejakan peristiwa.
- **Hosting:** demo di `ecommerce.syahmilab.my`. Sistem hanya bergantung pada cron (Laravel scheduler) — tiada queue worker wajib; queue driver `sync` secara lalai dan boleh ditukar melalui config kemudian. Gambar diproses semasa muat naik. Jadi boleh jalan di cPanel atau VPS; cadangan untuk demo dan klien ialah VPS kecil.

### 5.2 Cadangan saya (Claude), belum dibantah — semak semasa membaca
- **Tapisan automatik:** setiap model berkaitan kedai guna global scope `store_id` (trait), bukan tapisan manual per query. Route model binding juga melalui scope ini.
- **Ujian pengasingan wajib:** ujian automatik yang membuktikan kedai A tidak boleh baca/ubah data kedai B melalui storefront, admin, API, atau id/slug yang diteka.
- **Ref code dalam URL:** contoh `ecommerce.syahmilab.my/s/K7P2QX/...` untuk storefront dan admin kedai demo, supaya prospek boleh kembali esok dan Syahmi tahu kedai mana yang dicuba. Ref code rawak, susah diteka, bukan id berjujukan.
- **Kedai dicipta bila prospek tekan butang "Mula demo"**, bukan bila pautan dibuka — supaya bot pratonton WhatsApp tidak mencipta kedai. Pautan utama yang dihantar Syahmi ialah halaman pengenalan demo dengan pratonton Open Graph.
- **Satu akaun Owner test per kedai demo**, dicipta bersama kedai, log masuk automatik dari halaman demo; kredensial dipapar kepada prospek jika perlu log masuk semula.
- **Hayat kedai demo 24 jam**, kemudian dipadam oleh tugas berjadual (semua rekod `store_id` itu dan fail gambar yang dimuat naik).
- **Had penciptaan kedai** setiap IP/tempoh, supaya pautan awam tidak boleh dipenuhi kedai sampah.
- **Kedai templat:** satu kedai contoh induk (seed) disalin untuk setiap prospek; gambar contoh dikongsi, tidak disalin fail, sehingga prospek gantikan.
- **Config untuk RM:** mata wang, bahasa, format telefon, zon dan kaedah bayaran datang dari `store_settings` dan data, supaya kedai RM nanti hanya seed baharu.
- **Mod sandbox demo sahaja:** laluan `/s/{ref}/`, butang "Mula demo", hayat kedai dan had penciptaan ialah satu modul demo yang dihidupkan melalui config. Klien sebenar kekal ikut Req §6: pemasangan dan database sendiri, kedai dikenal pasti melalui domain, modul demo dimatikan. Enjin teras menyelesaikan "kedai semasa" melalui satu resolver (domain atau ref code), dan semua URL, Open Graph dan sitemap dijana melaluinya.
- **Hayat 24 jam dikira dari aktiviti terakhir.** Pautan kedai yang sudah tamat memaparkan mesej "demo ini sudah tamat" dan butang untuk mula kedai demo baharu.
- **Peranan Owner/Staff/Viewer dibina dalam fasa ini** (Req §17.1, §31.8). Kedai demo diberi akaun Owner sahaja; prospek boleh cipta Staff/Viewer sendiri dalam admin untuk mencuba.
- **Pengesahan order ialah tindakan admin yang jelas** ("Sahkan order"). Ia memindahkan order WhatsApp daripada Menunggu bayaran ke status seterusnya, dan stok ditolak dalam transaksi pada ketika itu (Req §9.3). Pembatalan memulangkan stok.
- **Kedai demo `noindex`.** i18n disediakan dengan English sahaja supaya BM boleh ditambah kemudian.

## 6. Diserah kepada pembangun
- Versi Laravel/Vue, alat build, struktur folder, pakej pihak ketiga (dengan prinsip minimum).
- Reka bentuk visual tema demo dalam batas Req §7, §22.
- Kandungan katalog contoh Gambia (kategori Req §8), selagi berlabel contoh dan gambar berlesen.
- Butiran skema jadual berdasarkan Req §24, ditambah `ref_code` dan `expires_at` pada `stores`.
- Cara tunjuk tujuh keadaan UI dalam demo (Req §21).

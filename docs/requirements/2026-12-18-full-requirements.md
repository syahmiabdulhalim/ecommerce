# Full Requirements: Template SyahmiLab — Reusable Ecommerce

> Salinan dokumen keperluan penuh v1.0 (18 Disember 2026) seperti diberi Syahmi. Dalaman sahaja: Seksyen 30 (harga) mesti dibuang sebelum dihantar kepada klien. Rujuk design doc `docs/superpowers/specs/2026-12-19-demo-gambia-core-design.md` untuk keputusan yang menggantikan sebahagian dokumen ini bagi demo pertama.

**Versi:** 1.0 (18 Disember 2026)

**Status:** Draf dalaman untuk semakan Syahmi, belum diluluskan untuk dihantar kepada klien

Dokumen ini ialah keperluan penuh untuk satu enjin ecommerce boleh guna semula yang boleh dipasang untuk banyak klien di Malaysia, Gambia dan pasaran diaspora, tanpa menulis semula sistem dari kosong setiap kali. Setiap kedai klien dapat jenama, mata wang, bahasa, kawasan penghantaran dan cara bayaran sendiri melalui config dan data, bukan fork kod.

* **Asas dokumen:** Spesifikasi sedia ada `reusable-ecommerce-template-spec`, demo dua pasaran GMD/RM yang telah dibina, dan analisis tiga reference pasaran Gambia eBaaba, AfriXpress dan SangoPage. Setiap pain point yang ditemui pada reference tersebut ditukar menjadi requirement advantage dalam dokumen ini (Seksyen 4).
* **Stack:** Laravel (backend dan API), MySQL (database), Vue.js (storefront dan admin). Ini stack sedia ada SyahmiLab, diselenggara seorang pembangun.

---

## 1. Tujuan produk

1. **Satu enjin, banyak kedai.** Kod teras sama; perbezaan klien masuk melalui `store_settings`, tema dan data katalog.
2. **Boleh jual cepat.** Fasa core mesti boleh didemo dan dijual kepada klien kecil sebelum fasa seterusnya dibina.
3. **Ikut cara pasaran sebenar beli.** WhatsApp-first, telefon dahulu, bayaran tempatan (mobile money / COD di Gambia; FPX / e-wallet / bank di Malaysia), bukan andaian checkout kad Barat.
4. **Kepercayaan (trust) sebagai ciri.** Harga konsisten, caj penghantaran telus awal, butiran bayaran disahkan, polisi jelas - perkara yang reference pasaran gagal buat.
5. **Data dan akaun milik klien.** Domain, akaun gateway, nombor mobile money dan data pelanggan atas nama klien, bukan SyahmiLab.
6. **Tiada dakwaan palsu.** Demo berlabel DEMO, produk dan harga contoh berlabel, tiada review atau rating rekaan, tiada janji ranking Google.

## 2. Pengguna dan peranan

| Peranan | Siapa | Keperluan utama |
| --- | --- | --- |
| Pembeli tempatan | Pelanggan telefon bimbit, rangkaian perlahan | Cari produk, nampak harga dan caj hantar awal, order melalui WhatsApp atau checkout guest tanpa daftar akaun |
| Pembeli diaspora | Orang Gambia/Malaysia di luar negara order untuk keluarga | Bayar kad/gateway dari luar, penerima tempatan berasingan dengan nama, WhatsApp, kawasan dan landmark |
| Penerima | Keluarga di Banjul/Serekunda/Brikama atau Malaysia | Dihubungi melalui WhatsApp, sahkan alamat dan masa hantar, bayar COD jika dipilih |
| Owner | Pemilik kedai | Urus produk, stok, order, bayaran manual, penghantaran, laporan, settings - tanpa bantuan pembangun |
| Staff | Pekerja kedai | Produk dan order sahaja, tiada akses settings dan laporan kewangan penuh |
| Viewer | Akauntan atau rakan kongsi | Lihat sahaja (read-only) |
| SyahmiLab admin | Penyelenggara template | Pasang kedai baharu dari template, kemas kini teras, sokongan, backup dan restore |

## 3. Pasaran sasaran

### 3.1 Gambia (GMD)

* Mata wang GMD (dalasi), format harga jelas contoh `GMD 900` bukan simbol `D` sahaja dan bukan format Eropah `900,00 GMD` yang kabur setempat.
* Nombor telefon format `+220`, telefon/WhatsApp ialah identiti utama pembeli; email pilihan.
* Bayaran tempatan: cash on delivery (COD), Wave, Afrimoney (Africell Money), QMoney, bank transfer manual. Gateway kemudian: ModemPay (Seksyen 15.4).
* Kawasan penghantaran sebenar: Greater Banjul dan Kombo Banjul, Serekunda/Serrekunda, Bakau, Bakoteh, Kanifing, Brikama dan pekan sekitar yang klien sahkan. Jangan dakwa "seluruh Gambia" jika liputan cuma Kombo; senarai pekan dan caj mesti sama dengan kemampuan sebenar klien, termasuk upcountry hanya jika benar dihantar.
* Alamat tidak berstruktur: kawasan/pekan, landmark, nota alamat dan Plus Code pilihan menggantikan poskod wajib.
* Rangkaian 3G dan telefon Android murah ialah kes reka bentuk lalai, bukan kes tepi.

### 3.2 Malaysia (RM)

* Mata wang MYR/RM, bahasa Bahasa Melayu dan English.
* Bayaran: FPX, e-wallet, bank transfer manual, COD jika klien tawar; gateway tempatan pilihan klien (Seksyen 15.5).
* Penghantaran ikut zon negeri/bandar atau kurier; pickup di kedai sebagai pilihan.
* PDPA terpakai untuk data pelanggan (Seksyen 26).

### 3.3 Diaspora

* Pembeli di luar negara, penerima tempatan: borang penerima berasingan dan tersusun (bukan medan teks bebas wajib seperti AfriXpress).
* Paparan mata wang penukar anggaran untuk pembeli diaspora adalah ciri grow, dengan kadar dan nota "anggaran, caj sebenar dalam GMD/RM" - jumlah yang dicaj kekal mata wang kedai.
* Bayaran kad melalui gateway fasa kemudian; sebelum itu, order disahkan melalui WhatsApp dan bayaran manual yang dipersetujui.

### 3.4 Demo dua pasaran

Demo awam menunjukkan kedua-dua pasaran dalam satu laman: togol Gambia GMD / Malaysia RM menukar nama kedai contoh, mata wang dan harga contoh, kawasan penghantaran, kaedah bayaran dan bahasa English/BM. Ini alat jualan, bukan kedai sebenar (Seksyen 23).

## 4. Advantage daripada pain point reference

Setiap baris ialah masalah sebenar yang ditemui dalam analisis eBaaba (rating reference 4.5/10), AfriXpress (4/10) dan SangoPage Gambia (6/10, ancaman pesaing 3/10 hari ini), ditukar menjadi requirement. Demo dan template mesti tunjuk advantage ini secara nampak, tanpa menamakan pesaing kepada klien.

| Pain point reference | Requirement advantage template ini |
| --- | --- |
| Harga berbeza ikut halaman; harga sale lebih tinggi dari harga asal; hampir semua produk "diskaun" (eBaaba) | Satu sumber harga: kad, butiran produk, troli dan mesej order WhatsApp guna nilai sama. Sale hanya bila harga sale benar-benar lebih rendah (Seksyen 9.4) |
| Caj penghantaran sorok sampai checkout dan besar; dakwa seluruh negara tapi liputan terhad (eBaaba, AfriXpress) | Caj, masa, cut-off, pickup dan minimum order nampak sebelum checkout, ikut pekan/zon sebenar (Seksyen 13, 14) |
| Rating 0.0 (0) bintang kosong, tiada testimoni, claim No. 1 tanpa bukti (eBaaba) | Review hanya selepas penghantaran; rating disembunyikan bila tiada review; tiada claim tanpa bukti (Seksyen 18) |
| Halaman produk nipis, satu gambar, kod SKU bocor dalam description, tiada varian/waranti/returns (eBaaba, AfriXpress) | Butiran produk lengkap: galeri, varian, stok, penghantaran, bayaran, pemulangan dekat butang beli (Seksyen 10) |
| WhatsApp hampir tak nampak; share Facebook/X bukan WhatsApp (eBaaba, AfriXpress) | WhatsApp-first: butang terapung, tanya produk, kongsi produk, order siap isi (Seksyen 16) |
| Bayaran manual berisiko: nombor tanpa nama pemegang, tiada rujukan order, transfer ke nama peribadi tanpa nombor akaun (eBaaba, SangoPage) | Nama pemegang akaun, nombor disahkan, rujukan order wajib pada setiap arahan bayaran (Seksyen 15) |
| Kad sahaja, singkir pembeli mobile money tempatan (AfriXpress) | COD dan mobile money tempatan dahulu; kad/gateway sebagai lapisan tambahan (Seksyen 15) |
| Tiada FAQ, returns, delivery info, terms; contact tersorok; email Gmail/Outlook (eBaaba, AfriXpress) | Trust lengkap: alamat fizikal, waktu operasi, FAQ, pemulangan, keselamatan bayaran, contact di header/footer (Seksyen 19) |
| Katalog cetek: kategori tersorok belakang ikon, tiada filter, search campur hasil tak berkaitan, tiada quick add (eBaaba, AfriXpress) | Kategori berlabel penuh dengan kiraan, search, filter, sort, quick add, badge habis stok (Seksyen 9.5) |
| Troli bug: kuantiti terkunci, badge tak reset, checkout papar troli kosong, email dan poskod wajib (eBaaba, AfriXpress) | Troli boleh ubah kuantiti, badge tepat, guest checkout telefon dahulu, email pilihan, tiada poskod wajib (Seksyen 11, 12) |
| Minimum order kejutan di troli (AfriXpress) | Minimum dan progress free delivery nampak awal dalam troli (Seksyen 11) |
| Penerima diaspora dalam teks bebas wajib (AfriXpress) | Medan penerima tersusun: nama, WhatsApp, kawasan, landmark, Plus Code (Seksyen 12) |
| Had percuma jadi keseluruhan produk, Pro tak boleh dibeli dalam mata wang tempatan, bahasa Perancis bocor (SangoPage) | Tangga harga jujur dalam mata wang kedai, bahasa konsisten ikut pasaran, had dinyatakan awal (Seksyen 30) |
| Tiada bukti perdagangan tempatan, kedai contoh kosong 0 produk (SangoPage) | Demo dengan katalog contoh berlabel yang lengkap dan boleh dicuba, bukan halaman kosong (Seksyen 23) |
| Sisa app builder dedah Settings/Credits kepada pembeli; empty state jalan mati (AfriXpress) | Storefront bersih tanpa sisa admin; setiap empty/no-results state ada tindakan seterusnya (Seksyen 21) |
| Hero carousel gergasi, gambar stok generik, lambat atas data mudah alih (eBaaba, AfriXpress) | Mobile-first ringan, gambar dimampatkan, sasaran boleh guna atas 3G (Seksyen 22) |

**Corak baik yang diambil:** guest checkout, dropdown pekan, Plus Code pilihan, nota order, Track Order dengan nombor order dan telefon, review selepas delivery (eBaaba); kategori luas, saiz unit dalam nama produk, idea penerima diaspora, minimum order (AfriXpress); tawaran jelas tanpa komisen dan tak sentuh duit pelanggan, jadual had telus, tangga WhatsApp ke troli, laman ringan 3G, microcopy jujur (SangoPage).

## 5. Skop: core, grow, later, luar skop

### 5.1 Core (Fasa 1 boleh demo dan jual)

* Storefront mobile-first: homepage, kategori, katalog, carian, butiran produk, troli.
* Config kedai: identiti, tema, mata wang, bahasa, WhatsApp, mod checkout.
* Produk, kategori/subkategori, varian, stok, gambar, harga satu sumber.
* Troli dengan kuantiti boleh ubah, minimum order dan progress free delivery.
* Checkout guest telefon dahulu; order WhatsApp siap isi (Mod A); rekod order dalam admin.
* Penghantaran ikut zon/pekan dengan caj, masa, cut-off dan pickup nampak awal.
* Bayaran manual dipapar dengan nama pemegang dan rujukan order (arahan sahaja dalam core; muat naik bukti dalam grow).
* Admin: produk, kategori, order dan status, settings asas, checklist kelengkapan sebelum publish.
* Trust: FAQ, pemulangan, penghantaran, keselamatan bayaran, alamat dan waktu operasi.
* Track Order preview (nombor order + telefon).
* Demo dua pasaran berlabel DEMO dengan tujuh keadaan UI.
* SEO asas: URL bersih, meta, Open Graph, sitemap.

### 5.2 Grow (Fasa 2 checkout penuh)

* Bayaran manual dengan muat naik bukti dan pengesahan owner (Mod B).
* Payment gateway pertama ikut pasaran (Mod C): ModemPay untuk Gambia; gateway FPX/e-wallet/kad untuk Malaysia.
* Kupon dan promosi berjadual, invois/resit PDF, notifikasi email, laporan asas.
* Review verified selepas penghantaran, akaun pelanggan pilihan.
* Import produk CSV, penukar mata wang diaspora anggaran.
* Notifikasi WhatsApp melalui pautan siap isi; API rasmi bila klien langgan.

### 5.3 Later (Fasa 3 kematangan)

* Multi-tenant bila 10+ kedai aktif atas pelan bulanan (Seksyen 25).
* Gateway tambahan, integrasi API kurier (kira caj automatik, label), laporan penuh.
* Skrip onboarding kedai baharu automatik, offline/PWA jika ada permintaan sebenar.
* Bahasa tambahan, harga borong, multi-gudang - hanya bila klien perlukan dan disebut harga berasingan.

### 5.4 Luar skop versi pertama

Aplikasi mudah alih asli, marketplace berbilang penjual, langganan produk berulang, loyalty/points, integrasi perakaunan, pemasaran automatik pukal, escrow atau pegangan duit pelanggan oleh SyahmiLab. Setiap satu disebut harga berasingan bila ada klien yang perlukan.

## 6. Prinsip reka bentuk dan keputusan asas

* **Config, bukan kod.** Tiada nilai klien ditulis keras dalam kod teras.
* **Per-client deployment dahulu.** Satu pemasangan Laravel + satu database setiap klien untuk 1–10 klien: senang backup, satu kedai rosak tidak ganggu lain, senang serah milik penuh. Semua jadual teras ada `store_id` dari awal supaya migrasi multi-tenant kemudian tidak perlu reka semula.
* **Mobile-first dan ringan.** Reka untuk telefon murah dan 3G dahulu, desktop kemudian.
* **Harga dan stok disahkan server.** Harga dalam troli lama tidak mengatasi harga semasa; jumlah akhir dikira server, bukan dipercayai dari pelayar.
* **Wang sebagai integer.** Semua jumlah disimpan dalam unit terkecil mata wang (sen/butut) sebagai integer, bukan float.
* **Snapshot order.** Harga, alamat dan butiran item dalam order ialah snapshot semasa order dibuat; perubahan produk kemudian tidak ubah order lama.

## 7. Config kedai, tema, mata wang dan bahasa

Setiap kedai ditetapkan melalui rekod `store_settings` dan halaman admin Settings. Perubahan tema nampak serta-merta tanpa deploy semula.

* **Identiti:** nama kedai, logo, favicon, tagline, alamat fizikal, email perniagaan, nombor telefon dan WhatsApp (format antarabangsa, contoh `+220`/`+60`).
* **Tema:** warna utama, aksen dan latar; fon tajuk dan badan dari pilihan terhad yang telah diuji; gaya kad produk; susun atur homepage. Warna pilihan klien disemak kontras minimum supaya teks kekal boleh dibaca. Grid dan alignment standard walaupun reka bentuk ekspresif — tiada kedudukan berselerak.
* **Mata wang:** kod (GMD, MYR, USD), simbol, format paparan (kedudukan simbol, pemisah ribu, tempat perpuluhan). Format mesti jelas setempat: `GMD 1,250` dan `RM38.00`, konsisten di semua halaman.
* **Bahasa:** lalai ikut pasaran (English untuk Gambia, Bahasa Melayu/English untuk Malaysia); semua teks UI, templat mesej dan polisi ikut bahasa kedai - tiada bahasa ketiga bocor dalam halaman keselamatan, akaun atau checkout.
* **Pasaran:** negara penghantaran, zon masa, format telefon, kadar cukai dan sama ada harga termasuk cukai (disahkan klien).
* **Jualan:** mod checkout aktif, minimum order, ambang free delivery, tempoh simpanan stok semasa checkout, benarkan pre-order ikut produk.
* **Kandungan:** teks hero, banner promosi, About, FAQ, polisi penghantaran, pemulangan, terma dan privasi semua boleh edit dalam admin.
* **Demo toggle:** config demo boleh tukar pasaran (mata wang, bahasa, kawasan, bayaran) tanpa bina semula.

## 8. Kategori dan katalog

* Kategori dan subkategori dengan gambar, penerangan, susunan paparan dan kiraan produk; produk boleh masuk lebih satu kategori.
* Semua kategori berlabel teks penuh dalam navigasi — tiada kategori tersorok belakang ikon chevron tanpa label.
* Kategori contoh pasaran Gambia: groceries, sayur dan buah, frozen, minuman, elektronik, perkakas rumah, dapur, baby, bahan binaan, fashion/Bazin dan kain Afrika. Kategori sebenar ikut katalog klien.
* Kategori kosong tidak dipapar kepada pembeli, atau dipapar dengan keadaan "tiada produk lagi, tanya WhatsApp" bukan seksyen hilang senyap.
* Homepage: hero ringkas (bukan carousel sepenuh skrin gambar stok generik), kategori, produk featured yang benar-benar ada stok, seksyen trust dan cara order. Tiada seksyen promosi kosong, tiada rail berulang produk sama.

## 9. Produk, varian, stok dan integriti harga

### 9.1 Medan produk

Nama, slug URL mesra SEO (bukan `product-409`), penerangan pendek dan panjang, harga, harga asal (compare-at) pilihan, SKU dalaman (tidak bocor dalam description awam), berat, status aktif/draf/arkib, featured, susunan paparan, kategori, gambar dengan alt text.

### 9.2 Saiz unit dan pek dalam nama

Nama produk nyatakan saiz unit/pek bila relevan - contoh "Beras 5kg", "Minyak masak 1L", "Pack of 3" dan harga unit dipapar bila membantu perbandingan (contoh harga per kg/L). Ini corak baik AfriXpress yang dikekalkan.

### 9.3 Varian dan stok

* Varian seperti saiz, warna atau pakej; setiap varian ada harga, SKU dan stok sendiri.
* Stok setiap produk/varian, amaran stok rendah dalam admin, status habis stok automatik dengan badge jelas pada kad dan butiran.
* Produk habis stok tidak di-featured di homepage tanpa badge; varian habis stok tidak boleh dipilih.
* Pre-order hanya bila dihidupkan ikut produk, dilabel jelas dengan anggaran masa.
* Stok ditolak hanya bila order disahkan (berbayar, atau disahkan owner untuk mod manual/WhatsApp) dan dipulangkan bila order dibatalkan. Semakan dan kunci stok dalam transaksi database supaya item terakhir tidak terlebih jual.
* Import CSV dengan templat contoh dan kemas kini stok pukal (grow).

### 9.4 Integriti harga dan peraturan sale

* Satu sumber harga: kad katalog, butiran produk, troli, checkout dan mesej order WhatsApp membaca nilai harga yang sama dari server. Tiada harga berbeza ikut halaman.
* Harga sale hanya dipapar bila benar-benar lebih rendah dari harga asal; sistem sekat atau beri amaran dalam admin bila harga sale sama/lebih tinggi dari harga asal.
* Diskaun peratus dikira dari harga sebenar; tiada diskaun rekaan pada hampir semua produk.
* Sale berjadual: tarikh mula dan tamat, harga kembali automatik selepas tamat.
* Mata wang dan format sama di semua tempat termasuk mesej WhatsApp dan invois.
* Troli lama disahkan semula dengan harga dan stok semasa; jika harga berubah, pembeli dimaklum sebelum sahkan order.

### 9.5 Carian, tapisan dan susunan

* Carian kata kunci penuh lebar dalam header, hasil relevan (carian "rice" tidak campur shower gel), bilangan hasil dipapar.
* Tapis ikut kategori, julat harga, ketersediaan stok dan brand bila ada; susun ikut harga naik/turun, terbaru dan popular.
* Kad produk: gambar, nama dengan saiz unit, harga, badge sale/habis stok bila berkenaan, butang quick add dan tanya WhatsApp.
* Keadaan no-results ada cadangan dan pilihan kosongkan tapisan - bukan jalan mati.

## 10. Halaman butiran produk

* Galeri banyak gambar (bukan satu gambar kecil), gambar utama, latar konsisten, alt text, mampatan automatik semasa muat naik.
* Nama, harga satu sumber, harga unit, pilihan varian dengan harga dan stok setiap varian, pemilih kuantiti, status stok.
* Dekat butang beli, tanpa perlu scroll jauh: caj dan masa penghantaran anggaran ikut kawasan, kaedah bayaran diterima, polisi pemulangan ringkas.
* Butang: tambah ke troli (quick add juga dari kad), beli/order WhatsApp, tanya WhatsApp dengan nama produk siap isi, kongsi WhatsApp (bukan Facebook/X sahaja).
* Penerangan lengkap tanpa kod dalaman; spesifikasi, waranti bila ada, cara guna/simpan bila relevan.
* Review verified bila ada; rating disembunyikan bila sifar review (Seksyen 18).
* Produk berkaitan yang benar-benar berkaitan; URL slug bersih; meta dan Open Graph dengan gambar produk.

## 11. Troli

* Item dengan varian, kuantiti boleh tambah/kurang, buang item, subtotal tepat satu sumber harga.
* Badge troli sentiasa tepat, termasuk selepas item dibuang; mini cart dan toast pengesahan tambah troli.
* Troli kekal selepas tutup pelayar (local storage) dan disahkan semula harga/stok semasa checkout.
* Minimum order nampak awal: jika kedai tetapkan minimum (contoh corak 1,000 GMD), troli tunjuk progress "tambah GMD X lagi untuk checkout" dari mula - bukan sekat mengejut.
* Progress free delivery: "tambah RM/GMD X lagi untuk penghantaran percuma" bila ambang ditetapkan.
* Anggaran caj penghantaran ikut kawasan pilihan dipapar dalam troli sebelum checkout.
* Kod kupon (grow) dengan mesej jelas bila tidak sah, tamat atau belum capai minimum.
* Empty state troli: ayat jelas dan butang teruskan membeli - bukan halaman kosong.

## 12. Checkout

* Guest checkout lalai. Akaun tidak wajib untuk membeli; akaun pelanggan ialah ciri pilihan grow.
* Telefon dahulu: nama, nombor telefon/WhatsApp (format `+220`/`+60` disahkan), email pilihan - bukan wajib untuk pembeli WhatsApp-first.
* Tiada poskod wajib. Alamat: kawasan/pekan dari senarai zon kedai, alamat/landmark teks, nota order, Plus Code pilihan.
* Penerima berasingan (diaspora): togol "hantar kepada orang lain" membuka medan tersusun — nama penerima, WhatsApp penerima, kawasan, landmark, Plus Code - bukan satu medan teks bebas wajib.
* Satu halaman checkout dengan ringkasan order melekat (sticky): item, subtotal, caj penghantaran, diskaun, jumlah akhir. Tiada placeholder bercanggah seperti "Shipping: Free" sebelum alamat dimasukkan; sebelum kawasan dipilih, papar "pilih kawasan untuk caj penghantaran".
* Pengesahan sebelum hantar: kawasan, kaedah bayaran, jumlah akhir termasuk caj - tiada caj kejutan selepas sahkan.
* Butang checkout tidak boleh ditekan dua kali; keadaan loading, error ikut medan, dan payment pending jelas (Seksyen 21).
* Selepas order: nombor order, ringkasan, arahan bayaran atau pautan WhatsApp, dan cara Track Order.

## 13. Penghantaran

* Zon dan pekan sebenar: owner tetapkan zon (pekan/kawasan/negeri) dengan caj setiap zon. Senarai awal Gambia dari Greater Banjul dan Kombo yang klien sahkan; Malaysia ikut negeri/bandar atau zon kurier.
* Caj telus awal: caj, anggaran masa, cut-off order hari sama, dan pilihan pickup dipapar pada produk, troli dan checkout - sebelum bayar, bukan selepas.
* Model caj: tetap setiap zon, percuma atas ambang jumlah, atau ikut berat (asas + setiap kg) bila produk berberat. Integrasi API kurier later.
* Pickup: alamat kedai, waktu ambil, tiada caj, nota "tunggu pengesahan WhatsApp sebelum datang" bila berkenaan.
* Pengesahan sebelum hantar: untuk COD dan order bernilai tinggi, kedai sahkan order melalui WhatsApp/telefon sebelum hantar bagi kurangkan order ditolak di pintu.
* Dakwaan liputan mesti sama dengan zon aktif; zon yang tidak dilayan tidak muncul dalam dropdown dan tidak didakwa dalam copy.
* Nombor tracking dan syarikat kurier dimasukkan owner dalam admin; pembeli nampak dalam Track Order.

## 14. Tiga mod checkout

Semua mod kongsi borang checkout dan rekod order yang sama; klien hidupkan mod ikut pasaran dan bajet.

* **Mod A — Order WhatsApp (core):** Pembeli pilih produk, sahkan butiran, sistem buka WhatsApp kedai dengan mesej siap isi: nombor order, item, varian, kuantiti, harga, caj penghantaran, jumlah, nama, telefon, kawasan/landmark, penerima bila berbeza, kaedah bayaran dipilih. Order direkod dalam admin sebagai order WhatsApp. Tiada bayaran dalam laman. Sesuai klien kecil dan MVP.
* **Mod B — Bayaran manual (grow):** Checkout dalam laman hasilkan nombor order dan arahan bayaran lengkap (Seksyen 15). Pembeli muat naik bukti bayaran; owner sahkan wang masuk dalam admin sebelum order diproses. Bukti palsu tidak menggerakkan stok atau penghantaran.
* **Mod C — Payment gateway (grow):** Bayaran dalam laman melalui gateway atas akaun klien. Status berbayar hanya selepas pengesahan webhook gateway yang idempotent, bukan sekadar halaman terima kasih. Kegagalan dan pembatalan bayaran ada laluan cuba semula tanpa hilang order.

## 15. Bayaran

### 15.1 Peraturan semua kaedah manual

* Setiap arahan bayaran papar: kaedah, nama pemegang akaun, nombor akaun/nombor telefon, jumlah tepat, dan rujukan order wajib yang pembeli mesti masukkan.
* Nombor bayaran disahkan owner semasa onboarding dan dipapar sama di checkout, mesej WhatsApp dan invois. Tiada nombor berbeza tanpa penjelasan, tiada transfer ke nama peribadi tanpa nombor akaun.
* Microcopy keselamatan: "Semak nama pemegang sebelum bayar" dan amaran kedai tidak akan minta bayaran ke nombor lain melalui mesej.
* Duit dibayar terus kepada klien; SyahmiLab tidak sentuh atau pegang duit pelanggan, tiada escrow, tiada komisen atas jualan melainkan dipersetujui bertulis.

### 15.2 Gambia

COD (bayar masa terima, selepas pengesahan order), Wave, Afrimoney/Africell Money, QMoney, bank transfer manual. Setiap kaedah yang klien benar-benar ada akaunnya sahaja dihidupkan dan dinamakan tepat — bukan senarai generik.

### 15.3 Malaysia

FPX, e-wallet, bank transfer manual, COD bila klien tawar. Butiran akaun dengan nama pemegang dan rujukan order seperti 15.1.

### 15.4 Gateway Gambia — ModemPay (later/grow)

Satu API untuk Wave, Afrimoney, QMoney, APS, Yonna, Visa, Mastercard dan bank transfer; berlesen Central Bank of The Gambia; ada plugin Laravel dan PHP SDK serta test mode. Fee yang direkod semasa analisis: 1.25% mobile money dan bank, 7.5% kad — sahkan semula kadar semasa sebelum sebut kepada klien. Stripe dan Paystack tidak membuka akaun bisnes berdaftar Gambia, jadi template pasaran Gambia tidak direka atas Stripe.

### 15.5 Gateway Malaysia dan antarabangsa (grow)

Gateway tempatan pilihan klien untuk FPX/e-wallet/kad di Malaysia; kad antarabangsa untuk diaspora bila akaun klien layak. Akaun gateway atas nama klien; SyahmiLab hanya sambung API key klien, disimpan selamat dan tidak dipapar dalam admin biasa.

## 16. WhatsApp-first

* Butang WhatsApp terapung (floating) pada storefront dengan mesej pembuka siap isi ikut halaman.
* Tanya produk: mesej siap isi nama produk, varian dan harga.
* Kongsi produk melalui WhatsApp dengan pautan dan gambar Open Graph.
* Order WhatsApp lengkap seperti Mod A, termasuk jumlah akhir dengan caj penghantaran.
* Nombor WhatsApp kedai dipapar di header/footer dan halaman contact — bukan tersorok dalam checkout sahaja.
* Hantar bukti bayaran manual melalui WhatsApp dibenarkan sebagai laluan sokongan dengan rujukan order, selain muat naik dalam laman (grow).
* Templat mesej boleh edit dalam admin ikut bahasa kedai. Mesej pemasaran pukal luar skop dan tidak dihantar tanpa persetujuan penerima; nombor peribadi pelanggan tidak digunakan untuk spam.

## 17. Order, admin dan Track Order

### 17.1 Peranan admin

Owner (semua termasuk settings, laporan, eksport), Staff (produk dan order), Viewer (lihat sahaja). Log masuk selamat, kata laluan hash, sesi tamat automatik. Tiada sisa menu admin (Settings/Credits/cache) dedah kepada pembeli.

### 17.2 Dashboard dan order

* **Dashboard:** jualan hari ini dan bulan ini, order menunggu tindakan, stok rendah, produk terlaris.
* **Senarai order:** tapis status, carian nombor order/nama/telefon, susunan terbaru.
* **Status:** Menunggu bayaran → Berbayar → Sedang diproses → Dihantar → Selesai; serta Dibatalkan dan Dipulangkan. Setiap perubahan direkod masa dan siapa yang ubah (audit log).
* **Butiran order:** item dan harga snapshot, caj penghantaran, diskaun, jumlah, pembeli, penerima, alamat/landmark/Plus Code, kaedah bayaran, bukti manual, rujukan bayaran, tracking, nota dalaman.
* **Tindakan:** sahkan bayaran manual, ubah status, masuk tracking, batal dengan pulangan stok, jana invois/resit PDF, hantar pautan status melalui WhatsApp/email.
* **Pelanggan:** senarai, sejarah order, jumlah belian; eksport CSV oleh Owner sahaja.
* **Produk/kategori:** tambah, edit, arkib, import CSV (grow), kemas kini stok pukal, amaran harga sale tidak sah.

### 17.3 Track Order

Pembeli semak status dengan nombor order + nombor telefon (tanpa akaun): status semasa, anggaran penghantaran, tracking bila ada, butiran ringkas tanpa dedah data sensitif. Percubaan tekaan nombor order dihadkan (rate limit).

## 18. Review dan bukti sosial

* Review hanya selepas order dihantar/selesai, dikaitkan dengan order sebenar (verified).
* Rating dan bilangan review disembunyikan sepenuhnya bila tiada review — tiada paparan `0.0 (0)` bintang kosong.
* Tiada testimoni, rating atau claim "No. 1" rekaan; contoh dalam demo dilabel contoh.
* Owner boleh balas review dan lapor review palsu; review tidak boleh dibeli atau diubah senyap.

## 19. Trust: FAQ, pemulangan, penghantaran, keselamatan bayaran

Halaman dan seksyen berikut wajib ada dan dilink dari header/footer sebelum kedai publish:

* **Contact:** alamat fizikal tepat (daerah/bandar betul), peta atau Plus Code, telefon, WhatsApp, email perniagaan, waktu operasi. Contact tidak tersorok.
* **FAQ:** cara order, kawasan dan caj penghantaran, masa dan cut-off, kaedah bayaran, COD, minimum order, pickup, cara track order.
* **Penghantaran:** zon dilayan, caj setiap zon, anggaran masa, apa berlaku bila penerima tiada, pengesahan sebelum hantar.
* **Pemulangan dan refund:** syarat, tempoh munasabah yang klien sahkan (bukan polisi 5 jam sebagai laluan utama), siapa tanggung kos pulangan, cara mohon melalui WhatsApp, masa refund ikut kaedah bayaran.
* **Keselamatan bayaran:** nama pemegang akaun rasmi, semak nombor sebelum bayar, kedai tidak minta OTP/kata laluan, rujukan order wajib.
* **About:** siapa peniaga, sejak bila, alamat kedai - bukti perniagaan sebenar, bukan copy filler.
* **Terma dan privasi:** syarat jualan, penggunaan data pelanggan, hak eksport/padam data.
* Sokongan melalui WhatsApp kedai sendiri - bukan borang pihak ketiga tanpa brand sebagai laluan utama.

## 20. SEO dan perkongsian

* URL slug bersih produk/kategori, tajuk dan meta description boleh edit, Open Graph untuk WhatsApp/media sosial dengan gambar produk.
* Schema `Product` dan `LocalBusiness`, sitemap XML automatik, `robots.txt`.
* Direktori pekan/kategori dan halaman lokasi hanya untuk kawasan yang benar-benar dilayan.
* **Tiada janji ranking.** SEO asas disediakan; kedudukan Google dan AI search tidak dijamin dalam copy jualan atau laman.

## 21. Tujuh keadaan UI wajib

Setiap halaman dan komponen storefront serta admin mesti reka dan uji tujuh keadaan ini, bukan sekadar keadaan berjaya. Demo mesti boleh tunjuk kesemuanya.

1. **Loading** - skeleton atau penunjuk jelas; tiada skrin kosong berkelip, tiada troli kosong palsu semasa memuat; butang checkout tidak boleh ditekan dua kali.
2. **Empty** - troli kosong, kategori tiada produk, tiada order lagi, kedai belum ada produk: ayat jelas dan tindakan seterusnya (terus membeli, tanya WhatsApp).
3. **No results** - carian/tapisan tiada padanan, dengan cadangan dan pilihan kosongkan tapisan; halaman 404 ada carian dan butang home.
4. **Error** - borang tidak sah dengan mesej ikut medan, rangkaian gagal, bayaran gateway gagal/dibatalkan: pembeli tahu apa berlaku dan apa nak buat.
5. **Success** - order diterima dengan nombor order, bayaran disahkan, perubahan admin disimpan dengan pengesahan nampak.
6. **Out of stock / disabled** - varian habis tidak boleh dipilih, produk habis berlabel badge, butang tidak aktif nampak tidak aktif dan sebabnya jelas.
7. **Payment pending / offline** - bayaran manual menunggu pengesahan, webhook belum sampai, sambungan terputus semasa checkout: order tidak hilang, status jelas bila pembeli kembali, laluan sahkan melalui WhatsApp tersedia.

## 22. Aksesibiliti, mobile dan prestasi 3G

* Mobile-first: sasaran sentuh cukup besar, teks boleh baca tanpa zoom, butang utama capai ibu jari, tiada teks penting terbenam dalam gambar hero.
* Kontras warna minimum untuk teks dan butang; keadaan fokus keyboard nampak; label borang sebenar, bukan placeholder sahaja; alt text gambar produk.
* Gambar dimampatkan dan di-resize semasa muat naik, lazy load kecuali gambar utama; format moden bila disokong.
* Sasaran: halaman katalog dan produk boleh guna atas rangkaian 3G/4G perlahan dan Android murah; elak carousel gergasi, rail berulang dan skrip berat pihak ketiga.
* Layout grid standard dan alignment konsisten pada semua saiz skrin; uji pada telefon sebenar sebelum serah.

## 23. Demo template dua pasaran

* Banner DEMO jelas di bahagian atas, nampak pada skrin pertama telefon, kekal semasa togol pasaran.
* Togol Gambia GMD / Malaysia RM: nama kedai contoh, mata wang dan harga contoh, kawasan penghantaran, bayaran (Wave/Afrimoney/QMoney/COD lawan FPX/e-wallet/bank), bahasa English/BM.
* Produk contoh berlabel contoh (nama atau nota halaman), harga contoh, ulasan contoh berlabel verified contoh — bukan data klien atau pesaing, bukan gambar produk orang lain tanpa hak.
* Nombor WhatsApp dan akaun bayaran placeholder yang jelas palsu; checkout demo tidak menerima bayaran sebenar dan tidak menghantar order ke perniagaan sebenar.
* Seksyen advantage yang petakan masalah kedai online tempatan kepada penyelesaian demo, tanpa menamakan pesaing.
* Admin preview dengan data contoh; tujuh keadaan UI boleh didemo; checklist kelengkapan sebelum publish boleh ditunjuk.
* Demo tidak diterbit ke pautan awam atau dihantar kepada prospek tanpa kelulusan Syahmi untuk versi tersebut.

## 24. Model data

Semua jadual teras ada `store_id`, `created_at`, `updated_at`. Jumlah wang integer unit terkecil; harga dan alamat order ialah snapshot.

| Jadual | Medan utama |
| --- | --- |
| `stores` | nama, domain, status |
| `store_settings` | identiti, tema, mata wang, bahasa, WhatsApp, mod checkout, cukai, minimum order, ambang free delivery |
| `users` | nama, email/telefon, kata laluan hash, peranan Owner/Staff/Viewer/pelanggan |
| `categories` | nama, slug, parent_id, gambar, penerangan, susunan, status |
| `products` | nama, slug, penerangan, harga, harga asal, SKU, berat, unit/pek, featured, status |
| `product_variants` | pilihan varian, harga, SKU, stok |
| `product_images` | fail, alt text, susunan, gambar utama |
| `inventory_movements` | produk/varian, perubahan stok, sebab, order berkaitan |
| `carts` / `cart_items` | pemilik tetamu/pelanggan, produk, varian, kuantiti, harga semasa semak |
| `orders` | nombor order, pembeli, penerima, status, subtotal, caj penghantaran, diskaun, jumlah, alamat snapshot, zon, nota |
| `order_items` | produk, varian, nama snapshot, harga snapshot, kuantiti |
| `payments` | mod, kaedah, nama pemegang, rujukan order, rujukan gateway, bukti manual, status, jumlah |
| `shipping_zones` / `shipping_rates` | zon/pekan, caj, anggaran masa, cut-off, pickup, percuma atas ambang |
| `coupons` | kod, jenis dan nilai diskaun, had guna, minimum, tarikh mula/tamat, skop |
| `reviews` | order, produk, rating, teks, status verified, balasan owner |
| `pages` | About, FAQ, penghantaran, pemulangan, terma, privasi |
| `notifications_log` | saluran, penerima, templat, status hantar |
| `audit_log` | pengguna, tindakan, rekod, nilai lama/baharu, masa |

## 25. Seni bina teknikal

* Laravel backend dan API, MySQL database, Vue.js storefront dan admin. Satu repo template teras; pembaikan dibuat di repo template dan ditarik ke pemasangan klien semasa penyelenggaraan.
* Per-client deployment dahulu (1–10 klien): satu pemasangan dan database setiap klien, skrip deploy dan seed config supaya kedai baharu siap dalam jam, bukan hari.
* Multi-tenant later: hanya bila 10+ kedai aktif atas pelan bulanan dan kos deploy berulang jadi beban sebenar. `store_id` pada semua jadual dan ujian pengasingan data wajib sebelum migrasi.
* API berstruktur untuk katalog, troli, checkout, order dan admin; pengesahan harga, stok dan jumlah sentiasa di server.
* Webhook gateway idempotent dengan rekod semua percubaan bayaran; kerja latar (queue) untuk email, invois PDF dan pemprosesan gambar.
* Cache katalog dan halaman awam; gambar disimpan dengan salinan saiz kecil/sederhana/besar.
* Persekitaran: local, staging untuk semakan klien, production. Tiada data klien sebenar dalam demo atau staging awam.

## 26. Keselamatan, privasi dan audit

* Kata laluan hash, log masuk admin dengan rate limit, sesi selamat, peranan akses minimum perlu.
* API key gateway dan rahsia disimpan dalam environment server, bukan dalam kod, dokumen atau admin biasa; tidak sekali-kali dihantar dalam chat.
* Muat naik bukti bayaran dan gambar: semak jenis dan saiz fail, simpan di luar laluan awam bila sensitif, pautan bertandatangan untuk admin.
* PDPA (Malaysia) dan undang-undang tempatan klien: kumpul data minimum, nyatakan tujuan, benarkan eksport dan padam atas permintaan, jangan jual atau kongsi data pelanggan. Data penerima diaspora dilayan sama.
* Keselamatan bayaran: nama pemegang dan nombor rasmi dipapar konsisten, amaran penipuan nombor lain, tiada permintaan OTP/kata laluan, order nilai tinggi ditanda semakan manual.
* Audit log untuk perubahan status order, pengesahan bayaran, perubahan harga/stok dan settings.
* Backup database dan fail automatik berkala, restore diuji sekurang-kurangnya sekali sebelum serah dan berkala selepas itu; akses kecemasan klien supaya kedai tidak bergantung pada seorang individu.

## 27. Notifikasi dan laporan

* **Kepada owner:** order baharu, bukti bayaran manual masuk, stok rendah - email lalai, WhatsApp ke nombor kedai bila dihidupkan.
* **Kepada pembeli/penerima:** pengesahan order, bayaran diterima, order dihantar dengan tracking, selesai - email bila diberi, pautan WhatsApp siap isi, API rasmi bila klien langgan. Kos API WhatsApp dinyatakan awal sebagai kos klien/caj berasingan.
* Templat mesej boleh edit ikut bahasa; log penghantaran disimpan; tiada pemasaran pukal tanpa persetujuan.
* **Laporan:** jualan hari/minggu/bulan, bilangan order, nilai purata order (AOV), produk dan kategori terlaris, produk tidak bergerak, order ikut status dan mod bayaran, kupon digunakan. Eksport CSV oleh Owner. Laporan cukai terperinci dan integrasi perakaunan luar skop versi pertama.

## 28. Checklist kelengkapan admin dan onboarding

Kedai tidak publish sehingga checklist dalam admin lengkap atau dikecualikan secara sedar oleh owner:

* Nama perniagaan, logo, warna jenama, domain
* Alamat fizikal, waktu operasi, telefon, WhatsApp, email perniagaan
* Katalog: nama dengan saiz unit, penerangan, harga, varian, stok, berat, gambar milik sendiri
* Kategori, subkategori dan produk featured yang ada stok
* Mata wang, bahasa, kadar cukai dan harga termasuk cukai atau tidak (disahkan klien)
* Zon/pekan penghantaran, caj setiap zon, masa, cut-off, pickup, minimum order, ambang free delivery
* Mod checkout dipilih; butiran bank/mobile money dengan nama pemegang disahkan, atau akaun gateway atas nama klien
* FAQ, penghantaran, pemulangan/refund, terma, privasi, About
* Ujian order penuh dari telefon: katalog → troli → checkout → WhatsApp/bayaran → admin → Track Order
* Deposit diterima dan skop pakej dipersetujui bertulis sebelum bina bermula

**Langkah SyahmiLab selepas bahan lengkap:** pasang template, config dan tema, import produk, sambung mod checkout, uji order penuh, semakan klien, latih owner guna admin, serah handover.

## 29. Handover enam perkara

1. **Domain** atas nama klien, akses registrar diserah atau dikongsi.
2. **Hosting dan server** — akaun atau akses penuh, cara renew dan kosnya.
3. **Akaun admin Owner** untuk klien, kata laluan ditukar semasa serahan; akses SyahmiLab diturunkan kepada sokongan atau dibuang ikut persetujuan.
4. **Kod sumber dan backup** — repo atau salinan versi dipasang, backup database terkini, cara restore yang telah diuji.
5. **Akaun bayaran** - gateway, bank atau mobile money atas nama klien; API key dalam akaun klien.
6. **Dokumentasi dan sokongan** - panduan admin ringkas, senarai kos berulang, tempoh waranti pembetulan bug, cara hubungi sokongan dan kadar kerja tambahan.

## 30. Tangga harga - dalaman, belum diluluskan, jangan sebut kepada klien

> **[!WARNING]** Angka bahagian ini cadangan dalaman SyahmiLab yang belum diluluskan dan belum diuji pasaran. Jangan sebut kepada klien sehingga Syahmi sahkan. Buang bahagian ini daripada sebarang salinan yang dihantar keluar.

**Prinsip tangga:** had dan skop setiap tingkat telus dari mula, harga dalam mata wang pasaran klien, tingkat berbayar benar-benar boleh dibeli, dan tiada komisen atas jualan melainkan dipersetujui bertulis.

| Tingkat | Skop | Cadangan Malaysia | Cadangan antarabangsa/Gambia |
| --- | --- | --- | --- |
| Katalog WhatsApp (core) | Storefront, katalog, troli, Mod A, admin asas | RM1,499–RM2,499 setup | US$400–US$700 setup |
| Kedai Penuh (core + grow) | Mod A/B/C, kupon, invois, laporan asas, review | RM2,999–RM4,999 setup | US$900–US$1,500 setup |
| Kedai Pro | Akaun pelanggan, laporan penuh, API WhatsApp, gateway tambahan | RM5,499–RM8,999 setup | US$1,800–US$3,000 setup |
| Care plan | Hosting urus, backup, kemas kini, sokongan | RM99–RM249/bulan | US$30–US$80/bulan |

**Nota dalaman:** semakan pasaran Gambia merekod agensi Dakar menyebut kedai online Banjul sekitar GMD130,000–250,000 (USD1,700–3,400); katalog WhatsApp boleh masuk bawah itu dan naik untuk checkout penuh. Caj gateway, domain, hosting dan API WhatsApp ialah kos klien atau caj berasingan, dinyatakan awal. Deposit 50% sebelum mula, baki semasa laman siap untuk semakan klien. Kerja luar skop disebut harga berasingan sebelum dibuat.

## 31. Kriteria penerimaan dan kes ujian

Template siap dijual bila semua lulus pada pemasangan bersih dan telefon sebenar:

1. Kedai baharu disediakan dengan config sahaja — nama, logo, warna, mata wang, bahasa, WhatsApp, zon, bayaran - tanpa ubah kod teras.
2. Harga sama pada kad, butiran, troli, checkout dan mesej WhatsApp; sale tidak sah disekat atau diberi amaran dalam admin.
3. Pembeli cari produk, tapis, susun, quick add, pilih varian, ubah kuantiti troli, nampak minimum dan progress free delivery.
4. Checkout guest telefon dahulu, email pilihan, tiada poskod; penerima diaspora tersusun dengan landmark dan Plus Code.
5. Caj penghantaran ikut zon nampak sebelum sahkan; pickup, masa dan cut-off jelas; tiada caj kejutan.
6. Order WhatsApp sampai dengan item, caj dan jumlah betul; order manual tunjuk nama pemegang, nombor dan rujukan order; order gateway hanya berbayar selepas webhook sah.
7. Stok berkurang bila order disahkan, pulang bila batal, habis stok tidak boleh dibeli, item terakhir tidak terlebih jual dalam ujian serentak.
8. Owner tambah produk, sahkan bayaran manual, ubah status, masuk tracking, jana invois dan lihat laporan tanpa bantuan pembangun; Staff dan Viewer terhad ikut peranan.
9. Track Order berfungsi dengan nombor order + telefon dan tidak dedah data sensitif.
10. Review hanya selepas penghantaran; rating tersembunyi bila sifar review.
11. FAQ, pemulangan, penghantaran, keselamatan bayaran, contact dan waktu operasi lengkap dan dilink.
12. Tujuh keadaan UI berfungsi pada homepage, katalog, produk, troli, checkout dan admin; 404 dan no-results ada jalan keluar.
13. Demo dua pasaran togol GMD/RM dengan banner DEMO, label contoh, tiada bayaran/order sebenar.
14. Halaman katalog dan produk boleh guna atas rangkaian perlahan; gambar termampat; layout sejajar pada telefon dan desktop.
15. Backup automatik berjalan dan restore telah diuji; audit log merekod perubahan penting.

## 32. Risiko dan kawalan

* **Bayaran manual palsu / nombor penipu:** order diproses hanya selepas owner sahkan wang masuk; nama pemegang dan nombor rasmi dipapar konsisten dengan amaran keselamatan.
* **Webhook terlepas atau berganda:** sahkan status dengan gateway, pemprosesan idempotent, rekod semua percubaan.
* **Stok terlebih jual:** kunci stok dalam transaksi semasa pengesahan order.
* **COD ditolak di pintu:** pengesahan WhatsApp/telefon sebelum hantar, minimum order, deposit mobile money untuk order besar bila klien mahu.
* **Caj penghantaran sebenar berbeza:** zon dan caj ditetapkan klien, polisi jelas sebelum bayar, tiada janji masa yang SyahmiLab tidak kawal.
* **Cukai dan peraturan:** kadar SST/VAT dan invois berbeza ikut negara; klien sahkan kadar dan tanggungjawab cukai, template kira ikut tetapan. PDPA dan undang-undang tempatan untuk data pelanggan.
* **Penipuan dan chargeback:** order nilai tinggi semakan manual, polisi pemulangan jelas.
* **Sokongan seorang pembangun:** dokumentasi admin, backup dan restore teruji, akses kecemasan klien.
* **Skop membesar:** permintaan khas masuk fasa atau sebut harga berasingan; template tidak diubah untuk seorang klien dengan cara rosakkan klien lain.
* **Pesaing percuma:** SangoPage dan seumpamanya boleh naik taraf; advantage template ialah katalog penuh, troli, penghantaran telus, bayaran disahkan dan sokongan tempatan — bukan sekadar halaman produk.

## 33. Andaian dan input klien yang diperlukan

* Klien ada nombor WhatsApp perniagaan aktif dan, untuk bayaran manual, akaun Wave/Afrimoney/QMoney/bank atas nama perniagaan atau pemilik yang disahkan.
* Klien boleh sahkan zon penghantaran, caj, masa, cut-off dan polisi pemulangan mereka sendiri; template tidak mencipta polisi bagi pihak klien.
* Gambar produk milik klien atau berlesen; SyahmiLab tidak guna gambar pesaing atau pelanggan tanpa hak.
* Harga, stok dan katalog awal diberi klien dalam format senarai/CSV; kemasukan katalog besar disebut ikut bilangan produk bila perlu.
* Gateway memerlukan akaun dan kelulusan atas nama klien; tempoh kelulusan di luar kawalan SyahmiLab.
* **Input wajib sebelum mula:** senarai semak Seksyen 28 lengkap, deposit dan skop bertulis.

## 34. Keputusan masih terbuka

* Gateway pertama Malaysia (FPX/e-wallet/kad) dan pengesahan kadar serta syarat ModemPay semasa untuk Gambia.
* Sama ada akaun pelanggan masuk grow atau kekal later.
* Harga tangga Seksyen 30 — kelulusan Syahmi dan ujian klien sebenar pertama; harga GMD khusus bila ada prospek Gambia.
* Nama produk template untuk pemasaran SyahmiLab, jika dijual sebagai produk bernama.
* Sama ada offline/PWA diperlukan oleh mana-mana klien sebenar sebelum dibina.
* Bahasa tambahan selain English dan Bahasa Melayu mengikut permintaan klien.

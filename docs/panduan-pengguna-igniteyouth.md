# Panduan IgniteYouth
## Cara kerja, penggunaan sehari-hari, dan status proyek

**Untuk:** superadmin, admin wilayah, operator, dan pengurus pelayanan.  
**Cakupan:** kode proyek lokal yang tersedia saat panduan ini dibuat. Contoh nama dan angka di bawah adalah ilustrasi.

> **Status penting:** Data Jemaat terpadu dan Ignite Service sudah diimplementasikan dan diuji secara lokal. Pemindahan data gereja yang sebenarnya serta pemasangan versi ini di server operasional belum dilakukan dalam pekerjaan ini. Karena itu, tampilan aplikasi yang sedang dipakai gereja mungkin belum sama dengan panduan ini.

### Daftar isi

1. [Gambaran aplikasi](#1-gambaran-aplikasi)
2. [Menu dan hak akses](#2-menu-dan-hak-akses)
3. [Panduan cepat pencatatan ibadah](#3-panduan-cepat-pencatatan-ibadah)
4. [Mengelola Data Jemaat](#4-mengelola-data-jemaat)
5. [Blesscomn dan Pemuridan](#5-blesscomn-dan-pemuridan)
6. [Membaca ringkasan kehadiran](#6-membaca-ringkasan-kehadiran)
7. [Penyimpanan dan pertukaran data](#7-penyimpanan-dan-pertukaran-data)
8. [Hubungan antarcatatan dalam database](#8-hubungan-antarcatatan-dalam-database)
9. [Koreksi, arsip, dan kendala umum](#9-koreksi-arsip-dan-kendala-umum)
10. [Status proyek dan persiapan penggunaan](#10-status-proyek-dan-persiapan-penggunaan)

## 1. Gambaran aplikasi

IgniteYouth membantu pengurus mencatat orang yang dilayani, kelompok yang mereka ikuti, hubungan pemuridan, serta kehadiran kegiatan. Informasi tersebut kemudian dirangkum untuk membantu pengurus memahami perkembangan pelayanan.

Prinsip utamanya adalah **satu orang, satu profil Data Jemaat**. Bayangkan setiap orang mempunyai satu kartu induk. Blesscomn, Pemuridan, dan Ignite Service menggunakan kartu yang sama, lalu menambahkan catatan kegiatan masing-masing.

Misalnya, **Nadia** pertama kali didaftarkan saat menghadiri Ignite Service. Beberapa minggu kemudian ia bergabung dengan Blesscomn dan mengikuti PA. Pengurus cukup mencari Nadia yang sudah ada. Nama, nomor WhatsApp, dan tanggal lahirnya tidak perlu diketik ulang menjadi tiga profil terpisah.

Seseorang boleh:

- Terdaftar sebagai Jemaat tanpa menjadi anggota Blesscomn atau peserta PA.
- Memiliki satu keanggotaan Blesscomn yang berlaku saat ini.
- Memiliki satu pembimbing PA utama yang berlaku saat ini.
- Menjadi Anak PA sekaligus Pembimbing bagi orang lain.
- Membimbing banyak Anak PA.

**Wilayah pelayanan** menentukan pengurus yang bertanggung jawab terhadap data seseorang. **Domisili** menunjukkan tempat tinggalnya. Keduanya dapat berbeda.

## 2. Menu dan hak akses

### Fungsi setiap area

| Area/menu | Kegunaan |
| --- | --- |
| Dasbor | Melihat gambaran pelayanan dan statistik ringkas. |
| Data Jemaat | Mencari orang, mendaftarkan profil, memperbarui informasi pribadi, dan melihat hubungan pelayanannya. |
| Ignite Service → Kehadiran Ibadah | Menandai nama orang yang hadir pada tanggal ibadah tertentu. |
| Ignite Service → Ringkasan | Melihat tren kehadiran, wilayah asal pelayanan, usia, dan domisili. |
| Blesscomn | Mengelola kelompok, anggota, ketua, dan asisten. |
| Kehadiran Blesscomn | Mencatat jumlah kehadiran per kelompok dan tanggal, termasuk jumlah orang baru. |
| Split | Mencatat pembentukan kelompok baru dari kelompok asal. |
| Laporan | Melihat laporan kegiatan Blesscomn. |
| Pemuridan | Mengelola Pembimbing, Anak PA, buku, laporan pertemuan PA, dan ringkasannya. |
| Sistem | Mengelola wilayah, pengguna, verifikasi Jemaat, referensi kode pos, dan log perubahan sesuai hak akses. |

**Kehadiran Ibadah dan Kehadiran Blesscomn berbeda.** Ignite Service menggunakan daftar nama per orang. Kehadiran Blesscomn menggunakan laporan jumlah peserta per kelompok. Mengisi salah satunya tidak otomatis mengisi yang lain.

### Siapa boleh melakukan apa?

| Akun | Akses utama |
| --- | --- |
| Superadmin | Mengakses seluruh wilayah; mengelola akun, data acuan bersama, verifikasi identitas, dan perubahan lintas wilayah. |
| Admin pusat / Admin wilayah | Mengelola Jemaat, Ignite Service, Blesscomn, dan Pemuridan di wilayah yang ditugaskan. |
| Operator input | Melihat data wilayahnya serta mengisi kehadiran Blesscomn dan laporan PA. Tidak memiliki hak tulis Data Jemaat atau Ignite Service. |
| Viewer | Melihat data yang diizinkan di wilayahnya, tanpa mengubahnya. |

Dalam versi ini, **nama peran “Admin pusat” tidak memberikan akses pribadi lintas wilayah**. Seluruh akun selain superadmin harus mempunyai penugasan wilayah. Jika belum, aplikasi meminta penugasan oleh superadmin sebelum data operasional dapat diakses.

Ringkasan berupa angka gabungan dapat ditampilkan lintas wilayah. Namun, hal itu tidak membuka nama, kontak, atau rincian pribadi wilayah lain. Pembatasan diperiksa oleh server setiap kali data diminta atau diubah.

Untuk masuk, gunakan akun yang disediakan pengelola. Pada ponsel, tekan **Buka menu** untuk melihat navigasi. Gunakan **Keluar** setelah selesai menggunakan perangkat bersama.

## 3. Panduan cepat pencatatan ibadah

### Sebelum dan selama ibadah

1. Masuk sebagai admin yang mempunyai penugasan wilayah atau sebagai superadmin.
2. Buka **Ignite Service → Kehadiran Ibadah**.
3. Pilih tanggal yang benar. Tanggal ibadah mengikuti **WIB / Asia–Jakarta**.
4. Buka sesi untuk tanggal tersebut. Jika belum ada, admin dapat membuat sesi default. Semua wilayah menggunakan sesi tanggal yang sama.
5. Periksa wilayah yang sedang ditampilkan. Superadmin memilih wilayah yang akan dicatat.
6. Cari nama Jemaat, lalu tandai kehadirannya.
7. Tunggu umpan balik penyimpanan. Jika muncul kesalahan, gunakan pilihan mencoba kembali dan periksa hasilnya.

Gunakan filter **Semua**, **Hadir**, atau **Belum ditandai** untuk membantu pemeriksaan. **Belum ditandai bukan berarti orang tersebut sudah dipastikan tidak hadir.** Bisa saja pencatatan belum selesai.

Setiap perubahan disimpan per orang. Tidak perlu menunggu seluruh daftar selesai sebelum catatan pertama tersimpan. Beberapa admin dapat mencatat orang yang berbeda dalam sesi yang sama. Jika dua admin mengubah catatan orang yang sama dan datanya sudah berubah, aplikasi meminta peninjauan ulang agar perubahan tidak tertimpa diam-diam.

### Jika orang yang hadir belum ditemukan

1. Gunakan **Cari Jemaat** terlebih dahulu.
2. Jika profil yang benar ditemukan, pilih **Gunakan Jemaat yang Sudah Ada**.
3. Jika benar-benar baru, pilih **Tambah Jemaat**.
4. Isi nama dan wilayah pelayanan. Informasi tambahan dapat dilengkapi nanti.
5. Gunakan **Simpan & Tandai Hadir** pada alur pendaftaran kehadiran.

Pendatang baru tidak perlu langsung diberi Blesscomn atau Pembimbing PA. Penugasan tersebut dilakukan ketika sudah diketahui, melalui bagian pelayanan terkait.

Jika muncul **Menunggu verifikasi**, pencatatan awal kehadiran tetap dapat dilakukan. Namun, identitas dan kehadirannya belum masuk sebagai data terkonfirmasi sampai superadmin menyelesaikan pemeriksaan.

### Setelah pencatatan selesai

1. Periksa kembali tanggal, wilayah, nama, dan jumlah kehadiran.
2. Tekan **Selesai mencatat** untuk wilayah tersebut.
3. Buka **Ringkasan** untuk memeriksa hasil.

Menutup halaman tidak membatalkan perubahan yang sudah berhasil disimpan. Namun, tanpa **Selesai mencatat**, laporan wilayah tetap dianggap belum selesai.

Kesalahan pada tanggal lampau masih dapat diperbaiki sesuai hak akses. Koreksi akan membuka kembali status pencatatan wilayah. Setelah memeriksa koreksi, tekan **Selesai mencatat** lagi.

Saat ini tersedia **satu sesi bersama per tanggal**, dan sesi tidak dibuat untuk tanggal mendatang. Ibadah pagi dan sore pada tanggal yang sama belum dimodelkan sebagai dua sesi terpisah. Nama sesi bersama dikelola superadmin.

## 4. Mengelola Data Jemaat

### Mendaftarkan dan memperbarui profil

Cari terlebih dahulu sebelum membuat profil baru. Orang dengan nama yang sama belum tentu orang yang sama; nomor keluarga juga dapat dipakai bersama.

| Informasi | Kapan diisi? |
| --- | --- |
| Nama dan wilayah pelayanan | Wajib pada pendaftaran awal. |
| Nama panggilan, email, WhatsApp | Opsional; isi jika tersedia. |
| Jenis kelamin dan tanggal lahir | Opsional; membantu kualitas ringkasan demografi. |
| Kode pos, lokasi domisili, alamat jalan | Opsional; lengkapi berdasarkan informasi yang diketahui. |
| Blesscomn dan hubungan PA | Dikelola melalui bagian Blesscomn dan Pemuridan. |

Profil memperlihatkan **Identitas, Domisili, Wilayah Pelayanan, Blesscomn, Pemuridan**, serta **Riwayat Ignite Service**. Perbaiki informasi pribadi melalui Data Jemaat agar bagian lain membaca profil yang sama.

### Jika ada kemungkinan profil ganda

- Jika calon kecocokan berada dalam wilayah yang dapat diakses, periksa identitasnya sebelum memilih profil lama atau memastikan bahwa orang tersebut berbeda.
- Jika kemungkinan kecocokan berada di wilayah lain, sistem membuat pendaftaran sementara dengan status **Menunggu verifikasi**. Data pribadi calon kecocokan tidak dibuka kepada admin wilayah.
- Superadmin membuka **Verifikasi Jemaat**, memeriksa calon kecocokan, kemudian menghubungkan pendaftaran ke orang yang sudah ada atau menyetujui orang baru yang berbeda.

Sistem tidak otomatis menggabungkan orang hanya karena nama atau nomor WhatsApp sama. Pendaftaran sementara belum dapat digunakan untuk penugasan Blesscomn/PA sebelum diverifikasi.

Menghubungkan pendaftaran ke profil lama **tidak otomatis memindahkan wilayah** orang tersebut. Jika dua catatan kehadiran ternyata milik orang yang sama pada ibadah yang sama, hasil akhirnya dihitung satu kehadiran dan jejak pemeriksaannya dipertahankan.

### Mengisi domisili dengan kode pos

1. Masukkan kode pos.
2. Jika muncul beberapa lokasi, pilih kelurahan/desa yang sesuai.
3. Lengkapi alamat jalan jika diperlukan.
4. Jika belum ada kecocokan, kode pos dapat disimpan tanpa mengarang lokasi lain.

Pilihan lokasi berasal dari referensi lokal yang diimpor superadmin, bukan pencarian otomatis ke layanan peta. Satu kode pos dapat mencakup beberapa lokasi.

Superadmin mengimpor berkas CSV melalui **Referensi Kode Pos**. CSV adalah tabel sederhana yang dapat disiapkan dari aplikasi spreadsheet. Batas unggahan adalah 20 MB; gunakan UTF-8 dengan judul kolom berikut:

```text
kode_pos,kelurahan_desa,kecamatan,kota_kabupaten,provinsi
```

Setiap impor merupakan versi referensi lengkap. Pencarian memakai versi terbaru, sementara referensi lama tetap tersedia untuk riwayat. Mengunggah berkas yang persis sama tidak menggandakan impor. Simpan berkas sumber secara terpisah; fitur ini menyimpan hasil pembacaan dan catatan impor, bukan arsip permanen berkas CSV asli.

## 5. Blesscomn dan Pemuridan

### Menambahkan anggota Blesscomn

1. Buka kelompok yang sesuai pada **Blesscomn**.
2. Buka pengelolaan anggotanya.
3. Cari dan pilih Jemaat yang sudah ada, atau daftarkan profil jika memang baru.
4. Tentukan perannya sebagai anggota, ketua, atau asisten.
5. Simpan penugasan dan periksa daftar anggota.

Satu orang mempunyai satu keanggotaan Blesscomn yang berlaku saat ini. Perubahan penugasan mempertahankan riwayat sebelumnya. Pembentukan kelompok baru melalui **Split** juga mempertahankan hubungan dengan kelompok asal.

### Mencatat kehadiran Blesscomn

Buka **Kehadiran Blesscomn**, pilih kelompok dan tanggal, lalu isi jumlah pria, wanita, serta orang baru sesuai kolom formulir. Periksa jumlah sebelum menyimpan. Kombinasi kelompok dan tanggal yang sama tidak boleh dibuat sebagai dua laporan terpisah.

Daftar anggota menunjukkan siapa yang bergabung dengan kelompok. Laporan kehadiran menunjukkan jumlah peserta pertemuan. Daftar anggota tidak otomatis membuktikan bahwa semuanya hadir.

### Menambahkan Anak PA atau Pembimbing

1. Buka **Anak PA** atau **Pembimbing** sesuai peran yang akan ditambahkan.
2. Pilih orang melalui **Cari Jemaat**.
3. Isi pengaturan pelayanan yang diminta, termasuk pembimbing utama jika ditetapkan.
4. Simpan dan periksa hubungan pada profilnya.

Keikutsertaan PA tidak mensyaratkan keanggotaan Blesscomn. Orang yang sudah menjadi Anak PA dapat menjadi Pembimbing tanpa membuat identitas baru. Hubungan pembimbingnya berasal dari struktur pemuridan yang sama. Seseorang tidak boleh membimbing dirinya sendiri atau membentuk rantai pembimbing yang berputar kembali ke dirinya.

### Mencatat pertemuan PA

Buka **Laporan PA**, kemudian pilih wilayah, pembimbing, peserta Anak PA, buku, bab, dan tanggal pertemuan. Satu laporan dapat mempunyai beberapa peserta. Peserta harus sesuai dengan wilayah dan pembimbing yang diizinkan; bab harus sesuai dengan buku.

Gunakan **Report Pemuridan** untuk membaca ringkasan kegiatan. Data buku bersama dikelola superadmin, sedangkan operator dapat membantu mengisi laporan pertemuan sesuai wilayahnya.

## 6. Membaca ringkasan kehadiran

Pilih periode bulanan, tahunan, atau rentang tanggal sendiri. Perhatikan filter wilayah sebelum membandingkan angka.

**Angka utama menggunakan identitas terkonfirmasi pada ibadah yang pencatatannya sudah selesai.** Untuk ringkasan seluruh wilayah, sesi selesai ketika seluruh wilayah yang termasuk dalam sesi sudah menyelesaikan pencatatan. Jika memfilter satu wilayah, status penyelesaian wilayah itulah yang digunakan.

| Angka | Cara membacanya |
| --- | --- |
| Total kunjungan | Jumlah kehadiran. Satu orang hadir tiga kali berarti tiga kunjungan. |
| Jemaat unik | Jumlah orang berbeda dalam periode. Orang yang hadir tiga kali dihitung satu orang. |
| Rata-rata per ibadah | Total kunjungan dibagi jumlah ibadah yang selesai dicatat, termasuk ibadah selesai dengan nol kehadiran. |
| Pertumbuhan | Perubahan rata-rata kehadiran dibanding periode sebelumnya yang sebanding. |
| Distribusi wilayah | Pembagian kunjungan menurut wilayah yang tercatat saat kehadiran dicatat. |
| Distribusi/rata-rata usia | Usia pada akhir periode untuk orang unik yang tanggal lahirnya diketahui. |
| Ringkasan domisili | Pembagian kunjungan menurut referensi lokasi yang tersimpan pada catatan kehadiran. |
| Pertama tercatat | Kehadiran paling awal yang tersedia di sistem; belum tentu kunjungan pertama sepanjang hidupnya. |

**Contoh:** Dua ibadah yang selesai mempunyai 10 dan 14 kehadiran. Totalnya **24 kunjungan**, rata-ratanya **12 per ibadah**. Jika hanya ada 18 orang berbeda, **Jemaat unik = 18**. Jika rata-rata periode sebelumnya 10, pertumbuhannya **20%**.

Jika hanya 12 dari 18 orang mempunyai tanggal lahir, rata-rata usia hanya mewakili 12 orang itu. Cakupan datanya sekitar **66,7%**. Orang dengan tanggal lahir kosong tidak dianggap berusia nol.

Untuk satu bulan atau tahun kalender penuh, pembandingnya adalah bulan atau tahun sebelumnya. Rentang khusus dibandingkan dengan rentang sebelumnya yang sama panjang. Persentase pertumbuhan tidak bermakna ketika rata-rata sebelumnya nol atau belum ada ibadah selesai untuk dibandingkan; sistem tidak menganggapnya otomatis 100%.

Kehadiran pada sesi belum selesai dan pendaftaran yang menunggu verifikasi ditampilkan terpisah dari angka utama. Karena itu, jumlah yang terlihat saat petugas masih bekerja dapat berbeda dengan total resmi ringkasan.

Mengubah alamat atau wilayah seseorang sekarang tidak menulis ulang lokasi pada kehadiran sebelumnya. Peta geografis dan pengukuran apakah pengunjung benar-benar baru lalu kembali lagi belum tersedia.

## 7. Penyimpanan dan pertukaran data

### Tiga bagian yang bekerja bersama

| Bagian | Penjelasan sederhana |
| --- | --- |
| Tampilan aplikasi di browser | Formulir, daftar nama, tombol, dan grafik yang digunakan pengurus. Dibangun dengan React. |
| Server aplikasi | Memeriksa login, wilayah, kelengkapan isian, dan aturan pelayanan. Dibangun dengan Laravel. |
| Database | Tempat penyimpanan terstruktur untuk profil, kelompok, hubungan, laporan, dan kehadiran. |

```mermaid
flowchart LR
    A[Pengurus mengisi atau mencari data] --> B[Browser mengirim permintaan]
    B --> C[Server memeriksa akun dan aturan]
    C --> D[(Database menyimpan atau membaca catatan)]
    D --> E[Server mengirim hasil yang diizinkan]
    E --> F[Browser memperbarui daftar atau ringkasan]
```

Contohnya, ketika admin menandai Nadia hadir, browser mengirim nomor identitas Nadia, sesi ibadah, dan status hadir. Server memeriksa apakah admin berhak mengelola Nadia. Jika valid, server menyimpan catatan lalu mengirim hasilnya. Browser menampilkan status berhasil setelah menerima hasil tersebut.

Jalur komunikasi antara tampilan dan server disebut **API**. Data dikirim dalam format **JSON**, yaitu susunan informasi yang dapat dibaca kedua bagian aplikasi. Pengguna tidak perlu mengoperasikan API atau memahami format tersebut.

### Apa yang tersimpan di mana?

- **Database:** data Jemaat, wilayah, akun, anggota kelompok, hubungan PA, laporan, sesi ibadah, kehadiran, referensi kode pos, serta jejak perubahan.
- **Browser:** penanda login agar server mengenali akun, dan data halaman yang sedang ditampilkan. Browser bukan sumber utama penyimpanan data Jemaat.
- **Penyimpanan berkas server:** kebutuhan berkas aplikasi, log teknis, cache, dan berkas sementara. Ini berbeda dari tabel data Jemaat.
- **Cadangan database:** salinan terpisah untuk pemulihan yang harus disiapkan pengelola teknis. Log audit tidak menggantikan cadangan.

Proyek mendukung konfigurasi database server seperti MySQL; pengujian lokal fitur baru menggunakan SQLite terpisah. Lokasi fisik server, layanan hosting, dan jadwal cadangan operasional belum diverifikasi dalam panduan ini.

Memindahkan halaman atau membuka modul lain tidak memindahkan profil ke tempat baru. Modul-modul tersebut membaca database yang sama melalui server. Saat ini tidak ada alur sinkronisasi otomatis dengan Excel, Google Sheets, atau WhatsApp yang menjadi bagian dari fitur ini. Nomor WhatsApp adalah informasi kontak; menyimpannya tidak otomatis mengirim pesan.

Aplikasi membutuhkan koneksi ke server. Belum tersedia antrean pencatatan offline. Jika koneksi terputus, jangan menganggap perubahan tersimpan sebelum hasilnya dikonfirmasi.

## 8. Hubungan antarcatatan dalam database

Bayangkan database sebagai lemari arsip dengan beberapa laci. Setiap laci mempunyai jenis catatan berbeda. Nomor identitas menjadi penghubung antarcatatan sehingga nama yang sama tidak perlu disalin menjadi profil baru.

```mermaid
flowchart TD
    W[Wilayah pelayanan] --> J[Data Jemaat: satu profil per orang]
    J --> B[Keanggotaan dan riwayat Blesscomn]
    B --> G[Kelompok Blesscomn]
    J --> P[Peran dan hubungan Pemuridan]
    P --> L[Laporan PA dan daftar peserta]
    J --> H[Catatan kehadiran Ignite]
    S[Sesi ibadah per tanggal] --> H
    S --> R[Status selesai per wilayah]
    T[Pendaftaran sementara] --> K[Kehadiran sementara]
    T --> V[Verifikasi superadmin]
    V --> J
```

Panah menunjukkan hubungan antarcatatan, bukan proses menyalin seluruh profil.

| Laci/kelompok catatan | Isinya dan hubungannya |
| --- | --- |
| Jemaat (`jemaat`) | Kartu induk pribadi. Modul lain menunjuk nomor identitas ini. |
| Wilayah (`wilayahs`) | Wilayah pelayanan untuk kepemilikan data Jemaat dan penugasan akun. |
| Akun (`users`) | Siapa yang dapat login dan apa kewenangannya. Profil Jemaat tidak otomatis menjadi akun login. |
| Kelompok dan keanggotaan | Kelompok Blesscomn serta siapa anggota, ketua, atau asistennya; penugasan lama tetap tercatat. |
| Peran dan hubungan PA | Siapa Anak PA, siapa Pembimbing, dan siapa membimbing siapa. |
| Laporan PA dan peserta | Satu pertemuan terhubung ke pembimbing, buku, serta satu atau beberapa peserta. |
| Sesi dan kehadiran Ignite | Satu tanggal ibadah mempunyai banyak catatan hadir; satu orang hanya mempunyai satu kehadiran terkonfirmasi per sesi. |
| Penyelesaian wilayah | Penanda bahwa admin wilayah sudah memeriksa pencatatan untuk sesi tersebut. |
| Pendaftaran sementara | Isian yang perlu pemeriksaan identitas; kehadirannya dapat dicatat sambil menunggu. |
| Referensi kode pos | Pilihan lokasi beserta versi impor; kehadiran lama tetap mempunyai referensi historis. |
| Audit | Catatan tindakan dan perubahan untuk penelusuran. |

Sebagai ilustrasi, profil Nadia mempunyai nomor **125**. Keanggotaan Blesscomn, peran Anak PA, dan catatan kehadirannya menunjuk nomor 125 yang sama. Mengoreksi ejaan namanya cukup dilakukan pada kartu induk. Catatan kegiatan tetap terhubung meskipun ejaan nama berubah.

Kehadiran juga menyimpan wilayah dan referensi domisili saat dicatat. Dengan demikian, laporan bulan lalu tetap mencerminkan kondisi yang dicatat bulan lalu. Hak melihat rincian orang tersebut mengikuti kepemilikan wilayahnya saat ini.

Data lama PA memiliki nomor laporan dan nomor peserta yang sudah dipakai. Proses migrasi dirancang mempertahankan nomor dan hubungan tersebut. Kolom pribadi lama dipertahankan sebagai salinan historis masa transisi, sementara informasi pribadi aktif dibaca dari Data Jemaat.

## 9. Koreksi, arsip, dan kendala umum

### Arsip dan perpindahan wilayah

Arsip mengeluarkan profil dari penggunaan aktif sambil mempertahankan riwayat. Keanggotaan serta peran PA aktif perlu diselesaikan terlebih dahulu sesuai aturan aplikasi. Profil dapat dipulihkan melalui daftar arsip. Catatan hadir lama dapat dikoreksi; untuk menambahkan kehadiran baru bagi profil arsip, pulihkan profilnya terlebih dahulu.

Perpindahan wilayah dilakukan oleh superadmin dengan konfirmasi eksplisit. Proses ini mengakhiri penugasan Blesscomn dan hubungan pemuridan terkait yang masih aktif, sehingga pengurus harus meninjau penugasan berikutnya. Riwayat wilayah pada kehadiran lama tetap dipertahankan.

Log audit membantu menjawab siapa mengubah apa. Log tersebut bukan tombol untuk otomatis membatalkan semua perubahan. Pengembalian data setelah kerusakan memerlukan prosedur pemulihan tersendiri.

### Jika menemui kendala

| Situasi | Tindakan |
| --- | --- |
| “Wilayah belum ditugaskan” | Minta superadmin menetapkan wilayah pada akun. |
| Nama tidak ditemukan | Periksa ejaan, nama panggilan, dan kontak. Gunakan alur pendaftaran; jangan membuat beberapa profil untuk mencoba. |
| “Menunggu verifikasi” | Catat kehadiran sementara bila diperlukan; minta superadmin memeriksa pendaftaran. |
| Tombol perubahan tidak ada | Periksa peran akun. Operator dan viewer memiliki batas hak tulis. |
| Penyimpanan gagal | Periksa koneksi, coba kembali, lalu pastikan status tersimpan. |
| Data telah diubah admin lain | Muat data terbaru dan periksa keadaan sebelum mengulangi koreksi. |
| Total ringkasan lebih kecil dari perkiraan | Periksa rentang tanggal, filter wilayah, sesi belum selesai, dan pendaftaran sementara. |
| Sesi kembali belum selesai | Ada koreksi setelah penyelesaian; periksa lalu selesaikan pencatatan lagi. |
| Kode pos tidak mempunyai pilihan | Referensinya mungkin belum tersedia. Simpan informasi yang diketahui dan laporkan kepada superadmin. |
| Rincian wilayah lain tidak dapat dibuka | Pembatasan ini memang berlaku; akses ringkasan gabungan tidak memberikan akses profil lintas wilayah. |

## 10. Status proyek dan persiapan penggunaan

### Yang sudah tersedia pada kode lokal

- Profil Jemaat bersama, pencarian, pendaftaran, arsip, dan hubungan pelayanan.
- Pembatasan wilayah pada server serta pengaturan kewenangan berdasarkan peran.
- Riwayat keanggotaan Blesscomn dan hubungan PA, termasuk peran ganda.
- Verifikasi pendaftaran yang berpotensi mempunyai kecocokan lintas wilayah.
- Sesi Ignite bersama, daftar hadir per orang, koreksi tanggal lampau, dan penyelesaian per wilayah.
- Ringkasan kehadiran, usia, wilayah, domisili, serta pemisahan data belum selesai.
- Impor referensi kode pos dan pencatatan audit.
- Alat inventarisasi, pemetaan, simulasi migrasi, dan pemeriksaan hubungan data lama.

### Verifikasi terakhir yang tercatat

Pengujian implementasi terakhir melaporkan **33 tes backend dengan 278 pemeriksaan lulus**, pemeriksaan TypeScript lulus, dan pembuatan aplikasi frontend untuk produksi berhasil. Alur browser desktop dan ponsel juga diperiksa dengan data contoh pada database terpisah.

Angka tersebut merupakan hasil verifikasi implementasi sebelumnya, bukan pengujian ulang dalam pembuatan panduan ini. Pengujian lokal tidak membuktikan bahwa pemasangan dan pemindahan data pada server operasional sudah selesai.

### Yang masih perlu dilakukan sebelum penggunaan penuh

| Langkah | Penanggung jawab utama | Hasil yang perlu dipastikan |
| --- | --- | --- |
| Cadangkan database dan uji pemulihannya | Tim teknis | Cadangan benar-benar dapat dipulihkan pada lingkungan terpisah. |
| Inventarisasi data lama dan tinjau kemungkinan orang yang sama | Tim teknis dan superadmin | Tidak ada penggabungan identitas hanya berdasarkan kesamaan nama atau nomor. |
| Putuskan konflik kelompok, mentor, atau wilayah | Superadmin bersama pengurus terkait | Penugasan yang berlaku jelas dan disetujui. |
| Latihan migrasi pada salinan MySQL dan uji beberapa petugas bersamaan | Tim teknis | Riwayat, peserta laporan, izin, dan perubahan bersamaan tetap benar. |
| Jadwalkan penghentian input sementara dan jalankan migrasi yang disetujui | Tim teknis | Data tidak berubah di tengah pemindahan; hasil pemeriksaan cocok. |
| Tetapkan wilayah akun dan siapkan referensi kode pos | Superadmin | Pengurus dapat masuk dengan cakupan yang tepat. |
| Uji penggunaan terbatas bersama admin wilayah | Pengurus dan tim teknis | Alur pencatatan dipahami dan angka laporan sesuai catatan yang diperiksa. |
| Perluas penggunaan | Pengelola proyek | Hasil uji terbatas disetujui dan dukungan operasional tersedia. |

Migrasi berarti menata dan menghubungkan data lama ke struktur baru. Data lama belum mempunyai daftar anggota Blesscomn umum yang lengkap, sehingga daftar baru tidak boleh diasumsikan lengkap hanya dari nama ketua atau referensi PA yang sudah ada.

Pemindahan data asli, penggabungan identitas yang membutuhkan keputusan manusia, latihan pemulihan MySQL, dan deployment belum diselesaikan dalam pekerjaan implementasi lokal ini. Peta domisili, pengukuran pengunjung baru yang sebenarnya, pencatatan offline, dan beberapa sesi pada satu tanggal juga bukan fitur yang tersedia saat ini.

### Rujukan untuk tim teknis

Panduan teknis, diagram tabel lengkap, perintah migrasi, dan prosedur pemulihan ada di [Unified Data Jemaat and Ignite Service](unified-jemaat.md).

Sumber utama panduan ini adalah navigasi dan halaman aplikasi di `resources/js/app`, pengaturan hak akses di `config/igniteyouth.php`, layanan aplikasi di `app/Services`, serta struktur database di `database/migrations`. Panduan ini menjelaskan kode lokal; pemeriksaan langsung terhadap server operasional tetap diperlukan sebelum menyatakan seluruh fitur sudah aktif bagi pengguna.

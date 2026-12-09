# TP10DPBO2526C2 — Esports Hub (PHP Native MVVM)

| | |
| --- | --- |
| **Nama** | Ariq Ahmad Fathir |
| **NIM** | 2506752 |
| **Kelas** | C2 |

## Janji

Saya Ariq Ahmad Fathir dengan NIM 2506752 mengerjakan TP 10 dalam mata kuliah Desain dan Pemrograman Berorientasi Objek untuk keberkahan-Nya, maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin.

## Ringkasan

**Esports Hub** adalah aplikasi web manajemen turnamen esports berbasis **PHP Native** yang menerapkan pola arsitektur **Model–View–ViewModel (MVVM) Pure HTML View**. Aplikasi mengelola 4 entitas utama yang saling berelasi: **Game**, **Turnamen**, **Tim**, dan **Pendaftaran** dengan operasi CRUD penuh pada seluruh tabel.

Seluruh lapisan tampilan di folder `Views/` menggunakan template `.html` murni tanpa kode PHP. Sinkronisasi data dilakukan oleh `ViewModel` melalui mekanisme **data binding** (`file_get_contents()`, `str_replace()`, placeholder `{{...}}`, serta sanitasi `htmlspecialchars()`).

Teknologi: PHP 8 (PDO, prepared statement), MySQL/MariaDB, HTML5, CSS3.

## Struktur Repository

```text
TP10DPBO2526C2/
├── project/
│   ├── assets/
│   │   └── css/
│   │       └── style.css                  # Tema antarmuka dark-neon Esports Hub
│   ├── config/
│   │   └── database.php                   # Konfigurasi koneksi database (PDO)
│   ├── database/
│   │   └── esports_hub.sql                # Skema 4 tabel, 3 relasi FK, dan seed data
│   ├── Models/
│   │   ├── GameModel.php                  # Query CRUD & agregasi tabel game
│   │   ├── TurnamenModel.php              # Query CRUD & join tabel turnamen
│   │   ├── TimModel.php                   # Query CRUD & agregasi tabel tim
│   │   └── PendaftaranModel.php           # Query CRUD & join tabel pendaftaran
│   ├── ViewModels/
│   │   ├── BaseViewModel.php              # Helper binding template, sanitasi, flash, format
│   │   ├── GameViewModel.php              # State, validasi, dan binding entitas game
│   │   ├── TurnamenViewModel.php          # State, validasi, dan binding entitas turnamen
│   │   ├── TimViewModel.php               # State, validasi, dan binding entitas tim
│   │   └── PendaftaranViewModel.php       # State, validasi, dan binding entitas pendaftaran
│   ├── Views/
│   │   ├── layout.html                    # Master layout HTML murni
│   │   ├── game_list.html                 # Template daftar game
│   │   ├── game_form.html                 # Template form tambah/ubah game
│   │   ├── turnamen_list.html             # Template daftar turnamen
│   │   ├── turnamen_form.html             # Template form tambah/ubah turnamen
│   │   ├── tim_list.html                  # Template daftar tim
│   │   ├── tim_form.html                  # Template form tambah/ubah tim
│   │   ├── pendaftaran_list.html          # Template daftar pendaftaran
│   │   └── pendaftaran_form.html          # Template form tambah/ubah pendaftaran
│   └── index.php                          # Entry point & router (entity & action)
├── dokumentasi/
│   └── Dokumentasi_CRUD_Esport_HUB.mp4    # Screenrecord demo CRUD, relasi, & validasi
└── README.md
```

## Desain Database

Database `esports_hub_db` terdiri atas **4 tabel** dengan **3 relasi Primary Key – Foreign Key**:

```mermaid
erDiagram
    GAME ||--o{ TURNAMEN : "dipertandingkan di"
    TURNAMEN ||--o{ PENDAFTARAN : "menerima"
    TIM ||--o{ PENDAFTARAN : "mendaftar ke"

    GAME {
        int id PK
        varchar nama_game UK
        varchar genre
        enum platform "PC / Mobile / Console / Cross-Platform"
        varchar publisher
    }

    TURNAMEN {
        int id PK
        varchar nama_turnamen
        int id_game FK
        bigint hadiah
        date tanggal
        enum status "Pendaftaran / Berlangsung / Selesai"
    }

    TIM {
        int id PK
        varchar nama_tim UK
        varchar tag_tim UK
        varchar kapten
        varchar asal_kota
    }

    PENDAFTARAN {
        int id PK
        int id_turnamen FK
        int id_tim FK
        enum status_bayar "Lunas / Menunggu / Dibatalkan"
        date tanggal_daftar
    }
```

| Relasi (PK → FK) | Kardinalitas | Perilaku saat data induk dihapus |
| --- | --- | --- |
| `game.id` → `turnamen.id_game` | One-to-many | `ON DELETE RESTRICT` — game yang masih dipakai turnamen tidak dapat dihapus (ditangani dengan notifikasi peringatan). |
| `turnamen.id` → `pendaftaran.id_turnamen` | One-to-many | `ON DELETE CASCADE` — pendaftaran terkait ikut terhapus, disertai notifikasi jumlah pendaftaran yang terdampak. |
| `tim.id` → `pendaftaran.id_tim` | One-to-many | `ON DELETE CASCADE` — pendaftaran milik tim tersebut ikut terhapus, disertai notifikasi jumlah pendaftaran yang terdampak. |

Tabel `pendaftaran` juga menerapkan constraint `UNIQUE (id_turnamen, id_tim)` sehingga satu tim tidak dapat mendaftar dua kali pada turnamen yang sama.

## Desain Arsitektur MVVM

| Lapisan | Lokasi | Tanggung Jawab |
| --- | --- | --- |
| **Config** | `config/database.php` | Mengelola koneksi PDO MySQL dengan mode exception dan `ATTR_EMULATE_PREPARES = false`. |
| **Model** | `Models/` | Mengelola seluruh query SQL CRUD, join antar tabel, pengecekan keunikan, dan ringkasan statistik menggunakan prepared statement. Tidak mengandung logika UI. |
| **ViewModel** | `ViewModels/` | Menjadi mediator antara Model dan View: memvalidasi input, memformat mata uang & tanggal, menyusun state/baris tabel/opsi dropdown, melakukan sanitasi `htmlspecialchars()`, dan mengikat data ke template HTML via `file_get_contents()` dan `str_replace()`. |
| **View** | `Views/*.html` | Template **HTML murni** tanpa tag `<?php ... ?>`. Hanya berisi struktur UI deklaratif dan placeholder `{{...}}`. |
| **Router** | `index.php` | Entry point yang membaca parameter `entity` dan `action`, menginisialisasi Model & ViewModel, lalu mengirim hasil render ke browser. |

### Alur Data MVVM

```mermaid
sequenceDiagram
    actor User
    participant Router as index.php (Router)
    participant VM as ViewModel
    participant M as Model (PDO)
    participant V as View (.html)

    User->>Router: Request (entity & action)
    Router->>VM: Panggil method (index / create / store / edit / update / delete)
    VM->>M: Query CRUD / validasi keunikan & relasi
    M-->>VM: Kembalikan array data / status eksekusi
    VM->>V: file_get_contents() template .html
    VM->>VM: Sanitasi htmlspecialchars() & binding str_replace({{...}})
    VM-->>Router: String HTML siap tampil
    Router-->>User: Render halaman ke browser
```

### Routing

```text
index.php?entity=<turnamen|game|tim|pendaftaran>&action=<index|create|store|edit|update|delete>&id=<id>
```

| Method | Parameter `action` | Fungsi |
| --- | --- | --- |
| `GET` | `index` *(default)* | Menampilkan daftar data, kartu ringkasan, dan pencarian (`&q=`) |
| `GET` | `create` | Menampilkan form tambah data |
| `POST` | `store` | Memvalidasi dan menyimpan data baru |
| `GET` | `edit&id=` | Menampilkan form ubah dengan data lama terisi |
| `POST` | `update&id=` | Memvalidasi dan memperbarui data |
| `POST` | `delete&id=` | Menghapus data setelah konfirmasi |

## Fitur

- **CRUD Lengkap 4 Tabel**: Tambah, lihat, ubah, dan hapus untuk `turnamen`, `game`, `tim`, dan `pendaftaran`.
- **Relasi & Dropdown Dinamis**:
  - Form turnamen memuat dropdown `game`.
  - Form pendaftaran memuat dropdown `turnamen` dan `tim`.
  - Daftar data menampilkan hasil join lintas tabel beserta jumlah relasi (`jumlah turnamen`, `jumlah tim peserta`, `partisipasi tim`).
- **Kartu Statistik & Pencarian**: Setiap halaman entitas dilengkapi ringkasan metrik (total prize pool, status turnamen, status pembayaran, dsb.) dan fitur pencarian.
- **Validasi Sisi Server & Sticky Form**:
  - **Game**: nama wajib & unik (maks. 100 karakter), genre & publisher wajib, platform valid.
  - **Turnamen**: nama wajib (maks. 120 karakter), game harus ada di DB, hadiah angka bulat non-negatif, tanggal valid (`YYYY-MM-DD`), status valid.
  - **Tim**: nama & tag unik, tag 2–10 karakter alfanumerik (otomatis huruf kapital), kapten & asal kota wajib.
  - **Pendaftaran**: turnamen & tim harus ada di DB, mencegah duplikasi pasangan `(turnamen, tim)`, tanggal & status bayar valid.
  - Saat validasi gagal, pesan galat tampil di bawah kolom terkait dan isian pengguna tetap terjaga.
- **Keamanan**: PDO prepared statements untuk seluruh query, `htmlspecialchars()` untuk mencegah XSS, serta mutasi `POST` dengan dialog konfirmasi pada aksi hapus.

## Cara Menjalankan

### Opsi 1 — Menggunakan Laragon / XAMPP
1. Salin folder `project` ke direktori web server:
   - **Laragon**: `C:\laragon\www\esports-hub`
   - **XAMPP**: `C:\xampp\htdocs\esports-hub`
2. Jalankan **Apache/Nginx** dan **MySQL** melalui Laragon atau XAMPP.
3. Impor file [`project/database/esports_hub.sql`](project/database/esports_hub.sql) melalui **HeidiSQL** atau **phpMyAdmin**. Database `esports_hub_db`, 4 tabel, relasi FK, dan data awal akan dibuat otomatis.
4. Jika kredensial MySQL berbeda dari default (`root` tanpa password, port `3306`), sesuaikan di [`project/config/database.php`](project/config/database.php).
5. Buka `http://localhost/esports-hub/` di browser.

### Opsi 2 — Menggunakan PHP Built-in Server
1. Pastikan service **MySQL** berjalan dan `project/database/esports_hub.sql` sudah diimpor.
2. Jalankan perintah berikut dari root repository:
   ```bash
   php -S localhost:8000 -t project
   ```
3. Buka `http://localhost:8000/` di browser.

## Dokumentasi

Rekaman layar: [`dokumentasi/Dokumentasi_CRUD_Esport_HUB.mp4`](dokumentasi/Dokumentasi_CRUD_Esport_HUB.mp4)

https://github.com/user-attachments/assets/0adb86ce-a8bc-4011-b443-e76d34b0b9d7

Rekaman berdurasi 1 menit 30 detik ini memperlihatkan operasi CRUD lengkap pada 4 tabel (**Turnamen**, **Game**, **Tim**, dan **Pendaftaran**), fitur pencarian, validasi form, serta perilaku relasi antar tabel (`ON DELETE RESTRICT` dan `ON DELETE CASCADE`).

| Waktu | Bagian | Yang Ditunjukkan |
| --- | --- | --- |
| 00:00 – 00:08 | Daftar Turnamen & Pencarian | Halaman awal **Turnamen** (5 data, total prize pool `Rp 875.000.000`). Pencarian kata kunci `valo` menyaring ke `Nusantara Valorant Masters 2026`, lalu tombol **Reset** mengembalikan seluruh daftar. |
| 00:09 – 00:19 | CRUD Game (Create & Update) | Menambah game `Apex Legend` (Battle Royale, Cross-Platform, publisher `Electronic Arts`) sehingga total menjadi 6 game, lalu mengubah publisher menjadi `EA`. |
| 00:20 – 00:32 | CRUD Turnamen (Create & Update) | Membuat turnamen `Apex Nusantara Cup` dengan memilih game `Apex Legend (Cross-Platform)` dari dropdown, hadiah `Rp 75.000.000`, tanggal `09 Feb 2027` (total menjadi 6 turnamen, prize pool `Rp 950.000.000`), lalu mengubah status dari `Pendaftaran` menjadi `Berlangsung`. |
| 00:33 – 00:41 | CRUD Tim (Create & Update) | Menambah tim `[CBT] cyber titans` (kapten `Reza`) dan memperbarui asal kota menjadi `Bandung`. Total tim menjadi 7. |
| 00:42 – 00:53 | CRUD Pendaftaran (Create & Update) | Mendaftarkan `[CBT] cyber titans` ke `Apex Nusantara Cup` (status `Menunggu`), mengubah status bayar menjadi `Lunas` (jumlah *Lunas* naik dari 6 ke 7), lalu mendaftarkan tim kedua `[GVG] Garuda Vanguards` ke turnamen yang sama (total 11 pendaftaran). |
| 00:54 – 01:01 | Validasi Form | Mendaftarkan ulang `[CBT] cyber titans` ke `Apex Nusantara Cup` ditolak dengan pesan *"Tim ini sudah terdaftar pada turnamen tersebut."* Kemudian pada form tambah tim, pengiriman dengan kolom kosong dan tag duplikat `GVG` menampilkan pesan galat per kolom tanpa menghilangkan isian `GVG`. |
| 01:02 – 01:06 | Delete Pendaftaran | Menghapus pendaftaran `[GVG] Garuda Vanguards` pada `Apex Nusantara Cup` melalui dialog konfirmasi; total pendaftaran turun menjadi 10. |
| 01:07 – 01:11 | Relasi `ON DELETE RESTRICT` | Percobaan menghapus game `Apex Legend` yang masih dipakai 1 turnamen ditolak dengan peringatan kuning bahwa game tidak dapat dihapus. |
| 01:12 – 01:19 | Delete Turnamen & `ON DELETE CASCADE` | Menghapus `Apex Nusantara Cup` melalui dialog konfirmasi; muncul notifikasi bahwa 1 data pendaftaran terkait (`[CBT]`) ikut terhapus otomatis. Total turnamen kembali ke 5 dan prize pool kembali ke `Rp 875.000.000`. |
| 01:20 – 01:30 | Pembersihan Data Uji (Delete Game & Tim) | Game `Apex Legend` kini berhasil dihapus (kembali ke 5 game), halaman **Pendaftaran** terkonfirmasi kembali ke 9 data, dan tim `cyber titans` dihapus (kembali ke 6 tim). Seluruh tabel kembali ke kondisi awal. |

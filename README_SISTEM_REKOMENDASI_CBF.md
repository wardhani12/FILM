# DOKUMENTASI SISTEM REKOMENDASI FILM BERBASIS CONTENT-BASED FILTERING (NAIVE BAYES)
## Aplikasi Web MOVIX (Laravel 11) Terintegrasi Dataset MovieLens & Metodologi Paper Jurnal RABIT

---

### 📌 Ringkasan Integrasi
Aplikasi web ini telah disempurnakan secara menyeluruh dengan mengintegrasikan sistem rekomendasi film berbasis **Content-Based Filtering (CBF)** menggunakan **Algoritma Naive Bayes**, **User-Specific Mean-Centering**, dan **Pemulusan Laplace (Laplace Smoothing)** yang disinkronkan secara 100% dengan naskah publikasi ilmiah:
> **Judul Paper:** *"Sistem Rekomendasi Film Berbasis Content-Based Filtering Menggunakan Naive Bayes"*  
> **Penulis:** Rahmad Eka Putra Wardhani & Arif Nur Rohman (Universitas Amikom Yogyakarta)  
> **Target Publikasi:** Jurnal RABIT (OJS ID: 7534)

---

### 📂 Dataset yang Diintegrasikan
Dataset yang diimpor ke dalam sistem bersumber dari dataset **MovieLens Small Kaggle** yang digunakan dalam paper:
* **Jumlah Pengguna Uji:** 50 Pengguna (`userId: 1` hingga `userId: 50`)
* **Jumlah Judul Film Unik:** 2.892 Film (`movies`)
* **Jumlah Interaksi Rating Riil:** 7.422 Transaksi Rating (`ratings`)
* **Pengguna Tolok Ukur Utama (Benchmark):** `userId: 1` dengan 232 rating historis dan rerata personal $\bar{r}_u = 4,3664$.
* **Dimensi Fitur Genre:** 18 Genre MovieLens (*Action, Adventure, Animation, Children, Comedy, Crime, Documentary, Drama, Fantasy, Film-Noir, Horror, Musical, Mystery, Romance, Sci-Fi, Thriller, War, Western*).

---

### 🚀 Cara Menjalankan Aplikasi

#### 1. Persiapan Database
Pastikan konfigurasi `.env` Anda sesuai (bisa menggunakan **MySQL** atau **SQLite**):
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=film
DB_USERNAME=root
DB_PASSWORD=
```
*(Atau jika menggunakan SQLite, cukup set `DB_CONNECTION=sqlite`)*.

#### 2. Jalankan Migrasi & Import Seluruh Dataset (2.892 Film, 7.422 Rating, 50 User)
Cukup jalankan satu perintah berikut di terminal:
```bash
php artisan migrate:fresh --seed
```
Seeder `MovieLensFullSeeder` secara otomatis akan:
1. Mendaftarkan 50 akun pengguna (`User 1` s.d. `User 50`, password: `password123`).
2. Mengimpor seluruh katalog **2.892 film** dari `database/data/movielens_movies.csv`.
3. Mengimpor seluruh **7.422 riwayat rating** dari `database/data/movielens_ratings.csv`.

#### 3. Jalankan Server Web
```bash
php artisan serve
```
Buka peramban (browser) di: `http://127.0.0.1:8000`

---

### 🔑 Kredensial Login Pengguna Uji

Sistem otentikasi mendukung login menggunakan Email, Nama, maupun ID angka:

| Pengguna | User ID / Email | Password | Keterangan |
|---|---|---|---|
| **User 1 (Benchmark Paper)** | `1` atau `user1@example.com` | `password123` | Memiliki 232 histori rating ($\bar{r} = 4,3664$) |
| **User 2 s.d. 50** | `2` ... `50` / `user{id}@example.com` | `password123` | Seluruh 50 subjek penelitian MovieLens |
| **Admin MOVIX** | `admin@example.com` | `password123` | Kelola katalog & tambah film |
| **Test User** | `user@example.com` | `password123` | Akun pengguna uji umum |

---

### 🌐 Rute Halaman & Fitur Utama

1. **Beranda Utama (`/home` & `/`)**
   * Menampilkan film unggulan (*Hero Spotlight*) dan rekomendasi teratas yang dipersonalisasi menggunakan algoritma Naive Bayes secara dinamis (menggantikan logika hardcoded sebelumnya).
   * Banner status profil pengguna menampilkan rerata subjektif ($\bar{r}_u$) dan jumlah riwayat rating.

2. **Dasbor Rekomendasi Film CBF (`/rekomendasi`)**
   * Menampilkan daftar film teratas yang belum pernah ditonton pengguna.
   * Dilengkapi skor probabilitas posterior kesesuaian ($P(C_1 \mid \mathbf{x})$ dalam format persentase *Match %*).
   * Dilengkapi estimasi rating prediksi ($\hat{r}$ skala 1.0 - 5.0).
   * **Tester Switcher Pengguna:** Dosen penguji / pengguna dapat beralih antara User 1 hingga User 50 secara instan untuk membuktikan bahwa rekomendasi berubah secara real-time mengikuti profil genre masing-masing user.
   * Filter film berdasarkan genre dan fitur pencarian judul.

3. **Pengelolaan Profil Preferensi Rating (`/preferensi`)**
   * Menampilkan **Tabel 1 (Preprocessing & Mean-Centering)** dari riwayat pengguna.
   * Menampilkan rating asli ($r$), rating normalisasi ($r_{norm} = r - \bar{r}_u$), dan status label kelas ($C_1$ Relevan vs $C_0$ Tidak Relevan).
   * Formulir interaktif untuk menambah atau memperbarui rating film secara langsung.

4. **Transparansi Matematis Algoritma Naive Bayes (`/rekomendasi/hitung/{movieId?}`)**
   * Dirancang khusus untuk kebutuhan **sidang skripsi / tesis / presentasi ilmiah**.
   * Membuktikan perhitungan langkah demi langkah untuk setiap film kandidat:
     - **Tahap 1:** Rata-rata personal $\bar{r}_u$, Prior $P(C_1)$ dan $P(C_0)$.
     - **Tahap 2:** Binarisasi Multi-Hot Encoding vektor genre $\mathbf{x} \in \{0,1\}^{18}$ (Tabel 4 Paper).
     - **Tahap 3:** Tabel Kontingensi Likelihood dengan Pemulusan Laplace $P(x_j \mid C_k)$ beserta rasio relevansi (Tabel 3 Paper).
     - **Tahap 4:** Perkalian Posterior $\prod P(x_j \mid C_k)$, normalisasi peluang, dan prediksi rating akhir $\hat{r}$.

5. **Hasil Evaluasi Model Paper (`/rekomendasi/evaluasi`)**
   * Menyajikan **Tabel 6 Naskah Publikasi** hasil validasi silang berulang (*Stratified 10-Fold Repeated Cross-Validation* x 10 repetisi):
     - **NDCG@5:** $0,896 \pm 0,019$ (vs Random $0,865$)
     - **Precision@5:** $0,700 \pm 0,038$ (vs Random $0,628$)
     - **Recall@5:** $0,283 \pm 0,015$ (vs Random $0,252$)
     - **MAP:** $0,607 \pm 0,038$ (vs Random $0,505$)
     - **MAE:** $0,624 \pm 0,005$ (vs Baseline Rata-rata $0,677$)

---

### 🧩 Struktur File Tambahan & Modifikasi

```
FILM/
├── app/
│   ├── Http/Controllers/
│   │   ├── HalamanController.php       ← Diperbarui: terhubung dengan NaiveBayesRecommender
│   │   └── RekomendasiController.php   ← Controller baru untuk CBF, preferensi, & transparansi
│   └── Services/
│       └── NaiveBayesRecommender.php   ← Inti service algoritma CBF Naive Bayes & Laplace
├── database/
│   ├── data/
│   │   ├── movielens_movies.csv        ← 2.892 baris dataset film MovieLens
│   │   └── movielens_ratings.csv       ← 7.422 baris dataset rating 50 user
│   └── seeders/
│       ├── DatabaseSeeder.php          ← Diperbarui memanggil MovieLensFullSeeder
│       └── MovieLensFullSeeder.php     ← Seeder batch import 50 user, movies, & ratings
├── resources/views/
│   ├── halaman/
│   │   ├── beranda.blade.php           ← Diperbarui: banner status Naive Bayes & dynamic cards
│   │   ├── evaluasi.blade.php          ← Tampilan evaluasi 10-fold CV Tabel 6
│   │   ├── perhitungan.blade.php       ← Tampilan transparansi rumus matematis
│   │   ├── preferensi.blade.php        ← Tampilan kelola profil & riwayat rating
│   │   └── rekomendasi.blade.php       ← Tampilan dasbor rekomendasi Top-N
│   ├── kerangka/
│   │   └── app.blade.php               ← Diperbarui: integrasi MathJax untuk formula LaTeX
│   └── komponen/
│       ├── kartu-film.blade.php        ← Diperbarui: badge Match % dan tombol hitung
│       └── navigasi.blade.php          ← Diperbarui: menu navigasi Rekomendasi, Hitung, Evaluasi
└── routes/
    └── web.php                         ← Diperbarui: rute modul rekomendasi Naive Bayes
```

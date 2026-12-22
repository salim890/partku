# PartKu — Platform E-Commerce Suku Cadang Original Honda

PartKu adalah aplikasi e-commerce full-stack berbasis **Laravel 12**, **Vite + Bootstrap 5**, dan **PostgreSQL (Supabase)** yang dirancang siap produksi untuk hosting serverless/container (**Wasmer Edge / Render**) dengan standar keamanan **OWASP**, analitik inventori, pelacakan pesanan ala marketplace (Shopee/Tokopedia), dan Live Super Chat persisten.

---

## 1. Arsitektur & Fitur Utama

### Sisi Pelanggan (Storefront)
- **Katalog & Pencarian Cepat:** Filter model motor (Beat, Vario, PCX, Scoopy, Genio, ADV), kategori, rentang harga, sorting, serta Command Palette (`Ctrl+K`).
- **Keranjang & Validasi Stok Ketat:** Struktur item keranjang terstandarisasi (`product_id`, `variant_id`, `qty`), harga selalu dihitung ulang dari database server, dan validasi stok maksimal baik di keranjang maupun saat checkout.
- **Checkout Aman & Anti-Manipulasi:** Perhitungan ongkir dan diskon 100% di sisi server (`OrderService`), menggunakan `DB::transaction()` + `lockForUpdate()` untuk mencegah *overselling*.
- **Invoice Resmi & Anti-IDOR:** Setiap pesanan memiliki `access_token` acak 64 karakter; halaman `/order-sukses/{id}` dan bukti transfer hanya dapat diakses pemilik akun, admin, sesi checkout guest terkait, atau tautan bertoken valid.
- **Lacak & Daftar Pesanan ala Shopee / Tokopedia:** Satu search bar cepat, 7 tab status (`Semua`, `Belum Bayar`, `Dikemas`, `Dikirim`, `Selesai`, `Pengembalian`, `Dibatalkan`), timeline perjalanan paket step-by-step, upload bukti transfer, konfirmasi pesanan diterima, ajukan pengembalian, batalkan pesanan (otomatis restore stok), serta cetak invoice A4.
- **Live Super Chat Persisten:** Tersimpan permanen di tabel `chat_messages` PostgreSQL dengan indikator `is_read`, badge belum terbaca, dan deduplikasi pesan real-time.
- **Ulasan Verified Purchase:** Hanya pembeli yang memiliki item di dalam pesanan berstatus `completed` yang dapat mengirim ulasan (1 ulasan per `user_id + order_id + product_id`).
- **Profil & Keamanan Akun (`/profil`):** Tersedia untuk seluruh role (Customer & Admin) untuk mengubah nama, email, no. HP, serta mengganti password dengan validasi password lama.

### Sisi Administrator
- **Dashboard Analitik & Agregasi DB:** Omzet, pesanan sukses, AOV, pesanan pending, pelanggan terdaftar, produk terjual, grafik 7 bulan, jurnal akuntansi sederhana (SIA), serta **Bar Ringkasan Total Produk** (klik untuk rincian inventori lengkap).
- **Manajemen Produk & Analitik Inventori:** Upload foto ke `public/uploads/products/` dengan backup **Base64 Data URI** (`products.image_data`) anti-hilang di hosting ephemeral, tracking `stock_in` (barang masuk), `sold_count`, badge **Stok Menipis** (`< 5`) / **Habis** (`0`), dan klasifikasi **Fast / Medium / Slow Moving**.
- **Manajemen Transaksi & Verifikasi Pembayaran:** Preview bukti transfer pop-up dengan fitur **Zoom In/Out/Reset**, verifikasi pembayaran langsung, input **Nama Ekspedisi** & **Nomor Resi**, state machine status berurutan (`pending → paid → packed → shipped → completed → returned/cancelled`), dan cetak nota/resi.
- **Live Super Chat Admin & Log Aktivitas:** Pencarian real-time/server-side pada katalog, percakapan chat (nama, email, isi pesan), dan log aktivitas (user, jenis aksi, tanggal).

---

## 2. Keamanan (OWASP Hardening)
- **Anti-IDOR:** Kolom `orders.access_token` (64-char random hex via `random_bytes(32)`) + otorisasi kepemilikan.
- **Anti-Tampering & Anti-Overselling:** `OrderService` mengabaikan harga/ongkir dari klien; pengurangan stok menggunakan `lockForUpdate()` di dalam `DB::transaction()`.
- **Webhook Security:** Endpoint `/api/webhook/payment` & `/api/webhook/logistics` wajib validasi **HMAC-SHA256** (`X-Signature`) menggunakan `WEBHOOK_SECRET` dari `.env` (tanpa hardcoded secret; fail-closed HTTP `503` jika belum diset) dan idempotency via `webhook_logs.event_id` (`unique`).
- **OTP & Password Policy:** OTP dibuat dengan `random_int(100000, 999999)`, disimpan dalam bentuk ter-hash (`Hash::make`), batas maks 5 percobaan, cooldown resend 60 detik, dan minimal panjang password 8 karakter.
- **Upload Validation:** Validasi MIME asli (`jpg,jpeg,png,webp`), batas maksimal `2048 KB`, dan sanitasi nama file.
- **Session Isolation:** Driver `database`, `HttpOnly`, `SameSite=Lax`, regenerasi sesi/token saat login, OTP verify, ganti password, dan logout, plus sinkronisasi notifikasi logout lintas tab.

---

## 3. Skema Database Utama
| Tabel | Kolom Penting |
|---|---|
| `users` | `id`, `name`, `email`, `phone`, `password`, `role`, `otp_code` (hashed), `otp_expires_at`, `otp_attempts`, `otp_last_sent_at`, `email_verified_at` |
| `products` | `id`, `name`, `slug` (unique), `part_number` (unique), `category`, `motor_models`, `price`, `stock`, `stock_in`, `image`, `image_data`, `is_popular` |
| `product_variants` | `id`, `product_id`, `name`, `price`, `stock` |
| `orders` | `id`, `user_id`, `order_number` (unique), `access_token` (unique, 64), `status` (`pending/paid/packed/shipped/completed/returned/cancelled`), `shipping_method`, `courier_name`, `shipping_cost`, `tracking_number`, `payment_proof`, `payment_proof_data`, `return_reason`, timestamp tahapan |
| `order_items` | `id`, `order_id`, `product_id`, `variant_id`, `qty`, `price`, `product_name_snapshot`, `price_snapshot` |
| `reviews` | `id`, `user_id`, `product_id`, `order_id`, `rating`, `comment` (`unique: user_id, product_id, order_id`) |
| `chat_messages` | `id`, `sender_id`, `receiver_id`, `order_id`, `message`, `is_read` |
| `webhook_logs` | `id`, `event_id` (unique), `event_type`, `payload` |
| `activity_logs` | `id`, `user_id`, `action`, `description`, `ip_address`, `method`, `url`, `status_code`, `user_agent` |
| `sessions` | Database session store untuk isolasi dan keamanan produksi |

---

## 4. Endpoint API, Webhook, SEO & Monitoring
| Method | Endpoint | Autentikasi | Keterangan |
|---|---|---|---|
| `GET` | `/health` | Publik | JSON health check status server & koneksi database (`200 OK` / `503`) |
| `GET` | `/sitemap.xml` | Publik | Sitemap XML dinamis (halaman utama, katalog, dan seluruh produk) |
| `GET` | `/api/v1/products` | Publik (read-only) | Daftar produk JSON & pencarian `?q=` untuk Command Palette |
| `POST` | `/api/webhook/payment` | HMAC `X-Signature` | Webhook pembayaran (`event_id`, `order_number`, `status: paid\|failed`) |
| `POST` | `/api/webhook/logistics` | HMAC `X-Signature` | Webhook logistik (`event_id`, `order_number`, `tracking_number`) |

---

## 5. Konfigurasi `.env` & Instalasi Lokal
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Variabel produksi penting di `.env`:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=pgsql
DB_HOST=<supabase-pooler-host>
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=<supabase-user>
DB_PASSWORD=<supabase-password>
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

WEBHOOK_SECRET=<generate-random-64-char-secret>
```

Migrasi & build asset:
```bash
php artisan migrate --force
npm run build
php artisan serve
```

> Catatan Windows/XAMPP: Jika ekstensi PostgreSQL belum diaktifkan di `php.ini`, jalankan perintah artisan dengan flag `-d extension=pdo_pgsql -d extension=pgsql`.

---

## 6. Deployment Produksi (Wasmer / Render + Supabase)
1. Push kode terbaru ke branch `main` GitHub.
2. Pastikan seluruh variabel `.env` produksi (termasuk `WEBHOOK_SECRET`, kredensial Supabase PostgreSQL, `APP_KEY`, dan konfigurasi SMTP) terisi di dashboard hosting.
3. `Dockerfile` & `start.sh` otomatis menjalankan `composer install --no-dev`, `npm run build`, membuat folder `public/uploads/products` & `public/uploads/payments` dengan izin tulis, rebuild cache Laravel, serta menjalankan `php artisan migrate --force`.
4. Verifikasi uptime melalui `GET /health`.

---

## 7. Pengujian Otomatis
Jalankan seluruh suite pengujian (Pest / PHPUnit):
```bash
php artisan test
```
Suite audit utama berada di `tests/Feature/EcommerceAuditTest.php`, mencakup:
- Registrasi & validasi OTP (hashed, salah, batas 5 percobaan, kedaluwarsa, resend cooldown)
- Isolasi akses Admin vs Customer
- Keranjang & validasi stok maksimal
- Checkout & anti-manipulasi ongkos kirim
- Anti-overselling stok terakhir & auto-restore stok saat batal
- Validasi signature HMAC, fail-closed secret, dan idempotency webhook
- Pencegahan IDOR invoice (`/order-sukses/{id}`)
- Validasi ulasan *verified purchase* & pencegahan duplikat
- Health check `/health` & `/sitemap.xml`

# NOXARA - Complete Project Prompt & Specification

> Dokumen ini berisi spesifikasi LENGKAP project NOXARA hasil diskusi.
> Boleh dipakai untuk: melanjutkan develop, hand-off ke developer lain, restart fresh session, atau dokumentasi.

---

## 🎯 GOAL

Bangun website **NOXARA** dari nol — platform investasi mining digital mobile-first untuk pengguna Indonesia. Tagline: **"Invest Smarter, Grow Faster"**.

---

## 🛠️ TECH STACK (FIXED)

- **Backend**: PHP 8.2 native, no framework
- **Database**: MySQL/MariaDB, MySQLi prepared statements only
- **Frontend**: HTML5 + CSS3 vanilla + JavaScript vanilla
- **NO**: Laravel, CodeIgniter, Bootstrap, Tailwind, React, Vue, jQuery, CMS
- **PWA**: Service Worker + Web Manifest
- **Server**: VPS aaPanel + Nginx (primary), cPanel + Apache (secondary)

---

## 🌐 TARGET DEPLOYMENT

```
Domain         : noxara.page
Web Root       : /www/wwwroot/noxara.page
PHP            : 8.2
DB Engine      : MySQL/MariaDB
DB Name        : noxara_oke12
DB User        : noxara_Oke12
DB Pass        : (set manual di config)
DB Host        : localhost
DB Port        : 3306
```

Database harus dibuat manual di aaPanel sebelum import SQL.

---

## 🎨 BRAND & THEME

```
Theme          : Dark Obsidian
Background     : #0A0E1A
Card           : #0F1629
Accent Cyan    : #00D4FF
Accent Purple  : #7B2FFF
Accent Gold    : #FFD700 (premium tier)
Fonts          : Plus Jakarta Sans, Space Grotesk, Orbitron
Lang           : Indonesia (id)
Currency       : IDR (Rp 100.000 format dengan titik ribuan)
Timezone       : Asia/Jakarta (+07:00)
```

Icons: SVG sprite custom di `assets/img/icons/icons.svg`. **Jangan pakai** emoji, FontAwesome, Bootstrap Icons, atau library icon eksternal.

---

## 💰 SISTEM SALDO (PALING PENTING)

Database punya 2 field di `user_wallets`:
- `balance` (saldo utama, BISA WD)
- `bonus_balance` (saldo bonus, TIDAK BISA WD)

**UI tampilkan sebagai 1 angka tunggal** = `balance + bonus_balance`. User TIDAK perlu tahu pemisahannya.

### Yang masuk ke `balance` (bisa WD):
- Top up via QRIS (totalAmount yang dibayar)
- Bonus voucher topup (% atau Rp dari topup)
- Bonus voucher redeem cash
- Profit harian dari mining
- Komisi referral (L1 3%, L2 1.5%, L3 0.75%)
- Refund withdraw ditolak
- Pengembalian modal saat paket selesai
- Reward daily bonus (check-in, spin, quest, mystery box, coin hunt, dll)
- Cashback Sabtu/Minggu
- First Topup Bonus
- Birthday Bonus
- Lucky Draw winner
- Achievement unlock reward

### Yang masuk ke `bonus_balance` (TIDAK bisa WD):
- HANYA bonus pendaftaran Rp 10.000
- Atau admin koreksi yang dipilih masuk bonus_balance

### Aturan Withdraw (Critical):
- **Withdraw DIBLOKIR jika `bonus_balance > 0`**
- User wajib pakai bonus_balance dulu (untuk beli paket)
- Setelah `bonus_balance = 0`, withdraw bisa (asal syarat VIP terpenuhi)

### Aturan Beli Paket:
- Sistem potong `bonus_balance` dulu sampai habis
- Sisa kekurangan dipotong dari `balance`
- Jika total tidak cukup → gagal

---

## 👑 VIP TIERS (4 LEVEL: 0-3)

| Level | Syarat Total Topup | Min Withdraw | Fee Admin |
|-------|---------------------|--------------|-----------|
| VIP 0 | Auto saat daftar | Rp 100.000 | 10% |
| VIP 1 | Rp 50.000 | Rp 50.000 | 5% |
| VIP 2 | Rp 150.000 | Rp 30.000 | 3% |
| VIP 3 | Rp 1.000.000 | Tidak ada minimum | GRATIS (0%) |

- VIP **auto-upgrade** otomatis saat user topup mencapai threshold
- VIP **TIDAK BISA TURUN** (lifetime)
- Admin bisa generate **VIP Code** (kode redeem) untuk upgrade manual
- VIP `total_topup` user dihitung dari: deposit/topup + admin manual top up (count_as_topup=1). Bonus registrasi & komisi referral TIDAK dihitung.

---

## ⛏️ SISTEM MINING (Inti Platform)

### Spesifikasi:
1. User beli paket → status `active` selama 30 hari
2. User klik tombol **MINING** di mining center (per paket)
3. Tombol di-disable, status = `mining`, countdown **2 jam** mulai
4. Setelah 2 jam:
   - **Profit otomatis cair** ke `balance` (via cron tiap menit)
   - **ATAU** user bisa klik **"Klaim Manual"** kalau cron telat
5. **1 produk = 1x mining per hari**
6. Reset jam **00:01 WIB** setiap hari
7. Jika user **TIDAK mining hari itu** → `days_claimed +1` (advance), tapi **TIDAK dapat profit hari itu** (missed)
8. Total durasi paket: 30 hari → max 30 mining = max profit 100% kalau rajin
9. Selesai 30 hari → modal `paid_from_balance` kembali ke balance utama
10. Profit setiap mining tercatat di `mining_logs` + `transactions` + `transaction_ledger`

### Tombol Mining Animasi:
- Pulse glow ring (cyan + purple)
- Saat mining: progress ring 360° + countdown
- Saat selesai: confetti + coin shower + sound
- Idle (siap mining): "MINE NOW" liquid metal effect
- Done (sudah mining hari ini): disabled "Hadir Lagi 00:01"
- Missed: warning "Hari kemarin terlewat tanpa profit"

### Halaman Mining:
- `/pages/mining.php` — mining center (semua paket aktif)
- `/pages/mining_history.php` — riwayat mining per tanggal/per paket dengan status (mining/done/missed)

---

## 💳 TOPUP QRIS (Cashify Integration)

### Provider: Cashify (cashify.my.id)

### Credentials (production):
```
API_KEY: cashify_261885e5c5f830e68f929de05e3bfdf72e118d859edc5419472f79a813eed3ea
QRIS_ID: 1b935c41-bf43-4075-8f57-56b6cbfa2d07
PACKAGE_IDS: ["com.orderkuota.app"]
```

### Endpoints:

#### 1. Generate QRIS
```
POST https://cashify.my.id/api/generate/qris
Headers:
  x-license-key: <API_KEY>
  Content-Type: application/json
Body:
{
  "id": "<QRIS_ID>",
  "amount": 1000,
  "useUniqueCode": true,
  "packageIds": ["com.orderkuota.app"],
  "expiredInMinutes": 15
}
Response:
{
  "status": 200,
  "data": {
    "qr_string": "00020101...",
    "transactionId": "uuid-here",
    "originalAmount": 1000,
    "totalAmount": 1003,
    "uniqueNominal": 3,
    "useUniqueCode": true,
    "packageIds": ["com.orderkuota.app"]
  }
}
```

#### 2. Cek Status
```
POST https://cashify.my.id/api/generate/check-status
Headers:
  x-license-key: <API_KEY>
Body:
{ "transactionId": "<TX_ID>" }
Response (pending):
{ "status":200, "data": { "status": "pending", "amount": 1000, "expiredAt": "..." } }
Response (paid):
{ "status":200, "data": { "status": "paid", "amount": 1000, "expiredAt": "..." } }
```

#### 3. Cancel
```
POST https://cashify.my.id/api/generate/cancel-status
Body:
{ "transactionId": "<TX_ID>" }
Response:
{ "status": 200, "message": "Transaksi dibatalkan", "data": {...} }
```

#### 4. List Payments
```
GET https://cashify.my.id/api/generate/list?status=success&page=1&limit=5&search=&sort=newest
```

#### 5. Delete History
```
POST https://cashify.my.id/api/generate/list-delete
Body: { "transactionId": "..." } | { "transactionIds": [...] } | { "clearAll": true }
```

#### 6. QR Generator (stylish)
```
GET https://larabert-qrgen.hf.space/v1/create-qr-code?size=500x500&style=2&color=00D4FF&data=<URL_ENCODED_QR_STRING>
Style: 1 / 2 / 3 (gunakan style 2)
Color: hex tanpa # (gunakan 00D4FF cyan brand)
```

### Topup Flow:
```
1. User buka /pages/topup.php
2. Pilih nominal (preset 50rb/100rb/200rb/500rb/1jt/2jt/5jt) atau Custom
3. (Optional) Input voucher topup → validasi via /api/topup.php?action=validate_voucher
   - Cek VIP min/max
   - Cek expired, max_uses, max_per_user
   - Jika valid: tampil bonus
4. Klik "Lanjut Bayar" →
   - Backend insert ke `topups` (status: pending)
   - Backend hit Cashify generate API
   - Simpan transactionId, qr_string, totalAmount, expiresAt
5. Redirect ke /pages/topup_pay.php
   - Tampilkan QR dengan branding NOXARA (header gradient cyan-purple, "NOXARA" Orbitron)
   - Pakai larabert untuk render QR styled
   - Tampilkan totalAmount sebagai "Total Bayar"
   - Countdown 15 menit
   - Tombol salin QR string, tombol batal
6. Frontend polling /api/topup.php?action=status&id=xxx setiap 5 detik:
   - Backend cek status dengan transactionId
   - Cashify return paid → frontend confetti
7. Saat status paid:
   - Backend update topups.status = paid
   - Credit balance += totalAmount
   - Bonus voucher (jika ada) credit ke balance juga
   - users.total_topup += totalAmount
   - Auto vip_recalculate
   - Activity feed: "User N***Y topup Rp ..."
   - Notif "Top up berhasil"
8. Saat user batal:
   - Backend hit Cashify cancel-status
   - Update topups.status = cancelled
9. Saat expired (15 menit):
   - Cron mark expired
   - Tetap re-check sekali (Cashify catatan: bayar setelah expired bisa tetap masuk)
```

### UX Topup:
- Min topup: Rp 10.000
- Max topup: Rp 50.000.000
- Lifetime QR: 15 menit
- Polling: 5 detik
- Fee layanan: gratis (uniqueNominal Cashify dianggap "biaya jaringan", saldo masuk tetap totalAmount)
- Pilihan bank/ewallet ditampilkan sebagai **logo informasi** (BCA/BRI/BNI/Mandiri/CIMB/DANA/OVO/GoPay/ShopeePay) — QRIS bisa dibayar dari app apapun yang support QRIS

---

## 🎟️ VOUCHER SYSTEM (3 Jenis, VIP-Locked)

### Field tabel `vouchers`:
- `code` (unique uppercase)
- `type`: `product_discount` | `topup_bonus` | `cash_redeem`
- `value_type`: `percent` | `fixed`
- `value`: nominal
- `min_vip`, `max_vip` (range VIP yang boleh pakai)
- `max_uses` (global, 0=unlimited)
- `max_per_user`
- `min_purchase`
- `applicable_products` (JSON array, NULL=semua)
- `wallet_target` (untuk redeem/topup_bonus: balance / bonus_balance)
- `expires_at`, `status`

### Validasi (di setiap pemakaian):
1. Kode ada & aktif?
2. Belum expired?
3. Belum habis (max_uses)?
4. User belum pakai (max_per_user)?
5. **VIP user di range min_vip-max_vip?** → kalau tidak: "Voucher hanya untuk VIP X ke atas. Naikkan VIP."
6. Min_purchase terpenuhi?
7. Berlaku untuk produk ini (kalau product_discount)?

### Pemakaian:
- **`product_discount`**: dipakai di halaman beli produk (popup detail dengan input voucher)
- **`topup_bonus`**: dipakai di halaman topup (input sebelum generate QR). Bonus masuk ke `balance` (BISA di-WD)
- **`cash_redeem`**: dipakai di `/pages/voucher.php` (input kode → klaim langsung). Default masuk `balance`

### IMPORTANT: Bonus voucher (topup_bonus & cash_redeem) BISA DI-WITHDRAW asal syarat VIP terpenuhi. Yang TIDAK bisa WD hanya bonus pendaftaran Rp 10.000 (di `bonus_balance`).

---

## 📦 PRODUK INVESTASI

### 3 Kategori × 5 Produk = 15 Produk, semua durasi 30 hari

| Kategori | Slug | Produk |
|----------|------|--------|
| Mining Pemula | stone | STONE I-V |
| Mining Menengah | iron | IRON I-V |
| Mining Premium | gold | GOLD I-V |

### Default Pricing:

```
STONE I    Rp     50.000  | Profit/hari Rp     2.250  | ROI 35%
STONE II   Rp    150.000  | Profit/hari Rp     7.000  | ROI 40%
STONE III  Rp    300.000  | Profit/hari Rp    14.500  | ROI 45%
STONE IV   Rp    500.000  | Profit/hari Rp    25.000  | ROI 50%
STONE V    Rp  1.000.000  | Profit/hari Rp    53.000  | ROI 59%
IRON I     Rp  2.500.000  | Profit/hari Rp   137.500  | ROI 65%
IRON II    Rp  5.000.000  | Profit/hari Rp   283.000  | ROI 70%
IRON III   Rp 10.000.000  | Profit/hari Rp   583.000  | ROI 75%
IRON IV    Rp 20.000.000  | Profit/hari Rp 1.200.000  | ROI 80% (min VIP 1)
IRON V     Rp 35.000.000  | Profit/hari Rp 2.158.000  | ROI 85% (min VIP 1)
GOLD I     Rp 60.000.000  | Profit/hari Rp 3.800.000  | ROI 90% (min VIP 2)
GOLD II    Rp120.000.000  | Profit/hari Rp 7.800.000  | ROI 95% (min VIP 2)
GOLD III   Rp250.000.000  | Profit/hari Rp16.700.000  | ROI 100% (min VIP 2)
GOLD IV    Rp500.000.000  | Profit/hari Rp35.000.000  | ROI 110% (min VIP 3)
GOLD V     Rp 1 milyar    | Profit/hari Rp73.300.000  | ROI 120% (min VIP 3)
```

### Beli Produk Flow:
1. User klik tombol "Beli" di card produk
2. Popup detail muncul dengan: harga, profit/hari, durasi, total profit, ROI, deskripsi
3. Input voucher (opsional) → validasi via `/api/wallet.php?action=validate_voucher`
4. Tampil ringkasan: subtotal, diskon, total bayar
5. Klik "Konfirmasi Beli" → popup PIN 6 digit
6. Submit PIN → backend cek saldo, voucher, PIN
7. Potong saldo (bonus_balance dulu, sisanya balance)
8. Insert `user_products` (status active, mining_state idle)
9. Distribute komisi referral L1/L2/L3 ke upline
10. Update VIP user (jika threshold tercapai dari total_topup)
11. Mark voucher used
12. Notif sukses → redirect ke `/pages/my_packages.php`

---

## 🤝 REFERRAL SYSTEM (3 Level)

```
L1: 3.0%
L2: 1.5%
L3: 0.75%
```

- Komisi dihitung dari nominal pembelian paket downline
- Otomatis masuk ke `balance` upline (bisa di-WD)
- Tabel `referrals` (relasi) + `commissions` (record)

### Halaman `/pages/referral.php`:
- Tab L1 / L2 / L3 (per level)
- Setiap downline tampil status:
  - 🟢 **ON** = sudah pernah topup/beli paket (active)
  - 🔴 **OFF** = belum aktif
- **Kartu Referral Premium** (member card stylish dengan QR)
- Tombol share: WhatsApp + Telegram + Copy Link
- **Total Pendapatan Referral** (yang sudah cair)
- **Total Pendapatan Referral Pending** (kalau ada)
- Visual referral tree

---

## 🏠 HOME LAYOUT (8 Menu Grid)

```
═══════════════════════════════════
📊 LIVE TICKER (atas, marquee)
   "284.751 Member ⭐ Rp 15.8M+ WD"
═══════════════════════════════════
👋 Halo, Budi 👑
🌅 Selamat Pagi! / Siang / Sore / Malam
═══════════════════════════════════
💎 Saldo Card (mata toggle privacy)
Rp 1.250.000  👁️
[💰 Tarik]  [💳 Isi Ulang]
═══════════════════════════════════
🔥 STATUS MINING (sticky bar jika ada)
"STONE III: 01:23:45 sisa"
═══════════════════════════════════
⏰ DAILY CHECK-IN STRIP (R1)
✓✓✓✓✗✗✗ (4/7 hari)
[KLAIM HARI INI +Rp 500]
═══════════════════════════════════
🎰 SPIN WHEEL BANNER (R2)
═══════════════════════════════════
8 MENU GRID 4×2:
1. ⛏️ Mining
2. 📖 Cara Kerja
3. 👑 VIP
4. 🎟️ Voucher
5. 📜 Riwayat
6. 📥 Download Aplikasi
7. 👥 Tim
8. 🎁 Daily Bonus
═══════════════════════════════════
📅 DAILY QUEST (3-5 misi) (R3)
═══════════════════════════════════
🏆 LEADERBOARD (S1)
Top Miner Hari Ini
═══════════════════════════════════
⏰ FLASH SALE COUNTDOWN (M1)
═══════════════════════════════════
🖼️ BANNER SLIDER (3+ gambar, auto+swipe)
═══════════════════════════════════
📊 STATS LIVE COUNTER (counter animation)
   284.751+ Member
   Rp 15.8M+ Total Withdraw
   Rp 28.4M+ Total Top Up
═══════════════════════════════════
📰 LIVE ACTIVITY FEED (rotation 4.5s)
   🟢 R***Y baru klaim Rp 850rb
   🟢 N***A baru topup Rp 2jt
   🟢 B***I naik VIP 2 🎉
═══════════════════════════════════
💬 TESTIMONIAL CAROUSEL
═══════════════════════════════════
🤝 TRUST BADGES
[SSL] [Encrypted] [Verified]
═══════════════════════════════════
❓ FAQ + 📞 CTA Footer Premium
═══════════════════════════════════
```

### Bottom Navigation (5 tab):
- Home / Produk / FAB / Referral / Akun

### FAB Sheet (tombol tengah):
- Beli Paket / Paket Aktif / Klaim Profit / Withdraw / Voucher / Kontak

---

## 🎁 DAILY BONUS CENTER (14 Section)

`/pages/daily_bonus.php` — pusat reward harian.

### Section List:
1. **Daily Check-in 7 Hari** (R1)
   - Day 1: Rp 100, Day 2: Rp 200, ..., Day 7: Rp 2.000 (jackpot)
   - Reset hari ke-8 ke Day 1
   - 1x klaim per hari

2. **Spin Wheel** (R2)
   - 1x gratis/hari
   - Beli ekstra spin Rp 5.000
   - Hadiah: 100/200/300/500/1k/2k (probability declining)

3. **Daily Quest** (R3) — 5 misi:
   - Login Hari Ini (Rp 100)
   - Klaim 1 Mining (Rp 200)
   - Lihat Halaman Produk (Rp 100)
   - Share Referral (Rp 500)
   - Top Up Min Rp 50rb (Rp 2.000)

4. **Mystery Box** (R6)
   - 1 free/hari
   - Beli paid Rp 5.000 atau Rp 25.000 (probability lebih bagus)

5. **Coin Hunt Game** (G1)
   - Tap koin random selama 30 detik
   - Max Rp 2.000/hari, Rp 50-100 per coin

6. **Mining Streak Boost** (R5)
   - Display streak count
   - 7 hari: 1.2x next mining
   - 14 hari: 1.5x
   - 30 hari: 2x

7. **Daily Calendar Bulanan** (Saran C)
   - Calendar 30 hari, beda reward per tanggal

8. **Watch & Earn** (Saran B)
   - Tonton video promo (admin upload)
   - Reward Rp 100-500 per video
   - Max Rp 2.000/hari

9. **Cashback Day** (Saran D)
   - Sabtu: 5% cashback dari topup (max Rp 5.000)
   - Minggu: 5% cashback dari WD net (max Rp 5.000)

10. **Bonus Pulsa/Token** (Saran E)
    - Manual approval admin

11. **Lucky Draw Mingguan** (Saran A)
    - Auto-tiket per user aktif
    - Beli ekstra tiket
    - Top 3: Rp 500rb / 200rb / 100rb

12. **Refer Champion Bulanan** (Saran F)
    - Top 10 referrer bulanan
    - Hadiah variable (admin set)

13. **Special Events**:
    - Birthday (M5): voucher Rp 2.000
    - First Topup Bonus (M3): 50% max Rp 100.000 (sekali seumur hidup)
    - Anniversary (M6)
    - Limited VIP Promo (M7)

14. **Bonus Statistik & Riwayat**:
    - Total bonus diklaim user
    - Quest selesai count
    - Spin total
    - dll

### Reward Limit:
- Daily features: max Rp 2.000 per claim
- Reward biasa: Rp 100-Rp 1.000 (ratusan perak)
- First Topup: max Rp 100.000 (kecuali, onboarding)
- Lucky Draw: variable admin (top 3 reward besar OK)
- Refer Champion: variable admin

### Hasil:
- Semua bonus harian → masuk `balance` (saldo utama)
- Tercatat di `transactions` + `transaction_ledger`
- Filter di Riwayat sebagai kategori "bonus"

---

## 🏆 ACHIEVEMENT BADGES (R4)

13 default achievements:
- First Login (Rp 100)
- First Purchase (Rp 500)
- First Mining (Rp 200)
- Streak 7 Days (Rp 1.000)
- Streak 30 Days (Rp 2.000)
- Mining 30x (Rp 2.000)
- Mining Streak 7 (Rp 500)
- First Topup (Rp 500)
- Refer 1 Active Downline (Rp 500)
- Refer 10 Downlines (Rp 2.000)
- VIP 1 (Rp 500)
- VIP 2 (Rp 1.000)
- VIP 3 Diamond (Rp 2.000)

Setiap unlock → notif + reward masuk balance + tampil di profil.

---

## 🎮 LEADERBOARD (S1)

`/pages/leaderboard.php`:
- Top Miner Hari Ini
- Top Miner Mingguan
- Top Miner Bulanan
- Top Referrer Mingguan
- Top Referrer Bulanan
- Top Earner All-Time

Tampilkan top 10, hadiah top 3 mingguan/bulanan diset admin.

---

## 💬 COMMUNITY CHAT (S2)

`/pages/community_chat.php`:
- Public chat antar user (moderated)
- Min VIP untuk chat (set admin, default 0)
- Admin bisa pin pesan
- Admin bisa hapus pesan
- Rate limit 1 pesan/30 detik

---

## 📤 SHARE PROFIT (S3)

Tombol "Share" di profile + dashboard:
- Generate text format: "Saya investasi di NOXARA dapat profit Rp X! Daftar pakai kode REF-XXX"
- Open URL ke WhatsApp / Telegram / Copy
- Stats di admin: total share

---

## 🤖 AUTO-MINE (V1, Khusus VIP 3)

Toggle di profil VIP 3:
- "Auto-Mine ON" → cron tiap hari 00:01 auto-klik mining untuk semua paket aktif user
- VIP 3 tidak perlu buka app tiap hari

---

## 🔐 CAPTCHA (Slider)

Pakai slider captcha custom (drag puzzle ke posisi):
- Server generate `target_x` random + tolerance ±8px
- User drag thumb di canvas track
- Validasi: posisi finalX dalam tolerance + drag duration ≥ 300ms
- Anti bot: gerakan harus natural (ada delay)

### Lokasi captcha:
- `/auth/login.php`
- `/auth/register.php`
- `/auth/forgot_password.php`
- TIDAK di `/pages/topup.php` (sudah ada PIN)

### Implementation:
- Backend `/api/captcha.php?action=create` → generate token
- Backend `/api/captcha.php?action=verify` → validasi
- Token 1x pakai, expired 5 menit

---

## 👤 PROFIL USER (P1-P12)

`/pages/profile.php`:

### Header:
- **Member Card Premium** (P1) — kartu virtual stylish dengan QR + foto
- Avatar dengan **Premium Frame** (P8) — gold border untuk VIP 3, purple VIP 2, cyan VIP 1
- Username + bergabung sejak (date_id)
- Badge VIP

### Statistik Animated (P3):
- Total Profit Lifetime
- Total Topup
- Total Withdraw
- Total Komisi Referral
- Counter animation saat load

### **Achievement Badges Wall** (P4)
- Grid 6×2 lencana
- Locked (abu) vs Unlocked (gold glow)

### **VIP Progress Ring** (P9)
- Donut chart visual % menuju VIP berikut

### **Activity Timeline** (P2)
- Riwayat aktivitas: login, beli, klaim, topup

### Menu Items:
- Bank Akun (CRUD)
- PIN & Sandi (security.php)
- Edit Profil
- 🌗 **Mode Tema** (P7): Dark / Light / Auto
- 🔔 Notif Settings
- 🔒 **2FA** (toggle Authenticator/Email OTP)
- 🌐 **Bahasa** (P11): ID / EN
- 📱 **Sesi Aktif** (P6): list device login + force logout
- 📥 Download Aplikasi
- ❓ FAQ
- 📜 Kebijakan Privasi
- 📞 Bantuan / Kontak
- 🚪 Logout

### Bonus:
- **Profile Completion %** ring di avatar (P5)
- **Birthday Field** (M5): bonus voucher saat ulang tahun
- **Verified Badge** kalau bank verified

---

## 🛡️ ADMIN PANEL (~30 Halaman)

```
admin/
├── login.php
├── logout.php
├── index.php (dashboard)
├── members.php (CRUD member, reset, set VIP, block)
├── withdrawals.php (approve/reject)
├── topups.php (riwayat topup, manual approve)
├── wallet_adjustments.php (manual saldo +/-)
├── products.php (CRUD)
├── vouchers.php (3 jenis, VIP-locked)
├── vip_settings.php (edit VIP levels)
├── vip_codes.php (generate kode redeem)
├── commission_settings.php
├── banners.php (slider home)
├── popup_settings.php
├── marquee_settings.php
├── notifications.php (broadcast/per-user)
├── legal_pages.php
├── reports.php (CSV export)
├── cron_status.php
├── backup.php
├── admin_security.php (admin user CRUD)
├── settings.php
│
├── qris_settings.php (Cashify config)
├── app_settings.php (URL APK, version, changelog)
├── theme_settings.php
├── sound_settings.php (upload sound effects)
│
├── daily_bonus_settings.php (atur 7-day reward)
├── spin_wheel.php (prizes & probability)
├── quest_settings.php (5 quest)
├── mystery_box.php
├── click_coin_game.php
├── lucky_draw.php (mingguan + winner pick)
├── watch_earn.php (upload videos)
├── cashback_day.php
├── birthday_bonus.php
├── first_topup_bonus.php
├── refer_champion.php
├── achievements.php (atur badge criteria)
├── leaderboard_settings.php
│
├── flash_sale.php (jadwal + diskon paket)
├── anniversary_reward.php
├── limited_promo.php
│
├── team.php (CRUD anggota tim)
├── cara_kerja.php (edit konten)
├── chat.php (moderasi public chat)
├── chat_templates.php
└── activity_feed.php (kelola feed)
```

Semua admin pages role-protected (superadmin/cs/finance).

---

## 👥 USER PAGES

```
pages/
├── dashboard.php (home redesign)
├── mining.php
├── mining_history.php
├── products.php
├── my_packages.php
├── topup.php (form)
├── topup_pay.php (QR + polling)
├── withdraw.php
├── withdraw_confirm.php
├── voucher.php
├── vip.php
├── referral.php
├── history.php (gabungan)
├── notifications.php
├── profile.php
├── security.php
├── bank_account.php
├── cara_kerja.php
├── team.php
├── download_app.php
├── daily_bonus.php
├── leaderboard.php
├── community_chat.php
├── info.php?slug=
└── contact.php
```

---

## 🔌 API ENDPOINTS

```
api/
├── mining.php?action= (claim_one, claim_all, purchase, start_mining)
├── topup.php?action= (validate_voucher, create, status, cancel)
├── wallet.php?action= (balance, validate_voucher, redeem_voucher)
├── notification.php?action= (unread_count, list, mark_read)
├── vip.php?action= (redeem_code, progress)
├── daily_bonus.php?action= (claim_checkin, spin, claim_quest, mystery_box, coin_hunt_start, coin_hunt_finish)
├── chat.php?action= (send, list, mark_read)
├── share.php?action= (text, image)
├── leaderboard.php?action= (list)
├── achievement.php?action= (claim, list)
└── captcha.php?action= (create, verify)
```

---

## ⏰ CRON JOBS

```bash
# Tiap menit - finalize mining yang sudah selesai 2 jam
* * * * * php /www/wwwroot/noxara.page/cron/mining_finalize.php

# Tiap 30 menit - cek paket selesai
*/30 * * * * php /www/wwwroot/noxara.page/cron/check_packages.php

# 00:01 setiap hari - reset mining + advance days_claimed missed
1 0 * * * php /www/wwwroot/noxara.page/cron/daily_reset.php

# 00:05 setiap hari - reset misi harian + cleanup expired vouchers
5 0 * * * php /www/wwwroot/noxara.page/cron/reset_missions.php

# 00:10 setiap hari - draw lucky draw winner kalau period berakhir
10 0 * * * php /www/wwwroot/noxara.page/cron/lucky_draw_processor.php

# Setiap 5 menit - polling Cashify untuk topups pending (backup)
*/5 * * * * php /www/wwwroot/noxara.page/cron/topup_check.php

# Tiap menit - cek topup expired
* * * * * php /www/wwwroot/noxara.page/cron/topup_expire.php

# Tiap jam - generate fake activity feed entries
0 * * * * php /www/wwwroot/noxara.page/cron/activity_feed_seed.php

# 00:00 - bonus harian special event check (birthday, anniversary)
0 0 * * * php /www/wwwroot/noxara.page/cron/special_events.php

# 02:00 - backup database (via mysqldump)
0 2 * * * /usr/bin/mysqldump -u USER -pPASS DBNAME > /www/backup/noxara-$(date +\%F).sql
```

---

## 🎨 DISCLAIMER

**HAPUS** semua disclaimer OJK / risiko investasi:
- Footer landing
- Footer dashboard
- FAQ "Apakah ROI dijamin?" → ganti "ROI dijamin sesuai paket"
- README dev disclaimer

**TULIS ULANG** Terms (`legal_pages` slug=terms) jadi **"Syarat Umum Penggunaan"** standar:
- Persyaratan akun
- Tata laku user
- Hak & kewajiban
- Penghentian akun
- Force majeure
- Hubungi kami

Tidak menyebutkan OJK, Bappebti, risiko investasi, dll.

---

## 🎬 ANIMASI & VISUAL EFFECTS (SEMUA DIPAKAI)

### Tier Standard (otomatis di semua halaman):
- Skeleton loader saat fetch
- Toast & popup ber-animasi
- Card tilt 3D hover (desktop)
- Number counter animation
- Glassmorphism header & drawer
- Gradient border animated di card highlight
- Loading state premium di setiap form submit
- Confetti saat sukses
- Empty state dengan ilustrasi
- Hover state semua tombol & card
- Smooth scroll
- Scroll reveal (fade up muncul saat scroll)

### Animation Library (A1-A15):
- A1 Animated Background Blobs
- A2 Particle Network
- A3 Coin Shower
- A4 Confetti Burst
- A5 Robot AI Mining (animated SVG)
- A6 Spinning 3D Coin
- A7 Pulse Glow tombol primary
- A8 Number Tick Up
- A9 Liquid Wave saldo card
- A10 Floating Cards hero produk
- A11 Marquee Track Ticker
- A12 Scan Line Effect (mining card)
- A13 Shimmer Loading
- A14 Slide Reveal On Scroll
- A15 Tilt Card 3D

### Luxury Tier (L1-L20):
- L1 Splash Screen Branded
- L2 Aurora Background
- L3 Holographic Foil Card
- L4 Animated Gradient Text
- L5 Neon Glow Buttons
- L6 Light Rays Effect
- L7 Diamond Pattern BG
- L8 Liquid Metal Buttons
- L9 Marble Texture Card
- L10 3D Coin Rotating
- L11 Smooth Scroll Snap
- L12 Magnetic Hover (desktop)
- L13 Particle Burst on Click
- L14 Loading Screen Premium
- L15 Stagger Animation
- L16 Frosted Glass Modal
- L17 Animated SVG Illustrations
- L18 Cinematic Page Transition
- L19 Custom Cursor with Trail (desktop)
- L20 Branded Sound Identity (toggle off)

### Branding Lanjutan (B1-B6):
- B1 Custom Loader NOXARA (spinner logo N)
- B2 Branded 404 Page
- B3 Maintenance Page Premium
- B4 Email Template Branded
- B5 PDF Invoice Premium
- B6 Print-friendly Page

### Interaksi Mewah (I1-I8):
- I1 Hover Card Tilt 3D
- I2 Swipe Cards (Tinder-like) di mobile
- I3 Pinch to Zoom QR
- I4 Long Press Quick Action (0.5s)
- I5 Pull-to-Refresh Premium
- I6 Skeleton Loader Shimmer
- I7 Optimistic UI Updates
- I8 Toast Stacking

### Sound Effects (toggleable di profile):
- Coin clink saat klaim profit
- Cha-ching saat topup sukses
- Swoosh saat WD diapprove
- Click subtle pada tombol penting
- Success chime
- Error tone
- Default: ON, user bisa toggle OFF

### Haptic Feedback HP:
- Vibrate 10ms saat klik tombol penting
- Vibrate 20ms saat sukses
- Vibrate pattern saat error

---

## 🎯 SISTEM TERKONEKSI VIP (PENTING)

Semua fitur related ke VIP:
- ✅ Voucher Produk validasi VIP min/max
- ✅ Voucher Topup validasi VIP min/max
- ✅ Voucher Redeem validasi VIP min/max
- ✅ Withdraw min/fee per VIP
- ✅ Produk min_vip (lock paket premium)
- ✅ Avatar Frame berdasarkan VIP
- ✅ Auto-Mine khusus VIP 3
- ✅ Priority Withdraw VIP 3
- ✅ VIP Lounge channel chat khusus VIP 2+
- ✅ Early Access Paket VIP 3

Pesan error standar saat VIP tidak cukup:
> "Fitur ini hanya untuk VIP X ke atas. Naikkan VIP Anda dengan total isi ulang minimal Rp Y."

---

## 📊 STATS FAKE (Untuk Engagement)

Auto-increment di frontend (visual saja, tidak masuk DB):
- Member Count: 284.751+ (auto-increment +1-5 tiap 4 detik)
- Total Withdraw: Rp 15.8M+ (auto-increment +Rp 50.000-Rp 500.000 tiap 5 detik)
- Total Topup: Rp 28.4M+ (auto-increment +Rp 75.000-Rp 750.000 tiap 5 detik)

Base value bisa diset admin di `admin/settings.php`.

---

## 📰 ACTIVITY FEED (Faux Live)

Tampil di home (rotation tiap 4.5 detik):
- "User R***Y baru klaim Rp 850rb"
- "User N***A baru topup Rp 2jt"
- "User B***I naik VIP 2 🎉"
- Mix dari activity asli (tabel `activity_feed`) + dummy yang admin generate

Cron tiap jam generate 5-10 entry dummy + entry asli tersedia.

---

## 🎁 WELCOME POPUP

Saat user pertama kali login (mode: `once_session` atau `once_day`):
- Animated SVG (robot mining bergerak)
- Title: "Selamat Datang di NOXARA"
- Pesan: editable di admin (popup_settings)
- Tombol: "Gabung Grup WhatsApp" → link admin-settable
- Tombol: "Tutup"

---

## 📥 DOWNLOAD APLIKASI

`/pages/download_app.php`:
- Tampilkan info aplikasi: versi, size, tanggal release
- Changelog
- Tombol Download APK (link ke `/uploads/app/noxara.apk`)
- Screenshot preview (admin upload)
- QR code download

`/admin/app_settings.php`:
- Set URL APK (dari `/uploads/app/noxara.apk` admin upload manual via aaPanel)
- Versi
- Size
- Min Android version
- Changelog
- Toggle "Latest"

---

## 🔒 SECURITY

- CSRF token semua POST forms
- bcrypt password (cost 10) + bcrypt PIN
- Session: httponly, samesite Lax, regenerate_id
- Login rate limit: 5x gagal → lock 30 menit
- htmlspecialchars semua output user
- Upload validasi: ext + MIME + max size
- Block PHP exec di folder uploads (Nginx + .htaccess)
- IP logging
- Block sensitive folders: config, logs, database, backups
- 2FA optional (Email OTP atau Authenticator)
- Slider captcha di login/register/forgot

---

## 📁 STRUKTUR FOLDER LENGKAP

```
/
├── index.php                       (landing premium)
├── .htaccess                       (Apache config)
├── nginx.conf                      (Nginx config aaPanel)
├── setup_check.php                 (server check, token-protected)
├── manifest.json                   (PWA)
├── service-worker.js               (PWA)
├── PANDUAN_VPS_AAPANEL.md
├── PANDUAN_HOSTING_CPANEL.md
├── README.md
├── NOXARA_FULL_PROMPT.md           (this file)
│
├── config/
│   ├── config.php                  (DB credentials, API keys, BASE_URL)
│   ├── database.php                (MySQLi singleton)
│   ├── bootstrap.php               (load all)
│   ├── session.php
│   ├── csrf.php
│   └── constants.php
│
├── includes/
│   ├── auth.php                    (login/logout, require_login, current_user)
│   ├── wallet.php                  (credit/debit, spend_for_purchase)
│   ├── ledger.php                  (transaction_ledger writer)
│   ├── mining.php                  (mining 2-hour logic)
│   ├── topup.php                   (Cashify integration)
│   ├── vip.php                     (VIP recalculate, redeem code)
│   ├── voucher.php                 (validation helpers)
│   ├── referral.php                (chain build, distribute commissions)
│   ├── notification.php
│   ├── functions.php               (general helpers)
│   ├── upload.php
│   ├── backup.php
│   ├── captcha.php                 (slider captcha generator/verifier)
│   ├── daily_bonus.php             (check-in, spin, quest, mystery box, coin hunt)
│   ├── activity_feed.php
│   ├── achievement.php
│   ├── leaderboard.php
│   ├── header.php                  (HTML head + top bar)
│   ├── sidebar.php                 (drawer)
│   ├── footer.php                  (closing tags)
│   ├── mobile_nav.php              (bottom nav 5 tab + FAB sheet)
│   ├── greeting_card.php           (Hi user + saldo + tombol)
│   ├── home_menu_grid.php          (8 menu)
│   ├── banner_slider.php           (slider component)
│   ├── stats_live.php              (counter live)
│   ├── activity_feed_render.php
│   └── trust_badges.php
│
├── auth/
│   ├── login.php                   (with slider captcha)
│   ├── register.php                (with slider captcha)
│   ├── logout.php
│   ├── forgot_password.php         (with slider captcha)
│   └── reset_password.php
│
├── pages/
│   ├── dashboard.php
│   ├── mining.php
│   ├── mining_history.php
│   ├── products.php
│   ├── my_packages.php
│   ├── topup.php
│   ├── topup_pay.php
│   ├── withdraw.php
│   ├── withdraw_confirm.php
│   ├── voucher.php
│   ├── vip.php
│   ├── referral.php
│   ├── history.php
│   ├── notifications.php
│   ├── profile.php
│   ├── security.php
│   ├── bank_account.php
│   ├── cara_kerja.php
│   ├── team.php
│   ├── download_app.php
│   ├── daily_bonus.php
│   ├── leaderboard.php
│   ├── community_chat.php
│   ├── info.php                    (legal pages by slug)
│   ├── contact.php
│   └── _coming_soon.php
│
├── admin/
│   ├── _admin_layout.php
│   ├── login.php
│   ├── logout.php
│   ├── index.php
│   ├── members.php
│   ├── products.php
│   ├── withdrawals.php
│   ├── topups.php
│   ├── wallet_adjustments.php
│   ├── vouchers.php
│   ├── vip_settings.php
│   ├── vip_codes.php
│   ├── commission_settings.php
│   ├── banners.php
│   ├── popup_settings.php
│   ├── marquee_settings.php
│   ├── notifications.php
│   ├── legal_pages.php
│   ├── reports.php
│   ├── cron_status.php
│   ├── backup.php
│   ├── admin_security.php
│   ├── settings.php
│   ├── qris_settings.php
│   ├── app_settings.php
│   ├── theme_settings.php
│   ├── daily_bonus_settings.php
│   ├── spin_wheel.php
│   ├── quest_settings.php
│   ├── mystery_box.php
│   ├── click_coin_game.php
│   ├── lucky_draw.php
│   ├── watch_earn.php
│   ├── cashback_day.php
│   ├── birthday_bonus.php
│   ├── first_topup_bonus.php
│   ├── refer_champion.php
│   ├── achievements.php
│   ├── leaderboard_settings.php
│   ├── flash_sale.php
│   ├── team.php
│   ├── cara_kerja.php
│   ├── chat.php
│   └── activity_feed.php
│
├── api/
│   ├── mining.php
│   ├── topup.php
│   ├── wallet.php
│   ├── notification.php
│   ├── vip.php
│   ├── daily_bonus.php
│   ├── chat.php
│   ├── share.php
│   ├── leaderboard.php
│   ├── achievement.php
│   └── captcha.php
│
├── cron/
│   ├── mining_finalize.php         (tiap menit, finalize 2hr mining)
│   ├── check_packages.php          (tiap 30 menit, cek paket selesai)
│   ├── daily_reset.php             (00:01, advance days_claimed missed)
│   ├── reset_missions.php          (00:05, reset quest + cleanup vouchers)
│   ├── lucky_draw_processor.php    (00:10, draw winners)
│   ├── topup_check.php             (tiap 5 menit, polling pending)
│   ├── topup_expire.php            (tiap menit, mark expired)
│   ├── activity_feed_seed.php      (tiap jam, generate fake feed)
│   ├── special_events.php          (00:00, birthday/anniversary)
│   ├── daily_profit.php
│   └── backup.php
│
├── errors/
│   ├── 404.php
│   ├── 500.php
│   ├── maintenance.php
│   └── blocked.php
│
├── assets/
│   ├── css/
│   │   ├── animations.css
│   │   ├── style.css
│   │   ├── mobile.css
│   │   ├── premium.css             (luxury layer)
│   │   └── games.css               (spin, coin hunt, mystery box)
│   ├── js/
│   │   ├── popup.js
│   │   ├── main.js
│   │   ├── mobile.js
│   │   ├── countdown.js
│   │   ├── animations.js
│   │   ├── animations-pro.js       (confetti, particle, counter, tilt)
│   │   ├── qrcode-pure.js          (QR rendering with NOXARA branding)
│   │   ├── slider-captcha.js
│   │   ├── spin-wheel.js
│   │   ├── coin-hunt.js
│   │   ├── mystery-box.js
│   │   └── theme-switcher.js
│   └── img/
│       ├── icons/icons.svg         (60+ symbols)
│       ├── pwa/
│       │   ├── icon-192.svg
│       │   └── icon-512.svg
│       ├── illustrations/
│       │   ├── avatar-default.svg
│       │   ├── welcome-mining.svg
│       │   ├── robot-mascot.svg
│       │   ├── empty-state.svg
│       │   └── banner-1.svg, banner-2.svg, banner-3.svg
│       └── pattern/
│           ├── diamond.svg
│           └── marble.svg
│
├── uploads/
│   ├── avatars/
│   ├── products/
│   ├── banners/
│   ├── ads/
│   ├── chat/
│   ├── app/                        (untuk APK)
│   └── team/                       (foto tim)
│
├── backups/
├── logs/
└── database/
    └── dashboard.sql               (40+ tabel + seed data)
```

---

## 🗄️ DATABASE TABLES (60+ Tables)

Tabel utama (sudah ada di v1):
- admin_users, users, user_wallets, user_sessions, user_login_logs
- vip_levels, vip_codes, bank_accounts
- withdrawals, transactions, transaction_ledger
- product_categories, products, user_products, mining_logs
- referrals, commissions, commission_settings
- vouchers, user_vouchers
- ads, ad_watches, ad_settings
- daily_reward_settings, daily_reward_items, user_daily_claims
- missions, user_missions
- chat_rooms, chat_messages, chat_templates
- notifications, notification_settings
- banners, announcements, platform_info, contact_settings
- popup_settings, settings, marquee_settings
- leaderboard_cache, admin_logs, cron_logs, password_resets
- backup_logs, legal_pages, admin_security_logs, wallet_adjustments

Tabel baru v2:
- topups, qris_settings
- daily_checkins, daily_checkin_settings
- spin_settings, spin_prizes, spin_logs
- quest_definitions, user_quest_progress
- mystery_box_settings, mystery_box_prizes, mystery_box_logs
- coin_hunt_settings, coin_hunt_logs
- achievements, user_achievements
- activity_feed
- flash_sales
- lucky_draws, lucky_draw_tickets
- team_members
- app_releases
- community_chat_messages
- watch_videos, watch_logs
- first_topup_claims

`user_products` ALTER add: mining_started_at, mining_finished_at, last_mining_date, mining_state
`mining_logs` ALTER add: status, started_at, finished_at
`users` ALTER add: birthday, theme_pref, sound_enabled, last_checkin_date, current_streak, mining_streak, total_referral_pending, bonus_count_paid

Detail schema lihat `database/dashboard.sql`.

---

## 🚀 CARA DEPLOY

### Di VPS aaPanel + Nginx:

1. **Upload ZIP** ke `/www/wwwroot/noxara.page/`, extract di root
2. **Buat database** di aaPanel: `noxara_oke12` / user `noxara_Oke12` / password
3. **Import** `database/dashboard.sql` via phpMyAdmin
4. **Edit** `config/config.php`:
   ```php
   define('DB_PASS', 'password_anda');
   define('SETUP_TOKEN', 'random_token_panjang');
   ```
5. **Set permission**: `chmod 755` untuk `uploads/`, `logs/`, `backups/`
6. **Set PHP** version 8.2 di aaPanel
7. **Pasang nginx.conf** di config domain
8. **Setup cron jobs** sesuai daftar di atas
9. **Buka** `setup_check.php?token=...` → pastikan PASS
10. **Login admin**: `superadmin` / `Admin@123456` → ganti password
11. **Setup awal** di admin:
    - Settings → Kontak (WhatsApp, Telegram)
    - Marquee
    - Popup welcome
    - Banner upload
    - QRIS settings (sudah ada credentials default)
    - App settings (URL APK)
12. **Hapus** `setup_check.php` setelah deploy
13. **Force HTTPS** + SSL Let's Encrypt
14. **Upload APK** ke `/uploads/app/noxara.apk` jika ada

---

## 🎬 FINAL CHECKLIST (DOD - Definition of Done)

### Functional (harus jalan):
- [ ] Register user dengan slider captcha + bonus 10rb ke bonus_balance
- [ ] Login dengan slider captcha + rate limit
- [ ] Forgot password dengan slider captcha
- [ ] Dashboard 8 menu + saldo + tombol tarik/topup + banner + stats live + activity feed
- [ ] Mining 2 jam: klik → countdown → auto cair (cron) atau klaim manual
- [ ] Daily reset 00:01: advance days_claimed paket yang tidak mining
- [ ] Beli paket: popup detail + voucher + PIN → potong saldo
- [ ] Topup QRIS: pilih nominal → voucher → generate → polling status → cair
- [ ] Withdraw: blok jika bonus_balance > 0, hold balance saat pengajuan
- [ ] Voucher 3 jenis dengan VIP-locked
- [ ] Referral 3 level + ON/OFF status + share
- [ ] Daily Bonus center 14 section semua bisa diklaim
- [ ] Achievement auto-unlock saat memenuhi kriteria
- [ ] Leaderboard daily/weekly/monthly
- [ ] Community chat (basic moderated)
- [ ] Profile dengan member card + badges + 2FA + theme switcher
- [ ] Admin panel CRUD untuk SEMUA fitur

### UI/UX:
- [ ] Theme dark obsidian premium
- [ ] Glassmorphism + holographic + gold accent
- [ ] Animasi A1-A15 + L1-L20 + B1-B6 + I1-I8
- [ ] Sound effects toggleable
- [ ] Confetti + particle burst
- [ ] Mobile-first 360/390/430px
- [ ] Bottom nav 5 tab + FAB sheet
- [ ] Drawer sidebar
- [ ] Branded QR with NOXARA header

### Security:
- [ ] CSRF semua form
- [ ] bcrypt password + PIN
- [ ] Slider captcha
- [ ] Rate limit login
- [ ] Session secure
- [ ] Block sensitive folders
- [ ] Upload validation

### Server:
- [ ] nginx.conf siap
- [ ] .htaccess siap
- [ ] manifest.json + service-worker.js
- [ ] setup_check.php
- [ ] Panduan deploy aaPanel + cPanel

---

## 📞 CREDENTIALS DEFAULT

```
Admin Panel   : /admin/login.php
Username      : superadmin
Password      : Admin@123456
SETUP_TOKEN   : NOXARA_SETUP_GANTI_TOKEN_INI

Cashify QRIS  :
  API_KEY : cashify_261885e5c5f830e68f929de05e3bfdf72e118d859edc5419472f79a813eed3ea
  QRIS_ID : 1b935c41-bf43-4075-8f57-56b6cbfa2d07

DB Default    :
  HOST: localhost
  PORT: 3306
  NAME: noxara_oke12
  USER: noxara_Oke12
  PASS: GANTI_PASSWORD_DATABASE
```

**WAJIB ganti `Admin@123456`, `SETUP_TOKEN`, dan `DB_PASS` setelah deploy!**

---

## 🎯 SCOPE STATUS

### Fase 1 (Sudah Done di branch noxara-v1):
- ✅ Auth, dashboard, products, packages, claim, withdraw, bank, referral, vouchers, VIP, history, profile, security, notifications, admin panel, popup, PWA basic
- ✅ 88 PHP files, 48 tables, 5 JS, 3 CSS, panduan deploy

### Fase 2 (In Progress di branch noxara-v2):
- ⏳ Mining 2-hour rewrite
- ⏳ Topup QRIS Cashify
- ⏳ Home redesign (8 menu)
- ⏳ Daily Bonus center 14 section
- ⏳ Slider captcha
- ⏳ Premium UI overhaul (L1-L20, B1-B6, I1-I8)
- ⏳ Profile redesign (P1-P12)
- ⏳ Referral revamp + ON/OFF + share
- ⏳ Cara Kerja, Tim, Download Aplikasi pages
- ⏳ Mining history page
- ⏳ Achievement, Leaderboard, Community chat
- ⏳ Lucky Draw, Watch & Earn, Cashback Day
- ⏳ Disclaimer removal
- ⏳ Stats fake live + Activity feed
- ⏳ Admin panels untuk semua fitur baru
- ⏳ Cron jobs lengkap

---

## 🤝 KONTAK PROYEK

Owner: permatasariberlianabeauty-prog
Repo: github.com/permatasariberlianabeauty-prog/Kapan
Branch v1: noxara-v1 (foundation, working)
Branch v2: noxara-v2 (premium, in progress)

---

**END OF PROMPT — DOKUMEN INI ADALAH SINGLE SOURCE OF TRUTH UNTUK PROJECT NOXARA.**

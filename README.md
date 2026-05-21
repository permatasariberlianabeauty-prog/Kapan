# NOXARA

**Invest Smarter, Grow Faster** - Platform investasi mining digital mobile-first.

## Tech Stack

- **Backend:** PHP 8.2 native (no framework)
- **Database:** MySQL / MariaDB (MySQLi prepared statements)
- **Frontend:** HTML + CSS vanilla + JavaScript vanilla (no Bootstrap, no jQuery, no React/Vue)
- **PWA:** Service Worker + Web Manifest
- **Target:** VPS aaPanel + Nginx, atau cPanel + Apache

## Tema

Dark Obsidian:
- Background: `#0A0E1A`
- Card: `#0F1629`
- Aksen: Cyan `#00D4FF` + Purple `#7B2FFF`

Fonts: Plus Jakarta Sans, Space Grotesk, Orbitron.

## Struktur Project

```
/
├── index.php              ← Landing page + router
├── .htaccess              ← Apache config
├── nginx.conf             ← Nginx config (aaPanel)
├── setup_check.php        ← Server check (token-protected)
├── manifest.json          ← PWA manifest
├── service-worker.js      ← PWA service worker
├── config/                ← DB & app config
├── includes/              ← Helpers (auth, wallet, ledger, vip, ...)
├── auth/                  ← Login, register, logout, reset
├── pages/                 ← Member pages
├── admin/                 ← Admin panel
├── api/                   ← JSON endpoints (AJAX)
├── cron/                  ← Cron jobs
├── errors/                ← 404, 500, maintenance, blocked
├── assets/                ← CSS, JS, SVG icons, PWA icons
├── uploads/               ← User uploads
├── backups/               ← Database backups
├── logs/                  ← App logs
└── database/dashboard.sql ← Schema + seed data
```

## Fitur

### Member
- Register & login dengan rate limit
- Dashboard mobile-first dengan saldo, profit hari ini, paket aktif
- 15 paket investasi (3 kategori × 5 produk × 30 hari)
- Beli paket dengan voucher diskon (popup detail → popup PIN)
- Klaim profit harian (countdown reload-on-done)
- Withdraw 2-step (form → konfirmasi PIN)
- Bank account CRUD (BCA, BRI, BNI, Mandiri, CIMB, DANA, OVO, GoPay, ShopeePay)
- Referral 3 level (3% / 1.5% / 0.75%)
- VIP 0-3 dengan auto-upgrade & redeem code
- Voucher 3 jenis (produk, isi ulang, redeem cash)
- Riwayat transaksi (filter by type)
- Profil + avatar + security (password & PIN)

### Admin
- Dashboard statistik real-time
- Kelola member (block, reset password/PIN, set VIP)
- Approve/reject withdraw (auto refund jika ditolak)
- **Wallet adjustments**: tambah/kurangi saldo manual (untuk topup manual sementara fitur deposit belum ada)
- CRUD produk (auto-hitung ROI)
- CRUD voucher (3 jenis dengan VIP min/max lock)
- VIP settings & VIP code generator
- Commission settings (% per level)
- Banner CRUD + popup config
- Notifikasi (broadcast atau per-user)
- Legal pages editor
- Reports + CSV export
- Cron status & backup logs
- Admin user CRUD (multi-role)

### Saldo Logic (PENTING)
- Database: 2 field (`balance` + `bonus_balance`)
- UI: tampilkan sebagai 1 saldo gabungan
- **Withdraw diblokir total jika `bonus_balance > 0`** (user wajib pakai bonus dulu)
- Beli paket: potong `bonus_balance` dulu sampai habis, sisanya dari `balance`
- Profit harian, komisi referral, daily reward → SELALU masuk `balance`
- Modal kembali saat paket selesai → hanya bagian dari `balance` yang dikembalikan
- Auto VIP upgrade saat total topup melewati threshold (tidak turun)

### VIP Tiers
| Level | Min Topup | Min WD | Fee Admin |
|-------|-----------|--------|-----------|
| VIP 0 | Rp 0 (auto saat daftar) | Rp 100.000 | 10% |
| VIP 1 | Rp 50.000 | Rp 50.000 | 5% |
| VIP 2 | Rp 150.000 | Rp 30.000 | 3% |
| VIP 3 | Rp 1.000.000 | Bebas | GRATIS |

## Deployment

- **VPS aaPanel + Nginx:** lihat [PANDUAN_VPS_AAPANEL.md](PANDUAN_VPS_AAPANEL.md)
- **cPanel hosting:** lihat [PANDUAN_HOSTING_CPANEL.md](PANDUAN_HOSTING_CPANEL.md)

## Default Credentials

```
Admin:
  URL: /admin/login.php
  Username: superadmin
  Password: Admin@123456 (WAJIB DIGANTI setelah login pertama!)
```

## Disclaimer

⚠️ NOXARA bukan produk berlisensi OJK. Investasi mengandung risiko. Pengguna bertanggung jawab atas keputusan investasi masing-masing. Source code ini disediakan apa adanya untuk keperluan pembelajaran/development.

## Versi

`1.0.0` - Fase 1 Complete

### Fase 1 (Implemented)
✅ Auth, dashboard, products, packages, claim, withdraw, bank, referral, vouchers, VIP, history, profile, security, notifications, admin panel lengkap, popup, PWA basic.

### Fase 2 (Coming Soon - tabel sudah ready)
🔜 Tonton iklan, hadiah harian, misi, leaderboard, profit calendar, live chat admin.

## Lisensi

Custom / proprietary. Konsultasi kepemilikan ke developer.

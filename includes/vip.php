<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * VIP helpers
 *
 * VIP dihitung dari total_topup user (akumulasi).
 * total_topup bertambah dari:
 *  - admin koreksi tambah saldo (dengan flag count_as_topup=1)
 *  - deposit (nanti, saat fitur deposit jadi)
 *
 * Bonus registrasi & komisi referral TIDAK dihitung sebagai topup.
 */

function vip_levels_all(): array
{
    return db_fetch_all("SELECT * FROM vip_levels ORDER BY level ASC");
}

function vip_get(int $level): ?array
{
    return db_fetch("SELECT * FROM vip_levels WHERE level = ? LIMIT 1", 'i', [$level]);
}

function vip_recalculate(int $userId): int
{
    $u = db_fetch("SELECT total_topup, vip_level FROM users WHERE id = ? LIMIT 1", 'i', [$userId]);
    if (!$u) return 0;
    $totalTopup = (float)$u['total_topup'];
    $currentLevel = (int)$u['vip_level'];

    // Find max VIP level user qualifies for
    $newLevel = $currentLevel;
    $rows = db_fetch_all("SELECT level, min_topup FROM vip_levels ORDER BY level DESC");
    foreach ($rows as $r) {
        if ($totalTopup >= (float)$r['min_topup']) {
            $newLevel = max($newLevel, (int)$r['level']); // VIP tidak turun
            break;
        }
    }

    if ($newLevel > $currentLevel) {
        db_execute("UPDATE users SET vip_level = ? WHERE id = ?", 'ii', [$newLevel, $userId]);
        // Notif VIP up
        notif_push($userId, 'Selamat! Naik VIP', "Anda naik ke " . vip_label($newLevel) . ". Cek keuntungan baru di halaman VIP.", 'success', '/pages/vip.php');
    }
    return $newLevel;
}

function vip_add_topup(int $userId, float $amount): int
{
    db_execute("UPDATE users SET total_topup = total_topup + ? WHERE id = ?", 'di', [$amount, $userId]);
    return vip_recalculate($userId);
}

function vip_redeem_code(int $userId, string $code): array
{
    $vc = db_fetch("SELECT * FROM vip_codes WHERE code = ? LIMIT 1", 's', [$code]);
    if (!$vc) {
        return ['ok' => false, 'message' => 'Kode tidak ditemukan'];
    }
    if ($vc['status'] !== 'active') {
        return ['ok' => false, 'message' => 'Kode tidak aktif'];
    }
    if ($vc['expires_at'] && strtotime($vc['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'Kode sudah kedaluwarsa'];
    }
    if ((int)$vc['used_count'] >= (int)$vc['max_uses']) {
        return ['ok' => false, 'message' => 'Kode sudah habis dipakai'];
    }
    $u = current_user();
    $target = (int)$vc['target_vip_level'];
    if ((int)$u['vip_level'] >= $target) {
        return ['ok' => false, 'message' => 'VIP Anda sudah ' . vip_label((int)$u['vip_level'])];
    }
    db_execute("UPDATE users SET vip_level = ? WHERE id = ?", 'ii', [$target, $userId]);
    db_execute("UPDATE vip_codes SET used_count = used_count + 1 WHERE id = ?", 'i', [(int)$vc['id']]);
    notif_push($userId, 'Selamat! Naik VIP', "Anda berhasil naik ke " . vip_label($target) . " menggunakan kode.", 'success', '/pages/vip.php');
    return ['ok' => true, 'message' => 'Berhasil naik ke ' . vip_label($target), 'new_level' => $target];
}

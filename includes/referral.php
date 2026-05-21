<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Referral helpers
 */

function referral_resolve_uplines(int $userId, int $maxLevel = 3): array
{
    $uplines = [];
    $current = $userId;
    for ($lvl = 1; $lvl <= $maxLevel; $lvl++) {
        $row = db_fetch("SELECT referred_by FROM users WHERE id = ?", 'i', [$current]);
        if (!$row || empty($row['referred_by'])) break;
        $up = (int)$row['referred_by'];
        $uplines[$lvl] = $up;
        $current = $up;
    }
    return $uplines;
}

function referral_save_chain(int $userId, ?int $parentId): void
{
    if (!$parentId) return;
    $current = $parentId;
    for ($lvl = 1; $lvl <= 3; $lvl++) {
        if (!$current) break;
        db_execute(
            "INSERT IGNORE INTO referrals (user_id, upline_id, level) VALUES (?, ?, ?)",
            'iii',
            [$userId, $current, $lvl]
        );
        $row = db_fetch("SELECT referred_by FROM users WHERE id = ?", 'i', [$current]);
        $current = $row && !empty($row['referred_by']) ? (int)$row['referred_by'] : null;
    }
}

function referral_distribute(int $fromUserId, float $purchaseAmount, int $userProductId): void
{
    $settings = db_fetch_all("SELECT * FROM commission_settings WHERE enabled = 1 ORDER BY level ASC");
    if (!$settings) return;

    $uplines = referral_resolve_uplines($fromUserId, 3);
    foreach ($settings as $s) {
        $lvl = (int)$s['level'];
        $percent = (float)$s['percent'];
        if (!isset($uplines[$lvl])) continue;
        $uplineId = $uplines[$lvl];
        $amount = round($purchaseAmount * ($percent / 100), 2);
        if ($amount <= 0) continue;

        db_execute(
            "INSERT INTO commissions (user_id, from_user_id, level, percent, amount, source, reference_id)
             VALUES (?, ?, ?, ?, ?, 'product_purchase', ?)",
            'iiiddi',
            [$uplineId, $fromUserId, $lvl, $percent, $amount, $userProductId]
        );

        // Credit ke saldo utama upline
        wallet_credit($uplineId, 'balance', $amount, TX_REFERRAL, [
            'reference_type' => 'commission',
            'reference_id'   => $userProductId,
            'count_total_referral' => true,
            'description'    => "Komisi L{$lvl} dari pembelian downline",
        ]);
        tx_record($uplineId, TX_REFERRAL, $amount, 'commission', $userProductId,
            "Komisi L{$lvl} {$percent}% dari pembelian Rp " . number_format($purchaseAmount, 0, ',', '.'));

        notif_push($uplineId, 'Komisi Referral', "Anda menerima komisi L{$lvl} sebesar Rp " . number_format($amount, 0, ',', '.'),
            'success', '/pages/referral.php');
    }
}

function referral_count_downlines(int $userId, int $level = 1): int
{
    $r = db_fetch("SELECT COUNT(*) AS c FROM referrals WHERE upline_id = ? AND level = ?", 'ii', [$userId, $level]);
    return (int)($r['c'] ?? 0);
}

function referral_active_count(int $userId, int $level = 1): int
{
    $r = db_fetch(
        "SELECT COUNT(DISTINCT u.id) AS c
         FROM referrals r
         JOIN users u ON u.id = r.user_id
         WHERE r.upline_id = ? AND r.level = ? AND u.total_purchase > 0",
        'ii', [$userId, $level]
    );
    return (int)($r['c'] ?? 0);
}

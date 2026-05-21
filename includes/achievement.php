<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Achievement system - auto unlock saat target tercapai.
 */

function achievement_get_user(int $userId): array
{
    return db_fetch_all(
        "SELECT a.*, ua.progress, ua.unlocked, ua.unlocked_at, ua.claimed
         FROM achievements a
         LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ?
         WHERE a.enabled = 1
         ORDER BY a.sort_order ASC",
        'i', [$userId]
    );
}

function achievement_check(int $userId, string $targetType, $value = 1): void
{
    // value bisa berupa total atau increment, kita ambil progress baru
    $achievements = db_fetch_all("SELECT * FROM achievements WHERE enabled = 1 AND target_type = ?", 's', [$targetType]);
    foreach ($achievements as $a) {
        $row = db_fetch("SELECT * FROM user_achievements WHERE user_id = ? AND achievement_id = ?", 'ii', [$userId, (int)$a['id']]);
        $progress = $row ? (int)$row['progress'] : 0;
        $unlocked = $row ? (int)$row['unlocked'] : 0;
        if ($unlocked) continue;

        // increment progress
        if (in_array($targetType, ['login_count', 'mining_count', 'purchase_count', 'topup_count', 'referral_count'], true)) {
            $progress += (int)$value;
        } elseif ($targetType === 'login_streak' || $targetType === 'mining_streak' || $targetType === 'vip_level') {
            $progress = max($progress, (int)$value);
        } else {
            $progress = max($progress, (int)$value);
        }

        $shouldUnlock = $progress >= (int)$a['target_value'];

        if (!$row) {
            db_execute(
                "INSERT INTO user_achievements (user_id, achievement_id, progress, unlocked, unlocked_at, claimed)
                 VALUES (?, ?, ?, ?, ?, 0)",
                'iiiis',
                [$userId, (int)$a['id'], $progress, $shouldUnlock ? 1 : 0, $shouldUnlock ? date('Y-m-d H:i:s') : null]
            );
        } else {
            db_execute(
                "UPDATE user_achievements SET progress = ?, unlocked = ?, unlocked_at = ?
                 WHERE id = ?",
                'iisi',
                [$progress, $shouldUnlock ? 1 : 0, $shouldUnlock ? date('Y-m-d H:i:s') : $row['unlocked_at'], (int)$row['id']]
            );
        }

        if ($shouldUnlock && !$unlocked) {
            // Auto credit reward
            if ((float)$a['reward_amount'] > 0) {
                wallet_credit($userId, 'balance', (float)$a['reward_amount'], TX_BONUS_ACHIEVEMENT, [
                    'reference_type' => 'achievement',
                    'reference_id' => (int)$a['id'],
                    'description' => 'Achievement: ' . $a['name'],
                ]);
                tx_record($userId, TX_BONUS_ACHIEVEMENT, (float)$a['reward_amount'], 'achievement', (int)$a['id'], 'Reward: ' . $a['name']);
                db_execute("UPDATE user_achievements SET claimed = 1 WHERE user_id = ? AND achievement_id = ?",
                    'ii', [$userId, (int)$a['id']]);
            }
            notif_push($userId, '🏆 Achievement Unlocked!',
                'Anda mendapat lencana: ' . $a['name'] . '. ' . ((float)$a['reward_amount'] > 0 ? 'Reward Rp ' . number_format((float)$a['reward_amount'], 0, ',', '.') . ' masuk saldo.' : ''),
                'success', '/pages/profile.php#achievements');
            feed_push($userId, 'badge_unlock', 0, $a['name']);
        }
    }
}

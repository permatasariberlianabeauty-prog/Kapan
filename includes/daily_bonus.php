<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Daily Bonus helpers (check-in, spin, quest, mystery box, coin hunt).
 */

// ============ DAILY CHECK-IN ============
function checkin_status(int $userId): array
{
    $u = db_fetch("SELECT current_streak, last_checkin_date FROM users WHERE id = ?", 'i', [$userId]);
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $streak = (int)($u['current_streak'] ?? 0);
    $last = $u['last_checkin_date'] ?? null;
    $claimedToday = ($last === $today);
    $brokenStreak = ($last !== null && $last !== $today && $last !== $yesterday);

    if ($brokenStreak) {
        $streak = 0;
    }

    $nextDay = $claimedToday ? $streak : ($streak >= 7 ? 1 : $streak + 1);
    $items = db_fetch_all("SELECT * FROM daily_checkin_settings ORDER BY day_number ASC");
    $itemMap = [];
    foreach ($items as $it) $itemMap[(int)$it['day_number']] = $it;

    return [
        'streak'       => $streak,
        'last_date'    => $last,
        'claimed_today' => $claimedToday,
        'next_day'     => $nextDay,
        'items'        => $itemMap,
    ];
}

function checkin_claim(int $userId): array
{
    $st = checkin_status($userId);
    if ($st['claimed_today']) {
        return ['ok' => false, 'message' => 'Sudah klaim hari ini'];
    }
    $today = date('Y-m-d');
    $newStreak = $st['next_day']; // after claim, streak becomes this
    $item = $st['items'][$newStreak] ?? null;
    if (!$item) return ['ok' => false, 'message' => 'Konfigurasi check-in tidak ditemukan'];
    $amount = (float)$item['amount'];

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        db_execute(
            "INSERT INTO daily_checkins (user_id, claim_date, day_in_streak, amount) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id=id",
            'isid',
            [$userId, $today, $newStreak, $amount]
        );
        db_execute("UPDATE users SET current_streak = ?, last_checkin_date = ? WHERE id = ?",
            'isi', [$newStreak, $today, $userId]);
        wallet_credit($userId, 'balance', $amount, TX_BONUS_CHECKIN, [
            'reference_type' => 'daily_checkin',
            'description' => 'Daily check-in hari ke-' . $newStreak,
        ]);
        tx_record($userId, TX_BONUS_CHECKIN, $amount, 'daily_checkin', null, 'Check-in hari ke-' . $newStreak);

        // Update achievement
        achievement_check($userId, 'login_streak', $newStreak);

        $db->commit();
        return ['ok' => true, 'amount' => $amount, 'day' => $newStreak, 'streak' => $newStreak];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

// ============ SPIN WHEEL ============
function spin_used_today(int $userId): int
{
    $r = db_fetch("SELECT COUNT(*) AS c FROM spin_logs WHERE user_id = ? AND DATE(created_at) = CURDATE()", 'i', [$userId]);
    return (int)($r['c'] ?? 0);
}

function spin_pick_prize(): ?array
{
    $prizes = db_fetch_all("SELECT * FROM spin_prizes WHERE enabled = 1 ORDER BY id ASC");
    if (empty($prizes)) return null;
    $totalProb = 0;
    foreach ($prizes as $p) $totalProb += (float)$p['probability'];
    if ($totalProb <= 0) return null;
    $rand = mt_rand(0, (int)($totalProb * 100)) / 100;
    $cum = 0;
    foreach ($prizes as $p) {
        $cum += (float)$p['probability'];
        if ($rand <= $cum) return $p;
    }
    return $prizes[count($prizes) - 1];
}

function spin_play(int $userId, bool $isPaid = false): array
{
    $cfg = db_fetch("SELECT * FROM spin_settings ORDER BY id ASC LIMIT 1");
    $freeAllowed = (int)($cfg['free_spins_per_day'] ?? 1);
    $cost = (float)($cfg['cost_extra_spin'] ?? 5000);
    $usedToday = spin_used_today($userId);

    if (!$isPaid && $usedToday >= $freeAllowed) {
        return ['ok' => false, 'message' => 'Free spin habis. Beli spin ekstra Rp ' . number_format($cost, 0, ',', '.')];
    }
    if ($isPaid) {
        $w = wallet_get($userId);
        $total = (float)$w['balance'] + (float)$w['bonus_balance'];
        if ($total < $cost) return ['ok' => false, 'message' => 'Saldo tidak cukup untuk beli spin'];
    }
    $prize = spin_pick_prize();
    if (!$prize) return ['ok' => false, 'message' => 'Tidak ada hadiah tersedia'];

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        if ($isPaid) {
            // potong dari balance dulu, lalu bonus
            $w = wallet_get($userId);
            $fromBal = min((float)$w['balance'], $cost);
            $fromBonus = $cost - $fromBal;
            if ($fromBal > 0) wallet_debit($userId, 'balance', $fromBal, 'spin_purchase', ['description' => 'Beli spin ekstra']);
            if ($fromBonus > 0) wallet_debit($userId, 'bonus_balance', $fromBonus, 'spin_purchase', ['description' => 'Beli spin ekstra (bonus)']);
        }
        $amount = (float)$prize['amount'];
        wallet_credit($userId, 'balance', $amount, TX_BONUS_SPIN, [
            'reference_type' => 'spin',
            'description' => 'Spin Wheel reward: ' . $prize['label'],
        ]);
        tx_record($userId, TX_BONUS_SPIN, $amount, 'spin', null, 'Spin Wheel: ' . $prize['label']);
        db_execute("INSERT INTO spin_logs (user_id, prize_id, amount, is_paid) VALUES (?, ?, ?, ?)",
            'iidi', [$userId, (int)$prize['id'], $amount, $isPaid ? 1 : 0]);

        if ($amount >= 1000) feed_push($userId, 'spin_win', $amount);
        $db->commit();
        return ['ok' => true, 'prize' => $prize, 'amount' => $amount];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

// ============ DAILY QUEST ============
function quest_get_today(int $userId): array
{
    $today = date('Y-m-d');
    $defs = db_fetch_all("SELECT * FROM quest_definitions WHERE enabled = 1 ORDER BY sort_order ASC");
    $out = [];
    foreach ($defs as $d) {
        $prog = db_fetch("SELECT * FROM user_quest_progress WHERE user_id = ? AND quest_id = ? AND quest_date = ?",
            'iis', [$userId, (int)$d['id'], $today]);
        $out[] = array_merge($d, [
            'progress' => $prog ? (int)$prog['progress'] : 0,
            'completed' => $prog ? (int)$prog['completed'] : 0,
            'claimed' => $prog ? (int)$prog['claimed'] : 0,
        ]);
    }
    return $out;
}

function quest_progress(int $userId, string $questCode, int $increment = 1): void
{
    $today = date('Y-m-d');
    $d = db_fetch("SELECT * FROM quest_definitions WHERE code = ? AND enabled = 1", 's', [$questCode]);
    if (!$d) return;
    $row = db_fetch("SELECT * FROM user_quest_progress WHERE user_id = ? AND quest_id = ? AND quest_date = ?",
        'iis', [$userId, (int)$d['id'], $today]);
    $progress = ($row ? (int)$row['progress'] : 0) + $increment;
    $completed = $progress >= (int)$d['target_value'];
    if (!$row) {
        db_execute(
            "INSERT INTO user_quest_progress (user_id, quest_id, quest_date, progress, completed) VALUES (?, ?, ?, ?, ?)",
            'iisii',
            [$userId, (int)$d['id'], $today, $progress, $completed ? 1 : 0]
        );
    } else {
        db_execute("UPDATE user_quest_progress SET progress = ?, completed = ? WHERE id = ?",
            'iii', [$progress, $completed ? 1 : 0, (int)$row['id']]);
    }
}

function quest_claim(int $userId, int $questId): array
{
    $today = date('Y-m-d');
    $row = db_fetch("SELECT q.*, p.progress, p.completed, p.claimed FROM quest_definitions q
                     LEFT JOIN user_quest_progress p ON p.quest_id = q.id AND p.user_id = ? AND p.quest_date = ?
                     WHERE q.id = ?", 'isi', [$userId, $today, $questId]);
    if (!$row) return ['ok' => false, 'message' => 'Quest tidak ditemukan'];
    if (!$row['completed']) return ['ok' => false, 'message' => 'Quest belum selesai'];
    if ($row['claimed']) return ['ok' => false, 'message' => 'Sudah klaim'];

    $amount = (float)$row['reward_amount'];
    db_execute("INSERT INTO user_quest_progress (user_id, quest_id, quest_date, progress, completed, claimed, claimed_at)
                VALUES (?, ?, ?, ?, 1, 1, NOW())
                ON DUPLICATE KEY UPDATE claimed = 1, claimed_at = NOW()",
        'iisi', [$userId, $questId, $today, (int)$row['progress']]);
    wallet_credit($userId, 'balance', $amount, TX_BONUS_QUEST, [
        'reference_type' => 'quest',
        'reference_id' => $questId,
        'description' => 'Quest: ' . $row['title'],
    ]);
    tx_record($userId, TX_BONUS_QUEST, $amount, 'quest', $questId, 'Quest: ' . $row['title']);
    return ['ok' => true, 'amount' => $amount];
}

// ============ MYSTERY BOX ============
function mystery_box_used_today(int $userId, string $type = 'free'): int
{
    $r = db_fetch("SELECT COUNT(*) AS c FROM mystery_box_logs WHERE user_id = ? AND box_type = ? AND DATE(created_at) = CURDATE()",
        'is', [$userId, $type]);
    return (int)($r['c'] ?? 0);
}

function mystery_box_pick_prize(): ?array
{
    $prizes = db_fetch_all("SELECT * FROM mystery_box_prizes WHERE enabled = 1");
    if (empty($prizes)) return null;
    $total = 0;
    foreach ($prizes as $p) $total += (float)$p['probability'];
    $rand = mt_rand(0, (int)($total * 100)) / 100;
    $cum = 0;
    foreach ($prizes as $p) {
        $cum += (float)$p['probability'];
        if ($rand <= $cum) return $p;
    }
    return $prizes[count($prizes) - 1];
}

function mystery_box_open(int $userId, bool $isPaid = false, float $cost = 0): array
{
    $cfg = db_fetch("SELECT * FROM mystery_box_settings ORDER BY id ASC LIMIT 1");
    $freeAllowed = (int)($cfg['free_per_day'] ?? 1);
    if (!$isPaid) {
        if (mystery_box_used_today($userId, 'free') >= $freeAllowed) {
            return ['ok' => false, 'message' => 'Free box habis hari ini'];
        }
    } else {
        $w = wallet_get($userId);
        $total = (float)$w['balance'] + (float)$w['bonus_balance'];
        if ($total < $cost) return ['ok' => false, 'message' => 'Saldo tidak cukup'];
    }
    $prize = mystery_box_pick_prize();
    if (!$prize) return ['ok' => false, 'message' => 'Tidak ada hadiah'];

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        if ($isPaid && $cost > 0) {
            $w = wallet_get($userId);
            $fromBal = min((float)$w['balance'], $cost);
            $fromBonus = $cost - $fromBal;
            if ($fromBal > 0) wallet_debit($userId, 'balance', $fromBal, 'mbox_purchase', ['description' => 'Beli mystery box']);
            if ($fromBonus > 0) wallet_debit($userId, 'bonus_balance', $fromBonus, 'mbox_purchase', ['description' => 'Beli mystery box (bonus)']);
        }
        $amount = (float)$prize['amount'];
        wallet_credit($userId, 'balance', $amount, TX_BONUS_MYSTERY, [
            'reference_type' => 'mystery_box',
            'description' => 'Mystery Box: ' . $prize['label'],
        ]);
        tx_record($userId, TX_BONUS_MYSTERY, $amount, 'mystery_box', null, 'Mystery Box: ' . $prize['label']);
        db_execute("INSERT INTO mystery_box_logs (user_id, box_type, cost, prize_amount) VALUES (?, ?, ?, ?)",
            'isdd', [$userId, $isPaid ? 'paid' : 'free', $cost, $amount]);
        $db->commit();
        return ['ok' => true, 'prize' => $prize, 'amount' => $amount];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

// ============ COIN HUNT GAME ============
function coin_hunt_status(int $userId): array
{
    $cfg = db_fetch("SELECT * FROM coin_hunt_settings ORDER BY id ASC LIMIT 1");
    $today = date('Y-m-d');
    $row = db_fetch("SELECT * FROM coin_hunt_logs WHERE user_id = ? AND play_date = ?", 'is', [$userId, $today]);
    $earned = $row ? (float)$row['total_amount'] : 0;
    $maxPerDay = (float)($cfg['max_per_day'] ?? 2000);
    return [
        'config' => $cfg,
        'earned_today' => $earned,
        'max_per_day' => $maxPerDay,
        'remaining' => max(0, $maxPerDay - $earned),
    ];
}

function coin_hunt_finish(int $userId, int $coinsCaught): array
{
    $st = coin_hunt_status($userId);
    if ($st['remaining'] <= 0) return ['ok' => false, 'message' => 'Sudah mencapai batas harian'];
    $cfg = $st['config'];
    $coinsCaught = max(0, min((int)$cfg['coins_per_session'], $coinsCaught));
    if ($coinsCaught === 0) return ['ok' => false, 'message' => 'Tidak ada koin yang tertangkap'];

    $minPer = (float)$cfg['min_per_coin'];
    $maxPer = (float)$cfg['max_per_coin'];
    $earnedSession = 0;
    for ($i = 0; $i < $coinsCaught; $i++) {
        $earnedSession += mt_rand((int)$minPer, (int)$maxPer);
    }
    if ($earnedSession > $st['remaining']) $earnedSession = $st['remaining'];

    $today = date('Y-m-d');
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        db_execute(
            "INSERT INTO coin_hunt_logs (user_id, play_date, coins_caught, total_amount) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE coins_caught = coins_caught + VALUES(coins_caught), total_amount = total_amount + VALUES(total_amount)",
            'isid',
            [$userId, $today, $coinsCaught, $earnedSession]
        );
        wallet_credit($userId, 'balance', $earnedSession, TX_BONUS_COIN_HUNT, [
            'reference_type' => 'coin_hunt',
            'description' => "Coin Hunt: {$coinsCaught} coins",
        ]);
        tx_record($userId, TX_BONUS_COIN_HUNT, $earnedSession, 'coin_hunt', null, "Coin Hunt: {$coinsCaught} coins");
        $db->commit();
        return ['ok' => true, 'amount' => $earnedSession, 'coins' => $coinsCaught];
    } catch (Throwable $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

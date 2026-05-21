<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Wallet helpers
 *
 * Saldo logic:
 * - balance     : saldo utama (bisa WD, beli produk)
 * - bonus_balance : saldo bonus (TIDAK bisa WD, hanya untuk beli produk)
 * - WD diblok jika bonus_balance > 0 (user wajib pakai bonus dulu via beli paket)
 */

function wallet_get(int $userId): array
{
    $w = db_fetch("SELECT * FROM user_wallets WHERE user_id = ? LIMIT 1", 'i', [$userId]);
    if (!$w) {
        db_execute("INSERT INTO user_wallets (user_id) VALUES (?)", 'i', [$userId]);
        $w = db_fetch("SELECT * FROM user_wallets WHERE user_id = ? LIMIT 1", 'i', [$userId]);
    }
    return $w;
}

function wallet_total(int $userId): float
{
    $w = wallet_get($userId);
    return (float)$w['balance'] + (float)$w['bonus_balance'];
}

/**
 * Add to wallet (in)
 */
function wallet_credit(int $userId, string $walletType, float $amount, string $txType, array $extra = []): void
{
    if ($amount <= 0) return;
    if (!in_array($walletType, ['balance', 'bonus_balance'], true)) {
        throw new InvalidArgumentException('Invalid wallet type');
    }

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $w = wallet_get($userId);
        $before = (float)$w[$walletType];
        $after = $before + $amount;

        $field = $walletType;
        db_execute("UPDATE user_wallets SET {$field} = {$field} + ? WHERE user_id = ?",
            'di', [$amount, $userId]);

        // optional aggregate updates
        if (!empty($extra['count_total_profit'])) {
            db_execute("UPDATE user_wallets SET total_profit = total_profit + ? WHERE user_id = ?",
                'di', [$amount, $userId]);
        }
        if (!empty($extra['count_total_referral'])) {
            db_execute("UPDATE user_wallets SET total_referral = total_referral + ? WHERE user_id = ?",
                'di', [$amount, $userId]);
        }

        ledger_write([
            'user_id'          => $userId,
            'wallet_type'      => $walletType,
            'transaction_type' => $txType,
            'direction'        => 'in',
            'amount'           => $amount,
            'balance_before'   => $before,
            'balance_after'    => $after,
            'reference_type'   => $extra['reference_type'] ?? null,
            'reference_id'     => $extra['reference_id'] ?? null,
            'admin_id'         => $extra['admin_id'] ?? null,
            'description'      => $extra['description'] ?? null,
        ]);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Deduct from a specific wallet (out)
 */
function wallet_debit(int $userId, string $walletType, float $amount, string $txType, array $extra = []): void
{
    if ($amount <= 0) return;

    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $w = wallet_get($userId);
        $before = (float)$w[$walletType];
        if ($before < $amount) {
            throw new RuntimeException('Saldo tidak mencukupi');
        }
        $after = $before - $amount;
        $field = $walletType;
        db_execute("UPDATE user_wallets SET {$field} = {$field} - ? WHERE user_id = ?",
            'di', [$amount, $userId]);

        ledger_write([
            'user_id'          => $userId,
            'wallet_type'      => $walletType,
            'transaction_type' => $txType,
            'direction'        => 'out',
            'amount'           => $amount,
            'balance_before'   => $before,
            'balance_after'    => $after,
            'reference_type'   => $extra['reference_type'] ?? null,
            'reference_id'     => $extra['reference_id'] ?? null,
            'admin_id'         => $extra['admin_id'] ?? null,
            'description'      => $extra['description'] ?? null,
        ]);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Spend from wallet for product purchase.
 * Logic: pakai bonus_balance dulu sampai habis, sisanya dari balance.
 *
 * Returns ['from_bonus' => float, 'from_balance' => float]
 */
function wallet_spend_for_purchase(int $userId, float $amount, int $productId, int $userProductId, ?string $description = null): array
{
    $db = DB::getInstance();
    $db->begin_transaction();
    try {
        $w = wallet_get($userId);
        $bonus = (float)$w['bonus_balance'];
        $bal = (float)$w['balance'];

        if ($bonus + $bal < $amount) {
            throw new RuntimeException('Saldo total tidak mencukupi');
        }

        $fromBonus = min($bonus, $amount);
        $fromBalance = $amount - $fromBonus;

        if ($fromBonus > 0) {
            $bonusBefore = $bonus;
            $bonusAfter = $bonusBefore - $fromBonus;
            db_execute("UPDATE user_wallets SET bonus_balance = bonus_balance - ? WHERE user_id = ?",
                'di', [$fromBonus, $userId]);
            ledger_write([
                'user_id' => $userId,
                'wallet_type' => 'bonus_balance',
                'transaction_type' => TX_PURCHASE,
                'direction' => 'out',
                'amount' => $fromBonus,
                'balance_before' => $bonusBefore,
                'balance_after' => $bonusAfter,
                'reference_type' => 'user_product',
                'reference_id' => $userProductId,
                'description' => $description ?: 'Pembelian paket (dari saldo bonus)',
            ]);
        }
        if ($fromBalance > 0) {
            $balBefore = $bal;
            $balAfter = $balBefore - $fromBalance;
            db_execute("UPDATE user_wallets SET balance = balance - ? WHERE user_id = ?",
                'di', [$fromBalance, $userId]);
            ledger_write([
                'user_id' => $userId,
                'wallet_type' => 'balance',
                'transaction_type' => TX_PURCHASE,
                'direction' => 'out',
                'amount' => $fromBalance,
                'balance_before' => $balBefore,
                'balance_after' => $balAfter,
                'reference_type' => 'user_product',
                'reference_id' => $userProductId,
                'description' => $description ?: 'Pembelian paket (dari saldo utama)',
            ]);
        }

        // Update aggregate
        db_execute("UPDATE user_wallets SET total_investment = total_investment + ? WHERE user_id = ?",
            'di', [$amount, $userId]);
        db_execute("UPDATE users SET total_purchase = total_purchase + ? WHERE id = ?",
            'di', [$amount, $userId]);

        $db->commit();
        return ['from_bonus' => $fromBonus, 'from_balance' => $fromBalance];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Check if user can withdraw (bonus_balance must be 0).
 */
function withdraw_blocked_reason(int $userId): ?string
{
    $w = wallet_get($userId);
    if ((float)$w['bonus_balance'] > 0) {
        return 'Saldo bonus belum terpakai. Beli paket terlebih dahulu untuk membuka penarikan.';
    }
    return null;
}

<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * Transaction Ledger - audit trail untuk setiap perubahan saldo.
 * Setiap perubahan saldo WAJIB lewat helper ini.
 */

function ledger_write(array $params): int
{
    $defaults = [
        'user_id'        => 0,
        'wallet_type'    => 'balance',
        'transaction_type' => 'unknown',
        'direction'      => 'in',
        'amount'         => 0,
        'balance_before' => 0,
        'balance_after'  => 0,
        'reference_type' => null,
        'reference_id'   => null,
        'admin_id'       => null,
        'description'    => null,
        'ip_address'     => client_ip(),
        'user_agent'     => user_agent(),
    ];
    $p = array_merge($defaults, $params);

    $r = db_execute(
        "INSERT INTO transaction_ledger
         (user_id, wallet_type, transaction_type, direction, amount,
          balance_before, balance_after, reference_type, reference_id,
          admin_id, description, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        'isssdddsiisss',
        [
            (int)$p['user_id'],
            (string)$p['wallet_type'],
            (string)$p['transaction_type'],
            (string)$p['direction'],
            (float)$p['amount'],
            (float)$p['balance_before'],
            (float)$p['balance_after'],
            $p['reference_type'],
            $p['reference_id'] !== null ? (int)$p['reference_id'] : null,
            $p['admin_id'] !== null ? (int)$p['admin_id'] : null,
            $p['description'],
            $p['ip_address'],
            $p['user_agent'],
        ]
    );
    return (int)$r['insert_id'];
}

function tx_record(int $userId, string $type, float $amount, ?string $refType = null, $refId = null, ?string $description = null, string $status = 'completed'): int
{
    $r = db_execute(
        "INSERT INTO transactions (user_id, type, amount, status, reference_type, reference_id, description)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        'isdssis',
        [
            $userId, $type, $amount, $status, $refType,
            $refId !== null ? (int)$refId : null, $description,
        ]
    );
    return (int)$r['insert_id'];
}

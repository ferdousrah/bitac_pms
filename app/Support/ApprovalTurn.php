<?php

namespace App\Support;

/**
 * Whose turn it is on a quotation or cost-estimate approval chain.
 *
 * ⚠️ A chain is decided IN ORDER: Checked By first, then Approved By. A row is
 * "on turn" only when its level is the lowest still pending on its document.
 * Before this rule existed every approver was notified at submission, saw the
 * document on their Approvals list and could approve it on the spot — the
 * Approved By officer could pass a quotation nobody had checked.
 *
 * Works on Eloquent and DB::table() builders alike.
 */
final class ApprovalTurn
{
    /** Table => the column naming the document its rows belong to. */
    private const PARENT_KEYS = [
        'quotation_approvals'     => 'quotation_id',
        'cost_estimate_approvals' => 'cost_estimate_id',
    ];

    public static function apply($query, string $table)
    {
        $fk = self::PARENT_KEYS[$table];

        return $query->whereRaw(
            "`{$table}`.`level` = (SELECT MIN(`t`.`level`) FROM `{$table}` `t`"
            . " WHERE `t`.`{$fk}` = `{$table}`.`{$fk}` AND `t`.`status` = 'pending')"
        );
    }
}

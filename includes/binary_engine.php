<?php
// ============================================================
// includes/binary_engine.php — Commission Calculator Engine
// ============================================================
// This is the heart of the platform.
// Called ONLY from admin deposit approval flow.
// Now supports: Endorsement Referral, Hierarchical Revenue, 
//               Binary Matching Bonus — all from admin settings.
// ============================================================

/**
 * Main entry point after a deposit is approved.
 *
 * Steps:
 * 1. Award ENDORSEMENT REFERRAL commission to direct referrer
 * 2. Award HIERARCHICAL REVENUE to upline chain (up to 5 levels)
 * 3. Propagate deposit amount UP the binary tree, matching left/right (MATCHING BONUS)
 *
 * @param PDO $pdo
 * @param int $depositor_id   The user who made the deposit
 * @param float $amount       Deposit amount approved
 * @param int $deposit_id     FK for commissions table
 */
function process_deposit_commissions(PDO $pdo, int $depositor_id, float $amount, int $deposit_id): void {
    // ── 1. Update depositor's total_invested ──────────────
    $pdo->prepare("UPDATE users SET total_invested = total_invested + ?, status = 'active' WHERE id = ?")
        ->execute([$amount, $depositor_id]);

    // ── 2. Endorsement Referral Commission ────────────────
    // Who directly referred this user (used their referral code)?
    $stmt = $pdo->prepare("SELECT referred_by FROM users WHERE id = ?");
    $stmt->execute([$depositor_id]);
    $row = $stmt->fetch();
    $referrer_id = $row ? (int)$row['referred_by'] : 0;

    if ($referrer_id > 0) {
        $ref_rate = (float)get_setting($pdo, 'endorsement_referral_pct', '8');
        $ref_commission = round($amount * ($ref_rate / 100), 2);
        if ($ref_commission > 0) {
            credit_wallet($pdo, $referrer_id, $ref_commission, 'endorsement_referral',
                $depositor_id, $deposit_id, $amount,
                "Endorsement referral {$ref_rate}% for user #{$depositor_id} deposit of ₹{$amount}"
            );
        }
    }

    // ── 3. Hierarchical Revenue (5-level upline) ──────────
    distribute_hierarchical($pdo, $depositor_id, $amount, $deposit_id);

    // ── 4. Binary Tree Propagation (Matching Bonus) ───────
    propagate_binary($pdo, $depositor_id, $amount, $deposit_id);
}

/**
 * Distribute hierarchical revenue up the referral chain (not binary tree).
 * Goes up through referred_by links, awarding level 1-5 commissions.
 */
function distribute_hierarchical(PDO $pdo, int $depositor_id, float $amount, int $deposit_id): void {
    $current_id = $depositor_id;

    for ($level = 1; $level <= 5; $level++) {
        // Find the referrer (direct upline) of current user
        $stmt = $pdo->prepare("SELECT referred_by FROM users WHERE id = ?");
        $stmt->execute([$current_id]);
        $row = $stmt->fetch();
        if (!$row || !$row['referred_by']) break;

        $upline_id = (int)$row['referred_by'];
        $rate = (float)get_setting($pdo, "hierarchical_level_{$level}_pct", '0');
        if ($rate <= 0) {
            $current_id = $upline_id;
            continue;
        }

        $commission = round($amount * ($rate / 100), 2);
        if ($commission > 0) {
            credit_wallet_with_level($pdo, $upline_id, $commission, 'hierarchical_revenue',
                $depositor_id, $deposit_id, $amount, $level,
                "Level {$level} hierarchical revenue {$rate}% on ₹{$amount} from user #{$depositor_id}"
            );
        }

        $current_id = $upline_id;
    }
}

/**
 * Propagate the deposit amount up the binary tree.
 * At each ancestor, add to left_carry or right_carry,
 * then match and award MATCHING BONUS.
 */
function propagate_binary(PDO $pdo, int $depositor_id, float $amount, int $deposit_id): void {
    $current_id = $depositor_id;
    $carry      = $amount; // amount to propagate upward
    $depth      = 0;
    $max_depth  = 100; // safety limit

    // Get configurable matching rate
    $match_rate = (float)get_setting($pdo, 'matching_bonus_pct', '8');

    while ($depth++ < $max_depth) {
        // Get current node's parent info
        $stmt = $pdo->prepare("SELECT parent_id, position FROM users WHERE id = ?");
        $stmt->execute([$current_id]);
        $node = $stmt->fetch();

        if (!$node || !$node['parent_id']) break; // reached root (no parent)

        $parent_id = (int)$node['parent_id'];
        $position  = $node['position']; // 'left' or 'right'

        // Add carry to parent's appropriate side
        if ($position === 'left') {
            $pdo->prepare("UPDATE users SET left_carry = left_carry + ? WHERE id = ?")
                ->execute([$carry, $parent_id]);
        } else {
            $pdo->prepare("UPDATE users SET right_carry = right_carry + ? WHERE id = ?")
                ->execute([$carry, $parent_id]);
        }

        // Fetch updated carries
        $stmt2 = $pdo->prepare("SELECT left_carry, right_carry FROM users WHERE id = ?");
        $stmt2->execute([$parent_id]);
        $carries = $stmt2->fetch();

        $left_carry  = (float)$carries['left_carry'];
        $right_carry = (float)$carries['right_carry'];
        $matched     = min($left_carry, $right_carry);

        if ($matched > 0) {
            // Award matching bonus commission
            $binary_commission = round($matched * ($match_rate / 100), 2);

            credit_wallet($pdo, $parent_id, $binary_commission, 'matching_bonus',
                $depositor_id, $deposit_id, $matched,
                "Matching bonus {$match_rate}% — matched ₹{$matched} (L:₹{$left_carry} vs R:₹{$right_carry})"
            );

            // Reduce both carries by matched amount
            $pdo->prepare("UPDATE users SET left_carry = left_carry - ?, right_carry = right_carry - ? WHERE id = ?")
                ->execute([$matched, $matched, $parent_id]);
        }

        // Move up the tree
        $current_id = $parent_id;
    }
}

/**
 * Credit a user's wallet and log commission.
 */
function credit_wallet(
    PDO    $pdo,
    int    $user_id,
    float  $amount,
    string $type,
    int    $from_user_id,
    int    $deposit_id,
    float  $matched_amount,
    string $description
): void {
    // Update wallet
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, total_commission = total_commission + ? WHERE id = ?")
        ->execute([$amount, $amount, $user_id]);

    // Log in commissions table
    $pdo->prepare("
        INSERT INTO commissions (user_id, from_user_id, deposit_id, type, amount, matched_amount, description, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')
    ")->execute([$user_id, $from_user_id, $deposit_id, $type, $amount, $matched_amount, $description]);
}

/**
 * Credit a user's wallet and log commission WITH level info (for hierarchical revenue).
 */
function credit_wallet_with_level(
    PDO    $pdo,
    int    $user_id,
    float  $amount,
    string $type,
    int    $from_user_id,
    int    $deposit_id,
    float  $matched_amount,
    int    $level,
    string $description
): void {
    // Update wallet
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, total_commission = total_commission + ? WHERE id = ?")
        ->execute([$amount, $amount, $user_id]);

    // Log in commissions table with level
    $pdo->prepare("
        INSERT INTO commissions (user_id, from_user_id, deposit_id, type, amount, matched_amount, level, description, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved')
    ")->execute([$user_id, $from_user_id, $deposit_id, $type, $amount, $matched_amount, $level, $description]);
}

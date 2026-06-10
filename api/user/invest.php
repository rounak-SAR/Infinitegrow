<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';
$sess = api_auth();
$uid  = $sess['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);

$amount  = (float)($_POST['amount'] ?? 0);
$market  = trim($_POST['market'] ?? 'crypto');

// INR bounds (user requirement: min 100, max 5000)
if ($amount < 100)  api_error('Minimum investment is Rs.100');
if ($amount > 5000) api_error('Maximum investment is Rs.5,000');

$stmt = $pdo->prepare("SELECT wallet_balance, email, full_name, username, status FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user['status'] !== 'active') {
    api_error('Your account is inactive. Please contact admin.');
}

// Determine package by amount
if ($amount >= 2000)      { $pkg = 'Growth Plan';   $roi = 1.2; }
elseif ($amount >= 500)   { $pkg = 'Starter Pro';   $roi = 1.0; }
else                      { $pkg = 'Starter Plan';  $roi = 0.8; }

// Market-based ROI adjustments
$mkt_roi = ['crypto'=>1.5,'stocks'=>1.0,'uk'=>0.9,'forex'=>0.8,'real_estate'=>0.9,'fmcg'=>0.9,'p2p'=>1.1];
$roi     = $mkt_roi[$market] ?? $roi;
$max_ret = round($amount * 2, 2); // 200% return

if ((float)$user['wallet_balance'] < $amount) api_error("Insufficient balance. Available: Rs.".number_format((float)$user['wallet_balance'],2));

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE users SET wallet_balance=wallet_balance-?, total_invested=total_invested+? WHERE id=?")
        ->execute([$amount, $amount, $uid]);
    $pdo->prepare("INSERT INTO investments (user_id,package_name,amount,daily_roi,max_return,market,total_earned,status,started_at) VALUES (?,?,?,?,?,?,0,'active',NOW())")
        ->execute([$uid, $pkg, $amount, $roi, $max_ret, $market]);
    $pdo->prepare("INSERT INTO transactions (user_id,amount,type,description,status) VALUES (?,?,'investment',?,'completed')")
        ->execute([$uid, $amount, "Invested Rs.{$amount} in {$pkg} ({$market}) @ {$roi}%/day"]);

    // Pay referral commission
    $ref = $pdo->prepare("SELECT referred_by FROM users WHERE id=?"); $ref->execute([$uid]);
    $ref_id = $ref->fetchColumn();
    if ($ref_id) {
        $ref_pct = (float)(get_setting($pdo,'endorsement_referral_pct','8'));
        $bonus   = round($amount * $ref_pct / 100, 2);
        $pdo->prepare("UPDATE users SET wallet_balance=wallet_balance+?,total_commission=total_commission+? WHERE id=?")->execute([$bonus,$bonus,$ref_id]);
        $pdo->prepare("INSERT INTO transactions (user_id,amount,type,description,status) VALUES (?,?,'commission',?,'completed')")->execute([$ref_id,$bonus,"Referral commission from user #{$uid}"]);
    }

    // Update binary leg volumes for upline
    $stmt2 = $pdo->prepare("SELECT parent_id,position FROM users WHERE id=?"); $stmt2->execute([$uid]);
    $row = $stmt2->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['parent_id']) {
        $col = $row['position']==='left' ? 'left_business' : 'right_business';
        $pdo->prepare("UPDATE users SET {$col}={$col}+? WHERE id=?")->execute([$amount,$row['parent_id']]);
    }

    // Insert real-time notification
    $notif_title = "Trade Executed: " . strtoupper($market);
    $notif_msg = "Successfully invested Rs." . number_format($amount, 2) . " into the " . strtoupper($market) . " sector at " . $roi . "% daily ROI.";
    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'success')")
        ->execute([$uid, $notif_title, $notif_msg]);

    $pdo->commit();

    // Send Trade Success Email
    $to = $user['email'];
    $subject = "Trade Executed Successfully - Infinity Growth Club";
    $trade_time = date('Y-m-d H:i:s');
    $uname = htmlspecialchars($user['full_name'] ?? $user['username'] ?? 'Investor');
    $mkt_str = strtoupper($market);
    $msg = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <title>Trade Executed Successfully</title>
        <style>
            body { font-family: 'Inter', Arial, sans-serif; background-color: #f4f7fb; margin: 0; padding: 40px 20px; }
            .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
            .header { background: #1e1b4b; padding: 30px 20px; text-align: center; color: #ffffff; }
            .header h1 { margin: 0; font-size: 24px; font-weight: 700; letter-spacing: 1px; }
            .body-content { padding: 30px; color: #334155; }
            .body-content h2 { margin-top: 0; color: #0f172a; font-size: 20px; font-weight: 600; }
            .body-content p { font-size: 15px; line-height: 1.6; color: #475569; }
            .details-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin: 25px 0; }
            .details-table { width: 100%; border-collapse: collapse; }
            .details-table td { padding: 10px 0; font-size: 14px; border-bottom: 1px dashed #cbd5e1; }
            .details-table tr:last-child td { border-bottom: none; }
            .details-label { color: #64748b; width: 45%; }
            .details-value { color: #0f172a; font-weight: 600; text-align: right; }
            .highlight { color: #3b82f6; font-weight: bold; }
            .footer { background: #f8fafc; text-align: center; padding: 20px; font-size: 13px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <h1>INFINITY GROWTH CLUB</h1>
            </div>
            <div class='body-content'>
                <h2>Trade Execution Confirmation</h2>
                <p>Hello <strong>{$uname}</strong>,</p>
                <p>Your recent trade has been successfully executed on our industrial-grade platform. Below are the official details of your transaction:</p>
                
                <div class='details-box'>
                    <table class='details-table'>
                        <tr>
                            <td class='details-label'>Execution Time</td>
                            <td class='details-value'>{$trade_time}</td>
                        </tr>
                        <tr>
                            <td class='details-label'>Market Sector</td>
                            <td class='details-value highlight'>{$mkt_str}</td>
                        </tr>
                        <tr>
                            <td class='details-label'>Trade Volume</td>
                            <td class='details-value'>Rs. " . number_format($amount, 2) . "</td>
                        </tr>
                        <tr>
                            <td class='details-label'>Daily ROI Pool</td>
                            <td class='details-value highlight'>{$roi}%</td>
                        </tr>
                        <tr>
                            <td class='details-label'>Max Expected Return</td>
                            <td class='details-value'>Rs. " . number_format($max_ret, 2) . "</td>
                        </tr>
                    </table>
                </div>

                <p>Your funds have been dynamically allocated across top-performing assets within the <strong>{$mkt_str}</strong> sector to optimize your portfolio's risk and guarantee steady daily returns.</p>
                <p>Thank you for trading with Infinity Growth Club. We look forward to your financial growth.</p>
            </div>
            <div class='footer'>
                &copy; " . date('Y') . " Infinity Growth Club. All rights reserved.<br>
                <small>This is an automated message, please do not reply.</small>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Infinity Growth Club <noreply@infinitegrow.com>" . "\r\n";
    
    @mail($to, $subject, $msg, $headers);
    api_success(['package'=>$pkg,'daily_roi'=>$roi.'%','max_return'=>'Rs.'.number_format($max_ret,2)],
                "Investment activated! Rs.{$amount} invested. Daily ROI of {$roi}% starts tomorrow.");
} catch (Exception $e) {
    $pdo->rollBack();
    api_error('Investment failed: '.$e->getMessage());
}

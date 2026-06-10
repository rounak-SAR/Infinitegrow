<?php
// ============================================================
// includes/mailer.php — Email Helper (Optional SMTP)
// ============================================================
// Falls back to screen-only if SMTP not configured.
// ============================================================

require_once __DIR__ . '/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_credentials_email(PDO $pdo, string $to_email, string $to_name, string $username, string $plain_password, string $referral_code): bool {
    $site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
    
    $subject = "Welcome to $site_name - Your Account Details";
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 0; }
            .email-wrapper { max-width: 600px; margin: 40px auto; background-color: #0A0F2C; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: 1px solid rgba(245, 197, 24, 0.2); }
            .email-header { background: linear-gradient(135deg, #F5C518, #d4a017); padding: 30px; text-align: center; }
            .email-header h1 { color: #0A0F2C; margin: 0; font-size: 28px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
            .email-body { padding: 40px 30px; color: #e0e6ed; }
            .email-body p { font-size: 16px; line-height: 1.6; margin-top: 0; color: #a8b2c1; }
            .email-body strong { color: #ffffff; }
            .creds-box { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; padding: 20px; margin: 30px 0; }
            .cred-row { display: table; width: 100%; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
            .cred-row:last-child { border-bottom: none; }
            .cred-label { display: table-cell; padding: 12px 0; color: #8c98a9; font-size: 14px; width: 40%; }
            .cred-value { display: table-cell; padding: 12px 0; color: #F5C518; font-size: 18px; font-weight: bold; text-align: right; font-family: monospace; letter-spacing: 1px; }
            .warning-box { background: rgba(231, 76, 60, 0.1); border-left: 4px solid #e74c3c; padding: 15px 20px; margin-bottom: 30px; border-radius: 0 8px 8px 0; }
            .warning-box p { color: #e74c3c; font-size: 14px; margin: 0; }
            .btn-login { display: block; width: 200px; margin: 0 auto; padding: 14px 20px; background: linear-gradient(135deg, #F5C518, #d4a017); color: #0A0F2C !important; text-align: center; text-decoration: none; border-radius: 30px; font-weight: bold; font-size: 16px; text-transform: uppercase; letter-spacing: 1px; }
            .email-footer { text-align: center; padding: 20px; color: #5a6678; font-size: 12px; border-top: 1px solid rgba(255,255,255,0.05); }
        </style>
    </head>
    <body>
        <table width='100%' cellpadding='0' cellspacing='0' style='background-color: #f4f6f9; padding: 40px 0;'>
            <tr>
                <td align='center'>
                    <div class='email-wrapper'>
                        <div class='email-header'>
                            <h1>$site_name</h1>
                        </div>
                        <div class='email-body'>
                            <h2 style='color: #ffffff; margin-top: 0; font-size: 22px;'>Welcome to the Club! 🎉</h2>
                            <p>Hi <strong>$to_name</strong>,</p>
                            <p>Your account has been successfully created. We are thrilled to have you on board. Below are your securely generated login credentials and your personal referral code.</p>
                            
                            <div class='creds-box'>
                                <div class='cred-row'>
                                    <div class='cred-label'>Member ID</div>
                                    <div class='cred-value'>$username</div>
                                </div>
                                <div class='cred-row'>
                                    <div class='cred-label'>Password</div>
                                    <div class='cred-value'>$plain_password</div>
                                </div>
                                <div class='cred-row'>
                                    <div class='cred-label'>Referral Code</div>
                                    <div class='cred-value'>$referral_code</div>
                                </div>
                            </div>
                            
                            <div class='warning-box'>
                                <p><strong>⚠️ Security Recommendation:</strong> You can continue using this auto-generated password, but we highly recommend changing it from your dashboard profile settings for better security.</p>
                            </div>
                            
                            <a href='http://{$_SERVER['HTTP_HOST']}/Infinitegrow/login.php' class='btn-login'>Login to Account</a>
                        </div>
                        <div class='email-footer'>
                            <p>&copy; " . date('Y') . " $site_name. All rights reserved.</p>
                            <p>This is an automated message. Please do not reply directly to this email.</p>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </body>
    </html>
    ";

    $autoload_path = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload_path)) {
        return false;
    }
    require_once $autoload_path;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        // Using the user's specific credentials
        $mail->Username   = 'rounak@sarvspl.com';
        $mail->Password   = 'vgvcohfgahmtahdr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587;

        $mail->setFrom('rounak@sarvspl.com', $site_name);
        $mail->addAddress($to_email);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html));

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}


function send_password_reset_email(PDO $pdo, string $to_email, string $username, string $reset_link): bool {
    $site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

    $subject = "Password Reset Request — $site_name";
    $html = "
    <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
        <h2 style='color: #d4a017; text-align: center;'>Password Reset Request</h2>
        <p>Hi <strong>$username</strong>,</p>
        <p>We received a request to reset your password for your $site_name account.</p>
        <p>Please click the button below to choose a new password. This link will expire in 1 hour.</p>
        <div style='text-align:center;margin:30px 0'>
            <a href='$reset_link' style='background:#F5C518;color:#0A0F2C;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block'>Reset My Password</a>
        </div>
        <p style='color:#e74c3c;font-size:12px'>If you did not request this, please ignore this email.</p>
    </div>
    ";

    $autoload_path = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload_path)) {
        return false;
    }
    require_once $autoload_path;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'rounak@sarvspl.com';
        $mail->Password   = 'vgvcohfgahmtahdr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587;

        $mail->setFrom('rounak@sarvspl.com', $site_name);
        $mail->addAddress($to_email);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html));

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function send_verification_email(PDO $pdo, string $to_email, string $link): bool {
    $site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
    $subject = "Verify Your Email - $site_name";
    $html = "
    <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
        <h2 style='color: #3b82f6; text-align: center;'>Email Verification</h2>
        <p>Hello,</p>
        <p>You requested to verify your email address on $site_name.</p>
        <p>Please click the button below to complete the verification process.</p>
        <div style='text-align:center;margin:30px 0'>
            <a href='$link' style='background:#3b82f6;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block'>Verify Email</a>
        </div>
        <p style='color:#a3a3a3;font-size:12px'>If the button doesn't work, copy this link into your browser: <br><a href='$link'>$link</a></p>
    </div>
    ";

    $autoload_path = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload_path)) {
        return false;
    }
    require_once $autoload_path;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'rounak@sarvspl.com';
        $mail->Password   = 'vgvcohfgahmtahdr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587;

        $mail->setFrom('rounak@sarvspl.com', $site_name);
        $mail->addAddress($to_email);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html));

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function send_transaction_email(PDO $pdo, string $to_email, string $username, string $type, float $amount, string $status, string $message_details): bool {
    $site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
    
    if ($type === 'deposit') {
        $title = 'Deposit Request';
    } elseif ($type === 'support') {
        $title = 'Support Ticket Update';
    } else {
        $title = 'Withdrawal Request';
    }
    
    $subject = "$title - $site_name";
    $color = $status === 'pending' || $status === 'open' ? '#3b82f6' : ($status === 'approved' || $status === 'completed' || $status === 'resolved' ? '#16a34a' : ($status === 'in_progress' ? '#f59e0b' : '#ef4444'));
    
    $amount_html = '';
    if ($type !== 'support') {
        $amount_html = "<p style='margin:5px 0'><strong>Amount:</strong> ₹" . number_format($amount, 2) . "</p>";
    }
    
    $html = "
    <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
        <h2 style='color: #F5C518; text-align: center;'>$title</h2>
        <p>Hi <strong>$username</strong>,</p>
        <p>$message_details</p>
        <div style='background:#f4f6f9; padding:15px; border-radius:8px; margin:20px 0;'>
            $amount_html
            <p style='margin:5px 0'><strong>Status:</strong> <span style='text-transform:uppercase; font-weight:bold; color:$color;'>$status</span></p>
        </div>
        <p style='color:#a3a3a3;font-size:12px'>Thank you for choosing $site_name.</p>
    </div>
    ";

    $autoload_path = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload_path)) return false;
    require_once $autoload_path;

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'rounak@sarvspl.com';
        $mail->Password   = 'vgvcohfgahmtahdr';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587;

        $mail->setFrom('rounak@sarvspl.com', $site_name);
        $mail->addAddress($to_email);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $html));

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}


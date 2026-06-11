<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

/*
====================================================
  EMAIL CONFIG (GMAIL + APP PASSWORD)
====================================================
*/
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'projectfinal042@gmail.com');   // your email
define('SMTP_PASS', 'ihpoypwolvjqvtcy');             // app password
define('SMTP_PORT', 587);
define('FROM_NAME', 'Locanova');

/*
====================================================
  BASE MAILER FUNCTION
====================================================
*/
function createMailer()
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = 'tls';
    $mail->Port       = SMTP_PORT;

    $mail->setFrom(SMTP_USER, FROM_NAME);
    $mail->isHTML(true);

    return $mail;
}

/*
====================================================
  LOGIN NOTIFICATION EMAIL
====================================================
*/
function sendLoginEmail($recipientEmail, $userName)
{
    try {
        $mail = createMailer();
        $mail->addAddress($recipientEmail);
        $mail->Subject = "🔐 Login Successful - Locanova";

        $mail->Body = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
@media only screen and (max-width: 600px) {
    .container { width: 100% !important; }
    .content { padding: 20px !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;padding:40px 20px;">
<tr>
<td align="center">

<!-- Main Container -->
<table class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff;border-radius:20px;box-shadow:0 10px 40px rgba(0,0,0,0.1);overflow:hidden;">

<!-- Header -->
<tr>
<td style="background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);padding:50px 40px;text-align:center;">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">
<div style="background:rgba(255,255,255,0.25);width:90px;height:90px;border-radius:50%;margin:0 auto 24px;padding:15px;">
<div style="background:#ffffff;width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;line-height:60px;font-size:36px;">
🔐
</div>
</div>
<h1 style="color:#ffffff;margin:0;font-size:36px;font-weight:800;letter-spacing:-1px;">Locanova</h1>
<p style="color:rgba(255,255,255,0.95);margin:12px 0 0;font-size:17px;font-weight:500;">Login Notification</p>
</td>
</tr>
</table>
</td>
</tr>

<!-- Content -->
<tr>
<td class="content" style="padding:45px 40px;">
<h2 style="color:#1e293b;margin:0 0 20px;font-size:26px;font-weight:700;">Hello '.htmlspecialchars($userName).',</h2>

<p style="font-size:16px;line-height:1.8;color:#475569;margin:0 0 35px;">
Your account was successfully accessed. We wanted to let you know about this recent login activity to keep your account secure.
</p>

<!-- Info Cards -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:35px;">
<tr>
<td>
<!-- Date Card -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);border-radius:14px;border:2px solid #7dd3fc;margin-bottom:16px;">
<tr>
<td style="padding:22px 24px;">
<table cellpadding="0" cellspacing="0" border="0">
<tr>
<td valign="middle" style="padding-right:16px;">
<div style="background:#0284c7;width:48px;height:48px;border-radius:12px;text-align:center;line-height:48px;font-size:24px;">
📅
</div>
</td>
<td valign="middle">
<div style="font-size:13px;color:#0369a1;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">Date & Time</div>
<div style="font-size:16px;color:#0c4a6e;font-weight:700;">'.date("M d, Y • H:i:s").'</div>
</td>
</tr>
</table>
</td>
</tr>
</table>

<!-- IP Card -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:linear-gradient(135deg, #ddd6fe 0%, #c4b5fd 100%);border-radius:14px;border:2px solid #a78bfa;">
<tr>
<td style="padding:22px 24px;">
<table cellpadding="0" cellspacing="0" border="0">
<tr>
<td valign="middle" style="padding-right:16px;">
<div style="background:#7c3aed;width:48px;height:48px;border-radius:12px;text-align:center;line-height:48px;font-size:24px;">
🌐
</div>
</td>
<td valign="middle">
<div style="font-size:13px;color:#6d28d9;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">IP Address</div>
<div style="font-size:16px;color:#4c1d95;font-weight:700;">'.($_SERVER['REMOTE_ADDR'] ?? "Unknown").'</div>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>

<!-- Alert Box -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);border-radius:14px;border-left:5px solid #ef4444;">
<tr>
<td style="padding:24px 28px;">
<table cellpadding="0" cellspacing="0" border="0">
<tr>
<td valign="top" style="padding-right:14px;font-size:28px;line-height:1;">
⚠️
</td>
<td>
<div style="font-size:15px;color:#991b1b;line-height:1.7;">
<span style="font-weight:800;display:block;margin-bottom:6px;">Was this you?</span>
If you did not authorize this login, please secure your account immediately by changing your password and reviewing your account settings.
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>

</td>
</tr>

<!-- Footer -->
<tr>
<td style="background:#f8fafc;padding:35px 40px;text-align:center;border-top:1px solid #e2e8f0;">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">
<p style="margin:0 0 18px;font-size:15px;color:#64748b;font-weight:500;">
Need help? <a href="mailto:'.SMTP_USER.'" style="color:#667eea;text-decoration:none;font-weight:700;">Contact Support</a>
</p>
<div style="border-top:1px solid #e2e8f0;padding-top:18px;">
<p style="margin:0 0 6px;font-size:13px;color:#94a3b8;font-weight:600;">
© '.date("Y").' Locanova • Local Services Platform
</p>
<p style="margin:0;font-size:12px;color:#cbd5e1;">
Connecting communities with trusted services
</p>
</div>
</td>
</tr>
</table>
</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>';

        return $mail->send();

    } catch (Exception $e) {
        error_log("LOGIN EMAIL ERROR: " . $e->getMessage());
        return false;
    }
}

/*
====================================================
  PASSWORD RESET EMAIL
====================================================
*/
function sendPasswordResetEmail($recipientEmail, $resetLink)
{
    try {
        $mail = createMailer();
        $mail->addAddress($recipientEmail);
        $mail->Subject = "🔑 Password Reset Request - Locanova";

        $mail->Body = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
@media only screen and (max-width: 600px) {
    .container { width: 100% !important; }
    .content { padding: 20px !important; }
    .button { padding: 14px 32px !important; font-size: 15px !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;padding:40px 20px;">
<tr>
<td align="center">

<!-- Main Container -->
<table class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff;border-radius:20px;box-shadow:0 10px 40px rgba(0,0,0,0.1);overflow:hidden;">

<!-- Header -->
<tr>
<td style="background:linear-gradient(135deg, #f093fb 0%, #f5576c 100%);padding:50px 40px;text-align:center;">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">
<div style="background:rgba(255,255,255,0.25);width:90px;height:90px;border-radius:50%;margin:0 auto 24px;padding:15px;">
<div style="background:#ffffff;width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;line-height:60px;font-size:36px;">
🔑
</div>
</div>
<h1 style="color:#ffffff;margin:0;font-size:36px;font-weight:800;letter-spacing:-1px;">Locanova</h1>
<p style="color:rgba(255,255,255,0.95);margin:12px 0 0;font-size:17px;font-weight:500;">Password Reset Request</p>
</td>
</tr>
</table>
</td>
</tr>

<!-- Content -->
<tr>
<td class="content" style="padding:45px 40px;">
<h2 style="color:#1e293b;margin:0 0 20px;font-size:26px;font-weight:700;">Reset Your Password</h2>

<p style="font-size:16px;line-height:1.8;color:#475569;margin:0 0 35px;">
We received a request to reset your password. Click the button below to create a new password for your Locanova account.
</p>

<!-- Expiry Warning -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);border-radius:14px;border:2px solid #fbbf24;margin-bottom:35px;">
<tr>
<td style="padding:20px 24px;text-align:center;">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">
<span style="font-size:28px;display:block;margin-bottom:8px;">⏰</span>
<div style="font-size:15px;color:#92400e;font-weight:700;">
This link expires in <span style="font-size:20px;font-weight:900;color:#78350f;">60 minutes</span>
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>

<!-- Reset Button -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:35px;">
<tr>
<td align="center" style="padding:10px 0;">
<a href="'.htmlspecialchars($resetLink).'" class="button" style="display:inline-block;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);color:#ffffff;padding:18px 48px;text-decoration:none;border-radius:14px;font-size:17px;font-weight:800;box-shadow:0 10px 30px rgba(102, 126, 234, 0.4);letter-spacing:0.3px;">
Reset My Password →
</a>
</td>
</tr>
</table>

<!-- Link Fallback -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;border-radius:14px;border:2px solid #e2e8f0;margin-bottom:35px;">
<tr>
<td style="padding:24px 28px;">
<div style="font-size:13px;color:#64748b;margin-bottom:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
Button not working? Copy this link:
</div>
<div style="font-size:13px;color:#667eea;word-break:break-all;font-family:monospace;background:#ffffff;padding:14px 16px;border-radius:8px;border:1px solid #cbd5e1;font-weight:600;">
'.htmlspecialchars($resetLink).'
</div>
</td>
</tr>
</table>

<!-- Security Tips -->
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);border-radius:14px;border-left:5px solid #22c55e;">
<tr>
<td style="padding:24px 28px;">
<table cellpadding="0" cellspacing="0" border="0">
<tr>
<td valign="top" style="padding-right:14px;font-size:28px;line-height:1;">
🛡️
</td>
<td>
<div style="font-size:15px;color:#166534;line-height:1.7;">
<span style="font-weight:800;display:block;margin-bottom:8px;">Security Tips</span>
• Never share your password with anyone<br>
• Use a strong, unique password<br>
• Enable two-factor authentication if available
</div>
</td>
</tr>
</table>
</td>
</tr>
</table>

<p style="font-size:14px;color:#64748b;margin:35px 0 0;line-height:1.7;padding:20px;background:#fef9c3;border-radius:10px;border:1px solid #fde047;">
<strong style="color:#713f12;">⚡ Important:</strong> If you didn\'t request this password reset, you can safely ignore this email. Your password will remain unchanged and your account is secure.
</p>

</td>
</tr>

<!-- Footer -->
<tr>
<td style="background:#f8fafc;padding:35px 40px;text-align:center;border-top:1px solid #e2e8f0;">
<table width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="center">
<p style="margin:0 0 18px;font-size:15px;color:#64748b;font-weight:500;">
Need help? <a href="mailto:'.SMTP_USER.'" style="color:#f5576c;text-decoration:none;font-weight:700;">Contact Support</a>
</p>
<div style="border-top:1px solid #e2e8f0;padding-top:18px;">
<p style="margin:0 0 6px;font-size:13px;color:#94a3b8;font-weight:600;">
© '.date("Y").' Locanova • Local Services Platform
</p>
<p style="margin:0;font-size:12px;color:#cbd5e1;">
Secure, reliable, and always here for you
</p>
</div>
</td>
</tr>
</table>
</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>';

        return $mail->send();

    } catch (Exception $e) {
        error_log("RESET EMAIL ERROR: " . $e->getMessage());
        return false;
    }
}
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

/**
 * Send login notification email
 */
function sendLoginNotification($recipientEmail, $businessName)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->SMTPDebug = 0;
        

        // Your Gmail + App Password
        $mail->Username = 'projectfinal042@gmail.com';
        $mail->Password = 'ihpoypwolvjqvtcy';

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Sender
        $mail->setFrom('projectfinal042@gmail.com', 'Locanova');

        // Receiver
        $mail->addAddress($recipientEmail);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = "Login Successful - Locanova";

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body {
                    margin: 0;
                    padding: 0;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f4f7fa;
                }
                .email-container {
                    max-width: 600px;
                    margin: 40px auto;
                    background-color: #ffffff;
                    border-radius: 12px;
                    overflow: hidden;
                    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    padding: 40px 30px;
                    text-align: center;
                }
                .header h1 {
                    color: #ffffff;
                    margin: 0;
                    font-size: 28px;
                    font-weight: 600;
                }
                .icon-container {
                    background-color: rgba(255, 255, 255, 0.2);
                    width: 80px;
                    height: 80px;
                    border-radius: 50%;
                    margin: 0 auto 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .icon {
                    font-size: 40px;
                    color: #ffffff;
                }
                .content {
                    padding: 40px 30px;
                }
                .greeting {
                    font-size: 22px;
                    color: #2d3748;
                    margin-bottom: 20px;
                    font-weight: 600;
                }
                .message {
                    font-size: 16px;
                    color: #4a5568;
                    line-height: 1.6;
                    margin-bottom: 30px;
                }
                .info-box {
                    background-color: #f7fafc;
                    border-left: 4px solid #667eea;
                    padding: 20px;
                    margin: 25px 0;
                    border-radius: 6px;
                }
                .info-row {
                    display: flex;
                    padding: 8px 0;
                }
                .info-label {
                    font-weight: 600;
                    color: #2d3748;
                    min-width: 120px;
                    font-size: 14px;
                }
                .info-value {
                    color: #4a5568;
                    font-size: 14px;
                }
                .security-note {
                    background-color: #fff5f5;
                    border: 1px solid #feb2b2;
                    border-radius: 6px;
                    padding: 15px;
                    margin-top: 25px;
                }
                .security-note p {
                    margin: 0;
                    font-size: 14px;
                    color: #742a2a;
                }
                .footer {
                    background-color: #f7fafc;
                    padding: 30px;
                    text-align: center;
                    border-top: 1px solid #e2e8f0;
                }
                .footer p {
                    margin: 5px 0;
                    font-size: 14px;
                    color: #718096;
                }
                .footer a {
                    color: #667eea;
                    text-decoration: none;
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <div class='icon-container'>
                        <div class='icon'>✓</div>
                    </div>
                    <h1>Login Successful</h1>
                </div>
                
                <div class='content'>
                    <p class='greeting'>Hello " . htmlspecialchars($businessName) . ",</p>
                    
                    <p class='message'>
                        You have successfully logged into your <strong>Locanova</strong> account. 
                        We're glad to have you back!
                    </p>
                    
                    <div class='info-box'>
                        <div class='info-row'>
                            <span class='info-label'>📅 Date & Time:</span>
                            <span class='info-value'>" . date("F j, Y - g:i A") . "</span>
                        </div>
                        <div class='info-row'>
                            <span class='info-label'>🌐 IP Address:</span>
                            <span class='info-value'>" . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "</span>
                        </div>
                        <div class='info-row'>
                            <span class='info-label'>🖥️ Device:</span>
                            <span class='info-value'>" . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device') . "</span>
                        </div>
                    </div>
                    
                    <div class='security-note'>
                        <p>
                            <strong>⚠️ Security Notice:</strong> If you didn't perform this login, 
                            please secure your account immediately and contact our support team.
                        </p>
                    </div>
                </div>
                
                <div class='footer'>
                    <p><strong>Locanova</strong></p>
                    <p>Connecting businesses with customers across Lebanon</p>
                    <p style='margin-top: 15px;'>
                        <a href='#'>Privacy Policy</a> | 
                        <a href='#'>Terms of Service</a> | 
                        <a href='#'>Contact Support</a>
                    </p>
                    <p style='margin-top: 15px; font-size: 12px;'>
                        © " . date("Y") . " Locanova. All rights reserved.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";

        $result = $mail->send();
        
        if ($result) {
            error_log("LOGIN NOTIFICATION: Email sent successfully to " . $recipientEmail);
        }
        
        return $result;

    } catch (Exception $e) {
        error_log("Email Error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Send welcome email after signup
 */
function sendWelcomeEmail($recipientEmail, $businessName)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // Your Gmail + App Password
        $mail->Username = 'projectfinal042@gmail.com';
        $mail->Password = 'ihpoypwolvjqvtcy';

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // Sender
        $mail->setFrom('projectfinal042@gmail.com', 'Locanova');

        // Receiver
        $mail->addAddress($recipientEmail);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = "Welcome to Locanova! 🎉";

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body {
                    margin: 0;
                    padding: 0;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f4f7fa;
                }
                .email-container {
                    max-width: 600px;
                    margin: 40px auto;
                    background-color: #ffffff;
                    border-radius: 12px;
                    overflow: hidden;
                    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    padding: 50px 30px;
                    text-align: center;
                }
                .header h1 {
                    color: #ffffff;
                    margin: 0;
                    font-size: 32px;
                    font-weight: 700;
                }
                .icon-container {
                    background-color: rgba(255, 255, 255, 0.2);
                    width: 90px;
                    height: 90px;
                    border-radius: 50%;
                    margin: 0 auto 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .icon {
                    font-size: 50px;
                    color: #ffffff;
                }
                .content {
                    padding: 40px 30px;
                }
                .greeting {
                    font-size: 24px;
                    color: #2d3748;
                    margin-bottom: 20px;
                    font-weight: 600;
                }
                .message {
                    font-size: 16px;
                    color: #4a5568;
                    line-height: 1.7;
                    margin-bottom: 30px;
                }
                .features-box {
                    background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
                    border-radius: 8px;
                    padding: 30px;
                    margin: 30px 0;
                }
                .features-title {
                    font-size: 20px;
                    color: #2d3748;
                    font-weight: 600;
                    margin-bottom: 20px;
                    text-align: center;
                }
                .feature-item {
                    display: flex;
                    align-items: flex-start;
                    margin: 15px 0;
                    padding: 12px;
                    background-color: #ffffff;
                    border-radius: 6px;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
                }
                .feature-icon {
                    font-size: 24px;
                    margin-right: 15px;
                    flex-shrink: 0;
                }
                .feature-text {
                    flex: 1;
                }
                .feature-text strong {
                    color: #2d3748;
                    display: block;
                    margin-bottom: 5px;
                }
                .feature-text span {
                    color: #718096;
                    font-size: 14px;
                }
                .cta-button {
                    text-align: center;
                    margin: 35px 0;
                }
                .button {
                    display: inline-block;
                    padding: 16px 40px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: #ffffff;
                    text-decoration: none;
                    border-radius: 8px;
                    font-weight: 600;
                    font-size: 16px;
                    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
                }
                .support-box {
                    background-color: #ebf8ff;
                    border-left: 4px solid #4299e1;
                    padding: 20px;
                    margin-top: 30px;
                    border-radius: 6px;
                }
                .support-box p {
                    margin: 0;
                    font-size: 15px;
                    color: #2c5282;
                }
                .footer {
                    background-color: #f7fafc;
                    padding: 30px;
                    text-align: center;
                    border-top: 1px solid #e2e8f0;
                }
                .footer p {
                    margin: 5px 0;
                    font-size: 14px;
                    color: #718096;
                }
                .footer a {
                    color: #667eea;
                    text-decoration: none;
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <div class='icon-container'>
                        <div class='icon'>🎉</div>
                    </div>
                    <h1>Welcome to Locanova!</h1>
                </div>
                
                <div class='content'>
                    <p class='greeting'>Hello " . htmlspecialchars($businessName) . ",</p>
                    
                    <p class='message'>
                        Thank you for joining <strong>Locanova</strong>! We're thrilled to have you as part 
                        of our community of local service providers. Your account has been successfully created 
                        and you're ready to start growing your business.
                    </p>
                    
                    <div class='features-box'>
                        <div class='features-title'>🚀 What You Can Do Now</div>
                        
                        <div class='feature-item'>
                            <div class='feature-icon'>📝</div>
                            <div class='feature-text'>
                                <strong>Complete Your Profile</strong>
                                <span>Add your business details, photos, and contact information</span>
                            </div>
                        </div>
                        
                        <div class='feature-item'>
                            <div class='feature-icon'>💼</div>
                            <div class='feature-text'>
                                <strong>List Your Services</strong>
                                <span>Showcase what you offer with pricing and descriptions</span>
                            </div>
                        </div>
                        
                        <div class='feature-item'>
                            <div class='feature-icon'>📅</div>
                            <div class='feature-text'>
                                <strong>Manage Bookings</strong>
                                <span>Accept and track customer appointments effortlessly</span>
                            </div>
                        </div>
                        
                        <div class='feature-item'>
                            <div class='feature-icon'>🌟</div>
                            <div class='feature-text'>
                                <strong>Build Your Reputation</strong>
                                <span>Collect reviews and ratings from satisfied customers</span>
                            </div>
                        </div>
                        
                        <div class='feature-item'>
                            <div class='feature-icon'>📊</div>
                            <div class='feature-text'>
                                <strong>Track Your Growth</strong>
                                <span>Monitor your performance with analytics and insights</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class='cta-button'>
                        <a href='https://yourwebsite.com/dashboard.php' class='button'>
                            Get Started Now →
                        </a>
                    </div>
                    
                    <div class='support-box'>
                        <p>
                            <strong>💬 Need Help?</strong><br>
                            Our support team is here to assist you! If you have any questions or need 
                            guidance, don't hesitate to reach out at 
                            <a href='mailto:support@locanova.com' style='color: #2c5282; font-weight: 600;'>
                                support@locanova.com
                            </a>
                        </p>
                    </div>
                    
                    <p class='message' style='margin-top: 30px; font-size: 15px;'>
                        We're excited to see your business grow with Locanova!
                    </p>
                    
                    <p style='font-size: 15px; color: #4a5568; margin-top: 20px;'>
                        Best regards,<br>
                        <strong style='color: #2d3748;'>The Locanova Team</strong>
                    </p>
                </div>
                
                <div class='footer'>
                    <p><strong>Locanova</strong></p>
                    <p>Connecting businesses with customers across Lebanon</p>
                    <p style='margin-top: 15px;'>
                        <a href='#'>Privacy Policy</a> | 
                        <a href='#'>Terms of Service</a> | 
                        <a href='#'>Contact Support</a>
                    </p>
                    <p style='margin-top: 15px; font-size: 12px;'>
                        © " . date("Y") . " Locanova. All rights reserved.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";

        $result = $mail->send();
        
        if ($result) {
            error_log("WELCOME EMAIL: Sent successfully to " . $recipientEmail);
        }
        
        return $result;

    } catch (Exception $e) {
        error_log("Welcome Email Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>
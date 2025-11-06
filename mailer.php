<?php


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

//Create mail instance
$mail = new PHPMailer(true);

$request_type = $_POST['request_type'] ?? '';

if ($request_type == "login_otp") {

    $full_name = $_POST['user_name'];
    $mail_otp = $_POST['mail_otp'];
    $to_email = $_POST['user_email'];
    $subject = "Login OTP";

    $message = "<html><body><h3>Hello $full_name,</h3><p>Your OTP is <b>$mail_otp</b></p></body></html>";

} elseif ($request_type == "register") {

    // Fix: define variables properly
    $customer_name = $_POST['customer_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $subject = "Welcome to Hosting Manager";
 
    // For sending
    $to_email = $email;
    $full_name = $customer_name;

    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height:1.6;'>
        <h2>Welcome, $customer_name! </h2>
        <p>Thank you for registering with <b>Hosting Manager</b>.</p>
        <p>
            <b>Registered Details:</b><br>
            Name: $customer_name<br>
            Email: $email<br>
            Phone: $phone<br>
            Password: $password
        </p>
        <p>Please change your password after your first login for better security.</p>
        <a href='https://hosting.aulakh.in/login.php' 
           style='display:inline-block; background:#3075BA; color:#fff; padding:10px 20px; text-decoration:none; border-radius:5px;'>
           Login Now
        </a>
        <br><br>
        <p>Warm regards,<br><b>Hosting Manager Team</b></p>
    </body>
    </html>";
} elseif ($request_type == "payment_success") {

    $customer_name = $_POST['customer_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $currency = $_POST['currency'] ?? '';
    $transaction_id = $_POST['transaction_id'] ?? '';
    $order_uuid = $_POST['order_uuid'] ?? '';

    $to_email = $email;
    $full_name = $customer_name;
    $subject = "Payment Successful - Hosting Manager";

    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height:1.6;'>
        <h2>Payment Successful! </h2>
        <p>Hi $customer_name,</p>
        <p>We have received your payment successfully. Here are the details:</p>
        <p>
            <b>Order ID:</b> $order_uuid<br>
            <b>Transaction ID:</b> $transaction_id<br>
            <b>Amount Paid:</b> $amount $currency
        </p>
        <p>Thank you for shopping with <b>Hosting Manager</b>!</p>
        <a href='https://hosting.aulakh.in/products.php' 
           style='display:inline-block; background:#3075BA; color:#fff; padding:10px 20px; text-decoration:none; border-radius:5px;'>
           Continue Shopping
        </a>
        <br><br>
        <p>Best regards,<br>Hosting Manager Team</p>
    </body>
    </html>";
}

 else {
    die("Invalid request type");
}

// SMTP configuration
$from_email = 'no-reply@hosting.aulakh.in';
$username = 'hilrshestia';
$password = 'Bullet@1994';
$full_sender = 'Hosting Server';
$host = 'mail.smtp2go.com';
$port = 2525;

try {
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->Port = $port;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    // Sender & Recipient
    $mail->setFrom($from_email, $full_sender);
    $mail->addAddress($to_email, $full_name);

    // Email content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $message;

    $mail->send();
    echo 'Message has been sent successfully';
} catch (Exception $e) {
    echo "Mailer Error: {$mail->ErrorInfo}";
}
?>

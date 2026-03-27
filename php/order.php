<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';


function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(bool $success, string $message = ''): void {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

const SMTP_HOST       = 'smtp.gmail.com';
const SMTP_PORT       = 587;
const SMTP_USERNAME   = 'eatbitty@gmail.com';
const SMTP_PASSWORD   = 'ayix ykqc ubdw lofm';
const SMTP_ENCRYPTION = PHPMailer::ENCRYPTION_STARTTLS;

const BUSINESS_EMAIL  = 'eatbitty@gmail.com';
const BUSINESS_NAME   = 'Eat Bitty';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$required = ['fname', 'lname', 'email', 'phone', 'delivery', 'date'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        jsonResponse(false, "Missing required field: {$field}.");
    }
}

$fname    = sanitize($_POST['fname']);
$lname    = sanitize($_POST['lname']);
$email    = sanitize($_POST['email']);
$phone    = sanitize($_POST['phone']);
$delivery = sanitize($_POST['delivery']);
$address  = sanitize($_POST['address'] ?? '');
$date     = sanitize($_POST['date']);
$notes    = sanitize($_POST['notes'] ?? '');
$cartRaw  = $_POST['cartData'] ?? '[]';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Invalid email address.');
}

$orderDate = DateTime::createFromFormat('Y-m-d', $date);
$tomorrow  = new DateTime('+1 day');
$tomorrow->setTime(0, 0, 0);
if (!$orderDate || $orderDate < $tomorrow) {
    jsonResponse(false, 'Please choose a valid future date.');
}

$cartItems = json_decode($cartRaw, true);
if (!is_array($cartItems) || count($cartItems) === 0) {
    jsonResponse(false, 'Your cart is empty.');
}

$total         = 0;
$deliveryFee   = ($delivery === 'delivery') ? 3 : 0;
$itemsHtml     = '';
$itemsText     = '';

foreach ($cartItems as $item) {
    $name    = htmlspecialchars($item['name'] ?? 'Item', ENT_QUOTES);
    $price   = (float)($item['price'] ?? 0);
    $qty     = (int)($item['qty'] ?? 1);
    $subtotal = $price * $qty;
    $total   += $subtotal;

    $itemsHtml .= "<tr>
        <td style='padding:6px 12px;border-bottom:1px solid #e6e6e6;'>{$name}</td>
        <td style='padding:6px 12px;border-bottom:1px solid #e6e6e6;text-align:center;'>{$qty}</td>
        <td style='padding:6px 12px;border-bottom:1px solid #e6e6e6;text-align:right;'>\${$subtotal}</td>
    </tr>";
    $itemsText .= "  • {$name} x{$qty} — \${$subtotal}\n";
}

$grandTotal = $total + $deliveryFee;
$fulfillmentLabel = ($delivery === 'delivery') ? 'Local Delivery (+Rp 5.000)' : 'Pick Up';

$htmlBody = <<<HTML
<!DOCTYPE HTML>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f5f0e8;font-family:'DM Sans',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 0;">
    <tr>
      <td align="center">
        <table width="580" cellpadding="0" cellspacing="0"
               style="background:#faf8f5;border-radius:16px;overflow:hidden;box-shadow:0 8px 32px rgba(79,75,77,0.12);">

          <tr>
            <td style="background:#4f4b4d;padding:36px 40px;text-align:center;">
              <h1 style="margin:0;color:#e6e6e6;font-family:Georgia,serif;font-size:32px;font-weight:300;letter-spacing:2px;">
                EATBITTY
              </h1>
              <p style="margin:8px 0 0;color:rgba(230,230,230,0.6);font-size:12px;letter-spacing:2px;text-transform:uppercase;">
                Dessert Pancakes
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:40px;">
              <h2 style="margin:0 0 8px;color:#4f4b4d;font-family:Georgia,serif;font-size:24px;font-weight:300;">
                New Order Received!
              </h2>
              <p style="margin:0 0 28px;color:#9a9598;font-size:14px;">
                A new order has been submitted. Details below.
              </p>

              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#e6e6e6;border-radius:12px;margin-bottom:24px;">
                <tr>
                  <td style="padding:20px 24px;">
                    <p style="margin:0 0 6px;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#9a9598;">Customer</p>
                    <p style="margin:0;font-size:16px;font-weight:500;color:#4f4b4d;">{$fname} {$lname}</p>
                    <p style="margin:4px 0 0;font-size:14px;color:#9a9598;">{$email} &nbsp;|&nbsp; {$phone}</p>
                  </td>
                </tr>
              </table>

              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#e6e6e6;border-radius:12px;margin-bottom:24px;">
                <tr>
                  <td style="padding:20px 24px;">
                    <p style="margin:0 0 12px;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#9a9598;">Order Details</p>
                    <p style="margin:0 0 6px;font-size:14px;color:#4f4b4d;">📅 <strong>Date:</strong> {$date}</p>
                    <p style="margin:0 0 6px;font-size:14px;color:#4f4b4d;">🛵 <strong>Fulfillment:</strong> {$fulfillmentLabel}</p>
HTML;

if ($address) {
    $htmlBody .= "<p style='margin:0 0 6px;font-size:14px;color:#4f4b4d;'>📍 <strong>Address:</strong> {$address}</p>";
}

$htmlBody .= <<<HTML
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 10px;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#9a9598;">Items Ordered</p>
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="border:1px solid #e6e6e6;border-radius:12px;overflow:hidden;margin-bottom:16px;">
                <thead>
                  <tr style="background:#4f4b4d;color:#e6e6e6;">
                    <th style="padding:10px 12px;text-align:left;font-size:12px;font-weight:500;">Item</th>
                    <th style="padding:10px 12px;text-align:center;font-size:12px;font-weight:500;">Qty</th>
                    <th style="padding:10px 12px;text-align:right;font-size:12px;font-weight:500;">Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  {$itemsHtml}
                </tbody>
              </table>

              <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
                <tr>
                  <td align="right">

if ($deliveryFee > 0) {
    $htmlBody .= "<p style='margin:0 0 4px;font-size:14px;color:#9a9598;'>Delivery Fee: +\${$deliveryFee}</p>";
}

$htmlBody .= <<<HTML
                    <p style="margin:0;font-size:18px;font-weight:600;color:#4f4b4d;">
                      Total: <span style="color:#c9a96e;">&#36;{$grandTotal}</span>
                    </p>
                  </td>
                </tr>
              </table>
HTML;

if ($notes) {
    $htmlBody .= <<<HTML
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="background:#fff8f0;border-left:3px solid #c9a96e;border-radius:0 12px 12px 0;margin-bottom:24px;">
                <tr>
                  <td style="padding:16px 20px;">
                    <p style="margin:0 0 6px;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#9a9598;">Notes / Allergies</p>
                    <p style="margin:0;font-size:14px;color:#4f4b4d;">{$notes}</p>
                  </td>
                </tr>
              </table>
HTML;
}

$htmlBody .= <<<HTML
            </td>
          </tr>

          <tr>
            <td style="background:#e6e6e6;padding:20px 40px;text-align:center;">
              <p style="margin:0;font-size:12px;color:#9a9598;">
                © 2026 EATBITTY &nbsp;|&nbsp; eatbitty@gmail.com
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

$confirmHtml = <<<HTML
<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background:#f5f0e8;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 0;">
    <tr><td align="center">
      <table width="580" cellpadding="0" cellspacing="0"
             style="background:#faf8f5;border-radius:16px;overflow:hidden;">
        <tr>
          <td style="background:#4f4b4d;padding:36px 40px;text-align:center;">
            <h1 style="margin:0;color:#e6e6e6;font-family:Georgia,serif;font-size:30px;font-weight:300;letter-spacing:2px;">Eat Bitty</h1>
          </td>
        </tr>
        <tr>
          <td style="padding:40px;text-align:center;">
            <div style="font-size:48px;margin-bottom:16px;">🥞</div>
            <h2 style="margin:0 0 12px;color:#4f4b4d;font-family:Georgia,serif;font-size:22px;font-weight:300;">
              Thanks for your order, {$fname}!
            </h2>
            <p style="color:#9a9598;font-size:14px;line-height:1.7;margin-bottom:24px;">
              We've received your order for <strong>{$date}</strong>.<br/>
              Our team will confirm it by phone or email within a few hours.<br/>
              We can't wait to make something delicious for you! 🍓
            </p>
            <p style="color:#c9a96e;font-size:13px;">Questions? eatbitty@gmail.com</p>
          </td>
        </tr>
        <tr>
          <td style="background:#e6e6e6;padding:16px;text-align:center;">
            <p style="margin:0;font-size:11px;color:#9a9598;">© 2026 EATBITTY</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

try {
    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 3;
    $mail->Debugoutput = function($str, $level) {
      error_log("PHPMailer Debug [$level]: $str");
    };
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(SMTP_USERNAME, BUSINESS_NAME);
    $mail->addReplyTo($email, "{$fname} {$lname}");
    $mail->addAddress(BUSINESS_EMAIL, BUSINESS_NAME);
    $mail->Subject  = "New Order from {$fname} {$lname} — {$date}";
    $mail->isHTML(true);
    $mail->Body     = $htmlBody;
    $mail->AltBody  = "New order from {$fname} {$lname} ({$email} / {$phone})\n"
                    . "Date: {$date}\nFulfillment: {$fulfillmentLabel}\n"
                    . ($address ? "Address: {$address}\n" : '')
                    . "\nItems:\n{$itemsText}"
                    . ($deliveryFee > 0 ? "Delivery fee: +\${$deliveryFee}\n" : '')
                    . "Total: \${$grandTotal}\n"
                    . ($notes ? "\nNotes: {$notes}" : '');
    $mail->send();

    $mail->clearAddresses();
    $mail->clearReplyTos();
    $mail->setFrom(BUSINESS_EMAIL, BUSINESS_NAME);
    $mail->addAddress($email, "{$fname} {$lname}");
    $mail->Subject  = "Your Eatbitty order is confirmed!";
    $mail->Body     = $confirmHtml;
    $mail->AltBody  = "Hi {$fname}! We received your order for {$date}. We'll be in touch soon!";
    $mail->send();

    jsonResponse(true, 'Order sent successfully.');


} catch (Exception $e) {
    error_log('PHPMailer Error: ' . $mail->ErrorInfo);
    jsonResponse(false, 'Email error: ' . $mail->ErrorInfo); 
}
?>
<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/*
|--------------------------------------------------------------------------
| REQUEST METHOD
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, [
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
}

/*
|--------------------------------------------------------------------------
| CSRF VALIDATION
|--------------------------------------------------------------------------
*/

$submittedToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');

if (
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    respond(403, [
        'success' => false,
        'message' => 'Your session expired. Refresh the page and try again.'
    ]);
}

/*
|--------------------------------------------------------------------------
| ADMIN ACCESS RESTRICTION
|--------------------------------------------------------------------------
*/

if (!empty($_SESSION['admin_id'])) {
    respond(403, [
        'success' => false,
        'message' => 'You are currently logged in as an administrator. Event quote requests are intended for customers. Please log in with a customer account to submit a request.'
    ]);
}

/*
|--------------------------------------------------------------------------
| CUSTOMER NAME
|--------------------------------------------------------------------------
*/

$isCustomer = !empty($_SESSION['customer_id']);


if ($isCustomer) {

    // Logged-in customer: retrieve the name from the database.
    try {

        $customerStmt = $pdo->prepare("
            SELECT full_name
            FROM users
            WHERE user_id = ?
              AND role = 'customer'
            LIMIT 1
        ");

        $customerStmt->execute([
            (int) $_SESSION['customer_id']
        ]);

        $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

        if (!$customer) {
            respond(404, [
                'success' => false,
                'message' => 'Your customer account could not be found. Please log in again.'
            ]);
        }

        $name = trim((string) $customer['full_name']);

    } catch (PDOException $e) {

        error_log('CLC customer details error: ' . $e->getMessage());

        respond(500, [
            'success' => false,
            'message' => 'We could not retrieve your account details. Please try again.'
        ]);
    }

} else {

    // Guest: retrieve the name from the submitted form.
    $name = trim((string) ($_POST['name'] ?? ''));

}

/*
|--------------------------------------------------------------------------
| FORM DETAILS
|--------------------------------------------------------------------------
*/

$phone = trim((string) ($_POST['phone'] ?? ''));
$eventType = trim((string) ($_POST['event_type'] ?? ''));
$quantity = trim((string) ($_POST['quantity'] ?? ''));
$eventDate = trim((string) ($_POST['event_date'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

/*
|--------------------------------------------------------------------------
| REQUIRED FIELD VALIDATION
|--------------------------------------------------------------------------
*/

if (
    $name === '' ||
    $phone === '' ||
    $eventType === '' ||
    $quantity === '' ||
    $eventDate === ''
) {
    respond(422, [
        'success' => false,
        'message' => 'Please complete all required fields.'
    ]);
}

/*
|--------------------------------------------------------------------------
| FIELD LENGTH VALIDATION
|--------------------------------------------------------------------------
*/

if (
    mb_strlen($name) > 150 ||
    mb_strlen($phone) > 40 ||
    mb_strlen($eventType) > 100 ||
    mb_strlen($quantity) > 150 ||
    mb_strlen($message) > 2000
) {
    respond(422, [
        'success' => false,
        'message' => 'One or more fields are too long.'
    ]);
}

/*
|--------------------------------------------------------------------------
| EVENT DATE VALIDATION
|--------------------------------------------------------------------------
*/

$date = DateTime::createFromFormat('Y-m-d', $eventDate);

if (
    !$date ||
    $date->format('Y-m-d') !== $eventDate
) {
    respond(422, [
        'success' => false,
        'message' => 'Please enter a valid event date.'
    ]);
}

/*
|--------------------------------------------------------------------------
| SAVE EVENT REQUEST
|--------------------------------------------------------------------------
*/

try {

    // Link the request to the logged-in customer.
    // Guest requests remain unlinked (NULL).
    $requestUserId = $isCustomer
        ? (int) $_SESSION['customer_id']
        : null;

    $stmt = $pdo->prepare(
        "INSERT INTO event_quote_requests
            (user_id, full_name, phone, event_type, quantity_required, event_date, message)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $requestUserId,
        $name,
        $phone,
        $eventType,
        $quantity,
        $eventDate,
        $message !== '' ? $message : null
    ]);

    $requestId = (int) $pdo->lastInsertId();

} catch (PDOException $e) {

    error_log('CLC event quote request save error: ' . $e->getMessage());

    respond(500, [
        'success' => false,
        'message' => 'We could not save your request right now. Please try again later.'
    ]);
}

/*
|--------------------------------------------------------------------------
| ADMIN EMAIL NOTIFICATION
|--------------------------------------------------------------------------
*/

$emailStatus = 'Not configured';
$emailError = null;

$mailConfigPath = __DIR__ . '/../../config/event_mail.php';
$autoloadPath = __DIR__ . '/../../vendor/autoload.php';

if (is_file($mailConfigPath)) {
    require_once $mailConfigPath;
}

$mailSettingsReady =
    defined('CLC_EVENT_MAIL_ENABLED') &&
    CLC_EVENT_MAIL_ENABLED === true &&
    defined('CLC_EVENT_ADMIN_EMAIL') &&
    filter_var(CLC_EVENT_ADMIN_EMAIL, FILTER_VALIDATE_EMAIL) &&
    defined('CLC_EVENT_FROM_EMAIL') &&
    filter_var(CLC_EVENT_FROM_EMAIL, FILTER_VALIDATE_EMAIL) &&
    defined('CLC_EVENT_SMTP_HOST') &&
    CLC_EVENT_SMTP_HOST !== '' &&
    defined('CLC_EVENT_SMTP_USERNAME') &&
    CLC_EVENT_SMTP_USERNAME !== '' &&
    defined('CLC_EVENT_SMTP_PASSWORD') &&
    CLC_EVENT_SMTP_PASSWORD !== '';

if ($mailSettingsReady && is_file($autoloadPath)) {

    require_once $autoloadPath;

    if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {

        try {

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            $mail->isSMTP();
            $mail->Host = CLC_EVENT_SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = CLC_EVENT_SMTP_USERNAME;
            $mail->Password = CLC_EVENT_SMTP_PASSWORD;
            $mail->Port = (int) CLC_EVENT_SMTP_PORT;
            $mail->SMTPSecure = CLC_EVENT_SMTP_ENCRYPTION;
            $mail->CharSet = 'UTF-8';

            $mail->setFrom(
                CLC_EVENT_FROM_EMAIL,
                CLC_EVENT_FROM_NAME
            );

            $mail->addAddress(CLC_EVENT_ADMIN_EMAIL);

            $mail->isHTML(false);

            $mail->Subject = 'New CLC event quote request #' . $requestId;

            $mail->Body =
                "A new event quote request has been submitted.\n\n" .
                "Request: #{$requestId}\n" .
                "Customer: {$name}\n" .
                "Phone: {$phone}\n" .
                "Event: {$eventType}\n" .
                "Quantity: {$quantity}\n" .
                "Event date: {$eventDate}\n" .
                "Message: " . ($message !== '' ? $message : 'None') . "\n\n" .
                "Open the CLC admin dashboard and select Event Requests to manage it.";

            $mail->send();

            $emailStatus = 'Sent';

        } catch (Throwable $e) {

            $emailStatus = 'Failed';
            $emailError = mb_substr($e->getMessage(), 0, 500);

            error_log('CLC event quote email error: ' . $e->getMessage());
        }

    } else {

        $emailError = 'PHPMailer is not available in vendor/autoload.php.';
    }

} elseif ($mailSettingsReady && !is_file($autoloadPath)) {

    $emailError = 'PHPMailer is not installed. Run composer require phpmailer/phpmailer.';
}

/*
|--------------------------------------------------------------------------
| UPDATE EMAIL STATUS
|--------------------------------------------------------------------------
*/

try {

    $update = $pdo->prepare(
        "UPDATE event_quote_requests
         SET email_status = ?, email_error = ?
         WHERE request_id = ?"
    );

    $update->execute([
        $emailStatus,
        $emailError,
        $requestId
    ]);

} catch (PDOException $e) {

    error_log('CLC event quote email status update error: ' . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| SUCCESS RESPONSE
|--------------------------------------------------------------------------
*/

respond(200, [
    'success' => true,
    'message' => 'Thank you. Your quote request has been sent to CLC. Our team will contact you.',
    'request_id' => $requestId
]);

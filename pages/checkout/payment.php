<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../controllers/CheckoutController.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    $_SESSION['checkout_error'] = 'Invalid order selected.';
    header('Location: ../cart/cart.php');
    exit;
}

$controller = new CheckoutController();

$result = $controller->initializeEtranPayPayment($orderId);

if (
    is_array($result) &&
    !empty($result['success']) &&
    !empty($result['authorization_url'])
) {
    header('Location: ' . $result['authorization_url']);
    exit;
}

$_SESSION['checkout_error'] = is_string($result)
    ? $result
    : 'We could not start your EtranPay payment. Please try again.';

header('Location: order_confirmation.php?order_id=' . $orderId);
exit;

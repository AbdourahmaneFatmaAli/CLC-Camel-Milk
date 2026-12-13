/*
 * Contribution:
 * individual: 100%
 *
 * Handled cancel EtranPay
 * payments, preserve the pending order status, display an
 * appropriate message, and redirect the customer to the
 * order confirmation page.
 */

<?php

require_once __DIR__ . '/../../includes/session.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    $_SESSION['checkout_error'] = 'Payment was cancelled.';
    header('Location: ../cart/cart.php');
    exit;
}

$_SESSION['checkout_error'] =
    'You cancelled the EtranPay payment. Your order is still pending. You can try again later.';

header(
    'Location: order_confirmation.php?order_id=' .
    (int) $orderId
);
exit;

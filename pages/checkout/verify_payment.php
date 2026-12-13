/*
 * Contribution:
 * individual: 50%
 * AI Assistance: 50%
 *
 * Implemented the EtranPay payment verification flow,
 * including order reference validation, payment verification,
 * success redirection, and error handling.
 * AI assistance was used for guidance, code generation of some parts,
 * review, and debugging.
 */

<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../controllers/CheckoutController.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

// EtranPay returns the customer to this page with order_id.

$orderId = filter_input(
    INPUT_GET,
    'order_id',
    FILTER_VALIDATE_INT
);

if (!$orderId || $orderId <= 0) {
    $_SESSION['checkout_error'] =
        'The order reference is missing or invalid.';

    header('Location: ../cart/cart.php');
    exit;
}

$controller = new CheckoutController();

$result = $controller->verifyEtranPayPayment($orderId);

if (
    is_array($result) &&
    !empty($result['success'])
) {
    header(
        'Location: order_confirmation.php?order_id=' .
        (int) $result['order_id']
    );
    exit;
}

$_SESSION['checkout_error'] = is_string($result)
    ? $result
    : 'We could not verify your EtranPay payment. Please check your order status.';

header(
    'Location: order_confirmation.php?order_id=' .
    (int) $orderId
);
exit;

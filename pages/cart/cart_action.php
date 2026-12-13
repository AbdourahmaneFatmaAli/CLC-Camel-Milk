/*
 * CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 40% Individual contribution
 * - 60% AI-assisted contribution
 *
 * Individual contribution:
 * - Developed the cart action processing logic.
 * - Integrated the cart actions with CartController.
 * - Implemented the success and error message handling.
 * - Reviewed and tested cart operations.
 *
 * AI contribution:
 * - Assisted with structuring the PHP code.
 * - Helped implement POST request handling.
 * - Assisted with session checks and error handling.
 * - Helped organize the different cart actions.
 */


<?php

require_once __DIR__ . '/../../includes/session.php';

if (empty($_SESSION['customer_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../login/login.php');
    exit;
}

require_once __DIR__ . '/../../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$cartController = new CartController();

$action = $_POST['action'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

switch ($action) {

    case 'add':
        $result = $cartController->addToCart(
            $_POST['product_id'] ?? 0,
            $_POST['quantity'] ?? 1,
            $csrfToken
        );
        break;

    case 'update':
        $result = $cartController->updateCartItem(
            $_POST['cart_item_id'] ?? 0,
            $_POST['quantity'] ?? 1,
            $csrfToken
        );
        break;

    case 'remove':
        $result = $cartController->removeCartItem(
            $_POST['cart_item_id'] ?? 0,
            $csrfToken
        );
        break;

    default:
        $result = 'Invalid cart action.';
}

if ($result === true) {
    $_SESSION['cart_success'] = 'Your cart has been updated successfully.';
} else {
    $_SESSION['cart_error'] = is_string($result)
        ? $result
        : 'Something went wrong. Please try again.';
}

header('Location: cart.php');
exit;

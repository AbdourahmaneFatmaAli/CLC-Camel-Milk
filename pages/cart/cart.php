<?php

require_once __DIR__ . '/../../includes/session.php';

if (empty($_SESSION['customer_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../login/login.php');
    exit;
}

require_once __DIR__ . '/../../controllers/CartController.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$cartController = new CartController();
$cartItems = $cartController->getCartDetails();

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount): string
{
    return 'FCFA ' . number_format((float) $amount, 0, '.', ' ');
}

$isAdmin = !empty($_SESSION['admin_id']);
$isCustomer = !empty($_SESSION['customer_id']);

/*
|--------------------------------------------------------------------------
| HANDLE SELECTED PRODUCTS FOR CHECKOUT
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'select_items'
) {
    if (empty($_SESSION['customer_id'])) {
        $_SESSION['cart_error'] = 'Please log in with a customer account to checkout.';
        header('Location: cart.php');
        exit;
    }

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $_SESSION['cart_error'] = 'Your session has expired. Please try again.';
        header('Location: cart.php');
        exit;
    }

    $selectedIds = $_POST['selected_item_ids'] ?? [];

    if (!is_array($selectedIds) || empty($selectedIds)) {
        $_SESSION['cart_error'] = 'Please select at least one product.';
        header('Location: cart.php');
        exit;
    }

    $allowedIds = array_map(
        'intval',
        array_column($cartItems, 'cart_item_id')
    );

    $selectedIds = array_values(array_unique(array_filter(
        array_map('intval', $selectedIds),
        function ($id) use ($allowedIds) {
            return $id > 0 && in_array($id, $allowedIds, true);
        }
    )));

    if (empty($selectedIds)) {
        $_SESSION['cart_error'] = 'Please select a valid product.';
        header('Location: cart.php');
        exit;
    }

    $_SESSION['selected_cart_item_ids'] = $selectedIds;

    header('Location: ../checkout/checkout.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| MESSAGES
|--------------------------------------------------------------------------
*/

$successMessage = $_SESSION['cart_success'] ?? '';
$errorMessage = $_SESSION['cart_error'] ?? '';

unset($_SESSION['cart_success'], $_SESSION['cart_error']);

/*
|--------------------------------------------------------------------------
| PRODUCT IMAGE
|--------------------------------------------------------------------------
*/

function getProductImageUrl($volumeMl): string
{
    $volumeMl = (int) $volumeMl;

    if ($volumeMl === 500) {
        $imagePath = 'Small alone in house.jpeg';
    } elseif ($volumeMl === 1000) {
        $imagePath = 'Big alone in house.jpeg';
    } else {
        return '';
    }

    return '/~fatma.abdourahmane/clc/assets/' . rawurlencode($imagePath);
}

/*
|--------------------------------------------------------------------------
| CART TOTALS
|--------------------------------------------------------------------------
*/

$subtotal = 0;
$totalQuantity = 0;

foreach ($cartItems as $item) {
    $subtotal += (float) $item['line_total'];
    $totalQuantity += (int) $item['quantity'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Cart | Cooperative Lait de Chamelle</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f7fb;
            color: #202b45;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button,
        input {
            font-family: inherit;
        }

        /* HEADER */

        .navbar {
            width: 100%;
            min-height: 82px;
            padding: 12px 5%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            box-shadow: 0 2px 12px rgba(20, 35, 70, .07);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .brand img {
            width: 57px;
            height: 57px;
            object-fit: contain;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .brand-text strong {
            color: #172d68;
            font-size: 16px;
        }

        .brand-text span {
            color: #777;
            font-size: 10px;
            letter-spacing: 1.5px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .nav-links a {
            color: #243765;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 22px;
            transition: .25s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: #e9eefb;
            color: #173b91;
        }

        /* MAIN CONTENT */

        .page-container {
            width: 88%;
            max-width: 1250px;
            margin: 45px auto;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .breadcrumb {
            font-size: 13px;
            color: #8093a0;
            margin-bottom: 13px;
        }

        .breadcrumb a {
            color: #3155a0;
        }

        .page-heading h1 {
            font-size: 32px;
            color: #172d68;
            margin-bottom: 9px;
        }

        .page-heading p {
            color: #6e7688;
            font-size: 15px;
            line-height: 1.7;
        }

        /* ALERTS */

        .alert {
            padding: 15px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e7f6ed;
            color: #237344;
            border: 1px solid #c5e8d1;
        }

        .error {
            background: #fff0f0;
            color: #a52e2e;
            border: 1px solid #f0cccc;
        }

        /* CART LAYOUT */

        .cart-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px;
            gap: 25px;
            align-items: start;
        }

        .cart-panel,
        .summary-panel {
            background: #ffffff;
            border: 1px solid #e6edf2;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(24, 43, 83, .05);
        }

        .panel-heading {
            font-size: 19px;
            font-weight: 700;
            color: #172d68;
            margin-bottom: 22px;
        }

        .item-count {
            color: #8093a0;
            font-size: 13px;
            font-weight: 400;
            margin-left: 5px;
        }

        /* CART ITEMS */

        .cart-item {
            display: grid;
            grid-template-columns: 115px minmax(0, 1fr) auto;
            gap: 20px;
            padding: 22px 0;
            border-bottom: 1px solid #edf1f4;
            align-items: center;
        }

        .cart-item:first-of-type {
            padding-top: 0;
        }

        .cart-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .product-image {
            width: 115px;
            height: 130px;
            border-radius: 9px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .image-placeholder {
            color: #8299a8;
            font-size: 12px;
            text-align: center;
            padding: 10px;
        }

        .select-product {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 13px;
            color: #3155a0;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .select-product input {
            width: 17px;
            height: 17px;
            accent-color: #203e8c;
            cursor: pointer;
        }

        .product-name {
            color: #172d68;
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .product-volume {
            color: #728795;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .product-price {
            color: #1b3c88;
            font-weight: 700;
            font-size: 16px;
        }

        .item-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            flex-wrap: wrap;
        }

        .item-controls form {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .quantity-input {
            width: 70px;
            height: 37px;
            border: 1px solid #d8e3ea;
            border-radius: 6px;
            padding: 5px 8px;
            color: #18364b;
            font-size: 14px;
        }

        .small-button {
            border: none;
            border-radius: 6px;
            padding: 10px 13px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .update-button {
            background: #e8f3f9;
            color: #17618c;
        }

        .update-button:hover {
            background: #d8eaf4;
        }

        .remove-button {
            background: #fff0f0;
            color: #b13c3c;
        }

        .remove-button:hover {
            background: #ffe1e1;
        }

        .item-total {
            text-align: right;
            min-width: 110px;
        }

        .item-total strong {
            display: block;
            color: #172d68;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .item-total span {
            color: #8798a3;
            font-size: 12px;
        }

        /* SUMMARY */

        .summary-panel {
            position: sticky;
            top: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid #edf1f4;
            color: #637b8b;
            font-size: 14px;
        }

        .summary-row strong {
            color: #18364b;
            text-align: right;
        }

        .selected-total {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 17px 0;
            border-top: 1px solid #edf1f4;
            color: #172d68;
            font-size: 14px;
            font-weight: 700;
        }

        .checkout-button {
            display: block;
            width: 100%;
            border: none;
            background: #203e8c;
            color: #ffffff;
            padding: 14px 18px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 5px;
            transition: .2s;
        }

        .checkout-button:hover:not(:disabled) {
            background: #152d6d;
        }

        .checkout-button:disabled {
            background: #aab5c7;
            cursor: not-allowed;
        }

        .continue-button {
            display: block;
            width: 100%;
            text-align: center;
            background: #203e8c;
            color: #ffffff;
            padding: 14px 18px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 700;
            margin-top: 12px;
            transition: .2s;
        }

        .continue-button:hover {
            background: #152d6d;
        }

        .back-link {
            display: block;
            text-align: center;
            color: #3155a0;
            font-size: 13px;
            margin-top: 17px;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .admin-notice {
            background: #f0f4fa;
            border: 1px solid #dce5f0;
            color: #526d86;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 15px;
        }

        /* EMPTY CART */

        .empty-cart {
            background: #ffffff;
            padding: 70px 25px;
            text-align: center;
            border-radius: 12px;
            border: 1px solid #e6edf2;
        }

        .empty-cart h2 {
            color: #172d68;
            font-size: 24px;
            margin-bottom: 12px;
        }

        .empty-cart p {
            color: #718795;
            font-size: 14px;
            margin-bottom: 25px;
            line-height: 1.7;
        }

        .empty-cart .continue-button {
            width: auto;
            max-width: 220px;
            margin: auto;
        }

        /* FOOTER */

        .footer {
            background: #14275d;
            color: #ffffff;
            padding: 25px 6%;
            text-align: center;
            margin-top: 65px;
            font-size: 12px;
        }

        .footer p {
            color: #d7e0f5;
            line-height: 1.7;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            .summary-panel {
                position: static;
            }
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 12px 5%;
                flex-wrap: wrap;
            }

            .brand img {
                width: 45px;
                height: 45px;
            }

            .brand-text strong {
                font-size: 13px;
            }

            .nav-links {
                width: 100%;
                justify-content: center;
                gap: 5px;
            }

            .nav-links a {
                font-size: 12px;
                padding: 9px 10px;
            }

            .page-container {
                width: 92%;
                margin: 30px auto;
            }

            .page-heading h1 {
                font-size: 26px;
            }

            .cart-panel,
            .summary-panel {
                padding: 18px;
            }

            .cart-item {
                grid-template-columns: 85px minmax(0, 1fr);
                gap: 13px;
            }

            .product-image {
                width: 85px;
                height: 105px;
            }

            .product-name {
                font-size: 15px;
            }

            .item-total {
                grid-column: 2;
                text-align: left;
            }

            .item-controls {
                gap: 7px;
            }

            .quantity-input {
                width: 60px;
            }
        }
    </style>

</head>

<body>

    <header class="navbar">

        <a href="../shop/Milk.php" class="brand">

            <img src="../../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png" alt="CLC Logo">

            <div class="brand-text">
                <strong>Coopérative Lait de Chamelle</strong>
                <span>CLC · AGADEZ, NIGER</span>
            </div>

        </a>

        <nav class="nav-links">

            <a href="../home/home.php">
                Home
            </a>

            <a href="../shop/Milk.php">
                Our Milk
            </a>

            <a href="cart.php" class="active">
                My Cart
            </a>

            <?php if ($isCustomer): ?>

                <a href="../dashboard/CustomerDashboard.php">
                    My Dashboard
                </a>

            <?php elseif ($isAdmin): ?>

                <a href="../dashboard/dashboard.php">
                    Admin Dashboard
                </a>

            <?php endif; ?>

        </nav>

    </header>


    <main class="page-container">

        <div class="page-heading">

            <div class="breadcrumb">
                <a href="../shop/Milk.php">Our Milk</a> / My Cart
            </div>

            <h1>My Shopping Cart</h1>

            <p>
                Review your camel milk products and select the items
                you want to include in your order.
            </p>

        </div>


        <?php if ($errorMessage): ?>

            <div class="alert error">
                <?= e($errorMessage) ?>
            </div>

        <?php elseif ($successMessage): ?>

            <div class="alert success">
                <?= e($successMessage) ?>
            </div>

        <?php endif; ?>


        <?php if (empty($cartItems)): ?>

            <section class="empty-cart">

                <h2>Your cart is empty</h2>

                <p>
                    You have not added any camel milk products to your cart yet.
                    Explore our fresh camel milk and choose your preferred bottle size.
                </p>

                <a href="../shop/Milk.php" class="continue-button">
                    Explore Our Milk
                </a>

            </section>

        <?php else: ?>

            <div class="cart-layout">

                <section class="cart-panel">

                    <h2 class="panel-heading">
                        Your Products
                        <span class="item-count">
                            (<?= $totalQuantity ?> bottles)
                        </span>
                    </h2>


                    <?php foreach ($cartItems as $item): ?>

                        <?php
                        $imageUrl = getProductImageUrl(
                            $item['volume_ml'] ?? 0
                        );
                        ?>

                        <article class="cart-item">

                            <div class="product-image">

                                <?php if ($imageUrl !== ''): ?>

                                    <img src="<?= e($imageUrl) ?>" alt="<?= e($item['product_name']) ?>"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">

                                    <div class="image-placeholder" style="display:none;">
                                        Image unavailable
                                    </div>

                                <?php else: ?>

                                    <div class="image-placeholder">
                                        Image unavailable
                                    </div>

                                <?php endif; ?>

                            </div>


                            <div class="item-information">

                                <?php if ($isCustomer): ?>

                                    <label class="select-product">

                                        <input type="checkbox" name="selected_item_ids[]" value="<?= (int) $item['cart_item_id'] ?>"
                                            form="checkoutSelectionForm" class="product-checkbox"
                                            data-total="<?= (float) $item['line_total'] ?>">

                                        Select this product for checkout

                                    </label>

                                <?php endif; ?>


                                <h3 class="product-name">
                                    <?= e($item['product_name']) ?>
                                </h3>

                                <p class="product-volume">
                                    Bottle size:
                                    <?= number_format((int) $item['volume_ml']) ?> ml
                                </p>

                                <p class="product-price">
                                    <?= formatMoney($item['price']) ?>
                                    <span style="font-size:12px;font-weight:400;color:#82939e;">
                                        per bottle
                                    </span>
                                </p>


                                <div class="item-controls">

                                    <form method="POST" action="cart_action.php" class="cart-quantity-form">

                                        <input type="hidden" name="action" value="update">

                                        <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">

                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                                        <input class="quantity-input" type="number" name="quantity" min="1"
                                            max="<?= max(1, (int) $item['stock_quantity']) ?>"
                                            value="<?= (int) $item['quantity'] ?>" required>

                                        <button type="submit" class="small-button update-button">
                                            Update
                                        </button>

                                    </form>


                                    <form method="POST" action="cart_action.php"
                                        onsubmit="return confirm('Remove this product from your cart?');">

                                        <input type="hidden" name="action" value="remove">

                                        <input type="hidden" name="cart_item_id" value="<?= (int) $item['cart_item_id'] ?>">

                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                                        <button type="submit" class="small-button remove-button">
                                            Remove
                                        </button>

                                    </form>

                                </div>

                            </div>


                            <div class="item-total">

                                <strong>
                                    <?= formatMoney($item['line_total']) ?>
                                </strong>

                                <span>Item subtotal</span>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </section>


                <aside class="summary-panel">

                    <h2 class="panel-heading">
                        Order Summary
                    </h2>


                    <div class="summary-row">

                        <span>Total bottles in cart</span>

                        <strong><?= $totalQuantity ?></strong>

                    </div>


                    <div class="summary-row">

                        <span>Cart subtotal</span>

                        <strong><?= formatMoney($subtotal) ?></strong>

                    </div>


                    <?php if ($isCustomer): ?>

                        <form method="POST" action="cart.php" id="checkoutSelectionForm">

                            <input type="hidden" name="action" value="select_items">

                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                            <div class="selected-total">

                                <span>Selected Total</span>

                                <span id="selectedTotal">FCFA 0</span>

                            </div>

                            <button type="submit" class="checkout-button" id="checkoutButton" disabled>
                                Proceed to Checkout
                            </button>

                        </form>

                    <?php else: ?>

                        <div class="admin-notice">
                            Checkout is available through a customer account.
                            You can manage this cart as an administrator, but
                            you cannot place a customer order from the admin account.
                        </div>

                    <?php endif; ?>


                    <a href="../shop/Milk.php" class="continue-button">
                        Continue Shopping
                    </a>

                    <a href="../shop/Milk.php" class="back-link">
                        Back to Fresh Camel Milk
                    </a>

                </aside>

            </div>

        <?php endif; ?>

    </main>


    <footer class="footer">

        <p>
            © <?= date('Y') ?> Cooperative Lait de Chamelle (C.L.C.).
            Fresh Camel Milk from Agadez.
        </p>

    </footer>


    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const checkboxes = document.querySelectorAll('.product-checkbox');

            const totalDisplay = document.getElementById('selectedTotal');

            const checkoutButton = document.getElementById('checkoutButton');


            function updateSelectedTotal() {

                let total = 0;
                let selectedCount = 0;

                checkboxes.forEach(function (checkbox) {

                    if (checkbox.checked) {

                        total += parseFloat(checkbox.dataset.total || 0);

                        selectedCount++;

                    }

                });


                if (totalDisplay) {

                    totalDisplay.textContent =
                        'FCFA ' + new Intl.NumberFormat('fr-FR', {
                            maximumFractionDigits: 0
                        }).format(total);

                }


                if (checkoutButton) {

                    checkoutButton.disabled = selectedCount === 0;

                }

            }


            checkboxes.forEach(function (checkbox) {

                checkbox.addEventListener('change', updateSelectedTotal);

            });


            updateSelectedTotal();

        });

    </script>

</body>

</html>

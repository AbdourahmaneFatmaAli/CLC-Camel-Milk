/*
 * Contribution:
 * individual: 60%
 * AI Assistance: 40%
 *
 * Developed the checkout page, including customer information,
 * delivery location selection, 
 * order summary, payment method selection, and policy consent.
 * AI assistance was used for guidance, code review, styling
 * improvements,delivery fee calculation, and debugging.
 */
<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../controllers/CheckoutController.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

$checkoutController = new CheckoutController();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount)
{
    return 'FCFA ' . number_format((float) $amount, 0, '.', ' ');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$customer = $checkoutController->getCustomerInformation();

$customerName = $customer['full_name'] ?? '';
$customerPhone = $customer['phone'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'select_items'
) {
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        $_SESSION['checkout_error'] = 'Your session has expired. Please try again.';
        header('Location: ../cart/cart.php');
        exit;
    }

    $selectedIds = $_POST['selected_item_ids'] ?? [];

    if (!is_array($selectedIds) || empty($selectedIds)) {
        $_SESSION['checkout_error'] = 'Please select at least one product.';
        header('Location: ../cart/cart.php');
        exit;
    }

    $selectedIds = array_values(array_unique(array_filter(
        array_map('intval', $selectedIds),
        function ($id) {
            return $id > 0;
        }
    )));

    if (empty($selectedIds)) {
        $_SESSION['checkout_error'] = 'Please select valid products.';
        header('Location: ../cart/cart.php');
        exit;
    }

    $_SESSION['selected_cart_item_ids'] = $selectedIds;

    header('Location: checkout.php');
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'place_order'
) {
    $result = $checkoutController->placeOrder($_POST, $csrfToken);

    if (
        is_array($result) &&
        !empty($result['success']) &&
        !empty($result['order_id'])
    ) {
        header('Location: payment.php?order_id=' . (int) $result['order_id']);
        exit;
    }

    $_SESSION['checkout_error'] = is_array($result)
        ? ($result['message'] ?? 'We could not place your order. Please try again.')
        : (is_string($result) ? $result : 'We could not place your order. Please try again.');

    header('Location: checkout.php');
    exit;
}

$checkoutData = $checkoutController->getSelectedCartDetails();

if (isset($checkoutData['items']) && is_array($checkoutData['items'])) {
    $items = $checkoutData['items'];
} else {
    $items = is_array($checkoutData) ? $checkoutData : [];
}

if (empty($items)) {
    unset($_SESSION['selected_cart_item_ids']);

    $_SESSION['checkout_error'] =
        'Your selected products are no longer available. Please select them again.';

    header('Location: ../cart/cart.php');
    exit;
}

$subtotal = 0;
$totalVolumeMl = 0;

foreach ($items as $item) {
    $quantity = (int) ($item['quantity'] ?? 0);
    $volume = (int) ($item['volume_ml'] ?? 0);

    $subtotal += (float) ($item['line_total'] ?? (
        (float) ($item['price'] ?? 0) * $quantity
    ));

    $totalVolumeMl += $volume * $quantity;
}

$totalLitres = $totalVolumeMl / 1000;

$deliveryFee = $totalVolumeMl >= 3000 ? 0 : 500;

$errorMessage = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

$baseUrl = '/~fatma.abdourahmane/clc';

$agadezPhone = '22788125682';
$tchirozerinePhone = '22786141635';

$whatsappMessage = rawurlencode(
    'Hello C.L.C., I would like to order camel milk. I am outside Agadez and Tchirozérine. Please inform me about delivery availability and shipping costs.'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | C.L.C.</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #172b4d;
        }

        .header {
            background: #ffffff;
            padding: 18px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e7edf4;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #173f68;
            font-size: 21px;
            font-weight: 700;
            text-decoration: none;
        }

        .brand img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .header a.back {
            color: #245b89;
            text-decoration: none;
            font-weight: 600;
        }

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 40px auto;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            font-size: 30px;
            margin-bottom: 8px;
            color: #173f68;
        }

        .page-heading p {
            color: #718096;
            font-size: 15px;
        }

        .error-message {
            background: #fff0f0;
            border: 1px solid #f2c4c4;
            color: #a12626;
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
            align-items: start;
        }

        .panel {
            background: #ffffff;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(20, 55, 90, 0.06);
        }

        .panel h2 {
            color: #173f68;
            font-size: 20px;
            margin-bottom: 22px;
        }

        .section-description {
            color: #718096;
            font-size: 13px;
            line-height: 1.6;
            margin-top: -13px;
            margin-bottom: 19px;
        }

        .customer-card {
            background: #f3f8fc;
            border: 1px solid #dce8f2;
            border-radius: 9px;
            padding: 17px;
            margin-bottom: 25px;
        }

        .customer-card .customer-name {
            font-size: 16px;
            font-weight: 700;
            color: #173f68;
            margin-bottom: 6px;
        }

        .customer-card .account-note {
            font-size: 12px;
            color: #718096;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #344b63;
            font-size: 14px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d8e1eb;
            border-radius: 7px;
            font-size: 15px;
            outline: none;
            background: #ffffff;
            color: #344b63;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #3679ad;
            box-shadow: 0 0 0 3px rgba(54, 121, 173, 0.10);
        }

        .form-group input[readonly] {
            background: #f3f8fc;
            color: #526d86;
            cursor: default;
        }

        .form-help {
            color: #8190a1;
            font-size: 12px;
            margin-top: 7px;
            line-height: 1.5;
        }

        .delivery-policy {
            background: #f3f8fc;
            border: 1px solid #dce8f2;
            border-radius: 9px;
            padding: 17px;
            margin: 20px 0 25px;
            line-height: 1.7;
            font-size: 13px;
            color: #526d86;
        }

        .delivery-policy strong {
            color: #173f68;
        }

        .delivery-status {
            padding: 15px;
            border-radius: 8px;
            margin: 18px 0;
            font-size: 13px;
            line-height: 1.7;
        }

        .delivery-status.neutral {
            background: #f0f6fb;
            border: 1px solid #dce8f2;
            color: #526d86;
        }

        .delivery-status.success {
            background: #edf8f1;
            border: 1px solid #c9e8d3;
            color: #236b43;
        }

        .delivery-status.warning {
            background: #fff7e8;
            border: 1px solid #f0dfb7;
            color: #805b16;
        }

        .whatsapp-section {
            display: none;
            background: #fff7e8;
            border: 1px solid #f0dfb7;
            border-radius: 9px;
            padding: 18px;
            margin: 18px 0;
        }

        .whatsapp-section h3 {
            color: #805b16;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .whatsapp-section p {
            color: #705d3c;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 14px;
        }

        .whatsapp-link {
            display: block;
            text-align: center;
            padding: 12px 15px;
            border-radius: 7px;
            background: #245b89;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            margin-top: 9px;
        }

        .whatsapp-link:hover {
            background: #173f68;
        }

        .payment-option {
            border: 1px solid #b9d3e7;
            border-radius: 9px;
            padding: 19px;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 12px;
            background: #f3f8fc;
        }

        .payment-option input {
            accent-color: #245b89;
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .payment-option strong {
            display: block;
            margin-bottom: 5px;
            color: #173f68;
            font-size: 16px;
        }

        .payment-option small {
            color: #718096;
            line-height: 1.5;
        }

        .etranpay-label {
            display: inline-block;
            margin-bottom: 6px;
            color: #1d7655;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .product-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #edf1f5;
        }

        .product-item:first-of-type {
            padding-top: 0;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-image {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            object-fit: cover;
            background: #edf3f8;
        }

        .product-details {
            flex: 1;
            min-width: 0;
        }

        .product-details strong {
            display: block;
            color: #173f68;
            margin-bottom: 5px;
        }

        .product-details span {
            font-size: 13px;
            color: #718096;
        }

        .product-price {
            font-weight: 700;
            color: #245b89;
            white-space: nowrap;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-top: 1px solid #edf1f5;
            font-size: 14px;
            color: #526d86;
        }

        .summary-row strong {
            color: #173f68;
            white-space: nowrap;
        }

        .summary-row.delivery strong {
            color: #245b89;
        }

        .summary-row.delivery.free strong {
            color: #1d7655;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e5ebf1;
            margin-top: 8px;
            padding-top: 20px;
            font-size: 17px;
            font-weight: 700;
        }

        .total-row strong {
            color: #173f68;
            font-size: 21px;
        }

        .notice {
            margin-top: 18px;
            padding: 15px;
            background: #f0f6fb;
            border-radius: 7px;
            color: #526d86;
            font-size: 13px;
            line-height: 1.7;
        }

        /* Checkout action buttons */

        .checkout-actions {
            display: flex;
            gap: 12px;
            margin-top: 22px;
        }

        .cancel-order-btn {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 15px 20px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            background: #ffffff;
            color: #475569;
            text-decoration: none;
            font-size: 15px;
            font-weight: 700;
            transition: background 0.2s, border-color 0.2s;
        }

        .cancel-order-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        .place-order-btn {
            flex: 2;
            width: 100%;
            border: none;
            border-radius: 7px;
            padding: 15px;
            background: #245b89;
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 0;
            transition: background 0.2s;
        }

        .place-order-btn:hover:not(:disabled) {
            background: #173f68;
        }

        .place-order-btn:disabled {
            background: #aab8c5;
            cursor: not-allowed;
        }

        .secure-note {
            text-align: center;
            margin-top: 13px;
            color: #8190a1;
            font-size: 12px;
            line-height: 1.5;
        }

        @media (max-width: 800px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }

            .container {
                width: 94%;
                margin: 25px auto;
            }

            .panel {
                padding: 20px;
            }

            .page-heading h1 {
                font-size: 25px;
            }
        }

        @media (max-width: 450px) {
            .product-item {
                flex-wrap: wrap;
            }

            .product-price {
                margin-left: 87px;
            }

            .checkout-actions {
                flex-direction: column-reverse;
            }

            .cancel-order-btn,
            .place-order-btn {
                width: 100%;
                min-height: 48px;
            }
        }
    </style>
</head>

<body>

    <header class="header">
        <a href="../../index.php" class="brand">
            <img src="<?= $baseUrl ?>/assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png"
                alt="C.L.C. Logo">
            <span>C.L.C.</span>
        </a>

        <a href="../cart/cart.php" class="back">Back to Cart</a>
    </header>

    <main class="container">

        <div class="page-heading">
            <h1>Checkout</h1>
            <p>
                Confirm your contact details, provide your delivery location
                and review your order.
            </p>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div class="error-message">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <div class="checkout-layout">

            <section class="panel">

                <form method="POST" action="checkout.php" id="checkoutForm">

                    <input type="hidden" name="action" value="place_order">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <h2>Customer Information</h2>

                    <div class="customer-card">
                        <div class="customer-name">
                            <?= e($customerName) ?>
                        </div>

                        <div class="account-note">
                            Customer name retrieved from your C.L.C. account.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="delivery_phone">Phone Number</label>

                        <input type="tel" id="delivery_phone" name="delivery_phone" value="<?= e($customerPhone) ?>"
                            placeholder="Enter your delivery phone number" maxlength="30" required>
                    </div>

                    <h2 style="margin-top: 28px;">Delivery Information</h2>

                    <div class="section-description">
                        Online delivery is currently available in Agadez and Tchirozérine, Niger.
                    </div>

                    <div class="form-group">
                        <label for="delivery_country">Country</label>

                        <input type="text" id="delivery_country" name="delivery_country" value="Niger" readonly>

                        <div class="form-help">
                            C.L.C. currently provides online checkout in Niger.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="region">Region</label>

                        <input type="text" id="region" name="region" value="Agadez" readonly>
                    </div>

                    <div class="form-group">
                        <label for="city">Town</label>

                        <select id="city" name="city" required>
                            <option value="">Select your town</option>
                            <option value="Agadez">Agadez</option>
                            <option value="Tchirozerine">Tchirozérine</option>
                            <option value="Other">Other location</option>
                        </select>

                        <div class="form-help">
                            Select your town. If your location is not listed,
                            contact C.L.C. to discuss delivery arrangements.
                        </div>
                    </div>

                    <div class="delivery-policy">

                        <strong>Delivery Policy</strong>
                        <br>

                        Delivery in Agadez and Tchirozérine costs FCFA 500
                        for orders below 3 litres. Delivery is free for
                        orders of 3 litres or more.

                        <br>

                        Other locations: contact C.L.C. to discuss delivery
                        availability and shipping costs.

                        <div id="deliveryStatus" class="delivery-status neutral">
                            Select your town to calculate the delivery fee.
                        </div>

                        <div id="whatsappSection" class="whatsapp-section">

                            <h3>Delivery outside our supported towns</h3>

                            <p>
                                Online checkout is not available for this location yet.
                                Please contact C.L.C. on WhatsApp to discuss delivery
                                availability and shipping costs before placing an order.
                            </p>

                            <a class="whatsapp-link"
                                href="https://wa.me/<?= e($agadezPhone) ?>?text=<?= e($whatsappMessage) ?>"
                                target="_blank" rel="noopener noreferrer">
                                Contact C.L.C. Agadez — +227 88 12 56 82
                            </a>

                            <a class="whatsapp-link"
                                href="https://wa.me/<?= e($tchirozerinePhone) ?>?text=<?= e($whatsappMessage) ?>"
                                target="_blank" rel="noopener noreferrer">
                                Contact C.L.C. Tchirozérine — +227 86 14 16 35
                            </a>

                        </div>

                    </div>

                    <div id="paymentSection">

                        <h2 style="margin-top: 28px;">Payment Method</h2>

                        <label class="payment-option">

                            <input type="radio" name="payment_method" value="EtranPay" checked required>

                            <span>
                                <span class="etranpay-label">ONLINE PAYMENT</span>

                                <strong>EtranPay</strong>

                                <small>
                                    Pay securely using the EtranPay payment page.
                                    Your payment will be processed in FCFA (XOF).
                                </small>
                            </span>

                        </label>

                        <div class="notice">
                            <strong>Payment currency: FCFA (XOF)</strong>
                            <br>
                            Your order total includes the applicable delivery fee.
                            EtranPay will receive the full amount in XOF.
                            You will be redirected to the EtranPay payment page
                            after placing your order.
                        </div>

                    </div>

                    <div class="policy-consent"
                        style="margin: 24px 0 18px; padding: 16px; border: 1px solid #d9e0ef; border-radius: 10px; background: #f7f9fd;">

                        <label for="accept_policies"
                            style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; line-height: 1.6;">

                            <input type="checkbox" name="accept_policies" id="accept_policies" value="1" required
                                style="margin-top: 5px; width: 17px; height: 17px; flex-shrink: 0;">

                            <span>
                                I have read and agree to the
                                <a href="../policies/terms.php" target="_blank" rel="noopener noreferrer">
                                    Terms and Conditions
                                </a>
                                and
                                <a href="../policies/privacy.php" target="_blank" rel="noopener noreferrer">
                                    Privacy Policy
                                </a>.
                            </span>

                        </label>

                        <small style="display: block; margin: 8px 0 0 27px; color: #64748b;">
                            You must accept both policies before placing your order.
                        </small>

                    </div>

                    <div class="checkout-actions">

                        <a href="../cart/cart.php" class="cancel-order-btn">
                            Cancel
                        </a>

                        <button type="submit" class="place-order-btn" id="placeOrderButton" disabled>
                            Place Order &amp; Continue to Payment
                        </button>

                    </div>

                    <p class="secure-note" id="secureNote">
                        Your order will be created first. You will then be
                        redirected to EtranPay to complete your payment.
                    </p>

                </form>

            </section>

            <aside class="panel">

                <h2>Your Order</h2>

                <?php foreach ($items as $item): ?>

                    <?php
                    $volume = (int) ($item['volume_ml'] ?? 0);

                    $imagePath = trim(
                        (string) ($item['product_image'] ?? '')
                    );

                    if ($imagePath !== '') {
                        $imageUrl = $baseUrl . '/assets/' .
                            rawurlencode(basename($imagePath));
                    } elseif ($volume === 500) {
                        $imageUrl = $baseUrl .
                            '/assets/Small%20alone%20in%20house.jpeg';
                    } else {
                        $imageUrl = $baseUrl .
                            '/assets/Big%20alone%20in%20house.jpeg';
                    }

                    $quantity = (int) ($item['quantity'] ?? 0);

                    $lineTotal = (float) ($item['line_total'] ?? (
                        (float) ($item['price'] ?? 0) * $quantity
                    ));
                    ?>

                    <div class="product-item">

                        <img src="<?= e($imageUrl) ?>" alt="<?= e($item['product_name'] ?? 'Fresh Camel Milk') ?>"
                            class="product-image" onerror="this.style.display='none';">

                        <div class="product-details">

                            <strong>
                                <?= e($item['product_name'] ?? 'Fresh Camel Milk') ?>
                            </strong>

                            <span>
                                <?= $volume > 0 ? number_format($volume) . ' ml' : '' ?>
                                · Quantity: <?= $quantity ?>
                            </span>

                        </div>

                        <div class="product-price">
                            <?= formatMoney($lineTotal) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="summary-row">
                    <span>Total milk quantity</span>
                    <strong>
                        <?= number_format($totalLitres, 2) ?> litres
                    </strong>
                </div>

                <div class="summary-row">
                    <span>Products subtotal</span>
                    <strong><?= formatMoney($subtotal) ?></strong>
                </div>

                <div class="summary-row delivery" id="deliveryFeeRow">
                    <span>Delivery fee</span>
                    <strong id="deliveryFeeAmount">To be calculated</strong>
                </div>

                <div class="total-row">
                    <span>Total</span>
                    <strong id="orderTotal">To be calculated</strong>
                </div>

                <div class="notice">
                    Only the products you selected in your cart are included
                    in this order. Other cart items will remain in your cart.
                </div>

            </aside>

        </div>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const form = document.getElementById('checkoutForm');

            const cityInput = document.getElementById('city');
            const phoneInput = document.getElementById('delivery_phone');

            const deliveryStatus = document.getElementById('deliveryStatus');
            const whatsappSection = document.getElementById('whatsappSection');

            const paymentSection = document.getElementById('paymentSection');
            const placeOrderButton = document.getElementById('placeOrderButton');
            const secureNote = document.getElementById('secureNote');

            const deliveryFeeAmount = document.getElementById('deliveryFeeAmount');
            const deliveryFeeRow = document.getElementById('deliveryFeeRow');
            const orderTotal = document.getElementById('orderTotal');

            const subtotal = <?= json_encode((float) $subtotal) ?>;
            const totalVolumeMl = <?= json_encode((int) $totalVolumeMl) ?>;

            function money(amount) {
                return 'FCFA ' + Math.round(amount).toLocaleString('fr-FR');
            }

            function updateDeliveryInformation() {

                const city = cityInput.value;

                const isSupportedTown =
                    city === 'Agadez' || city === 'Tchirozerine';

                const isOtherLocation = city === 'Other';

                const citySelected = city !== '';
                const phoneValid = phoneInput.value.trim().length >= 7;

                if (isSupportedTown) {

                    const fee = totalVolumeMl >= 3000 ? 0 : 500;
                    const total = subtotal + fee;

                    whatsappSection.style.display = 'none';
                    paymentSection.style.display = 'block';
                    placeOrderButton.style.display = 'block';
                    secureNote.style.display = 'block';

                    deliveryFeeAmount.textContent =
                        fee === 0 ? 'FREE' : money(fee);

                    deliveryFeeRow.classList.toggle('free', fee === 0);

                    orderTotal.textContent = money(total);

                    const detailsValid = citySelected && phoneValid;

                    placeOrderButton.disabled = !detailsValid;

                    deliveryStatus.className = detailsValid
                        ? 'delivery-status success'
                        : 'delivery-status neutral';

                    if (fee === 0) {
                        deliveryStatus.innerHTML =
                            '<strong>Free delivery!</strong><br>' +
                            'Your order qualifies for free delivery.';
                    } else {
                        deliveryStatus.innerHTML =
                            '<strong>Delivery fee: FCFA 500</strong><br>' +
                            'A delivery fee applies to orders below 3 litres.';
                    }

                    if (!detailsValid) {
                        deliveryStatus.innerHTML +=
                            '<br><br>Please provide a valid phone number to continue.';
                    }

                    return;
                }

                if (isOtherLocation) {

                    whatsappSection.style.display = 'block';
                    paymentSection.style.display = 'none';
                    placeOrderButton.style.display = 'none';
                    placeOrderButton.disabled = true;
                    secureNote.style.display = 'none';

                    deliveryFeeAmount.textContent = 'To be discussed';
                    deliveryFeeRow.classList.remove('free');

                    orderTotal.textContent = 'To be confirmed';

                    deliveryStatus.className = 'delivery-status warning';
                    deliveryStatus.innerHTML =
                        '<strong>Delivery arrangement required.</strong><br>' +
                        'Please contact C.L.C. on WhatsApp to confirm delivery availability and shipping costs.';

                    return;
                }

                // No town has been selected yet.
                whatsappSection.style.display = 'none';
                paymentSection.style.display = 'block';
                placeOrderButton.style.display = 'block';
                placeOrderButton.disabled = true;
                secureNote.style.display = 'block';

                deliveryFeeAmount.textContent = 'To be calculated';
                deliveryFeeRow.classList.remove('free');

                orderTotal.textContent = 'To be calculated';

                deliveryStatus.className = 'delivery-status neutral';
                deliveryStatus.textContent =
                    'Select Agadez or Tchirozérine to calculate your delivery fee.';
            }

            cityInput.addEventListener('change', updateDeliveryInformation);
            phoneInput.addEventListener('input', updateDeliveryInformation);

            form.addEventListener('submit', function (event) {

                updateDeliveryInformation();

                if (
                    cityInput.value !== 'Agadez' &&
                    cityInput.value !== 'Tchirozerine'
                ) {
                    event.preventDefault();
                    alert('Please select Agadez or Tchirozérine for online checkout.');
                    return;
                }

                if (phoneInput.value.trim().length < 7) {
                    event.preventDefault();
                    alert('Please provide a valid delivery phone number.');
                }

            });

            updateDeliveryInformation();

        });
    </script>

</body>

</html>

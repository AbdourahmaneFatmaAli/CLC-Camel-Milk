/*
 * Contribution:
 * individual: 80%
 * AI Assistance: 20%
 *
 * Developed the order confirmation page to retrieve and display
 * customer details, order information, delivery information,
 * purchased products, payment status, and order totals.
 * AI assistance was used for code review, css styling
 * 
 */
<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount)
{
    return 'FCFA ' . number_format((float) $amount, 0, '.', ' ');
}

$customerId = (int) $_SESSION['customer_id'];

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    header('Location: ../cart/cart.php');
    exit;
}

$orderStatement = $pdo->prepare("
    SELECT
        o.order_id,
        o.order_number,
        o.total_amount,
        o.order_status,
        o.order_date,

        u.full_name,
        u.email,
        u.phone,

        a.street_address,
        a.city,
        a.region,
        a.country,

        d.delivery_address,
        d.delivery_country,
        d.delivery_status,
        d.tracking_number,

        p.payment_method,
        p.transaction_reference,
        p.currency,
        p.payment_status,
        p.payment_date

    FROM clc_orders o

    INNER JOIN users u
        ON o.user_id = u.user_id

    LEFT JOIN addresses a
        ON o.address_id = a.address_id

    LEFT JOIN deliveries d
        ON o.order_id = d.order_id

    LEFT JOIN payments p
        ON o.order_id = p.order_id

    WHERE o.order_id = ?
      AND o.user_id = ?

    LIMIT 1
");

$orderStatement->execute([$orderId, $customerId]);
$order = $orderStatement->fetch();

if (!$order) {
    header('Location: ../cart/cart.php');
    exit;
}

$itemsStatement = $pdo->prepare("
    SELECT
        oi.product_id,
        oi.quantity,
        oi.unit_price,
        oi.subtotal,
        pr.product_name,
        pr.volume_ml,
        pr.product_image

    FROM order_items oi

    INNER JOIN clc_products pr
        ON oi.product_id = pr.product_id

    WHERE oi.order_id = ?
");

$itemsStatement->execute([$orderId]);
$items = $itemsStatement->fetchAll();

$baseUrl = '/~fatma.abdourahmane/clc';

$paymentStatus = strtolower((string) ($order['payment_status'] ?? 'pending'));

if ($paymentStatus === 'successful') {
    $paymentLabel = 'Payment Successful';
} elseif ($paymentStatus === 'failed') {
    $paymentLabel = 'Payment Failed';
} else {
    $paymentLabel = 'Payment Pending';
}

$orderStatus = ucfirst((string) ($order['order_status'] ?? 'pending'));

$errorMessage = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

// Only allow a new payment request when no transaction exists.
$canStartPayment =
    $paymentStatus === 'pending' &&
    empty($order['transaction_reference']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Confirmation | C.L.C.</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263b50;
        }

        .header {
            background: #ffffff;
            padding: 17px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e6edf4;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #173f68;
            font-size: 21px;
            font-weight: 700;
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
            max-width: 900px;
            margin: 40px auto;
        }

        .receipt {
            background: #ffffff;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 5px 25px rgba(20, 55, 90, 0.07);
        }

        .receipt-heading {
            text-align: center;
            padding: 35px 25px;
            background: #edf5fb;
            border-bottom: 1px solid #e0eaf3;
        }

        .receipt-heading h1 {
            color: #173f68;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .receipt-heading p {
            color: #718096;
            font-size: 14px;
        }

        .receipt-body {
            padding: 30px;
        }

        .message {
            padding: 14px 17px;
            margin-bottom: 22px;
            border-radius: 7px;
            background: #fff0f0;
            border: 1px solid #f2c4c4;
            color: #a12626;
            line-height: 1.5;
        }

        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }

        .status-card {
            padding: 18px;
            background: #f7f9fc;
            border: 1px solid #e7edf4;
            border-radius: 8px;
        }

        .status-card span {
            display: block;
            color: #718096;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .status-card strong {
            color: #173f68;
            font-size: 16px;
        }

        .section {
            margin-top: 28px;
        }

        .section h2 {
            font-size: 19px;
            color: #173f68;
            margin-bottom: 17px;
        }

        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .info-item span {
            display: block;
            color: #718096;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .info-item strong {
            color: #344b63;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .product-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 16px 0;
            border-bottom: 1px solid #edf1f5;
        }

        .product-row:last-child {
            border-bottom: none;
        }

        .product-name strong {
            display: block;
            color: #173f68;
            margin-bottom: 6px;
        }

        .product-name span {
            color: #718096;
            font-size: 13px;
        }

        .product-subtotal {
            color: #245b89;
            font-weight: 700;
            white-space: nowrap;
        }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e1e8ef;
            margin-top: 18px;
            padding-top: 20px;
            font-size: 17px;
            font-weight: 700;
        }

        .total strong {
            font-size: 22px;
            color: #173f68;
        }

        .payment-note {
            margin-top: 25px;
            padding: 17px;
            border-radius: 8px;
            background: #f0f6fb;
            color: #526d86;
            font-size: 14px;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            display: inline-block;
            text-align: center;
            padding: 14px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            border: none;
        }

        .btn-primary {
            background: #245b89;
            color: #ffffff;
        }

        .btn-secondary {
            background: #edf3f8;
            color: #245b89;
        }

        .btn-payment {
            background: #1d7655;
            color: #ffffff;
        }

        @media (max-width: 650px) {
            .container {
                width: 94%;
                margin: 22px auto;
            }

            .receipt-body {
                padding: 21px;
            }

            .status-grid,
            .order-info {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .receipt-heading h1 {
                font-size: 23px;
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

        <div class="receipt">

            <div class="receipt-heading">
                <h1>Order Confirmation</h1>
                <p>Thank you for choosing C.L.C. Here are your order details.</p>
            </div>

            <div class="receipt-body">

                <?php if ($errorMessage !== ''): ?>
                    <div class="message">
                        <?= e($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="status-grid">

                    <div class="status-card">
                        <span>Order Status</span>
                        <strong><?= e($orderStatus) ?></strong>
                    </div>

                    <div class="status-card">
                        <span>Payment Status</span>
                        <strong><?= e($paymentLabel) ?></strong>
                    </div>

                </div>

                <div class="section">
                    <h2>Order Information</h2>

                    <div class="order-info">

                        <div class="info-item">
                            <span>Order Number</span>
                            <strong>
                                <?= e($order['order_number'] ?: ('CLC-' . $order['order_id'])) ?>
                            </strong>
                        </div>

                        <div class="info-item">
                            <span>Order Date</span>
                            <strong><?= e($order['order_date'] ?? '') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Customer</span>
                            <strong><?= e($order['full_name'] ?? '') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Email</span>
                            <strong><?= e($order['email'] ?? '') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Phone</span>
                            <strong><?= e($order['phone'] ?? 'Not provided') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Payment Method</span>
                            <strong><?= e($order['payment_method'] ?? 'Not available') ?></strong>
                        </div>

                    </div>
                </div>

                <div class="section">
                    <h2>Delivery Information</h2>

                    <div class="order-info">

                        <div class="info-item">
                            <span>Delivery Address</span>
                            <strong>
                                <?= e($order['delivery_address'] ?: $order['street_address'] ?: 'Not available') ?>
                            </strong>
                        </div>

                        <div class="info-item">
                            <span>City</span>
                            <strong><?= e($order['city'] ?? 'Not available') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Region</span>
                            <strong><?= e($order['region'] ?? 'Not provided') ?></strong>
                        </div>

                        <div class="info-item">
                            <span>Country</span>
                            <strong>
                                <?= e($order['delivery_country'] ?: $order['country'] ?: 'Not available') ?>
                            </strong>
                        </div>

                        <div class="info-item">
                            <span>Delivery Status</span>
                            <strong><?= e(ucfirst((string) ($order['delivery_status'] ?? 'Pending'))) ?></strong>
                        </div>

                        <?php if (!empty($order['tracking_number'])): ?>
                            <div class="info-item">
                                <span>Tracking Number</span>
                                <strong><?= e($order['tracking_number']) ?></strong>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>

                <div class="section">
                    <h2>Products Ordered</h2>

                    <?php if (!empty($items)): ?>

                        <?php foreach ($items as $item): ?>

                            <div class="product-row">

                                <div class="product-name">
                                    <strong><?= e($item['product_name']) ?></strong>

                                    <span>
                                        <?= (int) $item['volume_ml'] ?> ml
                                        · Quantity: <?= (int) $item['quantity'] ?>
                                        · <?= formatMoney($item['unit_price']) ?> each
                                    </span>
                                </div>

                                <div class="product-subtotal">
                                    <?= formatMoney($item['subtotal']) ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No product details are available for this order.</p>

                    <?php endif; ?>

                    <div class="total">
                        <span>Total Amount</span>
                        <strong><?= formatMoney($order['total_amount']) ?></strong>
                    </div>

                </div>

                <div class="payment-note">

                    <?php if ($paymentStatus === 'successful'): ?>

                        Your payment has been verified successfully. Your order is confirmed.

                    <?php elseif ($paymentStatus === 'failed'): ?>

                        Your payment was not successful. This order has not been marked as paid.

                    <?php else: ?>

                        Your order has been created, but payment is still pending.
                        Do not treat this order as paid until the payment is verified.

                        <?php if (!empty($order['transaction_reference'])): ?>
                            <br><br>
                            A payment transaction has already been created for this order.
                            We have not created another transaction.
                        <?php endif; ?>

                    <?php endif; ?>

                </div>

                <div class="actions">

                    <?php if ($canStartPayment): ?>
                        <a href="payment.php?order_id=<?= (int) $orderId ?>" class="btn btn-payment">
                            Proceed to Payment
                        </a>
                    <?php endif; ?>

                    <a href="../../index.php" class="btn btn-primary">
                        Continue Shopping
                    </a>

                    <a href="../cart/cart.php" class="btn btn-secondary">
                        View Cart
                    </a>

                </div>

            </div>

        </div>

    </main>

</body>

</html>

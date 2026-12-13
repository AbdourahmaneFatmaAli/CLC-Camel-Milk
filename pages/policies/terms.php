/*
 * Contribution:
 * individual: 100%
 *
 * Created the Terms and Conditions page, including the rules
 * for product pricing, orders, payments, delivery, cancellation,
 * product availability, and customer responsibilities.
 


<?php
$pageTitle = 'Terms and Conditions | C.L.C.';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            color: #25304a;
            line-height: 1.7;
        }

        .header {
            background: #14275d;
            color: white;
            padding: 24px 20px;
        }

        .header-inner {
            max-width: 950px;
            margin: auto;
        }

        .brand {
            font-size: 23px;
            font-weight: 700;
            margin: 0;
        }

        .brand-subtitle {
            margin: 4px 0 0;
            color: #dce5ff;
            font-size: 14px;
        }

        .container {
            max-width: 950px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .policy-card {
            background: white;
            padding: 38px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(20, 39, 93, 0.07);
        }

        h1 {
            color: #14275d;
            margin-top: 0;
            font-size: 30px;
        }

        h2 {
            color: #24499b;
            font-size: 19px;
            margin-top: 30px;
        }

        p,
        li {
            font-size: 15px;
        }

        .updated {
            color: #64748b;
            font-size: 13px;
        }

        a {
            color: #24499b;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #64748b;
            font-size: 13px;
        }

        .back-link {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 20px;
            background: #24499b;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .back-link:hover {
            background: #14275d;
        }

        @media (max-width: 600px) {
            .policy-card {
                padding: 23px 18px;
            }

            h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="header-inner">
            <p class="brand">C.L.C. Coopérative Lait de Chamelle</p>
            <p class="brand-subtitle">Agadez, Niger</p>
        </div>
    </header>

    <main class="container">

        <article class="policy-card">

            <h1>Terms and Conditions</h1>

            <p class="updated">
                Policy version: 1.0 |
                Effective date: 12 December 2026
            </p>

            <p>
                Welcome to C.L.C. Coopérative Lait de Chamelle.
                These Terms and Conditions explain the rules that apply
                when you use our website and place an order for our
                camel milk products.
            </p>

            <p>
                By placing an order, you confirm that you have read
                and accepted these Terms and Conditions and our
                Privacy Policy.
            </p>

            <h2>1. About C.L.C.</h2>

            <p>
                C.L.C. Coopérative Lait de Chamelle is a camel milk
                cooperative based in Agadez, Niger. Our website allows
                customers to view available products and place orders
                online.
            </p>

            <h2>2. Products and Prices</h2>

            <p>
                We aim to provide accurate product descriptions,
                sizes, images and prices on our website.
            </p>

            <p>
                Product availability and prices may change.
                The price displayed at checkout is the price used
                to calculate your order total.
            </p>

            <h2>3. Placing an Order</h2>

            <p>
                Customers must provide accurate account and delivery
                information when placing an order.
            </p>

            <p>
                Submitting an order creates an order request.
                It does not mean that payment has been completed.
                Orders remain pending until payment is successfully
                confirmed.
            </p>

            <h2>4. Payment</h2>

            <p>
                Online payments are processed through EtranPay.
                Payments are made in West African CFA francs
                (FCFA/XOF).
            </p>

            <p>
                After placing an order, customers are redirected
                to EtranPay to complete payment.
            </p>

            <p>
                An order is considered paid only after the payment
                has been successfully confirmed.
            </p>

            <h2>5. Delivery Areas</h2>

            <p>
                Online delivery is currently available in Agadez
                and Tchirozérine, in the Agadez region of Niger.
            </p>

            <p>
                Customers outside these areas should contact C.L.C.
                to discuss possible delivery arrangements and costs.
                Delivery outside the supported areas is not guaranteed.
            </p>

            <h2>6. Delivery Fees</h2>

            <p>Our current delivery fees are:</p>

            <ul>
                <li>Orders below 3 litres: FCFA 500.</li>
                <li>Orders of 3 litres or more: Free delivery.</li>
            </ul>

            <p>
                The applicable delivery fee is displayed during checkout
                before the customer places the order.
            </p>

            <h2>7. Order Cancellation</h2>

            <p>
                Customers may request cancellation of an order
                before completing payment through EtranPay.
                An unpaid order is not a completed purchase.
            </p>

            <p>
                Once payment has been completed, customers should
                contact C.L.C. as soon as possible if they wish
                to cancel or change their order.
            </p>

            <p>
                Requests involving paid orders will be reviewed
                individually. A cancellation or refund is not
                automatically guaranteed.
            </p>

            <h2>8. Product Availability</h2>

            <p>
                Orders are subject to product availability.
                If a product becomes unavailable after an order
                is placed, C.L.C. will contact the customer to
                discuss the available options.
            </p>

            <h2>9. Customer Responsibilities</h2>

            <p>Customers are responsible for:</p>

            <ul>
                <li>Providing correct contact and delivery details.</li>
                <li>Checking their order before submitting it.</li>
                <li>Completing payment through the official EtranPay process.</li>
                <li>Being available to receive their delivery.</li>
            </ul>

            <h2>10. Website Use</h2>

            <p>
                Customers must not misuse the website, attempt
                unauthorized access, interfere with its operation
                or submit false information.
            </p>

            <h2>11. Changes to These Terms</h2>

            <p>
                C.L.C. may update these Terms and Conditions when
                its services or business operations change.
                The latest version will be published on this page.
            </p>

            <h2>12. Contact</h2>

            <p>
                For questions about an order, payment, cancellation
                or delivery, please contact C.L.C. through the
                contact channels provided on our website.
            </p>

            <p>
                <strong>C.L.C. Coopérative Lait de Chamelle</strong><br>
                Agadez, Niger
            </p>

            <a class="back-link" href="../checkout/checkout.php">
                Return to Checkout
            </a>

        </article>

    </main>

    <footer class="footer">
        &copy;
        <?= date('Y') ?> C.L.C. Coopérative Lait de Chamelle.
        All rights reserved.
    </footer>

</body>

</html>

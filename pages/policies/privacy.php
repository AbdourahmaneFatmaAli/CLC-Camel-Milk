/*
 * Contribution:
 * individual: 100%
 * AI Assistance: 0%
 *
 * Created the Privacy Policy page, including the privacy
 * information sections, customer data collection and usage
 * explanations, payment information details, data protection
 * statements, customer rights, and contact information.
 * Also implemented the page layout, styling, and responsive design.
 */

<?php
$pageTitle = 'Privacy Policy | C.L.C.';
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

            <h1>Privacy Policy</h1>

            <p class="updated">
                Policy version: 1.0 |
                Effective date: 12 December 2026
            </p>

            <p>
                C.L.C. Coopérative Lait de Chamelle respects the privacy
                of customers who use our website. This Privacy Policy
                explains what information we collect, why we collect it
                and how we use it.
            </p>

            <h2>1. Information We Collect</h2>

            <p>
                When customers create an account or place an order,
                we may collect the following information:
            </p>

            <ul>
                <li>Full name.</li>
                <li>Email address.</li>
                <li>Phone number.</li>
                <li>Account login information, stored securely.</li>
                <li>Delivery town, region and country.</li>
                <li>Order details, including products, quantities and prices.</li>
                <li>Payment references and payment status.</li>
                <li>Records showing acceptance of our policies.</li>
            </ul>

            <h2>2. How We Use Your Information</h2>

            <p>We use customer information to:</p>

            <ul>
                <li>Create and manage customer accounts.</li>
                <li>Process and manage orders.</li>
                <li>Arrange deliveries.</li>
                <li>Communicate with customers about orders.</li>
                <li>Confirm and verify payments.</li>
                <li>Provide customer support.</li>
                <li>Maintain business and transaction records.</li>
                <li>Protect the security of our website.</li>
            </ul>

            <h2>3. Payment Information</h2>

            <p>
                Online payments are processed through EtranPay
                in FCFA (XOF).
            </p>

            <p>
                C.L.C. stores payment references, amounts, currency
                and payment status to manage and verify orders.
                Customers are redirected to EtranPay to complete
                their payments.
            </p>

            <p>
                Customers should review EtranPay's own privacy
                information when using its payment service.
            </p>

            <h2>4. Sharing of Information</h2>

            <p>
                We do not sell customer personal information.
            </p>

            <p>
                We may share information with service providers
                when necessary to operate our website, process
                payments, manage orders or arrange deliveries.
            </p>

            <p>
                Information may also be disclosed where required
                by applicable law or a lawful request from an
                authorized authority.
            </p>

            <h2>5. Data Security</h2>

            <p>
                We use reasonable technical and organizational
                measures to protect customer information against
                unauthorized access, loss, misuse or alteration.
            </p>

            <p>
                However, no website or electronic storage system
                can guarantee absolute security.
            </p>

            <h2>6. Data Retention</h2>

            <p>
                We retain customer and transaction information
                for as long as reasonably necessary to manage
                accounts, orders, customer support and business
                records, or to meet applicable legal obligations.
            </p>

            <h2>7. Customer Rights</h2>

            <p>
                Subject to applicable law, customers may request
                access to their personal information, correction
                of inaccurate details or information about how
                their data is used.
            </p>

            <p>
                Customers may contact C.L.C. to make a privacy
                request. Some information may need to be retained
                where required for legitimate business or legal
                purposes.
            </p>

            <h2>8. Cookies and Sessions</h2>

            <p>
                Our website may use session cookies and similar
                technologies to maintain customer login sessions,
                protect forms and support website functionality.
            </p>

            <h2>9. Third-Party Services</h2>

            <p>
                Our website may rely on third-party services,
                including EtranPay, to provide certain functions.
                Their handling of information is governed by
                their own privacy policies and terms.
            </p>

            <h2>10. Changes to This Policy</h2>

            <p>
                We may update this Privacy Policy when our
                information practices or services change.
                The latest version will be published on this page.
            </p>

            <h2>11. Contact</h2>

            <p>
                For questions or requests concerning personal
                information, please contact C.L.C. through the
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

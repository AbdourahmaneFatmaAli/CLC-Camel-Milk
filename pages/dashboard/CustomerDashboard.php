/*
 * Contribution:
 * individual: 55%
 * AI Assistance: 45%
 *
 * Developed the customer dashboard, including customer profile
 * management, account updates, cart statistics, order history,
 * AI assistance was used for database query,
 * responsive design, and debugging.
 */


<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../login/Login.php');
    exit;
}

$customerId = (int) $_SESSION['customer_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount)
{
    return number_format((float) $amount, 0, '.', ',') . ' FCFA';
}

function formatStatus($status)
{
    return ucfirst(str_replace('_', ' ', (string) $status));
}

function getStatusClass($status)
{
    return strtolower(
        preg_replace('/[^a-z0-9]+/', '-', (string) $status)
    );
}

$customer = [];
$customerName = 'Customer';
$cartCount = 0;
$totalOrders = 0;
$pendingOrders = 0;
$deliveredOrders = 0;
$recentOrders = [];
$quoteRequests = [];
$dashboardError = '';

$successMessage = $_SESSION['profile_success'] ?? '';
$errorMessage = $_SESSION['profile_error'] ?? '';

unset($_SESSION['profile_success'], $_SESSION['profile_error']);

try {

    /* LOAD CUSTOMER INFORMATION */
    $customerStmt = $pdo->prepare("
        SELECT user_id, full_name, email, phone
        FROM users
        WHERE user_id = ?
          AND role = 'customer'
        LIMIT 1
    ");

    $customerStmt->execute([$customerId]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        session_unset();
        session_destroy();
        header('Location: ../login/Login.php');
        exit;
    }

    /* UPDATE CUSTOMER PROFILE */
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        ($_POST['action'] ?? '') === 'update_profile'
    ) {

        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            $_SESSION['profile_error'] = 'Your session has expired. Please refresh the page and try again.';
            header('Location: CustomerDashboard.php#account');
            exit;
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($fullName === '' || $email === '') {
            $_SESSION['profile_error'] = 'Full name and email address are required.';
            header('Location: CustomerDashboard.php#account');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['profile_error'] = 'Please enter a valid email address.';
            header('Location: CustomerDashboard.php#account');
            exit;
        }

        if (
            mb_strlen($fullName) > 150 ||
            mb_strlen($email) > 150 ||
            mb_strlen($phone) > 30
        ) {
            $_SESSION['profile_error'] = 'One or more fields are too long.';
            header('Location: CustomerDashboard.php#account');
            exit;
        }

        /* CHECK WHETHER ANOTHER CUSTOMER USES THIS EMAIL */
        $emailCheck = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE email = ?
              AND user_id != ?
            LIMIT 1
        ");

        $emailCheck->execute([$email, $customerId]);

        if ($emailCheck->fetch()) {
            $_SESSION['profile_error'] = 'This email address is already used by another account.';
            header('Location: CustomerDashboard.php#account');
            exit;
        }

        /* SAVE PROFILE CHANGES */
        $updateStmt = $pdo->prepare("
            UPDATE users
            SET full_name = ?,
                email = ?,
                phone = ?
            WHERE user_id = ?
              AND role = 'customer'
        ");

        $updateStmt->execute([
            $fullName,
            $email,
            $phone,
            $customerId
        ]);

        $_SESSION['profile_success'] = 'Your account details have been updated successfully.';

        header('Location: CustomerDashboard.php#account');
        exit;
    }

    $customerName = $customer['full_name'];

    /* CART COUNT */
    $cartStmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity), 0)
        FROM clc_cart c
        LEFT JOIN cart_items ci ON ci.cart_id = c.cart_id
        WHERE c.user_id = ?
    ");

    $cartStmt->execute([$customerId]);
    $cartCount = (int) $cartStmt->fetchColumn();

    /* TOTAL ORDERS */
    $totalStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM clc_orders
        WHERE user_id = ?
    ");

    $totalStmt->execute([$customerId]);
    $totalOrders = (int) $totalStmt->fetchColumn();

    /* ORDERS IN PROGRESS */
    $pendingStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM clc_orders
        WHERE user_id = ?
          AND order_status IN (
              'pending',
              'confirmed',
              'processing',
              'shipped'
          )
    ");

    $pendingStmt->execute([$customerId]);
    $pendingOrders = (int) $pendingStmt->fetchColumn();

    /* DELIVERED ORDERS */
    $deliveredStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT o.order_id)
        FROM clc_orders o
        INNER JOIN deliveries d ON d.order_id = o.order_id
        WHERE o.user_id = ?
          AND d.delivery_status = 'delivered'
    ");

    $deliveredStmt->execute([$customerId]);
    $deliveredOrders = (int) $deliveredStmt->fetchColumn();

    /* RECENT ORDERS WITH PAYMENT STATUS */
    $recentStmt = $pdo->prepare("
        SELECT
            o.order_id,
            o.order_number,
            o.total_amount,
            o.order_status,
            o.order_date,
            d.delivery_status,
            (
                SELECT p.payment_status
                FROM payments p
                WHERE p.order_id = o.order_id
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_status
        FROM clc_orders o
        LEFT JOIN deliveries d ON d.order_id = o.order_id
        WHERE o.user_id = ?
        ORDER BY o.order_date DESC
        LIMIT 5
    ");

    $recentStmt->execute([$customerId]);
    $recentOrders = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

    /* CUSTOMER QUOTE REQUESTS */
    $quoteStmt = $pdo->prepare("
        SELECT
            request_id,
            event_type,
            quantity_required,
            event_date,
            created_at,
            status
        FROM event_quote_requests
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");

    $quoteStmt->execute([$customerId]);
    $quoteRequests = $quoteStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $exception) {

    error_log('CLC customer dashboard error: ' . $exception->getMessage());

    $dashboardError = 'We could not load all your account information. Please refresh the page.';
}

$firstName = explode(' ', trim($customerName))[0];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Account | C.L.C. Cooperative Lait de Chamelle</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/customer-dashboard.css?v=4">
</head>

<body>

    <div class="customer-site">

        <!-- NAVIGATION -->
        <header class="site-header">

            <a href="../home/home.php" class="brand">
                <img src="../../assets/Emblème hexagonal du lait de chamelle.png" alt="C.L.C. logo">

                <span class="brand-name">
                    <strong>C.L.C.</strong>
                    <small>COOPÉRATIVE LAIT DE CHAMELLE</small>
                </span>
            </a>

            <button type="button" class="mobile-menu-button" id="mobileMenuButton" aria-label="Open navigation"
                aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-navigation" id="mainNavigation">

                <a href="../home/home.php">Home</a>

                <a href="../shop/Milk.php">Our Camel Milk</a>

                <a href="#orders">My Orders</a>

                <a href="#quote-requests">My Quote Requests</a>

                <a href="#account" class="account-nav-link">My Account</a>

                <a href="../cart/cart.php" class="navigation-cart">
                    Cart
                    <span><?php echo $cartCount; ?></span>
                </a>

                <form action="../logout/logout.php" method="POST" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                    <button type="submit">Logout</button>
                </form>

            </nav>

        </header>

        <main>

            <?php if ($dashboardError !== ''): ?>
                <div class="dashboard-alert error-alert">
                    <?php echo e($dashboardError); ?>
                </div>
            <?php endif; ?>

            <!-- WELCOME SECTION -->
            <section class="welcome-section">

                <div class="welcome-content">

                    <span class="section-kicker">YOUR C.L.C. ACCOUNT</span>

                    <h1>
                        Welcome back,<br>
                        <span><?php echo e($firstName); ?>.</span>
                    </h1>

                    <p>
                        Manage your orders, keep track of your purchases
                        and update your account details in one place.
                    </p>

                    <div class="welcome-actions">

                        <a href="../shop/Milk.php" class="primary-button">
                            Explore our milk
                            <span>→</span>
                        </a>

                        <a href="#orders" class="secondary-button">
                            View my orders
                        </a>

                    </div>

                </div>

                <div class="welcome-side">

                    <div class="welcome-logo">
                        <img src="../../assets/Emblème hexagonal du lait de chamelle.png" alt="C.L.C. emblem">
                    </div>

                    <div class="welcome-side-text">
                        <span>FRESH CAMEL MILK</span>
                        <strong>From Agadez, Niger</strong>
                    </div>

                    <div class="welcome-decoration"></div>

                </div>

            </section>

            <!-- OVERVIEW -->
            <section class="overview-section">

                <div class="section-heading">

                    <div>
                        <span class="section-kicker">ACCOUNT OVERVIEW</span>
                        <h2>Your activity</h2>
                    </div>

                    <p>Here is a summary of your activity with C.L.C.</p>

                </div>

                <div class="stats-grid">

                    <article class="stat-card">

                        <div class="stat-top">
                            <span class="stat-icon">01</span>
                            <span class="stat-caption">ALL TIME</span>
                        </div>

                        <strong class="stat-number"><?php echo $totalOrders; ?></strong>
                        <span class="stat-label">Total orders</span>

                    </article>

                    <article class="stat-card">

                        <div class="stat-top">
                            <span class="stat-icon">02</span>
                            <span class="stat-caption">IN PROGRESS</span>
                        </div>

                        <strong class="stat-number"><?php echo $pendingOrders; ?></strong>
                        <span class="stat-label">Orders in progress</span>

                    </article>

                    <article class="stat-card">

                        <div class="stat-top">
                            <span class="stat-icon">03</span>
                            <span class="stat-caption">COMPLETED</span>
                        </div>

                        <strong class="stat-number"><?php echo $deliveredOrders; ?></strong>
                        <span class="stat-label">Delivered orders</span>

                    </article>

                    <article class="stat-card">

                        <div class="stat-top">
                            <span class="stat-icon">04</span>
                            <span class="stat-caption">YOUR CART</span>
                        </div>

                        <strong class="stat-number"><?php echo $cartCount; ?></strong>
                        <span class="stat-label">Items in your cart</span>

                    </article>

                </div>

            </section>

            <!-- ORDERS -->
            <section class="orders-section" id="orders">

                <div class="section-heading orders-heading">

                    <div>
                        <span class="section-kicker">PURCHASE HISTORY</span>
                        <h2>Your recent orders</h2>
                        <p>Follow the status of your latest purchases.</p>
                    </div>

                    <a href="../shop/Milk.php" class="section-link">
                        Continue shopping <span>→</span>
                    </a>

                </div>

                <?php if (!empty($recentOrders)): ?>

                    <div class="order-list">

                        <?php foreach ($recentOrders as $order): ?>

                            <?php

                            /*
                             * ORDER STATUS
                             * Use order_status as the main status.
                             * A delivered delivery record takes priority.
                             */
                            $displayStatus = $order['order_status'] ?? 'pending';

                            if (
                                strtolower((string) ($order['delivery_status'] ?? '')) === 'delivered'
                            ) {
                                $displayStatus = 'delivered';
                            }

                            $statusClass = getStatusClass($displayStatus);

                            /* PAYMENT STATUS */
                            $paymentStatus = $order['payment_status'] ?? 'pending';
                            $paymentStatusClass = getStatusClass($paymentStatus);

                            $orderDate = strtotime($order['order_date']);

                            ?>

                            <article class="order-item">

                                <div class="order-mark">CLC</div>

                                <div class="order-information">

                                    <span class="field-label">ORDER REFERENCE</span>

                                    <h3>#<?php echo e($order['order_number']); ?></h3>

                                    <p>
                                        <?php
                                        echo $orderDate
                                            ? date('d F Y', $orderDate)
                                            : 'Date unavailable';
                                        ?>
                                    </p>

                                </div>

                                <div class="order-total">

                                    <span class="field-label">ORDER TOTAL</span>

                                    <strong>
                                        <?php echo formatMoney($order['total_amount']); ?>
                                    </strong>

                                </div>

                                <div class="order-status-area">

                                    <span class="field-label">ORDER STATUS</span>

                                    <span class="order-status status-<?php echo e($statusClass); ?>">
                                        <?php echo e(formatStatus($displayStatus)); ?>
                                    </span>

                                    <br>

                                    <span class="field-label">PAYMENT STATUS</span>

                                    <span class="order-status status-<?php echo e($paymentStatusClass); ?>">
                                        <?php echo e(formatStatus($paymentStatus)); ?>
                                    </span>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-orders">

                        <div class="empty-order-mark">CLC</div>

                        <h3>Your first order is waiting.</h3>

                        <p>
                            You have not placed an order yet.
                            Explore our camel milk and make your first purchase.
                        </p>

                        <a href="../shop/Milk.php" class="primary-button">
                            Explore our milk <span>→</span>
                        </a>

                    </div>

                <?php endif; ?>

            </section>

            <!-- MY QUOTE REQUESTS -->
            <section class="orders-section quote-requests-section" id="quote-requests">

                <div class="section-heading orders-heading">

                    <div>
                        <span class="section-kicker">EVENT ENQUIRIES</span>
                        <h2>My quote requests</h2>
                        <p>Track the event and special occasion requests you have submitted.</p>
                    </div>

                    <a href="../shop/Milk.php" class="section-link">
                        Make a new request <span>→</span>
                    </a>

                </div>

                <?php if (!empty($quoteRequests)): ?>

                    <div class="order-list">

                        <?php foreach ($quoteRequests as $request): ?>

                            <?php

                            $quoteStatus = $request['status'];
                            $quoteStatusClass = getStatusClass($quoteStatus);

                            $eventDate = strtotime($request['event_date']);
                            $submittedDate = strtotime($request['created_at']);

                            ?>

                            <article class="order-item quote-request-item">

                                <div class="order-mark">CLC</div>

                                <div class="order-information">

                                    <span class="field-label">REQUEST REFERENCE</span>

                                    <h3>#Q-<?php echo (int) $request['request_id']; ?></h3>

                                    <p><?php echo e($request['event_type']); ?></p>

                                    <p>
                                        Submitted:
                                        <?php
                                        echo $submittedDate
                                            ? date('d F Y', $submittedDate)
                                            : 'Date unavailable';
                                        ?>
                                    </p>

                                </div>

                                <div class="order-total">

                                    <span class="field-label">QUANTITY REQUIRED</span>

                                    <strong>
                                        <?php echo e($request['quantity_required']); ?>
                                    </strong>

                                    <p class="quote-event-date">
                                        Event date:
                                        <?php
                                        echo $eventDate
                                            ? date('d F Y', $eventDate)
                                            : 'Date unavailable';
                                        ?>
                                    </p>

                                </div>

                                <div class="order-status-area">

                                    <span class="field-label">STATUS</span>

                                    <span class="order-status status-<?php echo e($quoteStatusClass); ?>">
                                        <?php echo e($quoteStatus); ?>
                                    </span>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-orders">

                        <div class="empty-order-mark">CLC</div>

                        <h3>You have no quote requests yet.</h3>

                        <p>
                            Planning an event or special occasion?
                            Send us a quote request and follow its progress here.
                        </p>

                        <a href="../shop/Milk.php" class="primary-button">
                            Request a quote <span>→</span>
                        </a>

                    </div>

                <?php endif; ?>

            </section>

            <!-- ACCOUNT DETAILS AND EDITING -->
            <section class="account-section" id="account">

                <div class="section-heading account-heading">

                    <div>
                        <span class="section-kicker">PERSONAL INFORMATION</span>
                        <h2>My account</h2>
                        <p>Keep your contact details up to date.</p>
                    </div>

                    <span class="account-secure-label">ACCOUNT SETTINGS</span>

                </div>

                <?php if ($successMessage !== ''): ?>
                    <div class="dashboard-alert success-alert">
                        <?php echo e($successMessage); ?>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="dashboard-alert error-alert">
                        <?php echo e($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <div class="account-card">

                    <div class="account-card-header">

                        <div class="account-avatar">
                            <?php echo e(strtoupper(substr($customerName, 0, 1))); ?>
                        </div>

                        <div>
                            <h3><?php echo e($customerName); ?></h3>
                            <p>Your C.L.C. customer profile</p>
                        </div>

                    </div>

                    <form method="POST" action="CustomerDashboard.php#account" class="account-form">

                        <input type="hidden" name="action" value="update_profile">

                        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                        <div class="form-grid">

                            <div class="form-field">

                                <label for="full_name">Full name</label>

                                <input type="text" id="full_name" name="full_name"
                                    value="<?php echo e($customer['full_name'] ?? ''); ?>" maxlength="150"
                                    autocomplete="name" required>

                            </div>

                            <div class="form-field">

                                <label for="email">Email address</label>

                                <input type="email" id="email" name="email"
                                    value="<?php echo e($customer['email'] ?? ''); ?>" maxlength="150"
                                    autocomplete="email" required>

                            </div>

                            <div class="form-field form-field-full">

                                <label for="phone">Phone number</label>

                                <input type="tel" id="phone" name="phone"
                                    value="<?php echo e($customer['phone'] ?? ''); ?>" maxlength="30"
                                    autocomplete="tel">

                            </div>

                        </div>

                        <div class="account-form-footer">

                            <p>
                                Your information is used to manage your orders
                                and contact you when necessary.
                            </p>

                            <button type="submit" class="save-button">
                                Save changes <span>→</span>
                            </button>

                        </div>

                    </form>

                </div>

            </section>

            <!-- SHOPPING BANNER -->
            <section class="shopping-banner">

                <div>

                    <span class="section-kicker">C.L.C. — AGADEZ, NIGER</span>

                    <h2>Goodness from the heart of the desert.</h2>

                    <p>
                        Discover our fresh camel milk and choose the bottle
                        size that suits you.
                    </p>

                </div>

                <a href="../shop/Milk.php" class="banner-button">
                    Discover our products <span>→</span>
                </a>

            </section>

        </main>

        <!-- FOOTER -->
        <footer class="site-footer">

            <a href="../home/home.php" class="footer-brand">
                <strong>C.L.C.</strong>
                <span>Coopérative Lait de Chamelle</span>
            </a>

            <p>
                © <?php echo date('Y'); ?> C.L.C. Agadez, Niger.
                All rights reserved.
            </p>

            <a href="../home/home.php" class="footer-home">
                Back to home ↑
            </a>

        </footer>

    </div>

    <script>

        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const mainNavigation = document.getElementById('mainNavigation');

        if (mobileMenuButton && mainNavigation) {

            mobileMenuButton.addEventListener('click', function () {

                mainNavigation.classList.toggle('navigation-open');

                const isOpen = mainNavigation.classList.contains('navigation-open');

                mobileMenuButton.setAttribute('aria-expanded', isOpen);

            });

            mainNavigation.querySelectorAll('a').forEach(function (link) {

                link.addEventListener('click', function () {

                    mainNavigation.classList.remove('navigation-open');

                    mobileMenuButton.setAttribute('aria-expanded', 'false');

                });

            });

        }

    </script>

</body>

</html>

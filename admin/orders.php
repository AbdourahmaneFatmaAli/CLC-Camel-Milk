
/*
 * AI CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 65% Independent contribution
 * - 35% AI-assisted contribution
 *
 * Independent contribution:
 * - Defined the order-management requirements for C.L.C.
 * - Defined the order and delivery status management workflow.
 * - Integrated customer, product, payment and delivery information
 *   with the application's database.
 * - Established the FCFA currency display and C.L.C. administration design.
 *
 * AI-assisted contribution:
 * - Assistance with PHP validation and CSRF protection.
 * - Assistance with database query review and debugging.
 * - Assistance with order search, filtering and summary calculations.
 * - Assistance with responsive CSS styling and interface improvements.
 */

<?php

require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['orders_csrf'])) {
    $_SESSION['orders_csrf'] = bin2hex(random_bytes(32));
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount)
{
    return 'FCFA ' . number_format((float) $amount, 0, '.', ',');
}

function statusClass($status)
{
    return strtolower(str_replace('_', '-', (string) $status));
}

/*
|--------------------------------------------------------------------------
| HANDLE STATUS UPDATES
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['orders_csrf'], $csrfToken)) {
        $_SESSION['orders_error'] = 'Invalid request. Please try again.';
        header('Location: orders.php');
        exit;
    }

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

    if (!$orderId || $orderId < 1) {
        $_SESSION['orders_error'] = 'Invalid order selected.';
        header('Location: orders.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_order_status') {

        $allowedStatuses = [
            'pending',
            'confirmed',
            'processing',
            'shipped',
            'delivered',
            'cancelled'
        ];

        $newStatus = $_POST['order_status'] ?? '';

        if (!in_array($newStatus, $allowedStatuses, true)) {
            $_SESSION['orders_error'] = 'Invalid order status.';
        } else {

            $check = $pdo->prepare(
                "SELECT order_id FROM clc_orders WHERE order_id = ?"
            );
            $check->execute([$orderId]);

            if (!$check->fetch()) {
                $_SESSION['orders_error'] = 'Order not found.';
            } else {

                $update = $pdo->prepare(
                    "UPDATE clc_orders SET order_status = ? WHERE order_id = ?"
                );

                $update->execute([$newStatus, $orderId]);

                $_SESSION['orders_success'] = 'Order status updated successfully.';
            }
        }

    } elseif ($action === 'update_delivery_status') {

        $allowedStatuses = [
            'pending',
            'preparing',
            'in_transit',
            'delivered',
            'failed'
        ];

        $newStatus = $_POST['delivery_status'] ?? '';

        if (!in_array($newStatus, $allowedStatuses, true)) {
            $_SESSION['orders_error'] = 'Invalid delivery status.';
        } else {

            $check = $pdo->prepare(
                "SELECT delivery_id FROM deliveries WHERE order_id = ?"
            );
            $check->execute([$orderId]);

            if (!$check->fetch()) {
                $_SESSION['orders_error'] = 'No delivery record exists for this order.';
            } else {

                $update = $pdo->prepare(
                    "UPDATE deliveries SET delivery_status = ? WHERE order_id = ?"
                );

                $update->execute([$newStatus, $orderId]);

                $_SESSION['orders_success'] = 'Delivery status updated successfully.';
            }
        }

    } else {
        $_SESSION['orders_error'] = 'Invalid action.';
    }

    header('Location: orders.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| NOTIFICATIONS
|--------------------------------------------------------------------------
*/

$successMessage = $_SESSION['orders_success'] ?? '';
$errorMessage = $_SESSION['orders_error'] ?? '';

unset($_SESSION['orders_success'], $_SESSION['orders_error']);

/*
|--------------------------------------------------------------------------
| SEARCH AND FILTER
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'pending',
    'confirmed',
    'processing',
    'shipped',
    'delivered',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

/*
|--------------------------------------------------------------------------
| FETCH ORDERS
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        o.order_id,
        o.order_number,
        o.total_amount,
        o.order_status,
        o.order_date,
        o.delivery_fee,

        u.full_name,
        u.email,
        u.phone,

        p.payment_method,
        p.transaction_reference,
        p.amount AS payment_amount,
        p.currency,
        p.payment_status,
        p.payment_date,

        d.delivery_id,
        d.delivery_address,
        d.delivery_country,
        d.delivery_status,
        d.delivery_date,
        d.tracking_number,
        d.delivery_name,
        d.delivery_phone

    FROM clc_orders o

    INNER JOIN users u
        ON o.user_id = u.user_id

    LEFT JOIN payments p
        ON p.payment_id = (
            SELECT MAX(p2.payment_id)
            FROM payments p2
            WHERE p2.order_id = o.order_id
        )

    LEFT JOIN deliveries d
        ON d.delivery_id = (
            SELECT MAX(d2.delivery_id)
            FROM deliveries d2
            WHERE d2.order_id = o.order_id
        )

    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            o.order_number LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($statusFilter !== '') {
    $sql .= " AND o.order_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| SUMMARY STATISTICS
|--------------------------------------------------------------------------
*/

$totalOrders = count($orders);
$pendingOrders = 0;
$deliveredOrders = 0;
$successfulPayments = 0;

foreach ($orders as $order) {

    if ($order['order_status'] === 'pending') {
        $pendingOrders++;
    }

    if ($order['order_status'] === 'delivered') {
        $deliveredOrders++;
    }

    if ($order['payment_status'] === 'successful') {
        $successfulPayments++;
    }
}

/*
|--------------------------------------------------------------------------
| FETCH ORDER ITEMS
|--------------------------------------------------------------------------
*/

$orderItems = [];

if (!empty($orders)) {

    $orderIds = array_column($orders, 'order_id');

    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsStmt = $pdo->prepare("
        SELECT
            oi.order_id,
            oi.quantity,
            oi.unit_price,
            oi.subtotal,
            p.product_name,
            p.volume_ml

        FROM order_items oi

        INNER JOIN clc_products p
            ON oi.product_id = p.product_id

        WHERE oi.order_id IN ($placeholders)

        ORDER BY oi.order_id DESC
    ");

    $itemsStmt->execute($orderIds);

    foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $orderItems[$item['order_id']][] = $item;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Orders | C.L.C.</title>

    <style>

        :root {
            --navy: #14275d;
            --blue: #24499b;
            --blue-light: #edf2ff;
            --background: #f5f7fc;
            --white: #ffffff;
            --text: #202b43;
            --muted: #78839a;
            --border: #e7eaf1;
            --green: #16845b;
            --red: #c44848;
            --orange: #b97816;
            --shadow: 0 5px 22px rgba(20, 39, 93, 0.055);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.5;
        }

        a {
            text-decoration: none;
        }

        button,
        input,
        select {
            font: inherit;
        }

        .topbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 17px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .brand h2 {
            font-size: 17px;
            color: var(--navy);
            letter-spacing: .3px;
        }

        .brand p {
            font-size: 12px;
            color: var(--muted);
            margin-top: 2px;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .top-actions a {
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .dashboard-link {
            color: var(--navy);
            background: var(--blue-light);
        }

        .logout-link {
            color: #fff;
            background: var(--navy);
        }

        .page-container {
            width: 92%;
            max-width: 1450px;
            margin: 35px auto 60px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 28px;
        }

        .page-heading h1 {
            color: var(--navy);
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 14px;
        }

        .admin-label {
            font-size: 13px;
            color: var(--muted);
        }

        .admin-label strong {
            color: var(--navy);
        }

        /* SUMMARY CARDS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 22px;
            box-shadow: var(--shadow);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--muted);
            font-weight: 600;
        }

        .stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--blue-light);
            color: var(--blue);
            font-size: 17px;
            font-weight: bold;
        }

        .stat-card h2 {
            font-size: 27px;
            color: var(--navy);
            font-weight: 700;
        }

        .stat-card small {
            color: var(--muted);
            font-size: 12px;
        }

        /* NOTIFICATIONS */

        .alert {
            padding: 13px 17px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #eaf7f0;
            color: #176b49;
            border: 1px solid #c9ebd8;
        }

        .alert-error {
            background: #fff0f0;
            color: #a33333;
            border: 1px solid #f2cccc;
        }

        /* FILTERS */

        .filter-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .filter-heading {
            margin-bottom: 16px;
        }

        .filter-heading h3 {
            color: var(--navy);
            font-size: 16px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1fr 220px auto auto;
            gap: 12px;
        }

        .filter-form input,
        .filter-form select {
            width: 100%;
            height: 44px;
            padding: 0 13px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: #fff;
            color: var(--text);
            outline: none;
            font-size: 13px;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: var(--blue);
        }

        .btn {
            height: 44px;
            border: none;
            border-radius: 8px;
            padding: 0 19px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary {
            background: var(--blue);
            color: #fff;
        }

        .btn-secondary {
            background: #eef1f7;
            color: var(--navy);
        }

        /* ORDER SECTION */

        .orders-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .orders-heading h2 {
            font-size: 19px;
            color: var(--navy);
        }

        .orders-heading span {
            color: var(--muted);
            font-size: 13px;
        }

        .order-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            margin-bottom: 22px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .order-header {
            padding: 20px 23px;
            background: #fbfcff;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .order-reference h3 {
            color: var(--navy);
            font-size: 16px;
            margin-bottom: 4px;
            overflow-wrap: anywhere;
        }

        .order-reference p {
            color: var(--muted);
            font-size: 12px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 11px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .pending {
            color: #95620e;
            background: #fff4d9;
        }

        .confirmed {
            color: #2459a8;
            background: #e9f1ff;
        }

        .processing,
        .preparing {
            color: #7250a0;
            background: #f1eaff;
        }

        .shipped,
        .in-transit {
            color: #236c9a;
            background: #e7f5ff;
        }

        .delivered,
        .successful {
            color: #16724d;
            background: #e5f6ed;
        }

        .cancelled,
        .failed {
            color: #a83b3b;
            background: #ffeded;
        }

        .refunded {
            color: #7250a0;
            background: #f1eaff;
        }

        .order-body {
            padding: 23px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }

        .detail-box {
            background: #fafbfe;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 16px;
            min-width: 0;
        }

        .detail-box h4 {
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 13px;
        }

        .detail-box p {
            font-size: 13px;
            color: var(--text);
            margin-bottom: 7px;
            overflow-wrap: anywhere;
        }

        .detail-box p:last-child {
            margin-bottom: 0;
        }

        .detail-box strong {
            color: var(--navy);
        }

        .payment-reference {
            font-size: 11px !important;
            color: var(--muted) !important;
            overflow-wrap: anywhere;
        }

        /* PRODUCTS */

        .section-title {
            font-size: 15px;
            color: var(--navy);
            margin-bottom: 13px;
        }

        .items-table-wrapper {
            overflow-x: auto;
            margin-bottom: 22px;
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 520px;
        }

        .items-table th {
            text-align: left;
            background: #f6f8fc;
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 12px 15px;
        }

        .items-table td {
            padding: 13px 15px;
            border-top: 1px solid var(--border);
            font-size: 13px;
            color: var(--text);
        }

        .items-table td:last-child,
        .items-table th:last-child {
            text-align: right;
        }

        .product-name {
            color: var(--navy);
            font-weight: 600;
        }

        .order-total {
            display: flex;
            justify-content: flex-end;
            gap: 35px;
            align-items: center;
            padding: 15px 0 22px;
            border-bottom: 1px solid var(--border);
        }

        .order-total span {
            color: var(--muted);
            font-size: 13px;
        }

        .order-total strong {
            font-size: 20px;
            color: var(--navy);
        }

        /* MANAGEMENT FORMS */

        .management-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-top: 22px;
        }

        .management-box {
            background: #fafbfe;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 18px;
        }

        .management-box h4 {
            font-size: 14px;
            color: var(--navy);
            margin-bottom: 5px;
        }

        .management-box p {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 13px;
        }

        .management-form {
            display: flex;
            gap: 9px;
        }

        .management-form select {
            flex: 1;
            min-width: 0;
            height: 40px;
            padding: 0 10px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: white;
            font-size: 12px;
            color: var(--text);
        }

        .management-form button {
            height: 40px;
            padding: 0 14px;
            border: none;
            border-radius: 7px;
            background: var(--navy);
            color: white;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .management-form button:hover {
            background: var(--blue);
        }

        .no-delivery {
            font-size: 12px;
            color: var(--muted);
            padding: 12px;
            background: white;
            border-radius: 7px;
        }

        /* EMPTY STATE */

        .empty-state {
            background: white;
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 55px 20px;
            text-align: center;
        }

        .empty-state h3 {
            color: var(--navy);
            font-size: 18px;
            margin-bottom: 7px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: var(--muted);
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .details-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }

        }

        @media (max-width: 650px) {

            .topbar {
                padding: 14px 4%;
                align-items: flex-start;
            }

            .brand img {
                width: 39px;
                height: 39px;
            }

            .brand h2 {
                font-size: 14px;
            }

            .brand p {
                font-size: 10px;
            }

            .top-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
            }

            .top-actions a {
                text-align: center;
                padding: 8px 10px;
                font-size: 11px;
            }

            .page-container {
                width: 94%;
                margin-top: 25px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card h2 {
                font-size: 22px;
            }

            .stat-label {
                font-size: 11px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .details-grid {
                grid-template-columns: 1fr;
                gap: 11px;
            }

            .order-header {
                padding: 16px;
                align-items: flex-start;
                flex-direction: column;
            }

            .order-body {
                padding: 15px;
            }

            .management-grid {
                grid-template-columns: 1fr;
            }

            .management-form {
                flex-direction: column;
            }

            .management-form button {
                width: 100%;
            }

            .order-total {
                gap: 15px;
            }

            .order-total strong {
                font-size: 17px;
            }

        }

    </style>

</head>

<body>

<header class="topbar">

    <a href="../pages/dashboard/dashboard.php" class="brand">

        <img
            src="../assets/Emblème hexagonal du lait de chamelle.png"
            alt="C.L.C. Logo"
        >

        <div>
            <h2>C.L.C. ADMINISTRATION</h2>
            <p>Coopérative Lait de Chamelle</p>
        </div>

    </a>

    <div class="top-actions">

        <a href="../pages/dashboard/dashboard.php" class="dashboard-link">
            Dashboard
        </a>

        <a href="../pages/home/home.php" class="dashboard-link">
            View Store
        </a>

        <form method="POST" action="../pages/logout/logout.php" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['orders_csrf']) ?>">
    <button type="submit" class="logout-link" style="border:0;background:none;cursor:pointer;font:inherit;">Logout</button>
</form>

    </div>

</header>

<main class="page-container">

    <div class="page-heading">

        <div>
            <h1>Manage Orders</h1>
            <p>Review customer purchases, payments and delivery progress.</p>
        </div>

        <div class="admin-label">
            Administrator:
            <strong><?= h($_SESSION['admin_name'] ?? 'Admin') ?></strong>
        </div>

    </div>

    <?php if ($successMessage): ?>
            <div class="alert alert-success">
                <?= h($successMessage) ?>
            </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
            <div class="alert alert-error">
                <?= h($errorMessage) ?>
            </div>
    <?php endif; ?>

    <!-- SUMMARY -->

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Total Orders</span>
                <span class="stat-icon">#</span>
            </div>
            <h2><?= number_format($totalOrders) ?></h2>
            <small>Orders matching your current search</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Pending Orders</span>
                <span class="stat-icon">...</span>
            </div>
            <h2><?= number_format($pendingOrders) ?></h2>
            <small>Awaiting order processing</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Successful Payments</span>
                <span class="stat-icon">✓</span>
            </div>
            <h2><?= number_format($successfulPayments) ?></h2>
            <small>Payments confirmed by the provider</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Delivered Orders</span>
                <span class="stat-icon">↗</span>
            </div>
            <h2><?= number_format($deliveredOrders) ?></h2>
            <small>Orders marked as delivered</small>
        </div>

    </section>

    <!-- SEARCH AND FILTER -->

    <section class="filter-card">

        <div class="filter-heading">
            <h3>Find an Order</h3>
        </div>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search order number, customer name or email..."
                value="<?= h($search) ?>"
            >

            <select name="status">

                <option value="">All Order Statuses</option>

                <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= h($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>
                        >
                            <?= h(ucfirst($status)) ?>
                        </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Search Orders
            </button>

            <a href="orders.php" class="btn btn-secondary">
                Clear Filters
            </a>

        </form>

    </section>

    <!-- ORDERS -->

    <div class="orders-heading">

        <h2>Customer Orders</h2>

        <span>
            <?= count($orders) ?>
            <?= count($orders) === 1 ? 'order found' : 'orders found' ?>
        </span>

    </div>

    <?php if (empty($orders)): ?>

            <div class="empty-state">
                <h3>No Orders Found</h3>
                <p>There are no orders matching your search or selected filter.</p>
            </div>

    <?php else: ?>

            <?php foreach ($orders as $order): ?>

                    <?php
                    $orderId = (int) $order['order_id'];
                    $currentOrderStatus = $order['order_status'] ?? 'pending';
                    $currentDeliveryStatus = $order['delivery_status'] ?? 'pending';
                    $paymentStatus = $order['payment_status'] ?? 'pending';
                    ?>

                    <article class="order-card">

                        <!-- ORDER HEADER -->

                        <div class="order-header">

                            <div class="order-reference">

                                <h3>
                                    Order #<?= h($order['order_number'] ?: $orderId) ?>
                                </h3>

                                <p>
                                    Placed on
                                    <?= h(
                                        $order['order_date']
                                        ? date('d M Y, H:i', strtotime($order['order_date']))
                                        : 'Date unavailable'
                                    ) ?>
                                </p>

                            </div>

                            <span class="status-badge <?= h(statusClass($currentOrderStatus)) ?>">
                                <?= h(ucwords(str_replace('_', ' ', $currentOrderStatus))) ?>
                            </span>

                        </div>

                        <div class="order-body">

                            <!-- CUSTOMER / PAYMENT / DELIVERY -->

                            <div class="details-grid">

                                <section class="detail-box">

                                    <h4>Customer Information</h4>

                                    <p>
                                        <strong>Name:</strong>
                                        <?= h($order['full_name']) ?>
                                    </p>

                                    <p>
                                        <strong>Email:</strong>
                                        <?= h($order['email']) ?>
                                    </p>

                                    <p>
                                        <strong>Phone:</strong>
                                        <?= h($order['phone'] ?: 'Not provided') ?>
                                    </p>

                                </section>

                                <section class="detail-box">

                                    <h4>Payment Information</h4>

                                    <p>
                                        <strong>Method:</strong>
                                        <?= h($order['payment_method'] ?: 'Not recorded') ?>
                                    </p>

                                    <p>
                                        <strong>Amount:</strong>
                                        <?= h(formatMoney($order['payment_amount'] ?? $order['total_amount'])) ?>
                                    </p>

                                    <p>
                                        <strong>Currency:</strong>
                                        <?= h($order['currency'] ?: 'XOF') ?>
                                    </p>

                                    <p>
                                        <strong>Status:</strong>

                                        <span class="status-badge <?= h(statusClass($paymentStatus)) ?>">
                                            <?= h(ucfirst($paymentStatus)) ?>
                                        </span>

                                    </p>

                                    <p class="payment-reference">
                                        <strong>Reference:</strong>
                                        <?= h($order['transaction_reference'] ?: 'Not available') ?>
                                    </p>

                                    <?php if (!empty($order['payment_date'])): ?>
                                            <p>
                                                <strong>Payment Date:</strong>
                                                <?= h(date('d M Y, H:i', strtotime($order['payment_date']))) ?>
                                            </p>
                                    <?php endif; ?>

                                </section>

                                <section class="detail-box">

                                    <h4>Delivery Information</h4>

                                    <?php if (!empty($order['delivery_id'])): ?>

                                            <p>
                                                <strong>Name:</strong>
                                                <?= h($order['delivery_name'] ?: $order['full_name']) ?>
                                            </p>

                                            <p>
                                                <strong>Phone:</strong>
                                                <?= h($order['delivery_phone'] ?: $order['phone'] ?: 'Not provided') ?>
                                            </p>

                                            <p>
                                                <strong>Address:</strong>
                                                <?= h($order['delivery_address'] ?: 'Not provided') ?>
                                            </p>

                                            <p>
                                                <strong>Country:</strong>
                                                <?= h($order['delivery_country'] ?: 'Not provided') ?>
                                            </p>

                                            <p>
                                                <strong>Status:</strong>

                                                <span class="status-badge <?= h(statusClass($currentDeliveryStatus)) ?>">
                                                    <?= h(ucwords(str_replace('_', ' ', $currentDeliveryStatus))) ?>
                                                </span>

                                            </p>

                                            <?php if (!empty($order['tracking_number'])): ?>
                                                    <p>
                                                        <strong>Tracking:</strong>
                                                        <?= h($order['tracking_number']) ?>
                                                    </p>
                                            <?php endif; ?>

                                    <?php else: ?>

                                            <p>No delivery record available.</p>

                                    <?php endif; ?>

                                </section>

                            </div>

                            <!-- ORDER ITEMS -->

                            <h4 class="section-title">Products Ordered</h4>

                            <div class="items-table-wrapper">

                                <table class="items-table">

                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php if (!empty($orderItems[$orderId])): ?>

                                                <?php foreach ($orderItems[$orderId] as $item): ?>

                                                        <tr>

                                                            <td>
                                                                <span class="product-name">
                                                                    <?= h($item['product_name']) ?>
                                                                </span>

                                                                <br>

                                                                <small>
                                                                    <?= number_format((int) $item['volume_ml']) ?> ml
                                                                </small>
                                                            </td>

                                                            <td>
                                                                <?= number_format((int) $item['quantity']) ?>
                                                            </td>

                                                            <td>
                                                                <?= h(formatMoney($item['unit_price'])) ?>
                                                            </td>

                                                            <td>
                                                                <?= h(formatMoney($item['subtotal'])) ?>
                                                            </td>

                                                        </tr>

                                                <?php endforeach; ?>

                                        <?php else: ?>

                                                <tr>
                                                    <td colspan="4">
                                                        No products found for this order.
                                                    </td>
                                                </tr>

                                        <?php endif; ?>

                                    </tbody>

                                </table>

                            </div>

                            <!-- TOTAL -->

                            <div class="order-total">

                                <span>
                                    Delivery Fee:
                                    <?= h(formatMoney($order['delivery_fee'] ?? 0)) ?>
                                </span>

                                <strong>
                                    <?= h(formatMoney($order['total_amount'])) ?>
                                </strong>

                            </div>

                            <!-- MANAGEMENT -->

                            <div class="management-grid">

                                <section class="management-box">

                                    <h4>Update Order Status</h4>

                                    <p>
                                        Manage the progress of this customer order.
                                    </p>

                                    <form method="POST" class="management-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['orders_csrf']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= $orderId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update_order_status"
                                        >

                                        <select name="order_status" required>

                                            <?php foreach ($allowedStatuses as $status): ?>

                                                    <option
                                                        value="<?= h($status) ?>"
                                                        <?= $currentOrderStatus === $status ? 'selected' : '' ?>
                                                    >
                                                        <?= h(ucwords(str_replace('_', ' ', $status))) ?>
                                                    </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button type="submit">
                                            Save Status
                                        </button>

                                    </form>

                                </section>

                                <section class="management-box">

                                    <h4>Update Delivery Status</h4>

                                    <p>
                                        Manage the delivery progress separately.
                                    </p>

                                    <?php if (!empty($order['delivery_id'])): ?>

                                            <form method="POST" class="management-form">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= h($_SESSION['orders_csrf']) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="order_id"
                                                    value="<?= $orderId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="update_delivery_status"
                                                >

                                                <select name="delivery_status" required>

                                                    <?php
                                                    $deliveryStatuses = [
                                                        'pending',
                                                        'preparing',
                                                        'in_transit',
                                                        'delivered',
                                                        'failed'
                                                    ];
                                                    ?>

                                                    <?php foreach ($deliveryStatuses as $status): ?>

                                                            <option
                                                                value="<?= h($status) ?>"
                                                                <?= $currentDeliveryStatus === $status ? 'selected' : '' ?>
                                                            >
                                                                <?= h(ucwords(str_replace('_', ' ', $status))) ?>
                                                            </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button type="submit">
                                                    Save Status
                                                </button>

                                            </form>

                                    <?php else: ?>

                                            <div class="no-delivery">
                                                No delivery record exists for this order.
                                            </div>

                                    <?php endif; ?>

                                </section>

                            </div>

                        </div>

                    </article>

            <?php endforeach; ?>

    <?php endif; ?>

</main>

<footer class="footer">
    C.L.C. Coopérative Lait de Chamelle | Agadez, Niger
</footer>

</body>
</html>

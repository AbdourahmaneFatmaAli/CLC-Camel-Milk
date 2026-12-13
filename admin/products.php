
/*
 * AI CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 65% Independent contribution
 * - 35% AI-assisted contribution
 *
 * My contribution:
 * - Decided what product information the admin page should show.
 * - Added the options to update stock and product status.
 * - Added the option to edit and delete products.
 * - Connected the page to the C.L.C. database.
 * - Tested the product management features.
 *
 * AI-assisted contribution:
 * - Helped with the page design and CSS styling.
 * - Helped with PHP code and database debugging.
 * - Suggested improvements to form validation and security.
 * - Helped with the product search and responsive design.
 */
<?php

require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// HANDLE PRODUCT ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        exit('Invalid request. Please go back and try again.');
    }

    $productId = (int) ($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // UPDATE PRODUCT STOCK QUANTITY
    if ($productId > 0 && $action === 'update_stock') {

        $stockQuantity = filter_var(
            $_POST['stock_quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $stockQuantity === false ||
            $stockQuantity === null ||
            $stockQuantity < 0
        ) {
            $_SESSION['product_message'] =
                'Please enter a valid quantity (0 or more).';

            $_SESSION['product_message_type'] = 'error';

        } else {

            try {

                $checkStmt = $pdo->prepare(
                    "SELECT product_id
                     FROM clc_products
                     WHERE product_id = ?"
                );

                $checkStmt->execute([$productId]);

                if (!$checkStmt->fetch()) {

                    $_SESSION['product_message'] = 'Product not found.';
                    $_SESSION['product_message_type'] = 'error';

                } else {

                    $updateStmt = $pdo->prepare(
                        "UPDATE clc_products
                         SET stock_quantity = ?
                         WHERE product_id = ?"
                    );

                    $updateStmt->execute([
                        $stockQuantity,
                        $productId
                    ]);

                    $_SESSION['product_message'] =
                        'Product quantity updated successfully.';

                    $_SESSION['product_message_type'] = 'success';
                }

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $_SESSION['product_message'] =
                    'Could not update the product quantity. Please try again.';

                $_SESSION['product_message_type'] = 'error';
            }
        }

        header('Location: products.php');
        exit;
    }

    // ACTIVATE OR DEACTIVATE PRODUCT
    if ($productId > 0 && $action === 'toggle_status') {

        try {

            $stmt = $pdo->prepare(
                "UPDATE clc_products
                 SET status = CASE
                    WHEN status = 'active' THEN 'inactive'
                    ELSE 'active'
                 END
                 WHERE product_id = ?"
            );

            $stmt->execute([$productId]);

            if ($stmt->rowCount() > 0) {

                $_SESSION['product_message'] =
                    'Product status updated successfully.';

                $_SESSION['product_message_type'] = 'success';

            } else {

                $_SESSION['product_message'] =
                    'Product not found or its status was not changed.';

                $_SESSION['product_message_type'] = 'error';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['product_message'] =
                'Could not update the product status. Please try again.';

            $_SESSION['product_message_type'] = 'error';
        }

        header('Location: products.php');
        exit;
    }

    // PERMANENTLY DELETE PRODUCT
    if ($productId > 0 && $action === 'delete_product') {

        try {

            $stmt = $pdo->prepare(
                "SELECT product_image
                 FROM clc_products
                 WHERE product_id = ?"
            );

            $stmt->execute([$productId]);
            $productToDelete = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$productToDelete) {

                $_SESSION['product_message'] = 'Product not found.';
                $_SESSION['product_message_type'] = 'error';

            } else {

                $deleteStmt = $pdo->prepare(
                    "DELETE FROM clc_products
                     WHERE product_id = ?"
                );

                $deleteStmt->execute([$productId]);

                // Delete uploaded image safely
                $imagePath = $productToDelete['product_image'] ?? '';

                if (
                    !empty($imagePath) &&
                    strpos($imagePath, 'assets/uploads/products/') === 0
                ) {

                    $uploadDirectory = realpath(
                        __DIR__ . '/../assets/uploads/products'
                    );

                    $fullImagePath = realpath(
                        __DIR__ . '/../' . $imagePath
                    );

                    if (
                        $uploadDirectory !== false &&
                        $fullImagePath !== false &&
                        strpos(
                            $fullImagePath,
                            $uploadDirectory . DIRECTORY_SEPARATOR
                        ) === 0 &&
                        is_file($fullImagePath)
                    ) {
                        unlink($fullImagePath);
                    }
                }

                $_SESSION['product_message'] =
                    'Product deleted successfully.';

                $_SESSION['product_message_type'] = 'success';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['product_message'] =
                'Could not delete this product. It may be linked to existing records.';

            $_SESSION['product_message_type'] = 'error';
        }

        header('Location: products.php');
        exit;
    }
}

// DISPLAY MESSAGES
if (isset($_SESSION['product_message'])) {

    $message = $_SESSION['product_message'];
    $messageType = $_SESSION['product_message_type'] ?? 'success';

    unset($_SESSION['product_message']);
    unset($_SESSION['product_message_type']);
}

// GET PRODUCTS
$stmt = $pdo->query(
    "SELECT
        p.product_id,
        p.product_name,
        p.volume_ml,
        p.price,
        p.stock_quantity,
        p.product_image,
        p.status,
        c.category_name,
        b.brand_name
     FROM clc_products p
     LEFT JOIN clc_categories c
        ON p.category_id = c.category_id
     LEFT JOIN clc_brands b
        ON p.brand_id = b.brand_id
     ORDER BY p.product_id DESC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProducts = count($products);
$activeProducts = 0;
$inactiveProducts = 0;

foreach ($products as $product) {

    if ($product['status'] === 'active') {
        $activeProducts++;
    } else {
        $inactiveProducts++;
    }
}

// ESCAPE OUTPUT
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Products | C.L.C. Administration</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --brown: #24499B;
            --brown-dark: #14275D;
            --brown-light: #4266B2;
            --terracotta: #3974D8;
            --cream: #F4F7FC;
            --white: #FFFFFF;
            --muted: #78849B;
            --border: #E3EAF5;
            --green: #23845B;
            --red: #C64C55;
            --blue-soft: #EAF0FC;
            --blue-pale: #F5F8FE;
            --blue-border: #D9E4F7;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--brown-dark);
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 255px;
            background: var(--brown-dark);
            color: white;
            padding: 32px 22px;
            display: flex;
            flex-direction: column;
            z-index: 10;
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            margin-bottom: 45px;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            text-decoration: none;
        }

        .brand-logo img {
            display: block;
            width: 175px;
            max-width: 100%;
            height: 100px;
            object-fit: contain;
            background: transparent;
        }

        .nav-label {
            font-size: 10px;
            letter-spacing: 2px;
            color: #a99482;
            padding: 0 12px;
            margin-bottom: 14px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px 15px;
            border-radius: 9px;
            color: #d4c9bf;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 7px;
            transition: .2s;
        }

        .nav-link:hover {
            background: #493326;
            color: white;
        }

        .nav-link.active {
            background: #77543c;
            color: white;
        }

        .nav-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .sidebar-note {
            background: #493326;
            border: 1px solid #604633;
            padding: 18px;
            border-radius: 11px;
            margin-bottom: 20px;
        }

        .sidebar-note strong {
            display: block;
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            margin-bottom: 7px;
            color: #ead8c5;
        }

        .sidebar-note p {
            font-size: 11px;
            color: #c5b3a2;
            line-height: 1.7;
        }

        .logout-link {
            display: block;
            padding: 13px 15px;
            color: #d4b4a6;
            text-decoration: none;
            font-size: 13px;
            border-top: 1px solid #554032;
        }

        .logout-link:hover {
            color: white;
        }

        /* MAIN CONTENT */

        .main {
            margin-left: 255px;
            min-height: 100vh;
        }

        .topbar {
            height: 76px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 45px;
        }

        .breadcrumb {
            color: var(--muted);
            font-size: 12px;
        }

        .breadcrumb strong {
            color: var(--brown);
            font-weight: 700;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-avatar {
            width: 37px;
            height: 37px;
            border-radius: 50%;
            background: #eee3d5;
            color: var(--brown);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
        }

        .admin-text strong {
            display: block;
            font-size: 12px;
            color: var(--brown);
        }

        .admin-text span {
            font-size: 10px;
            color: var(--muted);
        }

        .content {
            padding: 42px 45px 55px;
            max-width: 1600px;
            margin: auto;
        }

        /* PAGE HEADING */

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 32px;
        }

        .eyebrow {
            font-size: 10px;
            color: var(--terracotta);
            letter-spacing: 2.5px;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 35px;
            font-weight: 600;
            color: var(--brown-dark);
        }

        .page-description {
            color: var(--muted);
            font-size: 13px;
            margin-top: 9px;
            line-height: 1.7;
        }

        .heading-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        .add-button,
        .view-milk-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 19px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            transition: .2s;
            white-space: nowrap;
        }

        .add-button {
            background: var(--brown);
            color: white;
        }

        .add-button:hover {
            background: var(--terracotta);
            transform: translateY(-2px);
        }

        .view-milk-button {
            background: #EAF0FC;
            color: #24499B;
            border: 1px solid #D9E4F7;
        }

        .view-milk-button:hover {
            background: #D9E4F7;
            transform: translateY(-2px);
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 23px 25px;
            border-radius: 12px;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px #4933260c;
        }

        .stat-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 30px;
            color: var(--brown-dark);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .stat-total .stat-icon {
            background: #f4e9dc;
            color: #966d4d;
        }

        .stat-active .stat-icon {
            background: #e8f2e9;
            color: #397b55;
        }

        .stat-inactive .stat-icon {
            background: #f8eae7;
            color: #a94d42;
        }

        /* ALERT MESSAGE */

        .message {
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 24px;
            font-size: 13px;
            font-weight: 600;
        }

        .message.success {
            background: #e9f4e9;
            color: #397b55;
            border: 1px solid #d4e8d4;
        }

        .message.error {
            background: #f9e9e6;
            color: #a94d42;
            border: 1px solid #efd3ce;
        }

        /* PRODUCT TABLE */

        .product-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 13px;
            overflow: hidden;
        }

        .panel-header {
            padding: 24px 27px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            border-bottom: 1px solid var(--border);
        }

        .panel-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: var(--brown-dark);
        }

        .panel-subtitle {
            color: var(--muted);
            font-size: 11px;
            margin-top: 5px;
        }

        .search-box {
            position: relative;
            width: 250px;
            max-width: 100%;
        }

        .search-box input {
            width: 100%;
            padding: 11px 14px 11px 38px;
            border: 1px solid var(--border);
            background: #faf9f6;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
            color: var(--brown);
        }

        .search-box input:focus {
            border-color: var(--terracotta);
        }

        .search-icon {
            position: absolute;
            left: 13px;
            top: 10px;
            color: var(--muted);
            font-size: 15px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        thead {
            background: #faf9f6;
        }

        th {
            padding: 15px 17px;
            text-align: left;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .7px;
            text-transform: uppercase;
            color: #928578;
            white-space: nowrap;
        }

        td {
            padding: 16px 17px;
            border-top: 1px solid #f1eee9;
            font-size: 12px;
            color: #66594f;
            vertical-align: middle;
        }

        tbody tr {
            transition: background .2s;
        }

        tbody tr:hover {
            background: #fcfaf7;
        }

        .product-cell {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 200px;
        }

        .product-image {
            width: 53px;
            height: 53px;
            border-radius: 9px;
            object-fit: cover;
            background: #f6f0e7;
            border: 1px solid #eee8df;
            flex-shrink: 0;
        }

        .image-placeholder {
            width: 53px;
            height: 53px;
            border-radius: 9px;
            background: #f4eee5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a88a6e;
            font-size: 10px;
            flex-shrink: 0;
        }

        .product-name {
            color: var(--brown-dark);
            font-weight: 700;
            font-size: 12px;
            line-height: 1.5;
        }

        .product-id {
            font-size: 10px;
            color: #aaa097;
            margin-top: 4px;
        }

        .price {
            font-weight: 800;
            color: var(--brown);
            white-space: nowrap;
        }

        /* STOCK QUANTITY EDITOR */

        .stock-form {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stock-form input {
            width: 75px;
            padding: 8px 9px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            color: var(--brown-dark);
            outline: none;
        }

        .stock-form input:focus {
            border-color: var(--terracotta);
        }

        .stock-update-button {
            padding: 8px 10px;
            border: none;
            border-radius: 6px;
            background: #eaf0fc;
            color: #24499B;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .stock-update-button:hover {
            background: #d9e4f7;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .status-active {
            background: #eaf4eb;
            color: #397b55;
        }

        .status-active::before {
            background: #397b55;
        }

        .status-inactive {
            background: #f9eae7;
            color: #a94d42;
        }

        .status-inactive::before {
            background: #a94d42;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .edit-link,
        .toggle-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 11px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: .2s;
            white-space: nowrap;
        }

        .edit-link {
            background: #f1e9df;
            color: var(--brown);
        }

        .edit-link:hover {
            background: #e7d7c4;
        }

        .deactivate-button {
            background: #f9eae7;
            color: #a94d42;
        }

        .deactivate-button:hover {
            background: #f2d7d1;
        }

        .activate-button {
            background: #eaf4eb;
            color: #397b55;
        }

        .activate-button:hover {
            background: #d8ebda;
        }

        .toggle-form,
        .delete-form {
            display: inline;
        }

        /* DELETE BUTTON */

        .delete-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 11px;
            border-radius: 6px;
            background: #fff0f0;
            color: #c03945;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            border: 1px solid #f2d1d3;
            cursor: pointer;
            transition: .2s;
            white-space: nowrap;
        }

        .delete-button:hover {
            background: #c03945;
            color: white;
            border-color: #c03945;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px !important;
            color: var(--muted);
            font-size: 13px;
        }

        .empty-state strong {
            display: block;
            font-family: 'Playfair Display', serif;
            color: var(--brown);
            font-size: 20px;
            margin-bottom: 8px;
        }

        .no-results {
            display: none;
        }

        /* FOOTER */

        .page-footer {
            padding: 23px 0;
            text-align: center;
            font-size: 10px;
            color: #a49b91;
        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {

            .content {
                padding: 35px 25px;
            }

            .topbar {
                padding: 0 25px;
            }

            .stats-grid {
                gap: 12px;
            }
        }

        @media (max-width: 760px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 17px 20px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .brand-logo img {
                display: block;
                width: 175px;
                max-width: 100%;
                height: 100px;
                object-fit: contain;
                background: transparent;
            }

            .nav-label,
            .sidebar-note,
            .sidebar-bottom {
                display: none;
            }

            .sidebar nav {
                display: flex;
                gap: 8px;
                overflow-x: auto;
            }

            .nav-link {
                white-space: nowrap;
                margin: 0;
                padding: 11px 13px;
                font-size: 11px;
            }

            .main {
                margin-left: 0;
            }

            .topbar {
                height: 62px;
                padding: 0 18px;
            }

            .content {
                padding: 27px 16px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .heading-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .heading-actions a {
                flex: 1;
            }

            h1 {
                font-size: 29px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 18px 20px;
            }

            .panel-header {
                align-items: flex-start;
                flex-direction: column;
                padding: 20px;
            }

            .search-box {
                width: 100%;
            }
        }

        @media (max-width: 400px) {

            .admin-text {
                display: none;
            }

            .breadcrumb {
                font-size: 10px;
            }

            .heading-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .heading-actions a {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <!-- C.L.C. LOGO -->
        <div class="brand">
            <a href="../pages/dashboard/dashboard.php" class="brand-logo">
                <img src="../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png?v=2"
                    alt="C.L.C. - Coopérative Lait de Chamelle">
            </a>
        </div>

        <div class="nav-label">MAIN MENU</div>

        <nav>

            <a href="../pages/dashboard/dashboard.php" class="nav-link">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>

            <a href="products.php" class="nav-link active">
                <span class="nav-icon">▦</span>
                Products
            </a>

            <a href="../pages/shop/Milk.php" class="nav-link" target="_blank" rel="noopener noreferrer">

                <span class="nav-icon">↗</span>
                View Milk Page

            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="sidebar-note">
                <strong>Our Heritage, Our Quality.</strong>
                <p>Managing quality camel milk products with care and excellence.</p>
            </div>

            <form method="POST" action="../pages/logout/logout.php" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
    <button type="submit" class="logout-link" style="border:0;background:none;cursor:pointer;font:inherit;">Sign out</button>
</form>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <div class="main">

        <header class="topbar">

            <div class="breadcrumb">
                Administration &nbsp; / &nbsp;
                <strong>Products</strong>
            </div>

            <div class="admin-info">
                <div class="admin-avatar">A</div>

                <div class="admin-text">
                    <strong>Administrator</strong>
                    <span>C.L.C. Admin Panel</span>
                </div>
            </div>

        </header>

        <main class="content">

            <!-- PAGE HEADING -->
            <section class="page-heading">

                <div>
                    <div class="eyebrow">PRODUCT MANAGEMENT</div>

                    <h1>Our Products</h1>

                    <p class="page-description">
                        Manage your camel milk collection, product details,
                        prices and availability.
                    </p>
                </div>

                <!-- PAGE ACTIONS -->
                <div class="heading-actions">

                    <a href="../pages/shop/Milk.php" class="view-milk-button" target="_blank" rel="noopener noreferrer">

                        View Milk Page ↗

                    </a>

                    <a href="add_product.php" class="add-button">
                        <span>+</span>
                        Add New Product
                    </a>

                </div>

            </section>

            <!-- NOTIFICATIONS -->
            <?php if ($message !== ''): ?>

                <div class="message <?= h($messageType) ?>">
                    <?= h($message) ?>
                </div>

            <?php endif; ?>

            <!-- STATISTICS -->
            <section class="stats-grid">

                <div class="stat-card stat-total">
                    <div>
                        <div class="stat-label">TOTAL PRODUCTS</div>
                        <div class="stat-number">
                            <?= $totalProducts ?>
                        </div>
                    </div>

                    <div class="stat-icon">▦</div>
                </div>

                <div class="stat-card stat-active">
                    <div>
                        <div class="stat-label">ACTIVE PRODUCTS</div>
                        <div class="stat-number">
                            <?= $activeProducts ?>
                        </div>
                    </div>

                    <div class="stat-icon">✓</div>
                </div>

                <div class="stat-card stat-inactive">
                    <div>
                        <div class="stat-label">INACTIVE PRODUCTS</div>
                        <div class="stat-number">
                            <?= $inactiveProducts ?>
                        </div>
                    </div>

                    <div class="stat-icon">−</div>
                </div>

            </section>

            <!-- PRODUCT TABLE -->
            <section class="product-panel">

                <div class="panel-header">

                    <div>
                        <h2 class="panel-title">Product Collection</h2>

                        <p class="panel-subtitle">
                            <?= $totalProducts ?> products in your catalogue
                        </p>
                    </div>

                    <div class="search-box">
                        <span class="search-icon">⌕</span>

                        <input type="search" id="productSearch" placeholder="Search products..." autocomplete="off">
                    </div>

                </div>

                <div class="table-wrap">

                    <table id="productsTable">

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Volume</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock Quantity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($totalProducts === 0): ?>

                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <strong>No products yet</strong>
                                        Your product collection is currently empty.
                                        <br><br>

                                        <a href="add_product.php" class="add-button">
                                            Add Your First Product
                                        </a>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($products as $product): ?>

                                    <tr class="product-row">

                                        <!-- PRODUCT -->
                                        <td>
                                            <div class="product-cell">

                                                <?php if (!empty($product['product_image'])): ?>

                                                    <img class="product-image" src="../<?= h($product['product_image']) ?>"
                                                        alt="<?= h($product['product_name']) ?>">

                                                <?php else: ?>

                                                    <div class="image-placeholder">
                                                        No image
                                                    </div>

                                                <?php endif; ?>

                                                <div>
                                                    <div class="product-name">
                                                        <?= h($product['product_name']) ?>
                                                    </div>

                                                    <div class="product-id">
                                                        Product #<?= (int) $product['product_id'] ?>
                                                    </div>
                                                </div>

                                            </div>
                                        </td>

                                        <!-- VOLUME -->
                                        <td>
                                            <?= number_format((int) $product['volume_ml']) ?> ml
                                        </td>

                                        <!-- BRAND -->
                                        <td>
                                            <?= h($product['brand_name'] ?: '—') ?>
                                        </td>

                                        <!-- CATEGORY -->
                                        <td>
                                            <?= h($product['category_name'] ?: '—') ?>
                                        </td>

                                        <!-- PRICE -->
                                        <td class="price">
                                            <?= number_format((float) $product['price'], 0) ?>
                                            FCFA
                                        </td>

                                        <!-- STOCK QUANTITY EDITOR -->
                                        <td>

                                            <form method="POST" class="stock-form">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= h($_SESSION['csrf_token']) ?>">

                                                <input type="hidden" name="product_id"
                                                    value="<?= (int) $product['product_id'] ?>">

                                                <input type="hidden" name="action" value="update_stock">

                                                <input type="number" name="stock_quantity" min="0" step="1"
                                                    value="<?= (int) $product['stock_quantity'] ?>" required
                                                    aria-label="Stock quantity for <?= h($product['product_name']) ?>">

                                                <button type="submit" class="stock-update-button">
                                                    Save
                                                </button>

                                            </form>

                                        </td>

                                        <!-- STATUS -->
                                        <td>

                                            <?php if ($product['status'] === 'active'): ?>

                                                <span class="status status-active">
                                                    Active
                                                </span>

                                            <?php else: ?>

                                                <span class="status status-inactive">
                                                    Inactive
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <!-- ACTIONS -->
                                        <td>

                                            <div class="actions">

                                                <!-- EDIT -->
                                                <a class="edit-link"
                                                    href="edit_product.php?id=<?= (int) $product['product_id'] ?>">
                                                    Edit
                                                </a>

                                                <!-- ACTIVATE / DEACTIVATE -->
                                                <form method="POST" class="toggle-form"
                                                    onsubmit="return confirm('Are you sure you want to change this product status?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= h($_SESSION['csrf_token']) ?>">

                                                    <input type="hidden" name="product_id"
                                                        value="<?= (int) $product['product_id'] ?>">

                                                    <input type="hidden" name="action" value="toggle_status">

                                                    <?php if ($product['status'] === 'active'): ?>

                                                        <button type="submit" class="toggle-button deactivate-button">
                                                            Deactivate
                                                        </button>

                                                    <?php else: ?>

                                                        <button type="submit" class="toggle-button activate-button">
                                                            Activate
                                                        </button>

                                                    <?php endif; ?>

                                                </form>

                                                <!-- DELETE -->
                                                <form method="POST" class="delete-form"
                                                    onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this product? This action cannot be undone.');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= h($_SESSION['csrf_token']) ?>">

                                                    <input type="hidden" name="product_id"
                                                        value="<?= (int) $product['product_id'] ?>">

                                                    <input type="hidden" name="action" value="delete_product">

                                                    <button type="submit" class="delete-button">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                            <tr id="noResults" class="no-results">
                                <td colspan="8" class="empty-state">
                                    <strong>No matching products</strong>
                                    Try searching with a different product name.
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </section>

            <footer class="page-footer">
                C.L.C. — Coopérative Lait de Chamelle
                <br><br>
                Product Administration
            </footer>

        </main>

    </div>

    <!-- PRODUCT SEARCH -->
    <script>
        const searchInput = document.getElementById('productSearch');
        const productRows = document.querySelectorAll('.product-row');
        const noResults = document.getElementById('noResults');

        searchInput.addEventListener('input', function () {

            const searchValue = this.value.toLowerCase().trim();
            let visibleCount = 0;

            productRows.forEach(function (row) {

                const rowText = row.textContent.toLowerCase();

                if (rowText.includes(searchValue)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }

            });

            noResults.style.display =
                visibleCount === 0 && productRows.length > 0
                    ? 'table-row'
                    : 'none';

        });
    </script>

</body>

</html>

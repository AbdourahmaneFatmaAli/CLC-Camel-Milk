
/*
 * AI DECLARATION
 *
 * AI CONTRIBUTION: 35%
 * INDEPENDENT CONTRIBUTION: 65%
 *
 * AI-ASSISTED SECTIONS:
 * - Suggestions for customer form validation and secure data handling.
 * - Assistance with CSRF protection and prepared SQL statements.
 * - Debugging assistance for customer account management.
 * - Styling suggestions for the customer management interface,
 *   including the layout, table, forms, buttons and responsive design.
 *
 * INDEPENDENTLY DEVELOPED:
 * - Definition of the customer management requirements for C.L.C.
 * - Decisions about the customer information administrators can edit.
 * - Definition of the account activation and deactivation.
 * - Integration of customer management with the users database.
 * - Selection of the information displayed in the customer list.
 * - Application requirements, design decisions and testing.
 *
 */



<?php

require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$error = '';
$success = '';

if (
    empty($_SESSION['customers_csrf']) ||
    !is_string($_SESSION['customers_csrf'])
) {
    $_SESSION['customers_csrf'] = bin2hex(random_bytes(32));
}

function h($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Handle customer actions */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['customers_csrf'], $token)
    ) {
        $error = 'Invalid request. Please refresh the page.';

    } else {

        $action = $_POST['action'] ?? '';
        $customerId = (int) ($_POST['customer_id'] ?? 0);

        if ($customerId <= 0) {
            $error = 'Invalid customer.';

        } else {

            /* Confirm the selected account is a customer */

            $checkCustomer = $pdo->prepare("
                SELECT user_id, account_status
                FROM users
                WHERE user_id = ?
                AND role = 'customer'
                LIMIT 1
            ");

            $checkCustomer->execute([$customerId]);
            $selectedCustomer = $checkCustomer->fetch(PDO::FETCH_ASSOC);

            if (!$selectedCustomer) {
                $error = 'Customer not found.';

            } elseif ($action === 'edit') {

                $fullName = trim($_POST['full_name'] ?? '');
                $email = strtolower(trim($_POST['email'] ?? ''));
                $phone = trim($_POST['phone'] ?? '');

                if ($fullName === '' || $email === '') {
                    $error = 'Please complete all required fields.';

                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';

                } elseif (
                    strlen($fullName) > 150 ||
                    strlen($email) > 150 ||
                    strlen($phone) > 30
                ) {
                    $error = 'One or more fields are too long.';

                } else {

                    $emailCheck = $pdo->prepare("
                        SELECT user_id
                        FROM users
                        WHERE email = ?
                        AND user_id != ?
                        LIMIT 1
                    ");

                    $emailCheck->execute([$email, $customerId]);

                    if ($emailCheck->fetch()) {
                        $error = 'This email address is already in use.';

                    } else {

                        $update = $pdo->prepare("
                            UPDATE users
                            SET full_name = ?,
                                email = ?,
                                phone = ?
                            WHERE user_id = ?
                            AND role = 'customer'
                        ");

                        $update->execute([
                            $fullName,
                            $email,
                            $phone !== '' ? $phone : null,
                            $customerId
                        ]);

                        $_SESSION['customers_success'] =
                            'Customer information updated successfully.';

                        header('Location: customers.php');
                        exit;
                    }
                }

            } elseif ($action === 'deactivate') {

                if ($selectedCustomer['account_status'] === 'inactive') {
                    $error = 'This customer account is already inactive.';

                } else {

                    $updateStatus = $pdo->prepare("
                        UPDATE users
                        SET account_status = 'inactive'
                        WHERE user_id = ?
                        AND role = 'customer'
                    ");

                    $updateStatus->execute([$customerId]);

                    $_SESSION['customers_success'] =
                        'Customer account deactivated successfully.';

                    header('Location: customers.php');
                    exit;
                }

            } elseif ($action === 'activate') {

                if ($selectedCustomer['account_status'] === 'active') {
                    $error = 'This customer account is already active.';

                } else {

                    $updateStatus = $pdo->prepare("
                        UPDATE users
                        SET account_status = 'active'
                        WHERE user_id = ?
                        AND role = 'customer'
                    ");

                    $updateStatus->execute([$customerId]);

                    $_SESSION['customers_success'] =
                        'Customer account activated successfully.';

                    header('Location: customers.php');
                    exit;
                }

            } else {
                $error = 'Invalid action.';
            }
        }
    }
}

/* Success message */

if (isset($_SESSION['customers_success'])) {
    $success = $_SESSION['customers_success'];
    unset($_SESSION['customers_success']);
}

/* Search customers */

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT
            user_id,
            full_name,
            email,
            phone,
            created_at,
            account_status
        FROM users
        WHERE role = 'customer'
        AND (
            full_name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
        )
        ORDER BY created_at DESC
    ");

    $term = '%' . $search . '%';
    $stmt->execute([$term, $term, $term]);

} else {

    $stmt = $pdo->query("
        SELECT
            user_id,
            full_name,
            email,
            phone,
            created_at,
            account_status
        FROM users
        WHERE role = 'customer'
        ORDER BY created_at DESC
    ");
}

$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Customer selected for editing */

$editId = (int) ($_GET['edit'] ?? 0);

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'edit' &&
    $error !== ''
) {
    $editId = (int) ($_POST['customer_id'] ?? 0);
}

$editCustomer = null;

if ($editId > 0) {

    $editStmt = $pdo->prepare("
        SELECT user_id, full_name, email, phone
        FROM users
        WHERE user_id = ?
        AND role = 'customer'
        LIMIT 1
    ");

    $editStmt->execute([$editId]);
    $editCustomer = $editStmt->fetch(PDO::FETCH_ASSOC);

    if (!$editCustomer) {
        $editId = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Manage Customers | C.L.C. Admin</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fc;
            color: #444;
            min-height: 100vh;
            width: 100%;
            overflow-x: hidden;
        }

        /* Header */

        header {
            background: #ffffff;
            width: 100%;
            min-height: 78px;
            padding: 18px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px #0000000c;
        }

        header h1 {
            color: #24499B;
            font-size: 25px;
            font-weight: 700;
        }

        .header-links {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            flex-wrap: wrap;
        }

        .header-links a {
            color: #24499B;
            text-decoration: none;
            font-weight: bold;
        }

        .header-links a:hover {
            color: #14275D;
        }

        /* Page content */

        main {
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 32px;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        h2 {
            color: #14275D;
            font-size: 27px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .description {
            color: #7b8495;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Messages */

        .message {
            padding: 14px 17px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .success {
            background: #e9f7ed;
            color: #246b38;
            border: 1px solid #ccebd5;
        }

        .error {
            background: #fdebed;
            color: #a32636;
            border: 1px solid #f5cbd1;
        }

        /* Cards */

        .customer-card,
        .edit-card {
            background: #ffffff;
            padding: 28px;
            border-radius: 12px;
            border: 1px solid #e9edf5;
            box-shadow: 0 3px 15px #14275d08;
            margin-bottom: 25px;
            width: 100%;
        }

        .edit-card h3 {
            color: #14275D;
            font-size: 19px;
            margin-bottom: 23px;
        }

        /* Search */

        .search-heading {
            margin-bottom: 20px;
        }

        .search-heading h3 {
            font-size: 17px;
            color: #263a61;
        }

        .search-form {
            display: flex;
            gap: 10px;
            width: 100%;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 200px;
            padding: 13px 15px;
            border: 1px solid #dce2ed;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            background: #fff;
        }

        .search-form input:focus,
        .form-group input:focus {
            border-color: #3974D8;
            box-shadow: 0 0 0 3px #3974D81a;
        }

        button,
        .button {
            border: none;
            cursor: pointer;
            padding: 12px 18px;
            border-radius: 7px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s ease;
        }

        .search-button,
        .edit-button,
        .save-button {
            background: #24499B;
            color: white;
        }

        .search-button:hover,
        .edit-button:hover,
        .save-button:hover {
            background: #14275D;
        }

        .clear-button,
        .cancel-button {
            background: #edf0f6;
            color: #526078;
        }

        .clear-button:hover,
        .cancel-button:hover {
            background: #e0e5ef;
        }

        /* Account status */

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-active {
            background: #e7f5eb;
            color: #26713c;
        }

        .status-inactive {
            background: #fdebed;
            color: #a32636;
        }

        /* Account action buttons */

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .activate-button {
            background: #e7f5eb;
            color: #26713c;
        }

        .activate-button:hover {
            background: #ccebd5;
        }

        .deactivate-button {
            background: #fdebed;
            color: #a32636;
        }

        .deactivate-button:hover {
            background: #f5cbd1;
        }

        .action-form {
            display: inline-flex;
            margin: 0;
        }

        /* Table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th,
        td {
            padding: 17px 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        th {
            background: #f4f7fc;
            color: #24499B;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            color: #515d72;
        }

        tbody tr:hover {
            background: #f9fbff;
        }

        .role {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: #e7f5eb;
            color: #26713c;
        }

        .empty {
            text-align: center;
            padding: 40px 20px;
            color: #8b94a5;
            font-size: 14px;
        }

        /* Edit form */

        .edit-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #47536a;
        }

        .form-group input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce2ed;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        /* Responsive */

        @media (max-width: 700px) {

            header {
                padding: 20px;
                flex-direction: column;
                align-items: flex-start;
            }

            main {
                padding: 22px 18px 35px;
            }

            .edit-fields {
                grid-template-columns: 1fr;
            }

            .customer-card,
            .edit-card {
                padding: 20px;
            }

            .header-links {
                gap: 8px;
            }
        }

        @media (max-width: 480px) {

            .search-form {
                flex-direction: column;
            }

            .search-form input {
                width: 100%;
            }

            .search-form button,
            .search-form .button {
                width: 100%;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>

</head>

<body>

    <header>

        <h1>C.L.C. Admin</h1>

        <div class="header-links">

            <span>
                Welcome, <?= h($_SESSION['admin_name'] ?? 'Admin') ?>
            </span>

            <span>|</span>

            <a href="../pages/dashboard/dashboard.php">Dashboard</a>

            <span>|</span>

            <a href="../pages/home/home.php">View Store</a>

            <span>|</span>

            <form method="POST" action="../pages/logout/logout.php" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['customers_csrf']) ?>">
    <button type="submit" style="background:none;border:none;color:inherit;cursor:pointer;font:inherit;padding:0;">Logout</button>
</form>

        </div>

    </header>

    <main>

        <div class="page-heading">

            <h2>Manage Customers</h2>

            <p class="description">
                View, edit, activate and deactivate registered C.L.C. customer accounts.
            </p>

        </div>

        <?php if ($success): ?>
            <div class="message success">
                <?= h($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($editCustomer): ?>

            <section class="edit-card">

                <h3>Edit Customer Information</h3>

                <form method="POST" action="customers.php?edit=<?= (int) $editCustomer['user_id'] ?>">

                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['customers_csrf']) ?>">

                    <input type="hidden" name="customer_id" value="<?= (int) $editCustomer['user_id'] ?>">

                    <input type="hidden" name="action" value="edit">

                    <div class="edit-fields">

                        <div class="form-group">
                            <label for="full_name">Full Name</label>

                            <input type="text" id="full_name" name="full_name" value="<?= h($editCustomer['full_name']) ?>"
                                maxlength="150" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>

                            <input type="email" id="email" name="email" value="<?= h($editCustomer['email']) ?>"
                                maxlength="150" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>

                            <input type="text" id="phone" name="phone" value="<?= h($editCustomer['phone'] ?? '') ?>"
                                maxlength="30">
                        </div>

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="save-button">
                            Save Changes
                        </button>

                        <a href="customers.php" class="button cancel-button">
                            Cancel
                        </a>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <section class="customer-card">

            <div class="search-heading">
                <h3>Customer List</h3>
            </div>

            <form method="GET" action="customers.php" class="search-form">

                <input type="text" name="search" placeholder="Search by customer name, email or phone..."
                    value="<?= h($search) ?>">

                <button type="submit" class="search-button">
                    Search
                </button>

                <a href="customers.php" class="button clear-button">
                    Clear
                </a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Member Since</th>
                            <th>Account Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($customers) > 0): ?>

                            <?php foreach ($customers as $index => $customer): ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td><?= h($customer['full_name']) ?></td>

                                    <td><?= h($customer['email']) ?></td>

                                    <td>
                                        <?= h($customer['phone'] ?? 'Not provided') ?>
                                    </td>

                                    <td>
                                        <?= !empty($customer['created_at'])
                                            ? h(date('d M Y', strtotime($customer['created_at'])))
                                            : '—' ?>
                                    </td>

                                    <td>
                                        <span class="role">Customer</span>
                                    </td>

                                    <td>
                                        <?php if ($customer['account_status'] === 'active'): ?>

                                            <span class="status status-active">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="status status-inactive">
                                                Inactive
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <div class="action-buttons">

                                            <a class="button edit-button"
                                                href="customers.php?edit=<?= (int) $customer['user_id'] ?>">
                                                Edit
                                            </a>

                                            <?php if ($customer['account_status'] === 'active'): ?>

                                                <form method="POST" action="customers.php" class="action-form"
                                                    onsubmit="return confirm('Are you sure you want to deactivate this customer account?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= h($_SESSION['customers_csrf']) ?>">

                                                    <input type="hidden" name="customer_id"
                                                        value="<?= (int) $customer['user_id'] ?>">

                                                    <input type="hidden" name="action" value="deactivate">

                                                    <button type="submit" class="deactivate-button">
                                                        Deactivate
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <form method="POST" action="customers.php" class="action-form"
                                                    onsubmit="return confirm('Are you sure you want to reactivate this customer account?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= h($_SESSION['customers_csrf']) ?>">

                                                    <input type="hidden" name="customer_id"
                                                        value="<?= (int) $customer['user_id'] ?>">

                                                    <input type="hidden" name="action" value="activate">

                                                    <button type="submit" class="activate-button">
                                                        Activate
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty">
                                    No customers found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</body>

</html>

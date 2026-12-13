
/*
 * AI CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 50% Independent contribution
 * - 50% AI-assisted contribution
 *
 * Independent contribution:
 * - Defined the event quote request management requirements.
 * - Identified the information administrators need to review.
 * - Established the request statuses: Pending, Contacted, and Completed.
 * - Defined the administrator workflow for reviewing and updating requests.
 * - Integrated the page with the C.L.C. database and administration dashboard.
 *
 * AI-assisted contribution:
 * - Assistance with PHP validation and CSRF protection.
 * - Assistance with database query review and debugging.
 * - Assistance with secure output handling.
 * - Assistance with responsive CSS styling and interface improvements.
 */


<?php

require_once __DIR__ . '/../includes/session.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string) ($_POST['csrf_token'] ?? '');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');

    if (!hash_equals((string) $_SESSION['csrf_token'], $token)) {

        $error = 'Your session expired. Refresh the page and try again.';

    } elseif (
        $requestId < 1 ||
        !in_array($newStatus, ['Pending', 'Contacted', 'Completed'], true)
    ) {

        $error = 'Invalid request update.';

    } else {

        $update = $pdo->prepare(
            'UPDATE event_quote_requests SET status = ? WHERE request_id = ?'
        );

        $update->execute([$newStatus, $requestId]);

        header('Location: event_requests.php?updated=1');
        exit;
    }
}

$requests = $pdo->query(
    "SELECT request_id, full_name, phone, event_type, quantity_required,
            event_date, message, status, email_status, created_at
     FROM event_quote_requests
     ORDER BY created_at DESC, request_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$pendingCount = 0;

foreach ($requests as $request) {
    if ($request['status'] === 'Pending') {
        $pendingCount++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>CLC | Event Quote Requests</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            color: #26334d;
        }

        header {
            background: #fff;
            padding: 20px 5%;
            border-bottom: 1px solid #e8edf5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        header h1 {
            font-size: 20px;
            color: #14275d;
        }

        header a {
            color: #24499b;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        header a:hover {
            text-decoration: underline;
        }

        main {
            padding: 35px 5%;
            max-width: 1500px;
            margin: auto;
        }

        .intro {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 15px;
            margin-bottom: 22px;
        }

        .intro h2 {
            color: #14275d;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .intro p {
            color: #78849a;
            font-size: 14px;
        }

        .count {
            background: #eaf0ff;
            color: #24499b;
            padding: 10px 14px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            background: #fff1f0;
            color: #b42318;
            margin-bottom: 15px;
        }

        .success {
            padding: 12px 15px;
            border-radius: 8px;
            background: #ecfdf3;
            color: #18794e;
            margin-bottom: 15px;
        }

        .table-wrap {
            background: #fff;
            border: 1px solid #e7ecf4;
            border-radius: 13px;
            overflow-x: auto;
            box-shadow: 0 5px 18px rgba(20,39,93,.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th,
        td {
            text-align: left;
            padding: 15px 13px;
            border-bottom: 1px solid #edf0f5;
            vertical-align: top;
            font-size: 13px;
        }

        th {
            background: #f8faff;
            color: #66738a;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .6px;
        }

        td strong {
            color: #14275d;
        }

        .muted {
            color: #8792a5;
            font-size: 12px;
            line-height: 1.5;
        }

        .message {
            max-width: 230px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            color: #68758c;
            line-height: 1.5;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            background: #fff4e5;
            color: #9a6700;
            font-size: 11px;
            font-weight: bold;
        }

        .status.contacted {
            background: #eaf0ff;
            color: #24499b;
        }

        .status.completed {
            background: #ecfdf3;
            color: #18794e;
        }

        .email {
            font-size: 11px;
            color: #68758c;
        }

        select,
        button {
            font: inherit;
        }

        .update-form {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .update-form select {
            padding: 8px;
            border: 1px solid #dce3ef;
            border-radius: 7px;
            background: white;
            color: #26334d;
        }

        .update-form button {
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            background: #203e8c;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .update-form button:hover {
            background: #14275d;
        }

        .empty {
            padding: 45px;
            text-align: center;
            color: #7c879a;
        }

        @media(max-width: 650px) {

            header {
                align-items: flex-start;
                flex-direction: column;
            }

            .intro {
                align-items: flex-start;
                flex-direction: column;
            }

            main {
                padding: 25px 4%;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>CLC Administration · Event Requests</h1>

    <a href="../pages/dashboard/dashboard.php">
        Back to Dashboard
    </a>

</header>

<main>

    <div class="intro">

        <div>
            <h2>Event Quote Requests</h2>
            <p>Review customer requests and update their progress.</p>
        </div>

        <div class="count">
            <?= $pendingCount ?> pending request(s)
        </div>

    </div>

    <?php if ($error !== ''): ?>

        <div class="alert">
            <?= h($error) ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>

        <div class="success">
            Request status updated.
        </div>

    <?php endif; ?>

    <div class="table-wrap">

        <?php if (!$requests): ?>

            <div class="empty">
                No event quote requests have been received yet.
            </div>

        <?php else: ?>

            <table>

                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Customer</th>
                        <th>Event</th>
                        <th>Quantity</th>
                        <th>Event date</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Email</th>
                        <th>Update</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($requests as $request): ?>

                        <?php
                        $statusClass = strtolower($request['status']);
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    #<?= (int) $request['request_id'] ?>
                                </strong>

                                <br>

                                <span class="muted">
                                    <?= h(date('d M Y, H:i', strtotime($request['created_at']))) ?>
                                </span>
                            </td>

                            <td>
                                <strong>
                                    <?= h($request['full_name']) ?>
                                </strong>

                                <br>

                                <span class="muted">
                                    <?= h($request['phone']) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($request['event_type']) ?>
                            </td>

                            <td>
                                <?= h($request['quantity_required']) ?>
                            </td>

                            <td>
                                <?= h(date('d M Y', strtotime($request['event_date']))) ?>
                            </td>

                            <td>
                                <div class="message">
                                    <?= h($request['message'] ?: '—') ?>
                                </div>
                            </td>

                            <td>
                                <span class="status <?= h($statusClass) ?>">
                                    <?= h($request['status']) ?>
                                </span>
                            </td>

                            <td class="email">
                                <?= h($request['email_status']) ?>
                            </td>

                            <td>

                                <form class="update-form" method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="request_id"
                                        value="<?= (int) $request['request_id'] ?>"
                                    >

                                    <select name="status" aria-label="Request status">

                                        <?php foreach (['Pending', 'Contacted', 'Completed'] as $status): ?>

                                            <option
                                                value="<?= h($status) ?>"
                                                <?= $request['status'] === $status ? 'selected' : '' ?>
                                            >
                                                <?= h($status) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit">
                                        Save
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

</main>

</body>
</html>

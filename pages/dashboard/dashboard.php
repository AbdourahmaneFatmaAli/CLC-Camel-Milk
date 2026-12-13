/*
 * Contribution:
 * individual: 80%
 * AI Assistance: 20%
 *
 * Implemented the admin dashboard functionality, including admin
 * database statistics, product and customer
 * counts, order records, event request notifications.
 * AI assistance was used for the dashboard's visual styling and layout.
 */


<?php

require_once __DIR__ . '/../../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login/login.php');
    exit;
}

require_once __DIR__ . '/../../config/db.php';

// Dashboard statistics
$productCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM clc_products"
)->fetchColumn();

$activeCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM clc_products WHERE status = 'active'"
)->fetchColumn();

$customerCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
)->fetchColumn();

$orderCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM clc_orders"
)->fetchColumn();

// Pending event quote requests
$pendingEventRequests = 0;

try {
    $pendingEventRequests = (int) $pdo->query(
        "SELECT COUNT(*) FROM event_quote_requests WHERE status = 'Pending'"
    )->fetchColumn();
} catch (PDOException $e) {
    $pendingEventRequests = 0;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>CLC | Admin Dashboard</title>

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
            min-height: 100vh;
        }

        /* HEADER */

        header {
            width: 100%;
            min-height: 82px;
            background: #ffffff;
            padding: 0 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-bottom: 1px solid #edf0f5;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo {
            width: 57px;
            height: 57px;
            object-fit: contain;
        }

        .brand-name {
            color: #14275d;
            font-size: 18px;
            font-weight: bold;
        }

        .brand-subtitle {
            color: #8490a5;
            font-size: 10px;
            margin-top: 5px;
            letter-spacing: 1.5px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .header-actions a {
            text-decoration: none;
            color: #52617b;
            font-size: 13px;
            font-weight: 600;
        }

        .header-actions a:hover {
            color: #24499b;
        }

        .account-button {
            background: #14275d;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .account-button:hover {
            background: #24499b;
        }

        /* MAIN */

        main {
            width: 100%;
            padding: 36px 5% 55px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .eyebrow {
            color: #5273b9;
            text-transform: uppercase;
            letter-spacing: 1.6px;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .page-heading h1 {
            color: #14275d;
            font-size: 29px;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #74819a;
            font-size: 14px;
            line-height: 1.6;
        }

        /* HERO BANNER */

        .dashboard-banner {
            width: 100%;
            min-height: 245px;
            background: linear-gradient(110deg,
                    #14275d 0%,
                    #1c3979 60%,
                    #315ba4 100%);
            border-radius: 17px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            padding: 38px 42px 55px;
            color: white;
        }

        .banner-content {
            position: relative;
            z-index: 3;
            max-width: 52%;
        }

        .banner-label {
            color: #c8d8ff;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.8px;
            margin-bottom: 14px;
        }

        .banner-content h2 {
            font-size: 30px;
            line-height: 1.25;
            margin-bottom: 12px;
        }

        .banner-content p {
            color: #e0e9ff;
            font-size: 14px;
            line-height: 1.7;
            max-width: 440px;
        }

        /* CAMEL ILLUSTRATION */

        .banner-camel {
            position: absolute;
            width: 44%;
            height: 100%;
            right: 2%;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .banner-camel svg {
            width: 100%;
            height: 92%;
            max-height: 230px;
        }

        .banner-glow {
            position: absolute;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
            right: 10%;
            top: -45px;
        }

        /* FLOWING MILK DECORATION */

        .milk-wave {
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 55px;
            z-index: 4;
            pointer-events: none;
        }

        .milk-wave svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        /* STATISTICS */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 36px 0 18px;
        }

        .section-heading h2 {
            color: #14275d;
            font-size: 19px;
        }

        .section-heading span {
            color: #8994a8;
            font-size: 12px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 19px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            border: 1px solid #edf0f5;
            box-shadow: 0 5px 18px rgba(20, 39, 93, .035);
            transition: transform .2s, box-shadow .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 24px rgba(20, 39, 93, .08);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #edf3ff;
            color: #24499b;
        }

        .stat-icon svg {
            width: 21px;
            height: 21px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .stat-type {
            font-size: 11px;
            color: #8b97aa;
            text-transform: uppercase;
            letter-spacing: .8px;
        }

        .stat-number {
            font-size: 31px;
            font-weight: bold;
            color: #14275d;
            margin-bottom: 7px;
        }

        .stat-description {
            font-size: 12px;
            color: #8994a8;
        }

        /* QUICK ACTIONS */

        .quick-section {
            margin-top: 37px;
        }

        .quick-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 19px;
        }

        .quick-card {
            background: white;
            border: 1px solid #edf0f5;
            border-radius: 13px;
            padding: 23px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            text-decoration: none;
            transition: .2s;
        }

        .quick-card:hover {
            border-color: #9db5eb;
            box-shadow: 0 6px 20px rgba(20, 39, 93, .07);
            transform: translateY(-2px);
        }

        .quick-card h3 {
            color: #14275d;
            font-size: 15px;
            margin-bottom: 7px;
        }

        .quick-card p {
            color: #8994a8;
            font-size: 12px;
            line-height: 1.5;
        }

        .quick-arrow {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #edf2ff;
            color: #24499b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        /* EVENT REQUEST NOTIFICATION */

        .event-notification {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 25px;
            height: 25px;
            padding: 0 8px;
            margin-left: 8px;
            border-radius: 20px;
            background: #e53935;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        /* FOOTER */

        footer {
            padding: 18px 5%;
            border-top: 1px solid #e6ebf4;
            color: #929db0;
            font-size: 12px;
            background: #fff;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .banner-camel {
                width: 44%;
                right: 1%;
            }
        }

        @media (max-width: 650px) {

            header {
                padding: 15px 5%;
                align-items: flex-start;
                flex-direction: column;
            }

            .brand-logo {
                width: 48px;
                height: 48px;
            }

            .brand-name {
                font-size: 15px;
            }

            .header-actions {
                width: 100%;
                flex-wrap: wrap;
                gap: 15px;
            }

            main {
                padding: 28px 5% 40px;
            }

            .dashboard-banner {
                min-height: 280px;
                padding: 27px 23px 75px;
                align-items: flex-start;
            }

            .banner-content {
                max-width: 100%;
            }

            .banner-content h2 {
                font-size: 23px;
            }

            .banner-content p {
                max-width: 75%;
                font-size: 13px;
            }

            .banner-camel {
                width: 55%;
                height: 48%;
                right: -5%;
                top: auto;
                bottom: 15px;
            }

            .stats-grid,
            .quick-grid {
                grid-template-columns: 1fr;
            }

            .page-heading h1 {
                font-size: 25px;
            }

            .section-heading {
                align-items: flex-start;
                gap: 8px;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/../../includes/profile-sidebar.php'; ?>

    <header>

        <div class="brand">

            <img src="../../assets/Emblème hexagonal du lait de chamelle.png" alt="CLC Cooperative Logo"
                class="brand-logo">

            <div>
                <div class="brand-name">Coopérative Lait de Chamelle</div>
                <div class="brand-subtitle">ADMINISTRATION PANEL</div>
            </div>

        </div>

        <div class="header-actions">

            <button type="button" class="account-button"
                onclick="document.getElementById('accountModal').classList.add('show')">
                My Account
            </button>

            <a href="../home/home.php">View Website</a>
            <a href="../shop/Milk.php">View Milk Page</a>
            <form action="../logout/logout.php" method="POST" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" style="background:none;border:none;color:inherit;cursor:pointer;font:inherit;padding:0;">Logout</button>
</form>

        </div>

    </header>

    <main>

        <section class="page-heading">
            <div class="eyebrow">Management overview</div>
            <h1>Dashboard</h1>
            <p>Monitor your products, customers and cooperative activities.</p>
        </section>

        <!-- CAMEL MILK HERO BANNER -->

        <section class="dashboard-banner">

            <div class="banner-glow"></div>

            <div class="banner-content">

                <div class="banner-label">Coopérative Lait de Chamelle</div>

                <h2>Fresh from the desert.</h2>

                <p>
                    From our camels to your table.
                    Manage your cooperative and keep everything running smoothly.
                </p>

            </div>

            <!-- CAMEL ILLUSTRATION -->

            <div class="banner-camel">

                <svg viewBox="0 0 500 300" xmlns="http://www.w3.org/2000/svg" aria-label="Camel illustration">

                    <defs>
                        <linearGradient id="camelBodyGrad" x1="20%" y1="0%" x2="80%" y2="100%">
                            <stop offset="0%" stop-color="#FCEFD8" />
                            <stop offset="35%" stop-color="#EED6B3" />
                            <stop offset="75%" stop-color="#D4B688" />
                            <stop offset="100%" stop-color="#B2915E" />
                        </linearGradient>

                        <linearGradient id="camelBackLegGrad" x1="0%" y1="0%" x2="50%" y2="100%">
                            <stop offset="0%" stop-color="#C6A879" />
                            <stop offset="100%" stop-color="#937549" />
                        </linearGradient>

                        <linearGradient id="acaciaGrad" x1="0%" y1="100%" x2="0%" y2="0%">
                            <stop offset="0%" stop-color="#CBB691" stop-opacity="0.25" />
                            <stop offset="100%" stop-color="#EED6B3" stop-opacity="0.45" />
                        </linearGradient>
                    </defs>

                    <g opacity="0.32">
                        <path d="M40 248 C150 240 240 245 360 242 C420 240 460 246 480 245" stroke="#E2C9A4"
                            stroke-width="1.5" fill="none" />

                        <path d="M78 245 L80 205 Q84 186 92 176" stroke="#B89C71" stroke-width="3"
                            stroke-linecap="round" fill="none" />

                        <path d="M80 215 Q64 200 56 186" stroke="#B89C71" stroke-width="1.8" stroke-linecap="round"
                            fill="none" />

                        <path d="M86 195 Q104 184 116 174" stroke="#B89C71" stroke-width="1.8" stroke-linecap="round"
                            fill="none" />

                        <ellipse cx="54" cy="184" rx="18" ry="5.5" fill="url(#acaciaGrad)" />
                        <ellipse cx="90" cy="173" rx="28" ry="7" fill="url(#acaciaGrad)" />
                        <ellipse cx="118" cy="171" rx="16" ry="4.5" fill="url(#acaciaGrad)" />
                    </g>

                    <ellipse cx="260" cy="252" rx="120" ry="7.5" fill="#0E1B40" opacity="0.22" />

                    <g id="camel">

                        <g fill="url(#camelBackLegGrad)">

                            <path d="M185 155 C178 175 172 195 170 210
                                C168 220 172 232 175 248 L164 248
                                C163 251 166 252 172 252 L179 252
                                C181 235 182 220 186 210
                                C190 195 194 180 196 158 Z" />

                            <path d="M292 155 C286 175 278 195 278 212
                                C278 225 281 236 283 248 L273 248
                                C272 251 275 252 281 252 L288 252
                                C289 232 292 215 298 195
                                C302 180 303 168 305 155 Z" />

                        </g>

                        <g fill="url(#camelBodyGrad)">

                            <path d="M152 148 C142 160 140 178 141 195
                                C141 204 143 207 145 204
                                C147 195 146 172 153 158 Z" />

                            <path d="
                                M151 155
                                C140 152 142 145 155 138
                                C165 133 178 122 192 108
                                C208 92 222 84 238 85
                                C252 86 268 96 275 110
                                C285 115 296 112 308 116
                                C322 120 330 108 338 82
                                C346 58 354 40 362 26
                                C366 20 372 17 378 19
                                C385 21 388 26 395 24
                                C404 22 412 20 418 22
                                C422 23 424 28 420 33
                                C416 38 410 40 402 42
                                C394 44 388 42 382 46
                                C376 52 372 65 370 82
                                C364 112 358 135 362 148
                                C364 154 354 160 340 162
                                C322 165 300 166 282 162
                                C265 159 248 163 230 161
                                C210 158 192 160 172 162
                                C160 161 153 158 151 155 Z
                            " />

                            <path d="M198 156 C192 180 195 205 197 220
                                C198 232 193 242 192 248 L180 248
                                C179 251 183 252 188 252 L199 252
                                C204 235 206 218 208 200
                                C210 185 211 170 212 156 Z" />

                            <path d="M308 156 C307 180 298 202 298 218
                                C298 230 301 240 303 248 L291 248
                                C290 251 293 252 299 252 L308 252
                                C311 232 314 215 318 195
                                C322 178 321 166 320 156 Z" />

                            <path d="M366 23 C368 15 374 13 377 17
                                C378 20 376 25 371 27 Z" fill="#D2B589" />

                        </g>

                        <ellipse cx="395" cy="31" rx="2" ry="1.2" fill="#3D2D1B" />
                        <path d="M392 30 Q395 29 398 30" stroke="#7A603C" stroke-width="0.8" fill="none" />
                        <path d="M414 31 Q417 33 415 36" stroke="#9A7B4F" stroke-width="1.2" fill="none" />
                        <path d="M406 41 Q412 40 416 38" stroke="#8C6D42" stroke-width="1" fill="none" />
                        <path d="M366 112 Q358 126 360 136" stroke="#BD9F71" stroke-width="1.5" stroke-linecap="round"
                            fill="none" opacity="0.6" />
                        <path d="M374 90 Q366 102 365 115" stroke="#BD9F71" stroke-width="1.5" stroke-linecap="round"
                            fill="none" opacity="0.6" />

                    </g>

                </svg>

            </div>

            <!-- FLOWING MILK DECORATION -->

            <div class="milk-wave">

                <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">

                    <path d="
                        M0 48
                        C180 85 310 18 480 43
                        C650 68 760 88 920 42
                        C1100 -5 1270 48 1440 23
                        L1440 100 L0 100Z
                    " fill="#f5f7fb" />

                    <path d="
                        M0 47
                        C180 84 310 17 480 42
                        C650 67 760 87 920 41
                        C1100 -6 1270 47 1440 22
                    " fill="none" stroke="#FFFFFF" stroke-width="5" opacity=".9" />

                </svg>

            </div>

        </section>

        <!-- STATISTICS -->

        <section>

            <div class="section-heading">
                <h2>Overview</h2>
                <span>Current database records</span>
            </div>

            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M4 7h16v13H4z" />
                                <path d="M8 7V4h8v3" />
                                <path d="M4 12h16" />
                            </svg>
                        </div>
                        <span class="stat-type">Inventory</span>
                    </div>

                    <div class="stat-number"><?= $productCount ?></div>
                    <div class="stat-description">Total products registered</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M20 7l-9 10-4-4" />
                                <path d="M12 3a9 9 0 1 0 9 9" />
                            </svg>
                        </div>
                        <span class="stat-type">Availability</span>
                    </div>

                    <div class="stat-number"><?= $activeCount ?></div>
                    <div class="stat-description">Products currently active</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M20 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </div>
                        <span class="stat-type">Community</span>
                    </div>

                    <div class="stat-number"><?= $customerCount ?></div>
                    <div class="stat-description">Registered customers</div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M3 3h2l2 13h11l3-9H6" />
                                <circle cx="9" cy="20" r="1" />
                                <circle cx="18" cy="20" r="1" />
                            </svg>
                        </div>
                        <span class="stat-type">Sales</span>
                    </div>

                    <div class="stat-number"><?= $orderCount ?></div>
                    <div class="stat-description">Total orders recorded</div>

                </div>

            </div>

        </section>

        <!-- QUICK ACTIONS -->

        <section class="quick-section">

            <div class="section-heading">
                <h2>Quick Actions</h2>
                <span>Manage your cooperative</span>
            </div>

            <div class="quick-grid">

                <a href="../../admin/products.php" class="quick-card">
                    <div>
                        <h3>Manage Products</h3>
                        <p>Add, edit and manage your camel milk products and stock.</p>
                    </div>
                    <div class="quick-arrow">&rarr;</div>
                </a>

                <a href="../shop/Milk.php" class="quick-card">
                    <div>
                        <h3>View Milk Page</h3>
                        <p>Open the public page to see how your camel milk products appear to customers.</p>
                    </div>
                    <div class="quick-arrow">&rarr;</div>
                </a>

                <a href="../../admin/customers.php" class="quick-card">
                    <div>
                        <h3>Manage Customers</h3>
                        <p>View and manage registered customer accounts.</p>
                    </div>
                    <div class="quick-arrow">&rarr;</div>
                </a>

                <!-- MANAGE ORDERS -->

                <a href="../../admin/orders.php" class="quick-card">
                    <div>
                        <h3>Manage Orders</h3>
                        <p>
                            View customer orders, check payment information
                            and manage order and delivery progress.
                        </p>
                    </div>
                    <div class="quick-arrow">&rarr;</div>
                </a>

                <!-- EVENT QUOTE REQUESTS -->

                <a href="../../admin/event_requests.php" class="quick-card">
                    <div>
                        <h3>
                            Event Quote Requests

                            <?php if ($pendingEventRequests > 0): ?>
                                <span class="event-notification">
                                    <?= $pendingEventRequests ?>
                                </span>
                            <?php endif; ?>
                        </h3>

                        <p>
                            View customer requests for camel milk at events
                            and special occasions.
                            <?= $pendingEventRequests ?> pending request(s) need attention.
                        </p>
                    </div>

                    <div class="quick-arrow">&rarr;</div>
                </a>

            </div>

        </section>

    </main>

    <footer>
        CLC Administration Panel
    </footer>

</body>

</html>

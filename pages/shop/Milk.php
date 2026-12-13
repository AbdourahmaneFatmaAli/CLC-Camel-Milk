<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$baseUrl = '/~fatma.abdourahmane/clc';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function imageUrl($imagePath)
{
    global $baseUrl;

    $imagePath = trim((string) $imagePath);

    if ($imagePath === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $imagePath)) {
        return $imagePath;
    }

    $imagePath = str_replace('\\', '/', $imagePath);
    $imagePath = preg_replace('~^(\.\./)+~', '', $imagePath);
    $imagePath = preg_replace('~^/?assets/~', '', $imagePath);

    return $baseUrl . '/assets/' . implode(
        '/',
        array_map('rawurlencode', explode('/', $imagePath))
    );
}

/*
|--------------------------------------------------------------------------
| USER ACCOUNT
|--------------------------------------------------------------------------
*/

$isAdmin = !empty($_SESSION['admin_id']);
$isCustomer = !empty($_SESSION['customer_id']);

$customerName = 'Customer';
$customerPhone = '';

if ($isCustomer) {

    try {

        $customerStmt = $pdo->prepare("
            SELECT full_name, phone
            FROM users
            WHERE user_id = ?
            LIMIT 1
        ");

        $customerStmt->execute([
            (int) $_SESSION['customer_id']
        ]);

        $customerDetails = $customerStmt->fetch(PDO::FETCH_ASSOC);

        if ($customerDetails) {
            $customerName = $customerDetails['full_name'] ?? 'Customer';
            $customerPhone = $customerDetails['phone'] ?? '';
        }

    } catch (PDOException $e) {

        error_log('CLC customer details error: ' . $e->getMessage());

    }
}

/*
|--------------------------------------------------------------------------
| LOAD ACTIVE CLC PRODUCTS
|--------------------------------------------------------------------------
*/

$adminProducts = [];

try {

    $sql = "
        SELECT
            p.product_id,
            p.product_name,
            p.product_description,
            p.volume_ml,
            p.price,
            p.stock_quantity,
            p.status
        FROM clc_products p
        WHERE p.status = 'active'
        ORDER BY p.product_id DESC
    ";

    $adminProducts = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('CLC milk products loading error: ' . $e->getMessage());

}

/*
|--------------------------------------------------------------------------
| MATCH MILK SIZES USING DATABASE VOLUME
|--------------------------------------------------------------------------
*/

$milkProducts = [
    '500ml' => null,
    '1litre' => null
];

foreach ($adminProducts as $product) {

    $volume = (int) $product['volume_ml'];

    if ($volume === 500 && $milkProducts['500ml'] === null) {
        $milkProducts['500ml'] = $product;
    }

    if ($volume === 1000 && $milkProducts['1litre'] === null) {
        $milkProducts['1litre'] = $product;
    }
}

/*
|--------------------------------------------------------------------------
| CART QUANTITY
|--------------------------------------------------------------------------
*/

$cartCount = 0;

if ($isCustomer) {

    try {

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(ci.quantity), 0)
            FROM cart_items ci
            INNER JOIN clc_cart c
                ON ci.cart_id = c.cart_id
            WHERE c.user_id = ?
        ");

        $stmt->execute([
            (int) $_SESSION['customer_id']
        ]);

        $cartCount = (int) $stmt->fetchColumn();

    } catch (PDOException $e) {

        error_log('CLC cart count error: ' . $e->getMessage());

        $cartCount = 0;
    }
}

/*
|--------------------------------------------------------------------------
| PRODUCT INFORMATION
|--------------------------------------------------------------------------
*/

$productsToDisplay = [

    [
        'key' => '1litre',
        'name' => 'Fresh Camel Milk',
        'size' => '1 Litre',
        'price' => $milkProducts['1litre'] !== null
            ? (float) $milkProducts['1litre']['price']
            : 1500,
        'image' => 'Big alone in house.jpeg',
        'description' => 'Our fresh camel milk in the 1-litre CLC bottle.'
    ],

    [
        'key' => '500ml',
        'name' => 'Fresh Camel Milk',
        'size' => '500 ml',
        'price' => $milkProducts['500ml'] !== null
            ? (float) $milkProducts['500ml']['price']
            : 750,
        'image' => 'Small alone in house.jpeg',
        'description' => 'Our fresh camel milk in the convenient 500 ml CLC bottle.'
    ]

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Camel Milk | Cooperative Lait de Chamelle CLC</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            color: #202b45;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
        }

        /* HEADER */

        header {
            width: 100%;
            min-height: 82px;
            padding: 12px 5%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            box-shadow: 0 2px 12px rgba(20, 35, 70, .07);
            position: relative;
            z-index: 10;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .brand img {
            width: 57px;
            height: 57px;
            object-fit: contain;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .brand-text strong {
            color: #172d68;
            font-size: 16px;
            line-height: 1.2;
        }

        .brand-text span {
            color: #777;
            font-size: 10px;
            letter-spacing: 1.5px;
        }

        nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 9px;
        }

        nav a {
            color: #243765;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 22px;
            transition: .25s;
        }

        nav a:hover,
        nav a.active {
            background: #e9eefb;
            color: #173b91;
        }

        .account-area {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: 5px;
        }

        .profile-icon {
            width: 32px;
            height: 32px;
            background: #203c88;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: bold;
        }

        .profile-details {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .profile-details strong {
            font-size: 12px;
            color: #263452;
        }

        .profile-details span {
            font-size: 10px;
            color: #888;
        }

        /* HERO */

        .hero {
            background: linear-gradient(115deg, #14275d, #24499b);
            color: white;
            padding: 55px 7%;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            align-items: center;
            gap: 45px;
            min-height: 390px;
        }

        .hero-content {
            max-width: 620px;
        }

        .hero-tag {
            display: inline-block;
            color: #dce7ff;
            border: 1px solid rgba(255, 255, 255, .35);
            padding: 8px 15px;
            border-radius: 25px;
            font-size: 12px;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: clamp(32px, 4vw, 49px);
            line-height: 1.15;
            margin-bottom: 17px;
        }

        .hero p {
            color: #e2e9fa;
            font-size: 16px;
            line-height: 1.8;
            max-width: 550px;
            margin-bottom: 25px;
        }

        .hero-button {
            display: inline-block;
            background: white;
            color: #193879;
            padding: 13px 23px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 14px;
            transition: .25s;
        }

        .hero-button:hover {
            background: #e8edfa;
            transform: translateY(-2px);
        }

        .hero-image {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
            width: 100%;
            min-width: 0;
        }

        .hero-image img {
            width: 85%;
            height: 290px;
            object-fit: contain;
            display: block;
            min-width: 0;
            margin: 0 -130px;
        }

        /* INTRODUCTION */

        .intro {
            text-align: center;
            padding: 55px 20px 20px;
        }

        .intro .small-heading {
            color: #3155a0;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 12px;
            text-transform: uppercase;
        }

        .intro h2 {
            color: #172d68;
            font-size: 31px;
            margin-bottom: 12px;
        }

        .intro p {
            max-width: 650px;
            margin: auto;
            color: #6e7688;
            line-height: 1.7;
            font-size: 14px;
        }

        /* PRODUCT CARDS */

        .shop-section {
            width: 100%;
            padding: 35px 6% 65px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            justify-content: center;
            gap: 25px;
            align-items: stretch;
        }

        .product-card {
            background: white;
            border-radius: 17px;
            overflow: hidden;
            border: 1px solid #e9edf5;
            box-shadow: 0 8px 25px rgba(24, 43, 83, .07);
            display: flex;
            flex-direction: column;
            transition: .25s;
            min-width: 0;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 13px 30px rgba(24, 43, 83, .12);
        }

        .product-image {
            height: 310px;
            background: #fff;
            padding: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .product-info {
            padding: 23px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-label {
            color: #3155a0;
            background: #edf2ff;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            align-self: flex-start;
            margin-bottom: 13px;
        }

        .product-info h3 {
            color: #1c2f63;
            font-size: 21px;
            margin-bottom: 8px;
        }

        .product-description {
            color: #737d90;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 17px;
        }

        .product-price {
            color: #1b3c88;
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .product-price span {
            color: #7c8495;
            font-size: 12px;
            font-weight: normal;
        }

        .event-price {
            color: #1b3c88;
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .add-to-cart,
        .event-contact-button {
            display: block;
            width: 100%;
            border: none;
            border-radius: 25px;
            padding: 13px 15px;
            background: #203e8c;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: auto;
            text-align: center;
            transition: .25s;
        }

        .add-to-cart:hover,
        .event-contact-button:hover {
            background: #152d6d;
        }

        .add-to-cart:disabled {
            background: #a5aabd;
            cursor: not-allowed;
        }

        .event-card {
            border-top: 4px solid #c18b43;
        }

        .event-card .product-label {
            background: #f8f0e5;
            color: #96652c;
        }

        .event-card .event-contact-button {
            background: #9a6a32;
        }

        .event-card .event-contact-button:hover {
            background: #795126;
        }

        /* EVENT QUOTE FORM */

        .event-contact-button {
            font-family: inherit;
        }

        .admin-quote-notice {
            margin-top: auto;
            padding: 15px;
            background: #edf2fc;
            border: 1px solid #dce5f8;
            border-radius: 10px;
        }

        .admin-quote-notice strong {
            display: block;
            color: #172d68;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .admin-quote-notice p {
            color: #68758c;
            font-size: 12px;
            line-height: 1.6;
        }

        .quote-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(10, 22, 50, .65);
            padding: 25px 15px;
            overflow-y: auto;
            align-items: center;
            justify-content: center;
        }

        .quote-modal.show {
            display: flex;
        }

        .quote-box {
            background: #fff;
            width: 100%;
            max-width: 560px;
            padding: 30px;
            border-radius: 16px;
            position: relative;
            box-shadow: 0 15px 50px rgba(0, 0, 0, .2);
        }

        .quote-box h2 {
            color: #172d68;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .quote-box>p {
            color: #737d90;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        .quote-close {
            position: absolute;
            top: 15px;
            right: 18px;
            border: none;
            background: none;
            font-size: 27px;
            color: #667085;
            cursor: pointer;
        }

        .quote-form {
            display: grid;
            gap: 15px;
        }

        .quote-field {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .quote-field label {
            color: #263452;
            font-size: 13px;
            font-weight: bold;
        }

        .quote-field input,
        .quote-field select,
        .quote-field textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce2ed;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            color: #263452;
            background: #fff;
        }

        .quote-field textarea {
            min-height: 95px;
            resize: vertical;
        }

        .quote-account {
            background: #edf2fc;
            border: 1px solid #dce5f8;
            border-radius: 9px;
            padding: 13px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .quote-account span {
            color: #68758c;
            font-size: 12px;
        }

        .quote-account strong {
            color: #172d68;
            font-size: 15px;
        }

        .quote-submit {
            border: none;
            border-radius: 25px;
            padding: 14px;
            background: #203e8c;
            color: white;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            margin-top: 5px;
        }

        .quote-submit:hover {
            background: #152d6d;
        }

        .quote-submit:disabled {
            opacity: .65;
            cursor: not-allowed;
        }

        @media (max-width: 480px) {
            .quote-box {
                padding: 25px 18px;
            }
        }

        /* PHOTO GALLERY */

        .gallery-section {
            padding: 60px 6%;
            background: white;
        }

        .gallery-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .gallery-heading h2 {
            color: #172d68;
            font-size: 27px;
            margin-bottom: 10px;
        }

        .gallery-heading p {
            color: #7a8291;
            font-size: 14px;
        }

        .photo-gallery {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
        }

        .gallery-photo {
            min-height: 230px;
            height: 270px;
            background: #f5f6f9;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
        }

        .gallery-photo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            transition: transform .3s;
        }

        .gallery-photo:hover img {
            transform: scale(1.02);
        }

        /* INFORMATION STRIP */

        .information-strip {
            padding: 45px 6%;
            background: #edf2fc;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            text-align: center;
        }

        .information-item h3 {
            color: #1b397f;
            font-size: 16px;
            margin-bottom: 9px;
        }

        .information-item p {
            color: #70798a;
            font-size: 13px;
            line-height: 1.6;
        }

        /* FOOTER */

        footer {
            background: #14275d;
            color: white;
            padding: 35px 6%;
            text-align: center;
        }

        footer img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            margin-bottom: 10px;
        }

        footer h3 {
            font-size: 17px;
            margin-bottom: 9px;
        }

        footer p {
            color: #d7e0f5;
            font-size: 12px;
            line-height: 1.7;
        }

        footer .contact-number {
            font-size: 15px;
            font-weight: bold;
            margin-top: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {

            header {
                padding: 12px 3%;
            }

            nav {
                gap: 4px;
            }

            nav a {
                padding: 9px 10px;
                font-size: 12px;
            }

            .hero {
                padding: 45px 5%;
            }

            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .photo-gallery {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .hero-image img {
                height: 250px;
            }
        }

        @media (max-width: 700px) {

            header {
                flex-direction: column;
                gap: 12px;
            }

            nav {
                justify-content: center;
            }

            .hero {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 25px;
                padding: 40px 6%;
            }

            .hero p {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-image {
                max-width: 500px;
                margin: auto;
            }

            .hero-image img {
                height: 230px;
                margin: 0 -15px;
            }

            .product-grid {
                grid-template-columns: 1fr;
                max-width: 430px;
                margin: auto;
            }

            .information-strip {
                grid-template-columns: 1fr;
                gap: 28px;
            }
        }

        @media (max-width: 480px) {

            .brand img {
                width: 48px;
                height: 48px;
            }

            .brand-text strong {
                font-size: 14px;
            }

            nav {
                gap: 5px;
            }

            nav a {
                font-size: 11px;
                padding: 8px 10px;
            }

            .intro h2 {
                font-size: 25px;
            }

            .hero-image img {
                width: 75%;
                height: 230px;
                margin: 0 -75px;
            }

            .product-image {
                height: 280px;
            }

            .photo-gallery {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .gallery-photo {
                height: 210px;
                min-height: 210px;
            }
        }
    </style>

</head>

<body>

    <!-- HEADER -->

    <header>

        <a href="<?= $baseUrl ?>/pages/home/home.php" class="brand">

            <img src="<?= h(imageUrl('Emblème hexagonal du lait de chamelle.png')) ?>" alt="CLC Cooperative logo">

            <div class="brand-text">
                <strong>Coopérative Lait de Chamelle</strong>
                <span>CLC · AGADEZ, NIGER</span>
            </div>

        </a>

        <nav>

            <a href="<?= $baseUrl ?>/pages/home/home.php">
                Home
            </a>

            <a href="<?= $baseUrl ?>/pages/shop/Milk.php" class="active">
                Our Milk
            </a>

            <a href="<?= $baseUrl ?>/pages/cart/cart.php">
                My Cart (<?= (int) $cartCount ?>)
            </a>

            <?php if ($isCustomer): ?>

                <a href="<?= $baseUrl ?>/pages/dashboard/CustomerDashboard.php">
                    My Dashboard
                </a>

                <div class="account-area">

                    <div class="profile-icon">
                        <?= h(strtoupper(substr($customerName, 0, 1))) ?>
                    </div>

                    <div class="profile-details">
                        <strong><?= h($customerName) ?></strong>
                        <span>Customer</span>
                    </div>

                </div>

            <?php elseif ($isAdmin): ?>

                <a href="<?= $baseUrl ?>/pages/dashboard/dashboard.php">
                    Admin Dashboard
                </a>

            <?php else: ?>

                <a href="<?= $baseUrl ?>/pages/login/login.php">
                    Login
                </a>

                <a href="<?= $baseUrl ?>/pages/register/register.php">
                    Register
                </a>

            <?php endif; ?>

        </nav>

    </header>


    <!-- HERO SECTION -->

    <section class="hero">

        <div class="hero-content">

            <span class="hero-tag">
                COOPERATIVE LAIT DE CHAMELLE · CLC
            </span>

            <h1>Fresh Camel Milk from Agadez</h1>

            <p>
                Discover the camel milk produced by our cooperative in
                Tchibnitene, Agadez region. We collect, filter and bottle
                our milk with care before making it available to our customers.
            </p>

            <a href="#our-products" class="hero-button">
                Explore Our Milk
            </a>

        </div>

        <div class="hero-image">

            <img src="<?= h(imageUrl('Big and small together (1).png')) ?>" alt="CLC camel milk bottles in two sizes">

            <img src="<?= h(imageUrl('Small 500ml many together.png')) ?>"
                alt="Several small 500 ml CLC camel milk bottles">

        </div>

    </section>


    <!-- INTRODUCTION -->

    <section class="intro" id="our-products">

        <div class="small-heading">Our Products and Services</div>

        <h2>Choose Your Bottle</h2>

        <p>
            Whether you need milk for yourself, your family or a special event,
            CLC offers different ways to order its camel milk.
        </p>

    </section>


    <!-- PRODUCT CARDS -->

    <main class="shop-section">

        <div class="product-grid">

            <?php foreach ($productsToDisplay as $item): ?>

                <?php

                $product = $milkProducts[$item['key']];

                $productExists = $product !== null;

                $hasStock = $productExists &&
                    (int) $product['stock_quantity'] > 0;

                $databasePriceMatches = $productExists &&
                    (float) $product['price'] === (float) $item['price'];

                ?>

                <article class="product-card">

                    <div class="product-image">

                        <img src="<?= h(imageUrl($item['image'])) ?>" alt="<?= h($item['name'] . ' ' . $item['size']) ?>"
                            loading="lazy">

                    </div>

                    <div class="product-info">

                        <span class="product-label">
                            <?= h($item['size']) ?> Bottle
                        </span>

                        <h3><?= h($item['name']) ?></h3>

                        <p class="product-description">
                            <?= h($item['description']) ?>
                        </p>

                        <p class="product-price">
                            <?= number_format($item['price']) ?> FCFA
                            <span>/ bottle</span>
                        </p>

                        <?php if (!$productExists): ?>

                            <button type="button" class="add-to-cart" disabled>
                                Product Not Set Up Yet
                            </button>

                        <?php elseif (!$databasePriceMatches): ?>

                            <button type="button" class="add-to-cart" disabled>
                                Price Update Needed
                            </button>

                        <?php elseif (!$hasStock): ?>

                            <button type="button" class="add-to-cart" disabled>
                                Out of Stock
                            </button>

                        <?php else: ?>

                            <form method="POST" action="<?= $baseUrl ?>/pages/cart/cart_action.php">

                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="add">

                                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

                                <input type="hidden" name="quantity" value="1">

                                <button type="submit" class="add-to-cart">
                                    Add to Cart
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>


            <article class="product-card event-card">

                <div class="product-image">

                    <img src="<?= h(imageUrl('Gemini_Generated_Image_iotah6iotah6iota.jpeg')) ?>"
                        alt="Full pack of CLC camel milk bottles in large and small sizes" loading="lazy">

                </div>

                <div class="product-info">

                    <span class="product-label">
                        Events and Special Occasions
                    </span>

                    <h3>Camel Milk for Events</h3>

                    <p class="product-description">
                        Planning a celebration, gathering or special event?
                        CLC can provide camel milk in different quantities
                        to suit your needs. Contact us to discuss your order.
                    </p>

                    <p class="event-price">
                        Price on request
                    </p>

                    <?php if ($isAdmin): ?>

                        <div class="admin-quote-notice">

                            <strong>Administrator Access</strong>

                            <p>
                                Event quote requests are intended for customers.
                                Please log in with a customer account to submit a request.
                            </p>

                        </div>

                    <?php else: ?>

                        <button type="button" class="event-contact-button" onclick="openQuoteForm()">
                            Request a Quote
                        </button>

                    <?php endif; ?>

                </div>

            </article>

        </div>

    </main>


    <!-- EVENT QUOTE FORM -->

    <?php if (!$isAdmin): ?>

        <div class="quote-modal" id="quoteModal" role="dialog" aria-modal="true" aria-labelledby="quoteTitle">

            <div class="quote-box">

                <button type="button" class="quote-close" onclick="closeQuoteForm()" aria-label="Close">
                    &times;
                </button>

                <h2 id="quoteTitle">Request a Quote</h2>

                <p>
                    Tell us about your event and the quantity of camel milk you need.
                    Our team will contact you to discuss your request.
                </p>

                <form class="quote-form" id="quoteForm" action="<?= $baseUrl ?>/pages/shop/submit_event_request.php"
                    method="POST">

                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

                    <p id="quoteFeedback" role="status" aria-live="polite" style="display:none;"></p>

                    <?php if ($isCustomer): ?>

                        <div class="quote-account">

                            <span>Requesting as</span>

                            <strong><?= h($customerName) ?></strong>

                            <small style="color:#68758c;">
                                Your name is taken from your customer account.
                            </small>

                            <input type="hidden" name="name" value="<?= h($customerName) ?>">

                        </div>

                    <?php else: ?>

                        <div class="quote-field">

                            <label for="quoteName">Full Name</label>

                            <input type="text" id="quoteName" name="name" autocomplete="name" required>

                        </div>

                    <?php endif; ?>

                    <div class="quote-field">

                        <label for="quotePhone">Phone Number</label>

                        <input type="tel" id="quotePhone" name="phone" autocomplete="tel"
                            value="<?= $isCustomer ? h($customerPhone) : '' ?>" required>

                    </div>

                    <div class="quote-field">

                        <label for="eventType">Type of Event</label>

                        <select id="eventType" name="event_type" required>

                            <option value="">Select event type</option>
                            <option>Wedding</option>
                            <option>Family Celebration</option>
                            <option>Business Meeting</option>
                            <option>Community Gathering</option>
                            <option>Other</option>

                        </select>

                    </div>

                    <div class="quote-field">

                        <label for="milkQuantity">Quantity Required</label>

                        <input type="text" id="milkQuantity" name="quantity" placeholder="e.g. 50 bottles (500 ml)"
                            required>

                    </div>

                    <div class="quote-field">

                        <label for="eventDate">Event Date</label>

                        <input type="date" id="eventDate" name="event_date" required>

                    </div>

                    <div class="quote-field">

                        <label for="quoteMessage">Additional Message</label>

                        <textarea id="quoteMessage" name="message"
                            placeholder="Tell us anything else we should know..."></textarea>

                    </div>

                    <button type="submit" class="quote-submit">
                        Send Quote Request
                    </button>

                </form>

            </div>

        </div>

    <?php endif; ?>


    <!-- PRODUCT PHOTO COLLECTION -->

    <section class="gallery-section">

        <div class="gallery-heading">

            <h2>Our Milk, Our Bottles</h2>

            <p>
                A closer look at our camel milk bottles and the people
                and environment around our cooperative.
            </p>

        </div>

        <div class="photo-gallery">

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Big of 1liter with camel.jpeg')) ?>"
                    alt="One litre CLC camel milk bottle with a camel" loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Small of 500ml with camel.jpeg')) ?>"
                    alt="500 ml CLC camel milk bottle with a camel" loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Big and small 2.png')) ?>" alt="CLC one litre and 500 ml camel milk bottles"
                    loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Big and small 3.png')) ?>" alt="CLC camel milk bottles in two sizes"
                    loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Big bottle 1liter many together.jpeg')) ?>"
                    alt="Several one litre CLC camel milk bottles" loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Small 500ml many together.jpeg')) ?>"
                    alt="Several 500 ml CLC camel milk bottles" loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Big alone in house.jpeg')) ?>" alt="One litre CLC camel milk bottle"
                    loading="lazy">
            </div>

            <div class="gallery-photo">
                <img src="<?= h(imageUrl('Small alone in house.jpeg')) ?>" alt="500 ml CLC camel milk bottle"
                    loading="lazy">
            </div>

        </div>

    </section>


    <!-- INFORMATION -->

    <section class="information-strip">

        <div class="information-item">

            <h3>Produced in Agadez</h3>

            <p>
                Our cooperative is based in Tchibnitene,
                in the Agadez region of Niger.
            </p>

        </div>

        <div class="information-item">

            <h3>Two Bottle Sizes</h3>

            <p>
                Choose between our 500 ml and 1-litre
                camel milk bottles.
            </p>

        </div>

        <div class="information-item">

            <h3>Orders for Events</h3>

            <p>
                Contact CLC for larger quantities of camel milk
                for celebrations and special occasions.
            </p>

        </div>

    </section>


    <!-- FOOTER -->

    <footer>

        <img src="<?= h(imageUrl('Emblème hexagonal du lait de chamelle.png')) ?>" alt="CLC logo">

        <h3>COOPERATIVE LAIT DE CHAMELLE CLC</h3>

        <p>
            Tchibnitene, Agadez Region, Niger
        </p>

        <p class="contact-number">
            +227 99 94 15 72
        </p>

        <p>
            © <?= date('Y') ?> CLC. All rights reserved.
        </p>

    </footer>


    <script>

        const quoteModal = document.getElementById('quoteModal');
        const quoteForm = document.getElementById('quoteForm');

        function openQuoteForm() {

            if (!quoteModal) {
                return;
            }

            quoteModal.classList.add('show');

            document.body.style.overflow = 'hidden';

            const firstField = document.getElementById('quotePhone');

            if (firstField) {
                firstField.focus();
            }

        }

        function closeQuoteForm() {

            if (!quoteModal) {
                return;
            }

            quoteModal.classList.remove('show');

            document.body.style.overflow = '';

        }

        if (quoteModal) {

            quoteModal.addEventListener('click', function (event) {

                if (event.target === quoteModal) {
                    closeQuoteForm();
                }

            });

            document.addEventListener('keydown', function (event) {

                if (
                    event.key === 'Escape' &&
                    quoteModal.classList.contains('show')
                ) {
                    closeQuoteForm();
                }

            });

        }

        if (quoteForm) {

            quoteForm.addEventListener('submit', async function (event) {

                event.preventDefault();

                const form = this;

                const submitButton = form.querySelector('button[type="submit"]');

                const feedback = document.getElementById('quoteFeedback');

                feedback.style.display = 'block';

                feedback.style.color = '#24499b';

                feedback.textContent = 'Sending your request...';

                submitButton.disabled = true;

                submitButton.textContent = 'Sending...';

                try {

                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {

                        throw new Error(
                            result.message ||
                            'We could not send your request. Please try again.'
                        );

                    }

                    feedback.style.color = '#18794e';

                    feedback.textContent =
                        result.message ||
                        'Your request has been sent successfully.';

                    form.reset();

                } catch (error) {

                    feedback.style.color = '#b42318';

                    feedback.textContent =
                        error.message ||
                        'An error occurred. Please try again.';

                } finally {

                    submitButton.disabled = false;

                    submitButton.textContent = 'Send Quote Request';

                }

            });

        }

    </script>

</body>

</html>

/*
 * AI DECLARATION
 *
 * AI CONTRIBUTION: 30%
 * INDEPENDENT CONTRIBUTION: 70%
 *
 * AI-ASSISTED SECTIONS:
 * - Suggestions for server-side form validation and input handling.
 * - Assistance with CSRF protection and secure image upload checks.
 * - Styling suggestions for the product form, including layout,
 *   colours, typography and responsive design.
 * - Debugging assistance and code review.
 *
 * INDEPENDENTLY DEVELOPED:
 * - Definition of the product information required by the C.L.C.
 *   inventory system.
 * - Selection of product fields, including volume, price,
 *   stock, collection date and expiry date.
 * - Decisions about how products, categories and brands
 *   should be managed in the application.
 * - Integration of the page with the C.L.C. database and
 *   existing admin product management workflow.
 * - Project requirements, design decisions and testing.
 *

 */


<?php

require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

// Fetch active categories
$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM clc_categories
     WHERE status = 'active'
     ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

// Fetch active brands
$brands = $pdo->query(
    "SELECT brand_id, brand_name
     FROM clc_brands
     WHERE status = 'active'
     ORDER BY brand_name"
)->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        exit('Invalid request. Please refresh the page.');
    }

    // Collect form data
    $productName = trim($_POST['product_name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $brandId = (int) ($_POST['brand_id'] ?? 0);
    $description = trim($_POST['product_description'] ?? '');
    $volume = $_POST['volume_ml'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock_quantity'] ?? '0';
    $collectionDate = $_POST['collection_date'] ?? '';
    $expiryDate = $_POST['expiry_date'] ?? '';
    $storageInstructions = trim($_POST['storage_instructions'] ?? '');
    $status = $_POST['status'] ?? 'active';

    // Validate product information
    if ($productName === '' || strlen($productName) > 150) {
        $error = 'Enter a product name (maximum 150 characters).';

    } elseif (!ctype_digit((string) $volume) || (int) $volume <= 0) {
        $error = 'Enter a valid product volume in ml.';

    } elseif (!is_numeric($price) || (float) $price <= 0) {
        $error = 'Enter a valid price greater than zero.';

    } elseif (!ctype_digit((string) $stock) || (int) $stock < 0) {
        $error = 'Enter a valid stock quantity.';

    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Select a valid product status.';

    } else {

        // Check that the selected category is active
        $checkCategory = $pdo->prepare(
            "SELECT COUNT(*)
             FROM clc_categories
             WHERE category_id = ? AND status = 'active'"
        );

        $checkCategory->execute([$categoryId]);

        if (!$checkCategory->fetchColumn()) {
            $error = 'Please select a valid category.';
        }

        // Check that the selected brand is active
        if ($error === '') {

            $checkBrand = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM clc_brands
                 WHERE brand_id = ? AND status = 'active'"
            );

            $checkBrand->execute([$brandId]);

            if (!$checkBrand->fetchColumn()) {
                $error = 'Please select a valid brand.';
            }
        }

        // Validate dates
        if ($error === '' && $collectionDate !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $collectionDate);

            if (!$date || $date->format('Y-m-d') !== $collectionDate) {
                $error = 'Enter a valid collection date.';
            }
        }

        if ($error === '' && $expiryDate !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $expiryDate);

            if (!$date || $date->format('Y-m-d') !== $expiryDate) {
                $error = 'Enter a valid expiry date.';
            }
        }

        if (
            $error === '' &&
            $collectionDate !== '' &&
            $expiryDate !== '' &&
            $expiryDate < $collectionDate
        ) {
            $error = 'Expiry date cannot be earlier than collection date.';
        }
    }

    // Handle product image
    $imagePath = null;

    if (
        $error === '' &&
        isset($_FILES['product_image']) &&
        $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['product_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Image upload failed. Please try again.';

        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Image must be smaller than 5 MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($allowed[$mime]) ||
                getimagesize($file['tmp_name']) === false
            ) {
                $error = 'Only JPG, PNG and WebP images are allowed.';

            } else {

                $uploadDirectory = __DIR__ . '/../assets/uploads/products/';

                if (!is_dir($uploadDirectory)) {
                    if (
                        !mkdir($uploadDirectory, 0755, true) &&
                        !is_dir($uploadDirectory)
                    ) {
                        $error = 'Could not create the product image folder.';
                    }
                }

                if ($error === '') {

                    $filename = bin2hex(random_bytes(16))
                        . '.' . $allowed[$mime];

                    if (
                        move_uploaded_file(
                            $file['tmp_name'],
                            $uploadDirectory . $filename
                        )
                    ) {
                        $imagePath = 'assets/uploads/products/' . $filename;

                    } else {
                        $error = 'Could not save the uploaded image.';
                    }
                }
            }
        }
    }

    // Save product to database
    if ($error === '') {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO clc_products (
                    category_id,
                    brand_id,
                    product_name,
                    product_description,
                    volume_ml,
                    price,
                    stock_quantity,
                    collection_date,
                    expiry_date,
                    storage_instructions,
                    product_image,
                    status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )"
            );

            $stmt->execute([
                $categoryId,
                $brandId,
                $productName,
                $description !== '' ? $description : null,
                (int) $volume,
                $price,
                (int) $stock,
                $collectionDate !== '' ? $collectionDate : null,
                $expiryDate !== '' ? $expiryDate : null,
                $storageInstructions !== '' ? $storageInstructions : null,
                $imagePath,
                $status
            ]);

            header('Location: products.php?added=1');
            exit;

        } catch (PDOException $e) {

            // Remove uploaded image if database insertion fails
            if ($imagePath !== null) {
                @unlink(__DIR__ . '/../' . $imagePath);
            }

            error_log('Product insertion error: ' . $e->getMessage());

            $error = 'Could not save the product. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Add Product | C.L.C. Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px 20px;
            background: #F4F7FC;
            font-family: 'DM Sans', sans-serif;
            color: #26334A;
        }

        .container {
            max-width: 850px;
            margin: 0 auto;
            padding: 35px;
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(20, 39, 93, 0.07);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 22px;
            border-bottom: 1px solid #E8ECF3;
        }

        .header h1 {
            margin: 0;
            color: #14275D;
            font-family: 'Playfair Display', serif;
            font-size: 30px;
        }

        .header p {
            margin: 8px 0 0;
            color: #7B8495;
            font-size: 14px;
        }

        .logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
        }

        h2 {
            margin-top: 32px;
            padding-bottom: 12px;
            border-bottom: 1px solid #E8ECF3;
            color: #24499B;
            font-size: 17px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .field {
            min-width: 0;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #34415A;
            font-size: 13px;
            font-weight: 700;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #DCE2EC;
            border-radius: 8px;
            background: #FFFFFF;
            color: #26334A;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #4266B2;
            box-shadow: 0 0 0 3px rgba(66, 102, 178, 0.10);
        }

        textarea {
            min-height: 105px;
            resize: vertical;
        }

        .help {
            margin-top: 7px;
            color: #8A93A3;
            font-size: 12px;
            line-height: 1.6;
        }

        .error {
            margin-bottom: 22px;
            padding: 13px 15px;
            border: 1px solid #F2CACA;
            border-radius: 8px;
            background: #FFF0F0;
            color: #A52A2A;
            font-size: 14px;
        }

        .notice {
            padding: 15px;
            border: 1px solid #E8ECF3;
            border-radius: 8px;
            background: #F8FAFD;
            color: #647087;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 32px;
            padding-top: 22px;
            border-top: 1px solid #E8ECF3;
        }

        button,
        .back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 13px 22px;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        button {
            background: #24499B;
            color: white;
        }

        button:hover {
            background: #14275D;
        }

        .back {
            background: #EEF1F7;
            color: #48556D;
        }

        .back:hover {
            background: #E1E6F0;
        }

        @media (max-width: 600px) {

            body {
                padding: 15px 10px;
            }

            .container {
                padding: 22px 17px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

            .header h1 {
                font-size: 24px;
            }

            .actions {
                flex-direction: column;
                align-items: stretch;
            }

            button,
            .back {
                width: 100%;
            }
        }

    </style>
</head>

<body>

    <div class="container">

        <div class="header">

            <div>
                <h1>Add New Product</h1>
                <p>Add a new camel milk product to your inventory.</p>
            </div>

            <img
                class="logo"
                src="../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png?v=2"
                alt="C.L.C. Logo"
            >

        </div>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <?php if (count($categories) === 0 || count($brands) === 0): ?>

            <div class="notice">

                <?php if (count($categories) === 0): ?>
                    No active categories exist. Please create or activate a category first.
                    <br>
                <?php endif; ?>

                <?php if (count($brands) === 0): ?>
                    No active brands exist. Please create or activate a brand first.
                <?php endif; ?>

            </div>

            <a class="back" href="products.php">Back to Products</a>

        <?php else: ?>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>"
                >

                <h2>Product Information</h2>

                <div class="form-grid">

                    <div class="field full">
                        <label for="product_name">Product Name *</label>
                        <input
                            type="text"
                            id="product_name"
                            name="product_name"
                            maxlength="150"
                            required
                            placeholder="Enter product name"
                            value="<?= h($_POST['product_name'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="category_id">Category *</label>

                        <select id="category_id" name="category_id" required>
                            <option value="">Choose category</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['category_id'] ?>"
                                    <?= (($_POST['category_id'] ?? '') == $category['category_id']) ? 'selected' : '' ?>
                                >
                                    <?= h($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field">
                        <label for="brand_id">Brand *</label>

                        <select id="brand_id" name="brand_id" required>
                            <option value="">Choose brand</option>

                            <?php foreach ($brands as $brand): ?>
                                <option
                                    value="<?= (int) $brand['brand_id'] ?>"
                                    <?= (($_POST['brand_id'] ?? '') == $brand['brand_id']) ? 'selected' : '' ?>
                                >
                                    <?= h($brand['brand_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field full">
                        <label for="product_description">Product Description</label>

                        <textarea
                            id="product_description"
                            name="product_description"
                            placeholder="Describe the camel milk product..."
                        ><?= h($_POST['product_description'] ?? '') ?></textarea>
                    </div>

                </div>

                <h2>Product Details</h2>

                <div class="form-grid">

                    <div class="field">
                        <label for="volume_ml">Volume (ml) *</label>
                        <input
                            type="number"
                            id="volume_ml"
                            name="volume_ml"
                            min="1"
                            step="1"
                            required
                            placeholder="Example: 500"
                            value="<?= h($_POST['volume_ml'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="price">Price (FCFA) *</label>
                        <input
                            type="number"
                            id="price"
                            name="price"
                            min="0.01"
                            step="0.01"
                            required
                            placeholder="Enter price"
                            value="<?= h($_POST['price'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="stock_quantity">Stock Quantity *</label>
                        <input
                            type="number"
                            id="stock_quantity"
                            name="stock_quantity"
                            min="0"
                            step="1"
                            required
                            value="<?= h($_POST['stock_quantity'] ?? '0') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="status">Product Status *</label>
                        <select id="status" name="status" required>
                            <option
                                value="active"
                                <?= (($_POST['status'] ?? 'active') === 'active') ? 'selected' : '' ?>
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?= (($_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>
                            >
                                Inactive
                            </option>
                        </select>
                    </div>

                </div>

                <h2>Collection and Expiry</h2>

                <div class="form-grid">

                    <div class="field">
                        <label for="collection_date">Collection Date</label>
                        <input
                            type="date"
                            id="collection_date"
                            name="collection_date"
                            value="<?= h($_POST['collection_date'] ?? '') ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="expiry_date">Expiry Date</label>
                        <input
                            type="date"
                            id="expiry_date"
                            name="expiry_date"
                            value="<?= h($_POST['expiry_date'] ?? '') ?>"
                        >
                    </div>

                    <div class="field full">
                        <label for="storage_instructions">Storage Instructions</label>

                        <textarea
                            id="storage_instructions"
                            name="storage_instructions"
                            placeholder="Example: Keep refrigerated between 2°C and 4°C..."
                        ><?= h($_POST['storage_instructions'] ?? '') ?></textarea>
                    </div>

                </div>

                <h2>Product Image</h2>

                <div class="form-grid">

                    <div class="field full">
                        <label for="product_image">Upload Product Image</label>

                        <input
                            type="file"
                            id="product_image"
                            name="product_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <p class="help">
                            Accepted formats: JPG, PNG and WebP.
                            Maximum file size: 5 MB.
                        </p>
                    </div>

                </div>

                <div class="actions">

                    <button type="submit">
                        Save Product
                    </button>

                    <a class="back" href="products.php">
                        Cancel
                    </a>

                </div>

            </form>

        <?php endif; ?>

    </div>

</body>
</html>

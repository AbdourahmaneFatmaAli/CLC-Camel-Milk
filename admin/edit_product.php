
/*
 * AI DECLARATION
 *
 * AI CONTRIBUTION: 40%
 * INDEPENDENT CONTRIBUTION: 60%
 *
 * AI-ASSISTED SECTIONS:
 * - Suggestions for server-side validation of edited product information.
 * - Assistance with CSRF protection and secure database updates.
 * - Guidance on image upload validation and image file management.
 * - Debugging assistance and code review.
 * - Styling suggestions for the product editing interface,
 *   including form layout, typography, colours and responsive design.
 *
 * INDEPENDENTLY DEVELOPED:
 * - Definition of the product information that administrators
 *   need to edit in the C.L.C. inventory system.
 * - Decisions about product fields, categories, brands,
 *   stock, pricing and product status.
 * - Definition of how existing product images should be retained
 *   or replaced.
 * - Integration with the C.L.C. product database and admin workflow.
 * - Project requirements, design decisions and testing.
 */

<?php

require_once __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../pages/login/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId) {
    die('Invalid product ID.');
}

// Fetch the product
$stmt = $pdo->prepare(
    "SELECT * FROM clc_products WHERE product_id = ? LIMIT 1"
);
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die('Product not found.');
}

// Fetch active categories
$categoryStmt = $pdo->query(
    "SELECT category_id, category_name
     FROM clc_categories
     WHERE status = 'active'
     ORDER BY category_name"
);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active brands
$brandStmt = $pdo->query(
    "SELECT brand_id, brand_name
     FROM clc_brands
     WHERE status = 'active'
     ORDER BY brand_name"
);
$brands = $brandStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF protection
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Invalid security token. Please refresh the page and try again.');
    }

    // Collect form data
    $productName = trim($_POST['product_name'] ?? '');
    $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
    $brandId = filter_var($_POST['brand_id'] ?? '', FILTER_VALIDATE_INT);
    $description = trim($_POST['product_description'] ?? '');

    $volume = $_POST['volume_ml'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock_quantity'] ?? '';

    $collectionDate = $_POST['collection_date'] ?? '';
    $expiryDate = $_POST['expiry_date'] ?? '';

    $storageInstructions = trim($_POST['storage_instructions'] ?? '');
    $status = $_POST['status'] ?? '';

    // Validate product information
    if ($productName === '' || strlen($productName) > 150) {
        $errors[] = 'Enter a product name (maximum 150 characters).';
    }

    if ($categoryId === false || $categoryId <= 0) {
        $errors[] = 'Please select a valid category.';
    }

    if ($brandId === false || $brandId <= 0) {
        $errors[] = 'Please select a valid brand.';
    }

    if (!ctype_digit((string) $volume) || (int) $volume <= 0) {
        $errors[] = 'Enter a valid product volume in ml.';
    }

    if (!is_numeric($price) || (float) $price <= 0) {
        $errors[] = 'Enter a valid price greater than zero.';
    }

    if (!ctype_digit((string) $stock) || (int) $stock < 0) {
        $errors[] = 'Enter a valid stock quantity.';
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Select a valid product status.';
    }

    // Validate selected category
    if (empty($errors)) {
        $checkCategory = $pdo->prepare(
            "SELECT COUNT(*) FROM clc_categories
             WHERE category_id = ? AND status = 'active'"
        );
        $checkCategory->execute([$categoryId]);

        if (!$checkCategory->fetchColumn()) {
            $errors[] = 'The selected category is not available.';
        }
    }

    // Validate selected brand
    if (empty($errors)) {
        $checkBrand = $pdo->prepare(
            "SELECT COUNT(*) FROM clc_brands
             WHERE brand_id = ? AND status = 'active'"
        );
        $checkBrand->execute([$brandId]);

        if (!$checkBrand->fetchColumn()) {
            $errors[] = 'The selected brand is not available.';
        }
    }

    // Validate dates
    if ($collectionDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $collectionDate);

        if (!$date || $date->format('Y-m-d') !== $collectionDate) {
            $errors[] = 'Enter a valid collection date.';
        }
    }

    if ($expiryDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $expiryDate);

        if (!$date || $date->format('Y-m-d') !== $expiryDate) {
            $errors[] = 'Enter a valid expiry date.';
        }
    }

    if (
        $collectionDate !== '' &&
        $expiryDate !== '' &&
        $expiryDate < $collectionDate
    ) {
        $errors[] = 'Expiry date cannot be earlier than collection date.';
    }

    // Keep the existing image by default
    $imagePath = $product['product_image'];

    $newImageUploaded = false;

    // Handle a new image if provided
    if (
        isset($_FILES['product_image']) &&
        $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['product_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image.';

        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'The image must not be larger than 5 MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($allowedTypes[$mime]) ||
                getimagesize($file['tmp_name']) === false
            ) {
                $errors[] = 'Only JPG, PNG and WebP images are allowed.';

            } else {

                $uploadDirectory = __DIR__ . '/../assets/uploads/products/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    $errors[] = 'Could not create the product image folder.';

                } else {

                    $filename = bin2hex(random_bytes(16))
                        . '.' . $allowedTypes[$mime];

                    if (
                        move_uploaded_file(
                            $file['tmp_name'],
                            $uploadDirectory . $filename
                        )
                    ) {
                        $imagePath = 'assets/uploads/products/' . $filename;
                        $newImageUploaded = true;

                    } else {
                        $errors[] = 'Could not save the uploaded image.';
                    }
                }
            }
        }
    }

    // Update product
    if (empty($errors)) {

        try {

            $updateStmt = $pdo->prepare(
                "UPDATE clc_products SET
                    category_id = :category_id,
                    brand_id = :brand_id,
                    product_name = :product_name,
                    product_description = :product_description,
                    volume_ml = :volume_ml,
                    price = :price,
                    stock_quantity = :stock_quantity,
                    collection_date = :collection_date,
                    expiry_date = :expiry_date,
                    storage_instructions = :storage_instructions,
                    product_image = :product_image,
                    status = :status
                 WHERE product_id = :product_id"
            );

            $updateStmt->execute([
                ':category_id' => $categoryId,
                ':brand_id' => $brandId,
                ':product_name' => $productName,
                ':product_description' => $description !== '' ? $description : null,
                ':volume_ml' => (int) $volume,
                ':price' => $price,
                ':stock_quantity' => (int) $stock,
                ':collection_date' => $collectionDate !== '' ? $collectionDate : null,
                ':expiry_date' => $expiryDate !== '' ? $expiryDate : null,
                ':storage_instructions' => $storageInstructions !== '' ? $storageInstructions : null,
                ':product_image' => $imagePath,
                ':status' => $status,
                ':product_id' => $productId
            ]);

            // Delete old image only after successful update
            if (
                $newImageUploaded &&
                !empty($product['product_image'])
            ) {
                $oldImagePath = __DIR__ . '/../' . $product['product_image'];

                if (is_file($oldImagePath)) {
                    @unlink($oldImagePath);
                }
            }

            header('Location: products.php?updated=1');
            exit;

        } catch (PDOException $e) {

            // Remove new image if the database update fails
            if ($newImageUploaded) {
                @unlink(__DIR__ . '/../' . $imagePath);
            }

            error_log('Product update error: ' . $e->getMessage());

            $errors[] = 'Could not update the product. Please try again.';
        }
    }

    // Preserve submitted values after validation errors
    $product['product_name'] = $productName;
    $product['category_id'] = $categoryId;
    $product['brand_id'] = $brandId;
    $product['product_description'] = $description;
    $product['volume_ml'] = $volume;
    $product['price'] = $price;
    $product['stock_quantity'] = $stock;
    $product['collection_date'] = $collectionDate;
    $product['expiry_date'] = $expiryDate;
    $product['storage_instructions'] = $storageInstructions;
    $product['product_image'] = $imagePath;
    $product['status'] = $status;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Product | C.L.C. Admin</title>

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

        .current-image {
            display: block;
            max-width: 180px;
            max-height: 180px;
            margin: 10px 0 15px;
            border: 1px solid #E8ECF3;
            border-radius: 10px;
            object-fit: contain;
        }

        .errors {
            margin-bottom: 22px;
            padding: 13px 15px;
            border: 1px solid #F2CACA;
            border-radius: 8px;
            background: #FFF0F0;
            color: #A52A2A;
            font-size: 14px;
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
        .cancel {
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

        .cancel {
            background: #EEF1F7;
            color: #48556D;
        }

        .cancel:hover {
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
            .cancel {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <div>
                <h1>Edit Product</h1>
                <p>Update the details of your camel milk product.</p>
            </div>

            <img
                class="logo"
                src="../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png?v=2"
                alt="C.L.C. Logo"
            >
        </div>

        <?php if (!empty($errors)): ?>
                <div class="errors">
                    <strong>Please correct the following:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                                <li><?= h($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
        <?php endif; ?>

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
                        value="<?= h($product['product_name']) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Choose category</option>

                        <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['category_id'] ?>"
                                    <?= (string) $product['category_id'] === (string) $category['category_id'] ? 'selected' : '' ?>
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
                                    <?= (string) $product['brand_id'] === (string) $brand['brand_id'] ? 'selected' : '' ?>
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
                    ><?= h($product['product_description']) ?></textarea>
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
                        value="<?= h($product['volume_ml']) ?>"
                        required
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
                        value="<?= h($product['price']) ?>"
                        required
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
                        value="<?= h($product['stock_quantity']) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label for="status">Product Status *</label>
                    <select id="status" name="status" required>
                        <option
                            value="active"
                            <?= $product['status'] === 'active' ? 'selected' : '' ?>
                        >
                            Active
                        </option>

                        <option
                            value="inactive"
                            <?= $product['status'] === 'inactive' ? 'selected' : '' ?>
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
                        value="<?= h($product['collection_date']) ?>"
                    >
                </div>

                <div class="field">
                    <label for="expiry_date">Expiry Date</label>
                    <input
                        type="date"
                        id="expiry_date"
                        name="expiry_date"
                        value="<?= h($product['expiry_date']) ?>"
                    >
                </div>

                <div class="field full">
                    <label for="storage_instructions">Storage Instructions</label>
                    <textarea
                        id="storage_instructions"
                        name="storage_instructions"
                        placeholder="Enter product storage instructions..."
                    ><?= h($product['storage_instructions']) ?></textarea>
                </div>

            </div>

            <h2>Product Image</h2>

            <div class="form-grid">

                <div class="field full">

                    <label for="product_image">Product Image</label>

                    <?php if (!empty($product['product_image'])): ?>
                            <img
                                class="current-image"
                                src="../<?= h($product['product_image']) ?>"
                                alt="Current product image"
                            >
                    <?php else: ?>
                            <p class="help">No product image has been uploaded yet.</p>
                    <?php endif; ?>

                    <input
                        type="file"
                        id="product_image"
                        name="product_image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <p class="help">
                        Leave empty to keep the current image.
                        JPG, PNG or WebP. Maximum size: 5 MB.
                    </p>

                </div>

            </div>

            <div class="actions">

                <button type="submit">
                    Update Product
                </button>

                <a class="cancel" href="products.php">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</body>
</html>

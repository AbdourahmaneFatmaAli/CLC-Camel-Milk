/*
 * CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 55% Individual contribution
 * - 45% AI-assisted contribution
 *
 * Individual contribution:
 * - Defined the shopping cart requirements.
 * - Integrated cart functionality into the C.L.C. project.
 * - Reviewed and tested cart operations.
 * - implement adding, updating and removing cart items.

 * AI contribution:
 * - Assisted with developing the cart controller.
 * - Assisted with product stock validation.
 * - Helped implement database queries and CSRF protection.
 * - Assisted with customer and administrator session handling.
 */


<?php

require_once __DIR__ . '/../config/db.php';

class CartController
{
    private PDO $pdo;
    private int $userId;

    public function __construct()
    {
        global $pdo;

        $this->pdo = $pdo;

        // Support both customer and administrator sessions.
        if (!empty($_SESSION['customer_id'])) {
            $this->userId = (int) $_SESSION['customer_id'];
        } elseif (!empty($_SESSION['admin_id'])) {
            $this->userId = (int) $_SESSION['admin_id'];
        } else {
            $this->userId = 0;
        }
    }

    private function isLoggedIn(): bool
    {
        return $this->userId > 0;
    }

    private function validateCsrfToken(string $token): bool
    {
        return !empty($_SESSION['csrf_token'])
            && $token !== ''
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function getActiveCartId(): int
    {
        if (!$this->isLoggedIn()) {
            return 0;
        }

        $stmt = $this->pdo->prepare("
            SELECT cart_id
            FROM clc_cart
            WHERE user_id = :user_id
            ORDER BY cart_id DESC
            LIMIT 1
        ");

        $stmt->execute(['user_id' => $this->userId]);

        $cartId = $stmt->fetchColumn();

        if ($cartId) {
            return (int) $cartId;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO clc_cart (user_id)
            VALUES (:user_id)
        ");

        $stmt->execute(['user_id' => $this->userId]);

        return (int) $this->pdo->lastInsertId();
    }

    public function getCartDetails(): array
    {
        if (!$this->isLoggedIn()) {
            return [];
        }

        $cartId = $this->getActiveCartId();

        $stmt = $this->pdo->prepare("
            SELECT
                ci.cart_item_id,
                ci.quantity,
                p.product_id,
                p.product_name,
                p.volume_ml,
                p.price,
                p.product_image,
                p.stock_quantity,
                p.status,
                (p.price * ci.quantity) AS line_total
            FROM cart_items ci
            INNER JOIN clc_products p
                ON ci.product_id = p.product_id
            WHERE ci.cart_id = :cart_id
            ORDER BY ci.cart_item_id DESC
        ");

        $stmt->execute(['cart_id' => $cartId]);

        return $stmt->fetchAll();
    }

    public function addToCart($productId, $quantity, string $csrfToken)
    {
        if (!$this->isLoggedIn()) {
            return 'Please log in before adding products to your cart.';
        }

        if (!$this->validateCsrfToken($csrfToken)) {
            return 'Your session has expired. Please refresh the page and try again.';
        }

        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (!$productId || !$quantity || $quantity < 1) {
            return 'Please select a valid product and quantity.';
        }

        $stmt = $this->pdo->prepare("
            SELECT product_id, stock_quantity
            FROM clc_products
            WHERE product_id = :product_id
              AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute(['product_id' => $productId]);

        $product = $stmt->fetch();

        if (!$product) {
            return 'This product is not available.';
        }

        $stock = (int) $product['stock_quantity'];

        if ($stock < 1) {
            return 'This product is currently out of stock.';
        }

        $cartId = $this->getActiveCartId();

        $stmt = $this->pdo->prepare("
            SELECT cart_item_id, quantity
            FROM cart_items
            WHERE cart_id = :cart_id
              AND product_id = :product_id
            LIMIT 1
        ");

        $stmt->execute([
            'cart_id' => $cartId,
            'product_id' => $productId
        ]);

        $existingItem = $stmt->fetch();

        $newQuantity = $quantity;

        if ($existingItem) {
            $newQuantity += (int) $existingItem['quantity'];
        }

        if ($newQuantity > $stock) {
            return 'The requested quantity exceeds the available stock.';
        }

        if ($existingItem) {
            $stmt = $this->pdo->prepare("
                UPDATE cart_items
                SET quantity = :quantity
                WHERE cart_item_id = :cart_item_id
            ");

            $stmt->execute([
                'quantity' => $newQuantity,
                'cart_item_id' => $existingItem['cart_item_id']
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO cart_items (cart_id, product_id, quantity)
                VALUES (:cart_id, :product_id, :quantity)
            ");

            $stmt->execute([
                'cart_id' => $cartId,
                'product_id' => $productId,
                'quantity' => $quantity
            ]);
        }

        return true;
    }

    public function updateCartItem($cartItemId, $quantity, string $csrfToken)
    {
        if (!$this->isLoggedIn()) {
            return 'Please log in to update your cart.';
        }

        if (!$this->validateCsrfToken($csrfToken)) {
            return 'Your session has expired. Please refresh the page and try again.';
        }

        $cartItemId = filter_var($cartItemId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (!$cartItemId || !$quantity || $quantity < 1) {
            return 'Please enter a valid quantity.';
        }

        $cartId = $this->getActiveCartId();

        $stmt = $this->pdo->prepare("
            SELECT p.stock_quantity, p.status
            FROM cart_items ci
            INNER JOIN clc_products p
                ON ci.product_id = p.product_id
            WHERE ci.cart_item_id = :cart_item_id
              AND ci.cart_id = :cart_id
            LIMIT 1
        ");

        $stmt->execute([
            'cart_item_id' => $cartItemId,
            'cart_id' => $cartId
        ]);

        $item = $stmt->fetch();

        if (!$item) {
            return 'Cart item not found.';
        }

        if ($item['status'] !== 'active') {
            return 'This product is no longer available.';
        }

        if ($quantity > (int) $item['stock_quantity']) {
            return 'The requested quantity exceeds the available stock.';
        }

        $stmt = $this->pdo->prepare("
            UPDATE cart_items
            SET quantity = :quantity
            WHERE cart_item_id = :cart_item_id
              AND cart_id = :cart_id
        ");

        $stmt->execute([
            'quantity' => $quantity,
            'cart_item_id' => $cartItemId,
            'cart_id' => $cartId
        ]);

        return true;
    }

    public function removeCartItem($cartItemId, string $csrfToken)
    {
        if (!$this->isLoggedIn()) {
            return 'Please log in to update your cart.';
        }

        if (!$this->validateCsrfToken($csrfToken)) {
            return 'Your session has expired. Please refresh the page and try again.';
        }

        $cartItemId = filter_var($cartItemId, FILTER_VALIDATE_INT);

        if (!$cartItemId) {
            return 'Invalid cart item.';
        }

        $cartId = $this->getActiveCartId();

        $stmt = $this->pdo->prepare("
            DELETE FROM cart_items
            WHERE cart_item_id = :cart_item_id
              AND cart_id = :cart_id
        ");

        $stmt->execute([
            'cart_item_id' => $cartItemId,
            'cart_id' => $cartId
        ]);

        if ($stmt->rowCount() === 0) {
            return 'Cart item not found.';
        }

        return true;
    }
}

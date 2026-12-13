/*
 * CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 50% Individual contribution
 * - 50% AI-assisted contribution
 *
 * Individual contribution:
 * - Defined the C.L.C. checkout and payment requirements.
 * - Integrated checkout with the cart, orders and database.
 * - Selected EtranPay for payments in XOF.
 * - Reviewed and tested the checkout process.
 * - implement delivery validation and fee calculations.
 *
 * AI contribution:
 * - Assisted with developing checkout and order management logic.
 * - Assisted with database transactions and stock management.
 * - Helped integrate EtranPay payment initialization and verification.
 * - Assisted with CSRF protection and error handling.
 */

<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/EtranPayController.php';

class CheckoutController
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function validateCsrf($token)
    {
        return !empty($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function normalizeRegion($region)
    {
        $region = strtolower(trim((string) $region));

        return str_replace(
            ['é', 'è', 'ê', 'ë', ' ', '-', '_'],
            ['e', 'e', 'e', 'e', '', '', ''],
            $region
        );
    }

    private function isSupportedDeliveryArea($city, $region, $country)
    {
        $normalizedCity = $this->normalizeRegion($city);
        $normalizedRegion = $this->normalizeRegion($region);
        $normalizedCountry = strtolower(trim((string) $country));

        return $normalizedCountry === 'niger'
            && $normalizedRegion === 'agadez'
            && in_array(
                $normalizedCity,
                ['agadez', 'tchirozerine'],
                true
            );
    }

    public function getCustomerInformation()
    {
        if (empty($_SESSION['customer_id'])) {
            return [
                'full_name' => '',
                'phone' => ''
            ];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT full_name, phone
                FROM users
                WHERE user_id = ?
                  AND role = 'customer'
                LIMIT 1
            ");

            $stmt->execute([
                (int) $_SESSION['customer_id']
            ]);

            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$customer) {
                return [
                    'full_name' => '',
                    'phone' => ''
                ];
            }

            return [
                'full_name' => $customer['full_name'] ?? '',
                'phone' => $customer['phone'] ?? ''
            ];

        } catch (PDOException $e) {
            error_log(
                'C.L.C. customer information error: ' . $e->getMessage()
            );

            return [
                'full_name' => '',
                'phone' => ''
            ];
        }
    }

    private function getActiveCartId()
    {
        if (empty($_SESSION['customer_id'])) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT cart_id
            FROM clc_cart
            WHERE user_id = ?
            ORDER BY cart_id DESC
            LIMIT 1
        ");

        $stmt->execute([
            (int) $_SESSION['customer_id']
        ]);

        $cartId = $stmt->fetchColumn();

        return $cartId ? (int) $cartId : null;
    }

    private function getSelectedIds()
    {
        $ids = $_SESSION['selected_cart_item_ids'] ?? [];

        if (!is_array($ids)) {
            return [];
        }

        $validIds = [];

        foreach ($ids as $id) {
            $id = filter_var($id, FILTER_VALIDATE_INT);

            if ($id !== false && $id > 0) {
                $validIds[] = (int) $id;
            }
        }

        return array_values(array_unique($validIds));
    }

    private function getSelectedItems($cartId, $selectedIds, $lock = false)
    {
        if (!$cartId || empty($selectedIds)) {
            return [];
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($selectedIds), '?')
        );

        $sql = "
            SELECT
                ci.cart_item_id,
                ci.product_id,
                ci.quantity,
                p.product_name,
                p.volume_ml,
                p.price,
                p.stock_quantity,
                p.product_image,
                p.status,
                (p.price * ci.quantity) AS line_total
            FROM cart_items ci
            INNER JOIN clc_products p
                ON ci.product_id = p.product_id
            WHERE ci.cart_id = ?
              AND ci.cart_item_id IN ($placeholders)
              AND p.status = 'active'
            ORDER BY ci.cart_item_id DESC
        ";

        if ($lock) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute(
            array_merge([$cartId], $selectedIds)
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSelectedCartDetails()
    {
        $selectedIds = $this->getSelectedIds();
        $cartId = $this->getActiveCartId();

        if (!$cartId || empty($selectedIds)) {
            return [
                'items' => [],
                'summary' => [
                    'total_items' => 0,
                    'subtotal' => 0,
                    'total_volume_ml' => 0
                ]
            ];
        }

        $items = $this->getSelectedItems(
            $cartId,
            $selectedIds
        );

        $totalItems = 0;
        $subtotal = 0;
        $totalVolumeMl = 0;

        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $totalItems += $quantity;
            $subtotal += (float) $item['line_total'];
            $totalVolumeMl += (int) $item['volume_ml'] * $quantity;
        }

        return [
            'items' => $items,
            'summary' => [
                'total_items' => $totalItems,
                'subtotal' => $subtotal,
                'total_volume_ml' => $totalVolumeMl
            ]
        ];
    }

    public function getOrderHistory()
    {
        if (empty($_SESSION['customer_id'])) {
            return [];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    order_id,
                    order_number,
                    order_date,
                    total_amount,
                    order_status
                FROM clc_orders
                WHERE user_id = ?
                ORDER BY order_date DESC
            ");

            $stmt->execute([
                (int) $_SESSION['customer_id']
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log(
                'C.L.C. order history error: ' . $e->getMessage()
            );

            return [];
        }
    }

    public function placeOrder($data, $csrfToken)
    {
        if (!$this->validateCsrf($csrfToken)) {
            return [
                'success' => false,
                'message' => 'Your session has expired. Please refresh the page and try again.'
            ];
        }
        // Require acceptance of the Terms and Conditions and Privacy Policy.
        if (($data['accept_policies'] ?? '') !== '1') {
            return [
                'success' => false,
                'message' => 'Please read and accept the Terms and Conditions and Privacy Policy before placing your order.'
            ];
        }
        if (empty($_SESSION['customer_id'])) {
            return [
                'success' => false,
                'message' => 'Please log in before placing your order.'
            ];
        }

        $customerId = (int) $_SESSION['customer_id'];

        $customer = $this->getCustomerInformation();
        $customerName = trim($customer['full_name']);
        $deliveryPhone = trim($data['delivery_phone'] ?? '');

        if ($customerName === '') {
            return [
                'success' => false,
                'message' => 'Your account name could not be retrieved. Please update your profile.'
            ];
        }

        if ($deliveryPhone === '') {
            return [
                'success' => false,
                'message' => 'Please provide a delivery phone number.'
            ];
        }

        if (strlen($deliveryPhone) > 30) {
            return [
                'success' => false,
                'message' => 'Your phone number is too long.'
            ];
        }

        $cartId = $this->getActiveCartId();
        $selectedIds = $this->getSelectedIds();

        if (!$cartId || empty($selectedIds)) {
            return [
                'success' => false,
                'message' => 'No products have been selected. Please return to your cart.'
            ];
        }

        // The checkout collects town, region and country only.
        // Street address is not collected in the current version.

        $city = trim($data['city'] ?? '');

        $country = trim(
            $data['delivery_country']
            ?? $data['country']
            ?? 'Niger'
        );

        // C.L.C. currently supports delivery in Agadez region only.
        $region = 'Agadez';

        $paymentMethod = trim(
            $data['payment_method'] ?? 'EtranPay'
        );

        if ($city === '' || $country === '') {
            return [
                'success' => false,
                'message' => 'Please select your town and provide your country.'
            ];
        }

        if (
            strlen($city) > 100 ||
            strlen($country) > 100
        ) {
            return [
                'success' => false,
                'message' => 'Some delivery details are too long. Please check and try again.'
            ];
        }

        if (!$this->isSupportedDeliveryArea($city, $region, $country)) {
            return [
                'success' => false,
                'message' => 'Online checkout is currently available only in Agadez and Tchirozérine, Niger. Please contact C.L.C. on WhatsApp to discuss delivery availability and shipping costs for your location.'
            ];
        }

        if ($paymentMethod !== 'EtranPay') {
            return [
                'success' => false,
                'message' => 'Please select EtranPay as your payment method.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $items = $this->getSelectedItems(
                $cartId,
                $selectedIds,
                true
            );

            if (count($items) !== count($selectedIds)) {
                throw new RuntimeException(
                    'Some selected products are no longer available. Please return to your cart.'
                );
            }

            $subtotal = 0;
            $totalVolumeMl = 0;

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                $stock = (int) $item['stock_quantity'];
                $price = (float) $item['price'];
                $volumeMl = (int) $item['volume_ml'];

                if ($quantity <= 0 || $volumeMl <= 0) {
                    throw new RuntimeException(
                        'A selected product has an invalid quantity or volume.'
                    );
                }

                if ($stock < $quantity) {
                    throw new RuntimeException(
                        'There is not enough stock for ' .
                        $item['product_name'] .
                        '. Please update your cart.'
                    );
                }

                if ($price <= 0) {
                    throw new RuntimeException(
                        'A selected product has an invalid price.'
                    );
                }

                $subtotal += $price * $quantity;
                $totalVolumeMl += $volumeMl * $quantity;
            }

            // Delivery is free for orders of 3 litres or more.
            $deliveryFee = $totalVolumeMl >= 3000 ? 0 : 500;

            $totalAmount = $subtotal + $deliveryFee;

            // Save the customer's delivery location.
            // The street address column allows NULL.
            $addressStmt = $this->pdo->prepare("
                INSERT INTO addresses (
                    user_id,
                    country,
                    city,
                    region,
                    street_address
                ) VALUES (?, ?, ?, ?, NULL)
            ");

            $addressStmt->execute([
                $customerId,
                $country,
                $city,
                $region
            ]);

            $addressId = (int) $this->pdo->lastInsertId();

            $orderNumber = 'CLC'
                . date('ymd')
                . strtoupper(bin2hex(random_bytes(3)));

            $orderStmt = $this->pdo->prepare("
                INSERT INTO clc_orders (
                    user_id,
                    address_id,
                    order_number,
                    total_amount,
                    delivery_fee,
                    order_status
                ) VALUES (?, ?, ?, ?, ?, 'pending')
            ");

            $orderStmt->execute([
                $customerId,
                $addressId,
                $orderNumber,
                $totalAmount,
                $deliveryFee
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            // Record the customer's acceptance of both policies.
// This runs inside the order transaction.
            $policyStmt = $this->pdo->prepare("
    INSERT INTO order_policy_acceptances (
        order_id,
        user_id,
        terms_version,
        privacy_version
    ) VALUES (?, ?, ?, ?)
");

            $policyStmt->execute([
                $orderId,
                $customerId,
                '1.0',
                '1.0'
            ]);


            // delivery_address is NOT NULL in the database.
            // Store the selected town and region in this column.
            $deliveryLocation = $city . ', ' . $region;

            $deliveryStmt = $this->pdo->prepare("
                INSERT INTO deliveries (
                    order_id,
                    delivery_name,
                    delivery_phone,
                    delivery_address,
                    delivery_country,
                    delivery_status
                ) VALUES (?, ?, ?, ?, ?, 'pending')
            ");

            $deliveryStmt->execute([
                $orderId,
                $customerName,
                $deliveryPhone,
                $deliveryLocation,
                $country
            ]);

            $itemStmt = $this->pdo->prepare("
                INSERT INTO order_items (
                    order_id,
                    product_id,
                    quantity,
                    unit_price,
                    subtotal
                ) VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                $unitPrice = (float) $item['price'];
                $lineTotal = $unitPrice * $quantity;

                $itemStmt->execute([
                    $orderId,
                    (int) $item['product_id'],
                    $quantity,
                    $unitPrice,
                    $lineTotal
                ]);
            }

            $paymentStmt = $this->pdo->prepare("
                INSERT INTO payments (
                    order_id,
                    payment_method,
                    amount,
                    currency,
                    payment_status
                ) VALUES (?, 'EtranPay', ?, 'XOF', 'pending')
            ");

            $paymentStmt->execute([
                $orderId,
                $totalAmount
            ]);

            $placeholders = implode(
                ',',
                array_fill(0, count($selectedIds), '?')
            );

            $deleteStmt = $this->pdo->prepare("
                DELETE FROM cart_items
                WHERE cart_id = ?
                  AND cart_item_id IN ($placeholders)
            ");

            $deleteStmt->execute(
                array_merge([$cartId], $selectedIds)
            );

            $this->pdo->commit();

            unset($_SESSION['selected_cart_item_ids']);

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'message' => 'Your C.L.C. order has been created.'
            ];

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'C.L.C. checkout error: ' . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'We could not complete your order. Please try again.'
            ];
        }
    }

    public function initializeEtranPayPayment($orderId)
    {
        if (empty($_SESSION['customer_id'])) {
            return 'Please log in before making payment.';
        }

        $customerId = (int) $_SESSION['customer_id'];
        $orderId = (int) $orderId;

        if ($orderId <= 0) {
            return 'Invalid order.';
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    o.order_id,
                    o.order_number,
                    o.total_amount,
                    o.order_status,
                    p.payment_id,
                    p.amount,
                    p.currency,
                    p.payment_status,
                    p.transaction_reference
                FROM clc_orders o
                INNER JOIN payments p
                    ON p.order_id = o.order_id
                WHERE o.order_id = ?
                  AND o.user_id = ?
                  AND p.payment_method = 'EtranPay'
                LIMIT 1
            ");

            $stmt->execute([
                $orderId,
                $customerId
            ]);

            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                return 'We could not find this order or its EtranPay payment.';
            }

            if ($payment['payment_status'] === 'successful') {
                return 'This order has already been paid.';
            }

            if ($payment['payment_status'] !== 'pending') {
                return 'This payment is no longer available.';
            }

            if ($payment['order_status'] !== 'pending') {
                return 'This order is not available for payment.';
            }

            if (
                $payment['currency'] !== 'XOF' ||
                (float) $payment['amount'] <= 0 ||
                abs(
                    (float) $payment['amount'] -
                    (float) $payment['total_amount']
                ) > 0.001
            ) {
                return 'The order amount or currency is invalid.';
            }

            if (!empty($payment['transaction_reference'])) {
                return 'A payment transaction already exists for this order. Please contact support if you need a new payment link.';
            }

            $etranpay = new EtranPayController();

            $result = $etranpay->createTransaction(
                (float) $payment['amount'],
                'C.L.C. Order ' . $payment['order_number'],
                (string) $payment['order_id']
            );

            if (
                empty($result['success']) ||
                empty($result['payment_url']) ||
                empty($result['transaction_code'])
            ) {
                return 'EtranPay could not create the payment transaction.';
            }

            $update = $this->pdo->prepare("
                UPDATE payments
                SET transaction_reference = ?
                WHERE payment_id = ?
                  AND payment_status = 'pending'
                  AND transaction_reference IS NULL
            ");

            $update->execute([
                $result['transaction_code'],
                (int) $payment['payment_id']
            ]);

            if ($update->rowCount() !== 1) {
                error_log(
                    'C.L.C. could not save EtranPay transaction code for order ' .
                    $orderId
                );

                return 'The payment was created, but we could not link it to your order. Please contact support before trying again.';
            }

            return [
                'success' => true,
                'authorization_url' => $result['payment_url'],
                'reference' => $result['transaction_code'],
                'order_id' => (int) $payment['order_id']
            ];

        } catch (Throwable $e) {
            error_log(
                'C.L.C. EtranPay initialization error: ' .
                $e->getMessage()
            );

            return 'Something went wrong while starting your EtranPay payment. Please try again.';
        }
    }

    public function verifyEtranPayPayment($orderId)
    {
        if (empty($_SESSION['customer_id'])) {
            return 'Please log in to verify your payment.';
        }

        $customerId = (int) $_SESSION['customer_id'];
        $orderId = (int) $orderId;

        if ($orderId <= 0) {
            return 'Invalid order.';
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    p.payment_id,
                    p.order_id,
                    p.amount,
                    p.currency,
                    p.payment_status,
                    p.transaction_reference,
                    o.order_number,
                    o.total_amount,
                    o.order_status
                FROM payments p
                INNER JOIN clc_orders o
                    ON o.order_id = p.order_id
                WHERE p.order_id = ?
                  AND o.user_id = ?
                  AND p.payment_method = 'EtranPay'
                LIMIT 1
            ");

            $stmt->execute([
                $orderId,
                $customerId
            ]);

            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                return 'We could not find an EtranPay payment for this order.';
            }

            if ($payment['payment_status'] === 'successful') {
                return [
                    'success' => true,
                    'order_id' => (int) $payment['order_id'],
                    'order_number' => $payment['order_number']
                ];
            }

            if ($payment['payment_status'] !== 'pending') {
                return 'This payment is no longer pending.';
            }

            $transactionCode = $payment['transaction_reference'];

            if (empty($transactionCode)) {
                return 'The EtranPay transaction reference is missing.';
            }

            if (!function_exists('curl_init')) {
                return 'Payment verification is unavailable. Please enable PHP cURL.';
            }

            $etranpay = new EtranPayController();
            $token = $etranpay->getAccessToken();

            $url = rtrim(ETRANPAY_API_BASE_URL, '/') .
                '/transactions/' .
                rawurlencode($transactionCode);

            $ch = curl_init($url);

            curl_setopt_array($ch, [
                CURLOPT_HTTPGET => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $token,
                    'Accept: application/json'
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ]);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = (int) curl_getinfo(
                $ch,
                CURLINFO_HTTP_CODE
            );

            curl_close($ch);

            if ($response === false) {
                error_log(
                    'EtranPay verification connection error: ' .
                    $curlError
                );

                return 'Could not contact EtranPay. Please try again.';
            }

            $transaction = json_decode($response, true);

            if (
                $httpCode < 200 ||
                $httpCode >= 300 ||
                !is_array($transaction)
            ) {
                error_log(
                    'EtranPay verification failed. HTTP ' .
                    $httpCode . ': ' . $response
                );

                return 'EtranPay could not retrieve this transaction. Please try again.';
            }

            // EtranPay returns "code", not "transactionCode".
            $returnedCode = $transaction['code'] ?? '';

            // EtranPay returns "statusCode", not "status".
            $status = strtoupper(
                (string) ($transaction['statusCode'] ?? '')
            );

            // The transaction amount represents the merchant amount.
            // Customer fees are separate in EtranPay's response.
            $paidAmount = $transaction['amount']['value'] ?? null;

            $paidCurrency =
                $transaction['amount']['currencyIsoCode'] ?? '';

            $returnedOrderId = $transaction['orderId'] ?? null;

            // Verify the transaction reference.
            if (
                !is_string($returnedCode) ||
                !hash_equals($transactionCode, $returnedCode)
            ) {
                return 'The transaction reference does not match your order.';
            }

            // Verify that the transaction belongs to this order.
            if (
                $returnedOrderId === null ||
                (string) $returnedOrderId !== (string) $orderId
            ) {
                return 'The EtranPay transaction does not belong to this order.';
            }

            // Verify payment status.
            if ($status !== 'PAID') {
                return 'EtranPay has not confirmed this payment as successful yet. Current status: ' .
                    ($status !== '' ? $status : 'Unknown') . '.';
            }

            // Verify the merchant amount and currency.
            if (
                $paidAmount === null ||
                !is_numeric($paidAmount) ||
                abs(
                    (float) $paidAmount -
                    (float) $payment['amount']
                ) > 0.001 ||
                $paidCurrency !== 'XOF' ||
                $payment['currency'] !== 'XOF' ||
                abs(
                    (float) $payment['amount'] -
                    (float) $payment['total_amount']
                ) > 0.001
            ) {
                error_log(
                    'C.L.C. EtranPay amount or currency mismatch for order ' .
                    $payment['order_number']
                );

                return 'The EtranPay payment amount or currency does not match your order.';
            }

            $this->pdo->beginTransaction();

            $lockStmt = $this->pdo->prepare("
                SELECT
                    p.payment_status,
                    o.order_status
                FROM payments p
                INNER JOIN clc_orders o
                    ON o.order_id = p.order_id
                WHERE p.payment_id = ?
                FOR UPDATE
            ");

            $lockStmt->execute([
                (int) $payment['payment_id']
            ]);

            $lockedPayment = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if (!$lockedPayment) {
                throw new RuntimeException(
                    'The payment record could not be locked.'
                );
            }

            if ($lockedPayment['payment_status'] === 'successful') {
                $this->pdo->commit();

                return [
                    'success' => true,
                    'order_id' => $orderId,
                    'order_number' => $payment['order_number']
                ];
            }

            if (
                $lockedPayment['payment_status'] !== 'pending' ||
                $lockedPayment['order_status'] !== 'pending'
            ) {
                throw new RuntimeException(
                    'This order is no longer available for payment.'
                );
            }

            $orderItemsStmt = $this->pdo->prepare("
                SELECT product_id, quantity
                FROM order_items
                WHERE order_id = ?
                FOR UPDATE
            ");

            $orderItemsStmt->execute([$orderId]);

            $orderItems = $orderItemsStmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            if (empty($orderItems)) {
                throw new RuntimeException(
                    'No products were found for this order.'
                );
            }

            $stockStmt = $this->pdo->prepare("
                UPDATE clc_products
                SET stock_quantity = stock_quantity - ?
                WHERE product_id = ?
                  AND stock_quantity >= ?
            ");

            foreach ($orderItems as $item) {
                $quantity = (int) $item['quantity'];
                $productId = (int) $item['product_id'];

                if ($quantity <= 0 || $productId <= 0) {
                    throw new RuntimeException(
                        'Invalid product quantity in this order.'
                    );
                }

                $stockStmt->execute([
                    $quantity,
                    $productId,
                    $quantity
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'There is not enough stock to complete this order.'
                    );
                }
            }

            $updateOrder = $this->pdo->prepare("
                UPDATE clc_orders
                SET order_status = 'confirmed'
                WHERE order_id = ?
                  AND user_id = ?
                  AND order_status = 'pending'
            ");

            $updateOrder->execute([
                $orderId,
                $customerId
            ]);

            if ($updateOrder->rowCount() !== 1) {
                throw new RuntimeException(
                    'The order could not be confirmed.'
                );
            }

            $updatePayment = $this->pdo->prepare("
                UPDATE payments
                SET payment_status = 'successful',
                    payment_date = NOW()
                WHERE payment_id = ?
                  AND payment_status = 'pending'
            ");

            $updatePayment->execute([
                (int) $payment['payment_id']
            ]);

            if ($updatePayment->rowCount() !== 1) {
                throw new RuntimeException(
                    'The payment status could not be updated.'
                );
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $payment['order_number']
            ];

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'C.L.C. EtranPay verification error: ' .
                $e->getMessage()
            );

            return 'We could not verify your payment. If money was deducted, please do not pay again until your order status is checked.';
        }
    }
}

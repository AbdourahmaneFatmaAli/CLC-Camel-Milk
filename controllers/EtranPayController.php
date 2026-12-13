/*
 * CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 60% Individual contribution
 * - 30% AI-assisted contribution
 *
 * Individual contribution:
 * - Selected and integrated EtranPay as the payment provider.
 * - Connected the controller to the C.L.C. checkout process.
 * - Configured the payment requirements for the project.
 * - Reviewed and tested the payment integration.
 * - implementED EtranPay API communication.
 * - Developped authentication and access token handling.
 *
 * AI contribution:
 * - Assisted with creating payment transactions.
 * - Helped retrieve transaction details.
 * - Assisted with error handling and secure API requests.
 */


<?php

require_once __DIR__ . '/../config/etranpay.php';

class EtranPayController
{
    public function getAccessToken()
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'PHP cURL is not enabled.'
            );
        }

        if (
            ETRANPAY_CLIENT_ID === '' ||
            ETRANPAY_CLIENT_SECRET === ''
        ) {
            throw new RuntimeException(
                'EtranPay API credentials are missing.'
            );
        }

        $ch = curl_init(ETRANPAY_TOKEN_URL);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => ETRANPAY_CLIENT_ID,
                'client_secret' => ETRANPAY_CLIENT_SECRET
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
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
                'EtranPay authentication error: ' . $curlError
            );

            throw new RuntimeException(
                'Could not connect to EtranPay authentication service.'
            );
        }

        $result = json_decode($response, true);

        if (
            $httpCode < 200 ||
            $httpCode >= 300 ||
            empty($result['access_token'])
        ) {
            error_log(
                'EtranPay authentication failed. HTTP ' .
                $httpCode . ': ' . $response
            );

            throw new RuntimeException(
                'EtranPay authentication failed. Please check your API credentials.'
            );
        }

        return $result['access_token'];
    }

    public function createTransaction(
        $amount,
        $description,
        $orderId
    ) {
        $amount = (float) $amount;

        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'The payment amount must be greater than zero.'
            );
        }

        if (trim($description) === '') {
            throw new InvalidArgumentException(
                'A payment description is required.'
            );
        }

        if (trim((string) $orderId) === '') {
            throw new InvalidArgumentException(
                'An order ID is required.'
            );
        }

        $token = $this->getAccessToken();

        $returnUrl = ETRANPAY_RETURN_URL .
            '?order_id=' . urlencode((string) $orderId);

        $cancelUrl = ETRANPAY_CANCEL_URL .
            '?order_id=' . urlencode((string) $orderId);

        $payload = [
            'amount' => $amount,
            'description' => $description,
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl,
            'expiresIn' => '1Hour',
            'orderId' => (string) $orderId
        ];

        $ch = curl_init(
            ETRANPAY_API_BASE_URL . '/transactions'
        );

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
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
                'EtranPay transaction error: ' . $curlError
            );

            throw new RuntimeException(
                'Could not connect to EtranPay.'
            );
        }

        $result = json_decode($response, true);

        if (
            $httpCode !== 201 ||
            empty($result['paymentUrl']) ||
            empty($result['transactionCode'])
        ) {
            error_log(
                'EtranPay transaction creation failed. HTTP ' .
                $httpCode . ': ' . $response
            );

            throw new RuntimeException(
                'EtranPay could not create the payment transaction.'
            );
        }

        return [
            'success' => true,
            'payment_url' => $result['paymentUrl'],
            'transaction_code' => $result['transactionCode'],
            'code_link' => $result['codeLink'] ?? null
        ];
    }

    public function getTransaction($transactionCode)
    {
        $transactionCode = trim((string) $transactionCode);

        if ($transactionCode === '') {
            throw new InvalidArgumentException(
                'The EtranPay transaction code is missing.'
            );
        }

        $token = $this->getAccessToken();

        $url = ETRANPAY_API_BASE_URL .
            '/transactions/' . rawurlencode($transactionCode);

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

            throw new RuntimeException(
                'Could not connect to EtranPay to verify the payment.'
            );
        }

        $result = json_decode($response, true);

        if (
            $httpCode !== 200 ||
            !is_array($result)
        ) {
            error_log(
                'EtranPay transaction lookup failed. HTTP ' .
                $httpCode . ': ' . $response
            );

            throw new RuntimeException(
                'EtranPay could not retrieve the transaction details.'
            );
        }

        return $result;
    }
}

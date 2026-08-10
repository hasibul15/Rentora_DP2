<?php

function notify_admin_of_kyc_submission(array $user): void
{
    $recipient = env('ADMIN_KYC_EMAIL');

    if (!$recipient || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
        return;
    }

    $subject = 'Rentora: New KYC submission';
    $reviewUrl = url('admin/kyc-submissions.php');
    $message = "A new KYC submission needs review.\n\n"
        ."User: {$user['full_name']}\n"
        ."Account email: {$user['email']}\n\n"
        ."Review it securely in the Rentora admin dashboard:\n{$reviewUrl}\n";
    $from = env('MAIL_FROM', 'no-reply@rentora.local');
    $headers = "From: Rentora <{$from}>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $sent = @mail($recipient, $subject, $message, $headers);
    audit('kyc_admin_notification', (int) $user['id'], ['email_sent' => $sent]);
}

function sslcommerz_start(array $booking, array $renter): string
{
    $storeId = env('SSL_STORE_ID');
    $storePassword = env('SSL_STORE_PASSWORD');

    if ($storeId === '' || $storePassword === '') {
        throw new RuntimeException('SSLCommerz credentials are missing. Add SSL_STORE_ID and SSL_STORE_PASSWORD to .env.');
    }

    if (!in_array($booking['status'], ['accepted', 'payment_due'], true)) {
        throw new RuntimeException('This booking is not ready for advance payment.');
    }

    $transactionId = sslcommerz_transaction_id((int) $booking['id']);
    $amount = number_format((float) $booking['advance_amount'], 2, '.', '');
    $isSandbox = sslcommerz_is_sandbox();
    $endpoint = $isSandbox
        ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
        : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

    $payload = [
        'store_id' => $storeId,
        'store_passwd' => $storePassword,
        'total_amount' => $amount,
        'currency' => 'BDT',
        'tran_id' => $transactionId,
        'success_url' => url('payment-success.php'),
        'fail_url' => url('payment-failed.php'),
        'cancel_url' => url('payment-cancelled.php'),
        'ipn_url' => url('sslcommerz-ipn.php'),
        'cus_name' => $renter['full_name'],
        'cus_email' => $renter['email'],
        'cus_add1' => 'Bangladesh',
        'cus_city' => 'Dhaka',
        'cus_postcode' => '1000',
        'cus_country' => 'Bangladesh',
        'cus_phone' => $renter['phone'],
        'shipping_method' => 'NO',
        'product_name' => 'Rentora property booking advance',
        'product_category' => 'Rental service',
        'product_profile' => 'general',
        'value_a' => (string) $booking['id'],
    ];

    $response = sslcommerz_http_request($endpoint, $payload, 'POST');

    if (($response['status'] ?? '') !== 'SUCCESS' || empty($response['GatewayPageURL'])) {
        $reason = $response['failedreason'] ?? 'The payment session could not be created.';
        audit('sslcommerz_session_failed', (int) $renter['id'], [
            'booking_id' => (int) $booking['id'],
            'reason' => $reason,
        ]);
        throw new RuntimeException('SSLCommerz could not start the payment: '.$reason);
    }

    db()->beginTransaction();

    try {
        $payment = db()->prepare(
            "INSERT INTO payments (booking_id, gateway_transaction_id, amount, status, raw_response)
             VALUES (?, ?, ?, 'initiated', ?)
             ON DUPLICATE KEY UPDATE
                gateway_transaction_id = VALUES(gateway_transaction_id),
                amount = VALUES(amount),
                status = 'initiated',
                raw_response = VALUES(raw_response),
                paid_at = NULL"
        );
        $payment->execute([
            $booking['id'],
            $transactionId,
            $amount,
            json_encode($response, JSON_THROW_ON_ERROR),
        ]);

        db()->prepare("UPDATE bookings SET status = 'payment_due' WHERE id = ?")
            ->execute([$booking['id']]);

        audit('sslcommerz_session_created', (int) $renter['id'], [
            'booking_id' => (int) $booking['id'],
            'transaction_id' => $transactionId,
            'sandbox' => $isSandbox,
        ]);
        db()->commit();
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        throw $exception;
    }

    return (string) $response['GatewayPageURL'];
}

function sslcommerz_is_sandbox(): bool
{
    $value = strtolower(env('SSL_SANDBOX', env('SSLCOMMERZ_IS_SANDBOX', 'true')));

    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

function sslcommerz_transaction_id(int $bookingId): string
{
    return 'RNT'.strtoupper(substr(hash('sha256', $bookingId.'|'.microtime(true).'|'.random_bytes(16)), 0, 27));
}

function sslcommerz_http_request(string $endpoint, array $data, string $method = 'GET'): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('cURL must be enabled in PHP to use SSLCommerz.');
    }

    $url = $endpoint;
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
    } else {
        $url .= '?'.http_build_query($data);
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $error = curl_error($curl);
    $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($body === false) {
        throw new RuntimeException('Could not contact SSLCommerz: '.$error);
    }

    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
        throw new RuntimeException('SSLCommerz returned an invalid response (HTTP '.$statusCode.').');
    }

    return $decoded;
}

function sslcommerz_validate_payment(string $validationId): array
{
    if ($validationId === '') {
        throw new RuntimeException('SSLCommerz did not provide a validation ID.');
    }

    $endpoint = sslcommerz_is_sandbox()
        ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
        : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';

    return sslcommerz_http_request($endpoint, [
        'val_id' => $validationId,
        'store_id' => env('SSL_STORE_ID'),
        'store_passwd' => env('SSL_STORE_PASSWORD'),
        'format' => 'json',
        'v' => '1',
    ]);
}

function sslcommerz_finalize_payment(array $callback): array
{
    $validated = sslcommerz_validate_payment((string) ($callback['val_id'] ?? ''));
    $transactionId = (string) ($validated['tran_id'] ?? '');
    $status = strtoupper((string) ($validated['status'] ?? ''));

    if (!in_array($status, ['VALID', 'VALIDATED'], true) || $transactionId === '') {
        throw new RuntimeException('SSLCommerz could not validate this payment.');
    }

    db()->beginTransaction();

    try {
        $statement = db()->prepare(
            'SELECT payment.*, booking.status AS booking_status, booking.advance_amount, booking.renter_id
             FROM payments payment
             JOIN bookings booking ON booking.id = payment.booking_id
             WHERE payment.gateway_transaction_id = ?
             FOR UPDATE'
        );
        $statement->execute([$transactionId]);
        $payment = $statement->fetch();

        if (!$payment) {
            throw new RuntimeException('The SSLCommerz transaction does not match a Rentora booking.');
        }

        $expectedAmount = number_format((float) $payment['advance_amount'], 2, '.', '');
        $receivedAmount = number_format((float) ($validated['amount'] ?? 0), 2, '.', '');
        $currency = strtoupper((string) ($validated['currency'] ?? ''));

        if ($expectedAmount !== $receivedAmount || $currency !== 'BDT') {
            throw new RuntimeException('Payment validation failed because the amount or currency did not match the booking.');
        }

        if ($payment['status'] !== 'paid') {
            db()->prepare(
                "UPDATE payments
                 SET status = 'paid', paid_at = NOW(), raw_response = ?
                 WHERE id = ?"
            )->execute([json_encode($validated, JSON_THROW_ON_ERROR), $payment['id']]);

            db()->prepare(
                "UPDATE bookings
                 SET status = 'paid_held', paid_at = NOW(), release_at = DATE_ADD(NOW(), INTERVAL ".ADVANCE_HOLD_MINUTES." MINUTE)
                 WHERE id = ?"
            )->execute([$payment['booking_id']]);

            audit('sslcommerz_payment_validated', (int) $payment['renter_id'], [
                'booking_id' => (int) $payment['booking_id'],
                'transaction_id' => $transactionId,
                'gateway' => $validated['card_type'] ?? null,
            ]);
        }

        db()->commit();

        return $payment;
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        throw $exception;
    }
}

function sslcommerz_record_unsuccessful_payment(array $callback): void
{
    $transactionId = (string) ($callback['tran_id'] ?? '');

    if ($transactionId === '') {
        return;
    }

    db()->prepare(
        "UPDATE payments
         SET status = 'failed', raw_response = ?
         WHERE gateway_transaction_id = ? AND status = 'initiated'"
    )->execute([json_encode($callback), $transactionId]);
}

function bkash_disburse(array $payout, array $owner): array
{
    if (!env('BKASH_APP_KEY')) {
        return ['status' => 'queued', 'reference' => null];
    }

    throw new RuntimeException('bKash is configured but its approved disbursement endpoint has not yet been added.');
}

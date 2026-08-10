<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';

http_response_code(200);
header('Content-Type: text/plain; charset=UTF-8');

try {
    sslcommerz_finalize_payment($_POST);
    echo 'IPN received and payment validated.';
} catch (Throwable $exception) {
    audit('sslcommerz_ipn_failed', null, [
        'transaction_id' => $_POST['tran_id'] ?? null,
        'reason' => $exception->getMessage(),
    ]);
    echo 'IPN received.';
}

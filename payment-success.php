<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';

$success = false;
$message = 'We could not confirm this payment.';

try {
    sslcommerz_finalize_payment($_POST);
    $success = true;
    $message = 'Your advance payment was validated successfully and is now held securely for '.advance_hold_label().'.';
} catch (Throwable $exception) {
    audit('sslcommerz_success_callback_failed', null, [
        'transaction_id' => $_POST['tran_id'] ?? null,
        'reason' => $exception->getMessage(),
    ]);
    $message = 'Payment return received, but Rentora could not validate it. Please contact support with your transaction ID.';
}

$pageTitle = $success ? 'Payment successful' : 'Payment verification required';
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page" style="max-width:650px">
    <section class="booking-card">
        <h1><?php echo $success ? 'Payment successful' : 'Payment verification required'; ?></h1>
        <p class="muted"><?php echo e($message); ?></p>
        <?php if (!empty($_POST['tran_id'])) { ?>
            <p class="muted">Transaction ID: <?php echo e($_POST['tran_id']); ?></p>
        <?php } ?>
        <a class="btn btn-primary" href="<?php echo e(url('renter/dashboard.php')); ?>">Go to my dashboard</a>
    </section>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>

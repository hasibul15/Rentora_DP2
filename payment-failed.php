<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';

sslcommerz_record_unsuccessful_payment($_POST);
$pageTitle = 'Payment failed';
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page" style="max-width:650px">
    <section class="booking-card">
        <h1>Payment failed</h1>
        <p class="muted">SSLCommerz could not complete your payment. Your booking remains available for payment.</p>
        <a class="btn btn-primary" href="<?php echo e(url('renter/dashboard.php')); ?>">Return to dashboard</a>
    </section>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>

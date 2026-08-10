<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';

$renter = require_login('renter');
$bookingId = (int) ($_GET['booking'] ?? $_POST['booking'] ?? 0);

$statement = db()->prepare(
    'SELECT b.*, p.title, p.monthly_rent
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     WHERE b.id = ? AND b.renter_id = ?'
);
$statement->execute([$bookingId, $renter['id']]);
$booking = $statement->fetch();

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'start_payment') {
        try {
            $gatewayUrl = sslcommerz_start($booking, $renter);
            header('Location: '.$gatewayUrl);
            exit;
        } catch (Throwable $exception) {
            flash('error', $exception->getMessage());
            redirect('/payment.php?booking='.$bookingId);
        }
    }

    if ($action === 'cancel') {
        try {
            db()->beginTransaction();

            $lockedBooking = db()->prepare(
                "SELECT *
                 FROM bookings
                 WHERE id = ? AND renter_id = ?
                 FOR UPDATE"
            );
            $lockedBooking->execute([$bookingId, $renter['id']]);
            $currentBooking = $lockedBooking->fetch();

            if (!$currentBooking || $currentBooking['status'] !== 'paid_held') {
                throw new RuntimeException('This booking can no longer be cancelled.');
            }

            $refundEligible = strtotime($currentBooking['release_at']) > time();

            if ($refundEligible) {
                db()->prepare(
                    "UPDATE bookings
                     SET status = 'cancelled_refunded', cancelled_at = NOW()
                     WHERE id = ?"
                )->execute([$bookingId]);
                db()->prepare(
                    "UPDATE payments
                     SET status = 'refunded', refunded_at = NOW()
                     WHERE booking_id = ?"
                )->execute([$bookingId]);

                db()->prepare(
                    "UPDATE properties
                     SET status = 'approved'
                     WHERE id = ? AND status = 'rented'"
                )->execute([$currentBooking['property_id']]);

                db()->commit();
                flash(
                    'success',
                    'Your booking was cancelled within the '.advance_hold_label().' refund period. Refund amount: '.money($currentBooking['advance_amount']).'.'
                );
            } else {
                db()->prepare(
                    "UPDATE bookings
                     SET status = 'cancelled_forfeited', cancelled_at = NOW()
                     WHERE id = ?"
                )->execute([$bookingId]);

                db()->prepare(
                    "UPDATE properties
                     SET status = 'approved'
                     WHERE id = ? AND status = 'rented'"
                )->execute([$currentBooking['property_id']]);

                db()->commit();
                flash(
                    'error',
                    'Your booking was cancelled after the '.advance_hold_label().' refund period. You will not receive any refund.'
                );
            }
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }

            flash('error', $exception->getMessage());
        }

        redirect('/renter/dashboard.php');
    }
}

if (!in_array($booking['status'], ['accepted', 'payment_due'], true)) {
    flash('error', 'This booking is not ready for advance payment.');
    redirect('/renter/dashboard.php');
}

$pageTitle = 'Pay advance';
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page" style="max-width:650px">
    <h1>Secure your booking</h1>

    <section class="booking-card">
        <h2><?php echo e($booking['title']); ?></h2>
        <p class="muted">Owner approval received. Pay the two-month advance to reserve this property.</p>

        <div class="panel">
            <div class="card-row">
                <span>Monthly rent</span>
                <strong><?php echo money($booking['monthly_rent']); ?></strong>
            </div>
            <div class="card-row" style="margin-top:12px">
                <span>Advance (2 months)</span>
                <strong class="price"><?php echo money($booking['advance_amount']); ?></strong>
            </div>
        </div>

        <div class="notice">
            You will continue to the official SSLCommerz sandbox checkout. After a validated payment,
            the advance is held for <?php echo e(advance_hold_label()); ?> before it is ready for manual admin release.
        </div>

        <form method="post" class="form-actions">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="booking" value="<?php echo $bookingId; ?>">
            <input type="hidden" name="action" value="start_payment">
            <button class="btn btn-primary" type="submit">Continue to SSLCommerz</button>
        </form>
    </section>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>

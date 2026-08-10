<?php

require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$renter = require_login('renter');

$statement = db()->prepare(
    'SELECT b.*, p.title, p.address, p.cover_image
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     WHERE b.renter_id = ?
     ORDER BY b.requested_at DESC'
);
$statement->execute([$renter['id']]);
$bookings = $statement->fetchAll();

$activeBookings = count(array_filter(
    $bookings,
    fn (array $booking): bool => in_array($booking['status'], ['requested', 'accepted', 'payment_due', 'paid_held'], true)
));
$heldAmount = array_sum(array_map(
    fn (array $booking): float => $booking['status'] === 'paid_held' ? (float) $booking['advance_amount'] : 0,
    $bookings
));
$refundedAmount = array_sum(array_map(
    fn (array $booking): float => $booking['status'] === 'cancelled_refunded' ? (float) $booking['advance_amount'] : 0,
    $bookings
));

$pageTitle = 'Renter dashboard';
include BASE_PATH.'/views/partials/header.php';
include BASE_PATH.'/views/partials/dashboard.php';
?>

<h1 style="margin-top:0">Overview</h1>

<div class="dashboard-grid">
    <div class="metric">
        ⌂<b><?php echo $activeBookings; ?></b><span class="muted">Active Bookings</span>
    </div>
    <div class="metric">
        ✓<b><?php echo e($renter['kyc_status'] === 'verified' ? 'Verified' : 'Action needed'); ?></b><span class="muted">KYC Status</span>
    </div>
    <div class="metric">
        ৳<b><?php echo money($heldAmount); ?></b><span class="muted">Advance Held Safely</span>
    </div>
    <div class="metric">
        ↩<b><?php echo money($refundedAmount); ?></b><span class="muted">Refunded Amount</span>
    </div>
</div>

<section id="bookings" class="panel">
    <h2>My booking requests</h2>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Property</th>
                    <th>Advance</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking) { ?>
                    <tr>
                        <td>
                            <strong><?php echo e($booking['title']); ?></strong><br>
                            <span class="muted"><?php echo e($booking['address']); ?></span>
                        </td>
                        <td><?php echo money($booking['advance_amount']); ?></td>
                        <td>
                            <span class="status <?php echo e($booking['status']); ?>">
                                <?php echo e(str_replace('_', ' ', $booking['status'])); ?>
                            </span>
                            <?php if ($booking['status'] === 'cancelled_refunded') { ?>
                                <br><span class="muted">Refund: <?php echo money($booking['advance_amount']); ?></span>
                            <?php } elseif ($booking['status'] === 'cancelled_forfeited') { ?>
                                <br><span class="muted">Refund: <?php echo money(0); ?></span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if (in_array($booking['status'], ['accepted', 'payment_due'], true)) { ?>
                                <a class="btn btn-primary" href="<?php echo e(url('payment.php?booking='.$booking['id'])); ?>">Pay advance</a>
                            <?php } elseif ($booking['status'] === 'paid_held') { ?>
                                <?php $refundStillAvailable = strtotime($booking['release_at']) > time(); ?>
                                <form method="post" action="<?php echo e(url('payment.php')); ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="booking" value="<?php echo (int) $booking['id']; ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button class="btn btn-light" type="submit">
                                        <?php echo $refundStillAvailable ? 'Cancel & get full refund' : 'Cancel booking (no refund)'; ?>
                                    </button>
                                </form>
                                <br>
                                <span class="muted">
                                    <?php echo $refundStillAvailable
                                        ? 'Full refund available until '.$booking['release_at']
                                        : 'Refund period ended. Cancellation will not be refunded.'; ?>
                                </span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$bookings) { ?>
                    <tr><td colspan="4" class="muted">No booking requests yet.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include BASE_PATH.'/views/partials/dashboard-footer.php'; ?>

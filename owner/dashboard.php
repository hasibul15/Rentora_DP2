<?php
require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$owner = require_login('owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    try {
        db()->beginTransaction();

        $bookingStatement = db()->prepare(
            "SELECT *
             FROM bookings
             WHERE id = ? AND owner_id = ? AND status = 'requested'
             FOR UPDATE"
        );
        $bookingStatement->execute([$bookingId, $owner['id']]);
        $booking = $bookingStatement->fetch();

        if (!$booking) {
            throw new RuntimeException('This booking request is no longer available.');
        }

        if ($decision === 'accept') {
            $propertyStatement = db()->prepare(
                "UPDATE properties
                 SET status = 'rented'
                 WHERE id = ? AND owner_id = ? AND status = 'approved'"
            );
            $propertyStatement->execute([$booking['property_id'], $owner['id']]);

            if ($propertyStatement->rowCount() !== 1) {
                throw new RuntimeException('This property has already been booked or is unavailable.');
            }

            $updateBooking = db()->prepare(
                "UPDATE bookings
                 SET status = 'payment_due',
                     decided_at = NOW(),
                     owner_message = ?
                 WHERE id = ?"
            );
            $updateBooking->execute([
                trim($_POST['message'] ?? ''),
                $bookingId,
            ]);

            db()->commit();

            flash(
                'success',
                'Booking request accepted. The property is now marked booked and the renter can pay the advance.'
            );
        } else {
            $updateBooking = db()->prepare(
                "UPDATE bookings
                 SET status = 'declined',
                     decided_at = NOW(),
                     owner_message = ?
                 WHERE id = ?"
            );
            $updateBooking->execute([
                trim($_POST['message'] ?? ''),
                $bookingId,
            ]);

            db()->commit();

            flash('success', 'Booking request declined.');
        }

        redirect('/owner/dashboard.php');
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        flash('error', $exception->getMessage());
        redirect('/owner/dashboard.php');
    }
}

$propertyStatement = db()->prepare(
    'SELECT * FROM properties WHERE owner_id = ? ORDER BY created_at DESC'
);
$propertyStatement->execute([$owner['id']]);
$properties = $propertyStatement->fetchAll();

$bookingStatement = db()->prepare(
    'SELECT
        b.*,
        p.title,
        r.full_name renter_name,
        r.kyc_status,
        (
            SELECT COUNT(*)
            FROM reviews review_check
            WHERE review_check.booking_id = b.id
            AND review_check.reviewer_id = ?
        ) AS owner_review_given
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     JOIN users r ON r.id = b.renter_id
     WHERE b.owner_id = ?
     ORDER BY b.requested_at DESC'
);
$bookingStatement->execute([$owner['id'], $owner['id']]);
$bookings = $bookingStatement->fetchAll();

$earned = array_sum(
    array_map(
        fn ($booking) => $booking['status'] === 'released'
            ? (float) $booking['advance_amount']
            : 0,
        $bookings
    )
);

$pageTitle = 'Owner dashboard';

include BASE_PATH.'/views/partials/header.php';
include BASE_PATH.'/views/partials/dashboard.php';
?>

<h1 style="margin-top:0">Overview</h1>

<div class="dashboard-grid">
    <div class="metric">
        ⌂
        <b><?php echo count($properties); ?></b>
        <span class="muted">My properties</span>
    </div>

    <div class="metric">
        ⌁
        <b><?php echo count(array_filter($bookings, fn ($booking) => $booking['status'] === 'requested')); ?></b>
        <span class="muted">New booking requests</span>
    </div>

    <div class="metric">
        ৳
        <b><?php echo money($earned); ?></b>
        <span class="muted">Released to bKash</span>
    </div>
</div>

<section id="requests" class="panel">
    <h2>Booking requests</h2>

    <p class="muted">
        Click a renter name to view their detailed profile before accepting or declining.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Renter</th>
                    <th>Property</th>
                    <th>Advance</th>
                    <th>Status</th>
                    <th>Decision / Review</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($bookings as $booking) { ?>
                    <tr>
                        <td>
                            <a
                                class="renter-name"
                                href="/renter-profile.php?id=<?php echo (int) $booking['renter_id']; ?>"
                            >
                                <strong><?php echo e($booking['renter_name']); ?></strong>

                                <br>

                                <span class="muted">
                                    View profile · KYC: <?php echo e($booking['kyc_status']); ?>
                                </span>
                            </a>
                        </td>

                        <td><?php echo e($booking['title']); ?></td>

                        <td><?php echo money($booking['advance_amount']); ?></td>

                        <td>
                            <span class="status <?php echo e($booking['status']); ?>">
                                <?php echo e(str_replace('_', ' ', $booking['status'])); ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($booking['status'] === 'requested') { ?>
                                <form method="post" class="admin-action">
                                    <?php echo csrf_field(); ?>

                                    <input
                                        type="hidden"
                                        name="booking_id"
                                        value="<?php echo (int) $booking['id']; ?>"
                                    >

                                    <button
                                        name="decision"
                                        value="accept"
                                        class="btn btn-primary"
                                    >
                                        Accept
                                    </button>

                                    <button
                                        name="decision"
                                        value="decline"
                                        class="btn btn-light"
                                    >
                                        Decline
                                    </button>
                                </form>

                            <?php } elseif (
                                in_array(
                                    $booking['status'],
                                    ['payment_due', 'paid_held', 'released'],
                                    true
                                )
                                && (int) $booking['owner_review_given'] === 0
                            ) { ?>
                                <a
                                    class="btn btn-light"
                                    href="/owner/review-renter.php?booking=<?php echo (int) $booking['id']; ?>"
                                >
                                    Review renter
                                </a>

                            <?php } elseif ((int) $booking['owner_review_given'] > 0) { ?>
                                <span class="muted">Review submitted</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>

                <?php if (!$bookings) { ?>
                    <tr>
                        <td colspan="5" class="muted">No requests received.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>My properties</h2>

    <a class="btn btn-primary" href="/owner/property-form.php">
        Add property
    </a>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Property</th>
                    <th>Rent</th>
                    <th>Availability</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($properties as $property) { ?>
                    <tr>
                        <td><?php echo e($property['title']); ?></td>
                        <td><?php echo money($property['monthly_rent']); ?></td>
                        <td>
                            <span class="status <?php echo e($property['status']); ?>">
                                <?php echo e($property['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include BASE_PATH.'/views/partials/dashboard-footer.php'; ?>
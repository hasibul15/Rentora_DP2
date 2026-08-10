<?php

require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$admin = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    try {
        db()->beginTransaction();

        $statement = db()->prepare(
            "SELECT b.*, p.title AS property_title, o.full_name AS owner_name, o.bkash_number
             FROM bookings b
             JOIN properties p ON p.id = b.property_id
             JOIN users o ON o.id = b.owner_id
             WHERE b.id = ? AND b.status = 'paid_held' AND b.release_at <= NOW()
             FOR UPDATE"
        );
        $statement->execute([$bookingId]);
        $booking = $statement->fetch();

        if (!$booking) {
            throw new RuntimeException('This advance is not ready for release or has already been released.');
        }

        if (empty($booking['bkash_number'])) {
            throw new RuntimeException('The owner has not provided a bKash number.');
        }

        $reference = 'MANUAL-BKASH-'.strtoupper(substr(hash('sha256', $bookingId.'|'.microtime(true)), 0, 18));

        db()->prepare(
            "INSERT INTO payouts (booking_id, owner_id, bkash_number, amount, status, provider_reference, sent_at)
             VALUES (?, ?, ?, ?, 'sent', ?, NOW())
             ON DUPLICATE KEY UPDATE
                status = 'sent',
                provider_reference = VALUES(provider_reference),
                sent_at = NOW()"
        )->execute([
            $booking['id'],
            $booking['owner_id'],
            $booking['bkash_number'],
            $booking['advance_amount'],
            $reference,
        ]);

        db()->prepare("UPDATE bookings SET status = 'released' WHERE id = ?")
            ->execute([$booking['id']]);
        db()->prepare("UPDATE payments SET status = 'released', released_at = NOW() WHERE booking_id = ?")
            ->execute([$booking['id']]);

        audit('manual_bkash_payout_recorded', (int) $admin['id'], [
            'booking_id' => (int) $booking['id'],
            'owner_id' => (int) $booking['owner_id'],
            'amount' => (float) $booking['advance_amount'],
            'reference' => $reference,
        ]);

        db()->commit();
        flash('success', 'Manual bKash payout recorded and the booking has been released. Reference: '.$reference);
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        flash('error', $exception->getMessage());
    }

    redirect('/admin/advance-releases.php');
}

$readyStatement = db()->query(
    "SELECT b.*, p.title AS property_title, o.full_name AS owner_name, o.bkash_number
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     JOIN users o ON o.id = b.owner_id
     WHERE b.status = 'paid_held' AND b.release_at <= NOW()
     ORDER BY b.release_at ASC"
);
$readyReleases = $readyStatement->fetchAll();

$waitingStatement = db()->query(
    "SELECT b.*, p.title AS property_title, o.full_name AS owner_name
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     JOIN users o ON o.id = b.owner_id
     WHERE b.status = 'paid_held' AND b.release_at > NOW()
     ORDER BY b.release_at ASC"
);
$waitingReleases = $waitingStatement->fetchAll();

$pageTitle = 'Advance releases';
include BASE_PATH.'/views/partials/header.php';
include BASE_PATH.'/views/partials/dashboard.php';
?>

<h1 style="margin-top:0">Advance releases</h1>

<section class="panel" style="margin-bottom:24px">
    <h2>Ready for manual bKash payout</h2>
    <p class="muted">These advances completed the <?php echo e(advance_hold_label()); ?> demo hold. Send the amount to the displayed bKash number manually, then record it here.</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Owner</th>
                    <th>Property</th>
                    <th>bKash number</th>
                    <th>Advance</th>
                    <th>Hold ended</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($readyReleases as $release) { ?>
                    <tr>
                        <td><?php echo e($release['owner_name']); ?></td>
                        <td><?php echo e($release['property_title']); ?></td>
                        <td><?php echo e($release['bkash_number'] ?: 'Not provided'); ?></td>
                        <td><?php echo money($release['advance_amount']); ?></td>
                        <td><?php echo e($release['release_at']); ?></td>
                        <td>
                            <?php if ($release['bkash_number']) { ?>
                                <form method="post" onsubmit="return confirm('Confirm that you sent this amount manually by bKash. Rentora will record the payout as sent.');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $release['id']; ?>">
                                    <button class="btn btn-primary" type="submit">Pay advance to owner</button>
                                </form>
                            <?php } else { ?>
                                <span class="muted">Owner must add bKash number</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$readyReleases) { ?>
                    <tr><td colspan="6" class="muted">No advances are ready for release yet.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Currently held advances</h2>
    <p class="muted">These records will move to the release list automatically after their hold end time.</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Owner</th><th>Property</th><th>Advance</th><th>Release available at</th></tr>
            </thead>
            <tbody>
                <?php foreach ($waitingReleases as $release) { ?>
                    <tr>
                        <td><?php echo e($release['owner_name']); ?></td>
                        <td><?php echo e($release['property_title']); ?></td>
                        <td><?php echo money($release['advance_amount']); ?></td>
                        <td><?php echo e($release['release_at']); ?></td>
                    </tr>
                <?php } ?>
                <?php if (!$waitingReleases) { ?>
                    <tr><td colspan="4" class="muted">No advances are currently being held.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include BASE_PATH.'/views/partials/dashboard-footer.php'; ?>

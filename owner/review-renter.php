<?php
require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$owner = require_login('owner');
$bookingId = (int) ($_GET['booking'] ?? $_POST['booking'] ?? 0);

$bookingStatement = db()->prepare(
    'SELECT
        b.*,
        p.title property_title,
        r.full_name renter_name,
        r.email renter_email,
        r.phone renter_phone,
        r.kyc_status renter_kyc_status
     FROM bookings b
     JOIN properties p ON p.id = b.property_id
     JOIN users r ON r.id = b.renter_id
     WHERE b.id = ?
     AND b.owner_id = ?'
);
$bookingStatement->execute([$bookingId, $owner['id']]);
$booking = $bookingStatement->fetch();

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

if (
    !in_array(
        $booking['status'],
        ['payment_due', 'paid_held', 'released'],
        true
    )
) {
    flash('error', 'This renter cannot be reviewed yet.');
    redirect('/owner/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        flash('error', 'Please select a rating from 1 to 5.');
        redirect('/owner/review-renter.php?booking='.$bookingId);
    }

    $existingReview = db()->prepare(
        'SELECT id FROM reviews WHERE booking_id = ? AND reviewer_id = ?'
    );
    $existingReview->execute([$bookingId, $owner['id']]);

    if ($existingReview->fetch()) {
        flash('error', 'You have already reviewed this renter for this booking.');
        redirect('/owner/dashboard.php');
    }

    $reviewStatement = db()->prepare(
        'INSERT INTO reviews (booking_id, reviewer_id, reviewee_id, rating, comment)
         VALUES (?, ?, ?, ?, ?)'
    );
    $reviewStatement->execute([
        $bookingId,
        $owner['id'],
        $booking['renter_id'],
        $rating,
        $comment,
    ]);

    flash('success', 'Your review has been submitted.');
    redirect('/owner/dashboard.php');
}

$pageTitle = 'Review renter';
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page" style="max-width:760px">
    <a class="muted" href="/owner/dashboard.php">← Back to dashboard</a>

    <h1>Review renter</h1>

    <div class="panel">
        <h3><?php echo e($booking['renter_name']); ?></h3>

        <p class="muted">
            <?php echo e($booking['property_title']); ?>
        </p>

        <p class="muted">
            <?php echo e($booking['renter_email']); ?>
            <br>
            <?php echo e($booking['renter_phone']); ?>
            <br>
            KYC: <?php echo e($booking['renter_kyc_status']); ?>
        </p>
    </div>

    <form method="post" class="panel">
        <?php echo csrf_field(); ?>

        <input type="hidden" name="booking" value="<?php echo (int) $bookingId; ?>">

        <div class="form-group">
            <label>Rating</label>

            <select class="form-select" name="rating" required>
                <option value="">Select rating</option>
                <option value="5">5 - Excellent</option>
                <option value="4">4 - Very good</option>
                <option value="3">3 - Good</option>
                <option value="2">2 - Fair</option>
                <option value="1">1 - Poor</option>
            </select>
        </div>

        <div class="form-group">
            <label>Review comment</label>

            <textarea
                class="form-control"
                name="comment"
                rows="5"
                placeholder="Write your experience with this renter..."
            ></textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">Submit review</button>
        </div>
    </form>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>
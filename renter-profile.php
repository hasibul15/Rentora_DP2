<?php
require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$owner = require_login('owner');
$renterId = (int) ($_GET['id'] ?? 0);
$permission = db()->prepare('SELECT 1 FROM bookings WHERE owner_id=? AND renter_id=?');
$permission->execute([$owner['id'], $renterId]);
if (!$permission->fetch()) {
    http_response_code(403);
    exit('You can only view renters who requested one of your properties.');
}
$statement = db()->prepare("SELECT id, full_name, email, phone, kyc_status, created_at FROM users WHERE id=? AND role='renter'");
$statement->execute([$renterId]);
$renter = $statement->fetch();
if (!$renter) {
    http_response_code(404);
    exit('Renter not found.');
}
$reviews = db()->prepare('SELECT r.*, u.full_name reviewer_name FROM reviews r JOIN users u ON u.id=r.reviewer_id WHERE r.reviewee_id=? ORDER BY r.created_at DESC');
$reviews->execute([$renterId]);
$reviews = $reviews->fetchAll();
$pageTitle = 'Renter profile';
include BASE_PATH.'/views/partials/header.php';
?>
<main class="property-page" style="max-width:850px"><a class="muted" href="/owner/dashboard.php">← Back to booking requests</a><div class="panel renter-profile"><div class="profile-initials"><?php echo e(strtoupper(substr($renter['full_name'], 0, 1))); ?></div><div><span class="eyebrow">Renter profile</span><h1><?php echo e($renter['full_name']); ?></h1><span class="status <?php echo e($renter['kyc_status']); ?>">KYC: <?php echo e($renter['kyc_status']); ?></span></div></div><div class="review-layout"><section class="panel"><h2>Basic details</h2><p><strong>Phone</strong><br><?php echo e($renter['phone']); ?></p><p><strong>Email</strong><br><?php echo e($renter['email']); ?></p><p><strong>Member since</strong><br><?php echo e(date('F Y', strtotime($renter['created_at']))); ?></p></section><section class="panel"><h2>Reviews</h2><?php foreach ($reviews as $review) { ?><article class="review-item"><strong><?php echo e($review['reviewer_name']); ?></strong><span><?php echo str_repeat('★', (int) $review['rating']); ?></span><p><?php echo e($review['comment'] ?? ''); ?></p></article><?php } ?><?php if (!$reviews) { ?><p class="muted">No reviews yet.</p><?php } ?></section></div></main>
<?php include BASE_PATH.'/views/partials/footer.php'; ?>

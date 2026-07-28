<?php
require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$admin = require_login('admin');
$propertyId = (int) ($_GET['id'] ?? $_POST['property_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
    $statement = db()->prepare("UPDATE properties SET status=?, admin_note=? WHERE id=? AND status='pending'");
    $statement->execute([$status, trim($_POST['note'] ?? ''), $propertyId]);
    audit('property_'.$status, $admin['id'], ['property_id' => $propertyId]);
    flash('success', 'Property '.($status === 'approved' ? 'approved and published.' : 'declined.'));
    redirect('/admin/dashboard.php');
}

$statement = db()->prepare('SELECT p.*, u.full_name owner_name, u.email owner_email, u.phone owner_phone, u.kyc_status FROM properties p JOIN users u ON u.id=p.owner_id WHERE p.id=?');
$statement->execute([$propertyId]);
$property = $statement->fetch();
if (!$property) {
    http_response_code(404);
    exit('Property not found.');
}
$photos = db()->prepare('SELECT * FROM property_images WHERE property_id=? ORDER BY sort_order');
$photos->execute([$propertyId]);
$photos = $photos->fetchAll();
$videos = db()->prepare('SELECT * FROM property_videos WHERE property_id=?');
$videos->execute([$propertyId]);
$videos = $videos->fetchAll();
$pageTitle = 'Review property';
include BASE_PATH.'/views/partials/header.php';
?>
<main class="property-page"><a class="muted" href="/admin/dashboard.php">← Back to approval queue</a><h1><?php echo e($property['title']); ?></h1><p class="muted"><?php echo e($property['address']); ?> · <?php echo money($property['monthly_rent']); ?>/month</p><div class="review-layout"><section><div class="panel"><h2>Uploaded property photos</h2><div class="media-grid"><?php foreach ($photos as $photo) { ?><img src="<?php echo e(url($photo['image_path'])); ?>" alt="Property photo"><?php } ?></div><h2 style="margin-top:24px">Uploaded walkthrough video</h2><?php foreach ($videos as $video) { ?><video class="review-video" controls src="<?php echo e(url($video['video_path'])); ?>"></video><?php } ?></div><div class="panel"><h2>Property information</h2><p><?php echo nl2br(e($property['description'])); ?></p></div></section><aside><div class="panel"><h2>Owner details</h2><p><strong><?php echo e($property['owner_name']); ?></strong><br><?php echo e($property['owner_email']); ?><br><?php echo e($property['owner_phone']); ?></p><span class="status <?php echo e($property['kyc_status']); ?>">KYC: <?php echo e($property['kyc_status']); ?></span></div><?php if ($property['status'] === 'pending') { ?><form class="panel" method="post"><?php echo csrf_field(); ?><input type="hidden" name="property_id" value="<?php echo (int) $property['id']; ?>"><h2>Decision</h2><label class="form-group">Note for owner<textarea class="form-control" name="note" rows="4"></textarea></label><button class="btn btn-primary" name="decision" value="approve">Approve listing</button><button class="btn btn-light" name="decision" value="reject" style="margin-top:8px">Decline listing</button></form><?php } ?></aside></div></main>
<?php include BASE_PATH.'/views/partials/footer.php'; ?>

<?php
require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$propertyId = (int) ($_GET['id'] ?? 0);

$statement = db()->prepare(
    "SELECT p.*, u.full_name owner_name, u.kyc_status owner_kyc
     FROM properties p
     JOIN users u ON p.owner_id = u.id
     WHERE p.id = ? AND p.status IN ('approved', 'rented')"
);
$statement->execute([$propertyId]);
$property = $statement->fetch();

if (!$property) {
    http_response_code(404);
    exit('Property not found.');
}

$imageStatement = db()->prepare(
    'SELECT * FROM property_images WHERE property_id = ? ORDER BY sort_order'
);
$imageStatement->execute([$propertyId]);
$images = $imageStatement->fetchAll();

$videoStatement = db()->prepare(
    'SELECT * FROM property_videos WHERE property_id = ? ORDER BY id'
);
$videoStatement->execute([$propertyId]);
$videos = $videoStatement->fetchAll();

$pageTitle = $property['title'];
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page">
    <a class="muted" href="/properties.php">← Back to results</a>

    <div class="property-detail" style="margin-top:22px">
        <section>
            <div class="renter-media-gallery">
                <?php foreach ($images as $index => $image) { ?>
                    <img
                        class="<?php echo $index === 0 ? 'main-property-image' : 'property-gallery-image'; ?>"
                        src="<?php echo e(url($image['image_path'])); ?>"
                        alt="Property photo <?php echo $index + 1; ?>"
                    >
                <?php } ?>
            </div>

            <?php if ($videos) { ?>
                <div class="panel">
                    <h3>Property walkthrough videos</h3>

                    <?php foreach ($videos as $video) { ?>
                        <video class="property-video" controls>
                            <source src="<?php echo e(url($video['video_path'])); ?>">
                            Your browser does not support video playback.
                        </video>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="panel">
                <span class="eyebrow">
                    <?php echo e($property['listing_type']); ?> · Admin approved
                </span>

                <h1><?php echo e($property['title']); ?></h1>

                <p class="muted">
                    ⌖ <?php echo e($property['address']); ?>, <?php echo e($property['city']); ?>
                </p>

                <div class="meta" style="font-size:14px">
                    <span><?php echo e($property['bedrooms']); ?> Bedrooms</span>
                    <span><?php echo e($property['bathrooms']); ?> Bathrooms</span>
                    <span><?php echo e($property['area_sqft']); ?> sqft</span>
                </div>

                <hr style="border:0;border-top:1px solid #ececec;margin:22px 0">

                <h3>About this property</h3>

                <p style="line-height:1.7;color:#555">
                    <?php echo nl2br(e($property['description'])); ?>
                </p>
            </div>
        </section>

        <aside class="booking-card">
            <div class="price">
                <?php echo money($property['monthly_rent']); ?>
                <small class="muted">/ month</small>
            </div>

            <p class="muted">
                Owner: <?php echo e($property['owner_name']); ?> · ✓ NID verified
            </p>

            <div class="notice">
                <strong>
                    Advance: <?php echo money($property['monthly_rent'] * ADVANCE_MONTHS); ?>
                </strong>

                <br>

                This equals two months' rent. After payment it is fully refundable
                for seven days; then it is released to the owner’s bKash account.
            </div>

            <?php if ($property['status'] === 'rented') { ?>
                <div class="booked-notice">
                    This property is currently booked and unavailable for new requests.
                </div>

            <?php } elseif (user() && user()['role'] === 'renter') { ?>
                <form method="post" action="/book.php" class="form-actions">
                    <?php echo csrf_field(); ?>

                    <input type="hidden" name="property_id" value="<?php echo (int) $property['id']; ?>">

                    <button class="btn btn-primary">Request booking</button>
                </form>

            <?php } elseif (!user()) { ?>
                <a class="btn btn-primary form-actions" href="/login.php">
                    Sign in to request
                </a>
            <?php } ?>
        </aside>
    </div>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>
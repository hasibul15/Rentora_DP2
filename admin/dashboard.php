<?php

require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$admin = require_login('admin');
$pending = db()->query("SELECT p.*, u.full_name owner_name, u.kyc_status FROM properties p JOIN users u ON u.id = p.owner_id WHERE p.status = 'pending' ORDER BY p.created_at")->fetchAll();
$metrics = db()->query("SELECT
    (SELECT COUNT(*) FROM properties WHERE status = 'pending') pending_properties,
    (SELECT COUNT(*) FROM bookings WHERE status = 'paid_held') held_bookings,
    (SELECT COUNT(*) FROM bookings WHERE status = 'paid_held' AND release_at <= NOW()) release_due,
    (SELECT COUNT(*) FROM users WHERE kyc_status = 'verified') verified_users,
    (SELECT COUNT(*) FROM kyc_verifications WHERE status = 'pending') pending_kyc")->fetch();

$pageTitle = 'Admin dashboard';
include BASE_PATH.'/views/partials/header.php';
include BASE_PATH.'/views/partials/dashboard.php';
?>

<h1 style="margin-top:0">Smart Admin Overview</h1>

<div class="dashboard-grid">
    <div class="metric">⌂<b><?php echo e($metrics['pending_properties']); ?></b><span class="muted">Properties awaiting approval</span></div>
    <div class="metric">⌑<b><?php echo e($metrics['pending_kyc']); ?></b><span class="muted">KYC reviews waiting</span></div>
    <div class="metric">৳<b><?php echo e($metrics['held_bookings']); ?></b><span class="muted">Advances currently held</span></div>
    <div class="metric">⇧<b><?php echo e($metrics['release_due']); ?></b><span class="muted">Advances ready to release</span></div>
    <div class="metric">✓<b><?php echo e($metrics['verified_users']); ?></b><span class="muted">Verified users</span></div>
</div>

<section class="panel" style="margin-bottom:24px">
    <h2>Identity verification queue</h2>
    <p class="muted">Review pending NID documents and selfies securely in the admin dashboard.</p>
    <a class="btn btn-primary" href="<?php echo url('admin/kyc-submissions.php'); ?>">Review <?php echo e($metrics['pending_kyc']); ?> KYC submissions</a>
</section>

<section class="panel" style="margin-bottom:24px">
    <h2>Advance releases</h2>
    <p class="muted">After the <?php echo e(advance_hold_label()); ?> demo hold period, verify the manual bKash transfer and mark the owner payout as sent.</p>
    <a class="btn btn-primary" href="<?php echo url('admin/advance-releases.php'); ?>">View <?php echo e($metrics['release_due']); ?> advances ready to release</a>
</section>

<section id="properties" class="panel">
    <h2>Property approval queue</h2>
    <p class="muted">Open each listing to review every photo and walkthrough video before approving or declining it.</p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Property</th><th>Owner</th><th>Rent</th><th>Review</th></tr>
            </thead>
            <tbody>
                <?php foreach ($pending as $property) { ?>
                    <tr>
                        <td><strong><?php echo e($property['title']); ?></strong><br><span class="muted"><?php echo e($property['address']); ?></span></td>
                        <td><?php echo e($property['owner_name']); ?><br><span class="muted">KYC: <?php echo e($property['kyc_status']); ?></span></td>
                        <td><?php echo money($property['monthly_rent']); ?></td>
                        <td><a class="btn btn-primary" href="/admin/property-review.php?id=<?php echo (int) $property['id']; ?>">Review photos &amp; video</a></td>
                    </tr>
                <?php } ?>
                <?php if (!$pending) { ?>
                    <tr><td colspan="4" class="muted">No properties awaiting approval.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include BASE_PATH.'/views/partials/dashboard-footer.php'; ?>

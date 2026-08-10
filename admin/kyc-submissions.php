<?php

require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

$admin = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $kycId = filter_input(INPUT_POST, 'kyc_id', FILTER_VALIDATE_INT);
    $decision = $_POST['decision'] ?? '';
    $note = trim($_POST['review_note'] ?? '');

    if (!$kycId || !in_array($decision, ['verified', 'failed'], true)) {
        flash('error', 'Invalid KYC review request.');
        redirect('/admin/kyc-submissions.php');
    }

    if ($decision === 'failed' && $note === '') {
        flash('error', 'Enter a reason before declining a KYC submission.');
        redirect('/admin/kyc-submissions.php?id='.$kycId);
    }

    $find = db()->prepare('SELECT user_id FROM kyc_verifications WHERE id = ?');
    $find->execute([$kycId]);
    $kyc = $find->fetch();

    if (!$kyc) {
        flash('error', 'KYC submission was not found.');
        redirect('/admin/kyc-submissions.php');
    }

    db()->beginTransaction();

    try {
        $updateKyc = db()->prepare('UPDATE kyc_verifications SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?');
        $updateKyc->execute([$decision, $note ?: null, $admin['id'], $kycId]);

        $updateUser = db()->prepare('UPDATE users SET kyc_status = ? WHERE id = ?');
        $updateUser->execute([$decision, $kyc['user_id']]);

        audit('kyc_'.$decision, $admin['id'], ['kyc_id' => $kycId, 'reviewed_user_id' => $kyc['user_id']]);
        db()->commit();
        flash('success', $decision === 'verified' ? 'User KYC has been verified.' : 'User KYC has been declined.');
    } catch (Throwable $e) {
        db()->rollBack();
        flash('error', 'The KYC decision could not be saved.');
    }

    redirect('/admin/kyc-submissions.php');
}

$selectedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pending = db()->query('SELECT k.*, u.full_name, u.email, u.phone, u.role FROM kyc_verifications k JOIN users u ON u.id = k.user_id WHERE k.status = "pending" ORDER BY k.created_at ASC')->fetchAll();
$selected = null;

if ($selectedId) {
    $statement = db()->prepare('SELECT k.*, u.full_name, u.email, u.phone, u.role FROM kyc_verifications k JOIN users u ON u.id = k.user_id WHERE k.id = ?');
    $statement->execute([$selectedId]);
    $selected = $statement->fetch();
}

$pageTitle = 'KYC submissions';
include BASE_PATH.'/views/partials/header.php';
include BASE_PATH.'/views/partials/dashboard.php';
?>

<h1 style="margin-top:0">KYC submissions</h1>

<section class="panel">
    <h2>Pending identity reviews</h2>
    <p class="muted">Review only inside this dashboard. Never download or share user NID documents.</p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Role</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($pending as $item) { ?>
                    <tr>
                        <td><strong><?php echo e($item['full_name']); ?></strong><br><span class="muted"><?php echo e($item['email']); ?></span></td>
                        <td><?php echo e(ucfirst($item['role'])); ?></td>
                        <td><?php echo e($item['created_at']); ?></td>
                        <td><a class="btn btn-primary" href="<?php echo url('admin/kyc-submissions.php?id='.(int) $item['id']); ?>">Review</a></td>
                    </tr>
                <?php } ?>
                <?php if (!$pending) { ?>
                    <tr><td colspan="4" class="muted">No KYC submissions are waiting for review.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($selected) { ?>
    <section class="panel" style="margin-top:24px">
        <h2>Review: <?php echo e($selected['full_name']); ?></h2>
        <p class="muted">
            <?php echo e($selected['email']); ?> · <?php echo e($selected['phone']); ?> · <?php echo e(ucfirst($selected['role'])); ?><br>
            NID number: <?php echo e($selected['nid_number']); ?> · Date of birth: <?php echo e($selected['date_of_birth']); ?>
        </p>
        <div class="property-media-grid">
            <?php foreach (['nid_front' => 'NID front', 'nid_back' => 'NID back', 'selfie' => 'Selfie'] as $type => $label) { ?>
                <figure class="media-card">
                    <img src="<?php echo url('admin/kyc-document.php?id='.(int) $selected['id'].'&amp;type='.$type); ?>" alt="<?php echo e($label); ?>">
                    <figcaption><?php echo e($label); ?></figcaption>
                </figure>
            <?php } ?>
        </div>
        <form method="post" style="margin-top:24px">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="kyc_id" value="<?php echo (int) $selected['id']; ?>">
            <div class="form-group">
                <label>Review note <small>(required when declining)</small></label>
                <textarea class="form-control" name="review_note" rows="3" placeholder="Example: NID front image is unclear."></textarea>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" name="decision" value="verified">Verify KYC</button>
                <button class="btn btn-light" name="decision" value="failed">Decline KYC</button>
            </div>
        </form>
    </section>
<?php } ?>

<?php include BASE_PATH.'/views/partials/dashboard-footer.php'; ?>

<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';

$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $nidNumber = preg_replace('/\s+/', '', $_POST['nid_number'] ?? '');
        $dateOfBirth = $_POST['date_of_birth'] ?? '';

        if (!preg_match('/^\d{10,17}$/', $nidNumber)) {
            throw new RuntimeException('Enter a valid 10 to 17 digit NID number.');
        }

        if (!$dateOfBirth || strtotime($dateOfBirth) === false) {
            throw new RuntimeException('Enter your date of birth.');
        }

        $front = upload_image('nid_front', 'kyc');
        $back = upload_image('nid_back', 'kyc');
        $selfie = upload_image('selfie', 'kyc');

        if (!$front || !$back || !$selfie) {
            throw new RuntimeException('Upload NID front, NID back, and a selfie.');
        }

        $statement = db()->prepare(
            'INSERT INTO kyc_verifications
                (user_id, nid_number, date_of_birth, nid_front_path, nid_back_path, selfie_path, status, provider_reference, provider_response, review_note, reviewed_by, reviewed_at)
             VALUES (?, ?, ?, ?, ?, ?, "pending", NULL, NULL, NULL, NULL, NULL)
             ON DUPLICATE KEY UPDATE
                nid_number = VALUES(nid_number),
                date_of_birth = VALUES(date_of_birth),
                nid_front_path = VALUES(nid_front_path),
                nid_back_path = VALUES(nid_back_path),
                selfie_path = VALUES(selfie_path),
                status = "pending",
                provider_reference = NULL,
                provider_response = NULL,
                review_note = NULL,
                reviewed_by = NULL,
                reviewed_at = NULL'
        );
        $statement->execute([$u['id'], $nidNumber, $dateOfBirth, $front, $back, $selfie]);

        db()->prepare('UPDATE users SET kyc_status = "pending" WHERE id = ?')->execute([$u['id']]);
        $_SESSION['user']['kyc_status'] = 'pending';

        audit('kyc_submitted', $u['id'], ['status' => 'pending']);
        notify_admin_of_kyc_submission($u);

        flash('success', 'Your KYC documents were submitted. An administrator will review them shortly.');
        redirect('/'.($u['role'] === 'owner' ? 'owner/dashboard.php' : 'renter/dashboard.php'));
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
}

$statusStatement = db()->prepare('SELECT status, review_note, reviewed_at FROM kyc_verifications WHERE user_id = ?');
$statusStatement->execute([$u['id']]);
$kyc = $statusStatement->fetch();

$pageTitle = 'Verify identity';
include BASE_PATH.'/views/partials/header.php';
?>

<main class="property-page" style="max-width:700px">
    <span class="eyebrow">Identity protection</span>
    <h1>Verify your NID</h1>
    <p class="muted">Submit your NID documents and selfie for secure manual review by Rentora.</p>

    <?php if ($kyc && $kyc['status'] === 'verified') { ?>
        <section class="panel">
            <h2>Verification complete</h2>
            <p class="muted">Your identity has been verified. You can now use all Rentora booking features.</p>
        </section>
    <?php } else { ?>
        <?php if ($kyc && $kyc['status'] === 'pending') { ?>
            <section class="panel" style="margin-bottom:20px">
                <h2>Verification under review</h2>
                <p class="muted">Your documents are waiting for an administrator review. You may submit new documents only if yours need correction.</p>
            </section>
        <?php } elseif ($kyc && $kyc['status'] === 'failed') { ?>
            <section class="panel" style="margin-bottom:20px">
                <h2>Verification needs correction</h2>
                <p class="muted"><?php echo e($kyc['review_note'] ?: 'Please submit clear, matching NID images and a selfie.'); ?></p>
            </section>
        <?php } ?>

        <form class="panel" method="post" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label>NID number</label>
                <input class="form-control" name="nid_number" inputmode="numeric" minlength="10" maxlength="17" required>
            </div>
            <div class="form-group">
                <label>Date of birth</label>
                <input class="form-control" type="date" name="date_of_birth" required>
            </div>
            <div class="form-group">
                <label>NID front image</label>
                <input class="form-control" type="file" name="nid_front" accept="image/jpeg,image/png,image/webp" capture="environment" required>
            </div>
            <div class="form-group">
                <label>NID back image</label>
                <input class="form-control" type="file" name="nid_back" accept="image/jpeg,image/png,image/webp" capture="environment" required>
            </div>
            <div class="form-group">
                <label>Selfie</label>
                <input class="form-control" type="file" name="selfie" accept="image/jpeg,image/png,image/webp" capture="user" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary">Submit for manual review</button>
            </div>
        </form>
    <?php } ?>
</main>

<?php include BASE_PATH.'/views/partials/footer.php'; ?>

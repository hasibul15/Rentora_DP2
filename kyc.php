<?php require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $front = upload_image('nid_front', 'kyc');
        $back = upload_image('nid_back', 'kyc');
        $selfie = upload_image('selfie', 'kyc');
        if (!$front || !$back || !$selfie) {
            throw new RuntimeException('Upload NID front, NID back, and a selfie.');
        }$result = porichoy_verify(['nid' => $_POST['nid_number'], 'dob' => $_POST['date_of_birth'], 'phone' => $u['phone']]);
        $status = $result['status'] === 'verified' ? 'verified' : 'pending';
        $q = db()->prepare('INSERT INTO kyc_verifications(user_id,nid_number,date_of_birth,nid_front_path,nid_back_path,selfie_path,provider_reference,status,provider_response) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nid_number=VALUES(nid_number),date_of_birth=VALUES(date_of_birth),nid_front_path=VALUES(nid_front_path),nid_back_path=VALUES(nid_back_path),selfie_path=VALUES(selfie_path),provider_reference=VALUES(provider_reference),status=VALUES(status),provider_response=VALUES(provider_response)');
        $q->execute([$u['id'], $_POST['nid_number'], $_POST['date_of_birth'], $front, $back, $selfie, $result['reference'], $status, json_encode($result)]);
        db()->prepare('UPDATE users SET kyc_status=? WHERE id=?')->execute([$status, $u['id']]);
        $_SESSION['user']['kyc_status'] = $status;
        audit('kyc_submitted', $u['id'], ['status' => $status]);
        flash('success', $status === 'verified' ? 'Your Porichoy KYC is verified.' : 'KYC saved. It will verify automatically when Porichoy credentials are connected.');
        redirect('/'.($u['role'] === 'owner' ? 'owner/dashboard.php' : 'renter/dashboard.php'));
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
}$pageTitle = 'Verify identity';
include BASE_PATH.'/views/partials/header.php'; ?><main class="property-page" style="max-width:700px"><span class="eyebrow">Identity protection</span><h1>Verify your NID</h1><p class="muted">Rentora uses Porichoy for automatic identity verification. Your documents are encrypted in storage and sent only through the verified server flow.</p><form class="panel" method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?><div class="form-group"><label>NID number</label><input class="form-control" name="nid_number" required></div><div class="form-group"><label>Date of birth</label><input class="form-control" type="date" name="date_of_birth" required></div><div class="form-group"><label>NID front image</label><input class="form-control" type="file" name="nid_front" accept="image/jpeg,image/png,image/webp" required></div><div class="form-group"><label>NID back image</label><input class="form-control" type="file" name="nid_back" accept="image/jpeg,image/png,image/webp" required></div><div class="form-group"><label>Selfie</label><input class="form-control" type="file" name="selfie" accept="image/jpeg,image/png,image/webp" required></div><div class="form-actions"><button class="btn btn-primary">Verify automatically</button></div></form></main><?php include BASE_PATH.'/views/partials/footer.php'; ?>


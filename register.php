<?php require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $role = $_POST['role'] ?? 'renter';
    $name = trim($_POST['full_name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = preg_replace('/\s+/', '', $_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!in_array($role, ['renter', 'owner'], true) || !$name || !$email || !$phone || strlen($password) < 8) {
        flash('error', 'Please complete all fields; password must contain at least 8 characters.');
    } else {
        try {
            $s = db()->prepare('INSERT INTO users(role,full_name,email,phone,password_hash,bkash_number) VALUES(?,?,?,?,?,?)');
            $s->execute([$role, $name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role === 'owner' ? ($_POST['bkash_number'] ?? null) : null]);
            $id = (int) db()->lastInsertId();
            login(db()->query("SELECT * FROM users WHERE id=$id")->fetch());
            flash('success', 'Account created. Complete your KYC to use Rentora.');
            redirect('/kyc.php');
        } catch (PDOException $e) {
            flash('error', 'That email or phone number is already registered.');
        }
    }
}
$minimal = true;
$pageTitle = 'Create account';
include BASE_PATH.'/views/partials/header.php'; ?><main class="auth"><aside class="auth-cover"><a class="brand" href="/index.php"><span>⌂</span>Rentora</a><div class="copy"><h1>Your trusted rental home <span class="orange">awaits.</span></h1><p>NID-verified listings, protected advances, and a seven-day refund period on every booking.</p></div></aside><section class="auth-form"><h1>Create your account</h1><p class="muted">Join as a renter or property owner.</p><form method="post"><?php echo csrf_field(); ?><div class="form-group"><label>I am joining as</label><select class="form-select" name="role"><option value="renter">Renter</option><option value="owner">Property Owner</option></select></div><div class="form-group"><label>Full name</label><input class="form-control" name="full_name" required></div><div class="form-group"><label>Email address</label><input class="form-control" type="email" name="email" required></div><div class="form-group"><label>Mobile number</label><input class="form-control" name="phone" placeholder="01XXXXXXXXX" required></div><div class="form-group"><label>bKash number <small>(owners only)</small></label><input class="form-control" name="bkash_number" placeholder="01XXXXXXXXX"></div><div class="form-group"><label>Password</label><input class="form-control" type="password" name="password" minlength="8" required></div><div class="form-actions"><button class="btn btn-primary">Create account</button></div></form><p class="muted">Already have an account? <a class="orange" href="/login.php">Sign in</a></p></section></main><?php include BASE_PATH.'/views/partials/footer.php'; ?>


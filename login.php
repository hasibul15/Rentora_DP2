<?php require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $s = db()->prepare('SELECT * FROM users WHERE email=? AND is_active=1');
    $s->execute([trim($_POST['email'] ?? '')]);
    $found = $s->fetch();
    if ($found && password_verify($_POST['password'] ?? '', $found['password_hash'])) {
        login($found);
        redirect('/'.($found['role'] === 'owner' ? 'owner/dashboard.php' : ($found['role'] === 'admin' ? 'admin/dashboard.php' : 'renter/dashboard.php')));
    }flash('error', 'Incorrect email or password.');
}$minimal = true;
$pageTitle = 'Sign in';
include BASE_PATH.'/views/partials/header.php'; ?><main class="auth"><aside class="auth-cover"><a class="brand" href="/index.php"><span>⌂</span>Rentora</a><div class="copy"><h1>Welcome <span class="orange">back.</span></h1><p>Access your verified rental journey securely.</p></div></aside><section class="auth-form"><h1>Sign in</h1><p class="muted">Use your Rentora account to continue.</p><form method="post"><?php echo csrf_field(); ?><div class="form-group"><label>Email address</label><input class="form-control" type="email" name="email" required></div><div class="form-group"><label>Password</label><input class="form-control" type="password" name="password" required></div><div class="form-actions"><button class="btn btn-primary">Sign in</button></div></form><p class="muted">New to Rentora? <a class="orange" href="/register.php">Create an account</a></p></section></main><?php include BASE_PATH.'/views/partials/footer.php'; ?>


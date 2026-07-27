<?php require_once BASE_PATH.'/app/helpers.php';
$pageTitle = $pageTitle ?? 'Rentora'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> · Rentora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo url('public/assets/css/app.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('public/assets/css/extensions.css'); ?>">
</head>
<body data-app-base="<?php echo e(APP_URL); ?>">
<?php if (!($minimal ?? false)) { ?>
    <header class="nav"><a class="brand" href="<?php echo url('index.php'); ?>"><span>⌂</span>Rentora</a><nav><a href="<?php echo url('properties.php'); ?>">Find a Home</a><a href="<?php echo url('owner/property-form.php'); ?>">List Property</a><a href="<?php echo url('index.php#how'); ?>">How It Works</a></nav><div class="nav-actions"><?php if ($u = user()) { ?><a href="<?php echo url($u['role'] === 'owner' ? 'owner/dashboard.php' : ($u['role'] === 'admin' ? 'admin/dashboard.php' : 'renter/dashboard.php')); ?>" class="btn btn-light">Dashboard</a><a href="<?php echo url('logout.php'); ?>" class="btn btn-primary">Sign Out</a><?php } else { ?><a href="<?php echo url('login.php'); ?>" class="btn btn-light">Sign In</a><a href="<?php echo url('register.php'); ?>" class="btn btn-primary">Get Started</a><?php } ?></div></header>
<?php } ?>
<?php if (!empty($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']); ?><div class="flash <?php echo e($f['type']); ?>"><?php echo e($f['message']); ?></div><?php } ?>

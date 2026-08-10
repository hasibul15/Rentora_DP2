<?php

$dashUser = user();
$base = $dashUser['role'] === 'owner'
    ? 'owner'
    : ($dashUser['role'] === 'admin' ? 'admin' : 'renter');
?>

<div class="layout">
    <aside class="side">
        <a class="active" href="<?php echo url($base.'/dashboard.php'); ?>">Overview</a>
        <?php if ($dashUser['role'] === 'renter') { ?>
            <a href="<?php echo url($base.'/dashboard.php#bookings'); ?>">My bookings</a>
            <a href="<?php echo url('kyc.php'); ?>">Verification</a>
        <?php } elseif ($dashUser['role'] === 'owner') { ?>
            <a href="<?php echo url($base.'/property-form.php'); ?>">Add property</a>
            <a href="<?php echo url($base.'/dashboard.php#requests'); ?>">Booking requests</a>
            <a href="<?php echo url('kyc.php'); ?>">Verification</a>
        <?php } else { ?>
            <a href="<?php echo url($base.'/dashboard.php#properties'); ?>">Property approvals</a>
            <a href="<?php echo url('admin/kyc-submissions.php'); ?>">KYC submissions</a>
            <a href="<?php echo url('admin/advance-releases.php'); ?>">Advance releases</a>
        <?php } ?>
        <a href="<?php echo url('logout.php'); ?>">Sign out</a>
    </aside>
    <section>
        <header class="main-header">
            <strong><?php echo ucfirst($dashUser['role']); ?> Dashboard</strong>
            <span class="muted"><?php echo e($dashUser['full_name']); ?> · <?php echo e($dashUser['kyc_status']); ?></span>
        </header>
        <main class="main">

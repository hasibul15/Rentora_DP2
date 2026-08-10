<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
$u = require_login('renter');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/properties.php');
}verify_csrf();
$id = (int) $_POST['property_id'];
$s = db()->prepare("SELECT * FROM properties WHERE id=? AND status='approved'");
$s->execute([$id]);
$p = $s->fetch();
if (!$p) {
    flash('error', 'This property is no longer available.');
    redirect('/properties.php');
}if ($u['kyc_status'] !== 'verified') {
    flash('error', 'Complete successful KYC before requesting a booking.');
    redirect('/kyc.php');
}$check = db()->prepare("SELECT id FROM bookings WHERE property_id=? AND renter_id=? AND status NOT IN ('declined','cancelled_refunded','cancelled_forfeited')");
$check->execute([$id, $u['id']]);
if ($check->fetch()) {
    flash('error', 'You already have an active request for this property.');
    redirect('/property.php?id='.$id);
}$b = db()->prepare('INSERT INTO bookings(property_id,renter_id,owner_id,advance_amount) VALUES(?,?,?,?)');
$b->execute([$id, $u['id'], $p['owner_id'], $p['monthly_rent'] * ADVANCE_MONTHS]);
audit('booking_requested', $u['id'], ['property_id' => $id]);
flash('success', 'Booking request sent. The owner will review your verified profile.');
redirect('/renter/dashboard.php');

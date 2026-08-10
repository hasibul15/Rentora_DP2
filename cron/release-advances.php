<?php

// Run hourly through cron: php /absolute/path/rentora/cron/release-advances.php
require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
require_once BASE_PATH.'/app/services.php';
$rows = db()->query("SELECT b.*,u.bkash_number,u.full_name FROM bookings b JOIN users u ON u.id=b.owner_id WHERE b.status='paid_held' AND b.release_at<=NOW() FOR UPDATE")->fetchAll();
foreach ($rows as $b) {
    if (!$b['bkash_number']) {
        continue;
    }db()->beginTransaction();
    try {
        db()->prepare('INSERT IGNORE INTO payouts(booking_id,owner_id,bkash_number,amount) VALUES(?,?,?,?)')->execute([$b['id'], $b['owner_id'], $b['bkash_number'], $b['advance_amount']]);
        $p = db()->prepare('SELECT * FROM payouts WHERE booking_id=?');
        $p->execute([$b['id']]);
        $payout = $p->fetch();
        $result = bkash_disburse($payout, ['bkash_number' => $b['bkash_number'], 'full_name' => $b['full_name']]);
        if ($result['status'] === 'sent') {
            db()->prepare("UPDATE payouts SET status='sent',provider_reference=?,sent_at=NOW() WHERE id=?")->execute([$result['reference'], $payout['id']]);
            db()->prepare("UPDATE bookings SET status='released' WHERE id=?")->execute([$b['id']]);
            db()->prepare("UPDATE payments SET status='released',released_at=NOW() WHERE booking_id=?")->execute([$b['id']]);
        }db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        error_log($e->getMessage());
    }
}

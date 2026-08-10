<?php

require_once dirname(__DIR__).'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';

require_login('admin');

$kycId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$type = $_GET['type'] ?? '';
$columns = [
    'nid_front' => 'nid_front_path',
    'nid_back' => 'nid_back_path',
    'selfie' => 'selfie_path',
];

if (!$kycId || !isset($columns[$type])) {
    http_response_code(404);
    exit('Document not found.');
}

$statement = db()->prepare('SELECT '.$columns[$type].' AS path FROM kyc_verifications WHERE id = ?');
$statement->execute([$kycId]);
$document = $statement->fetch();

if (!$document) {
    http_response_code(404);
    exit('Document not found.');
}

$filePath = BASE_PATH.'/'.ltrim((string) $document['path'], '/');
$uploadsRoot = realpath(UPLOAD_PATH.'/kyc');
$realFilePath = realpath($filePath);

if (!$uploadsRoot || !$realFilePath || !str_starts_with($realFilePath, $uploadsRoot.DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    exit('Document not found.');
}

$mime = mime_content_type($realFilePath) ?: 'application/octet-stream';
header('Content-Type: '.$mime);
header('Content-Length: '.filesize($realFilePath));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($realFilePath);
exit;

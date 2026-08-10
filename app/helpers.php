<?php

require_once BASE_PATH.'/config/database.php';
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function url(string $path = ''): string
{
    return APP_URL.'/'.ltrim($path, '/');
}
function redirect(string $path): never
{
    header('Location: '.APP_URL.$path);
    exit;
}
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = compact('type', 'message');
}
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="'.csrf_token().'">';
}
function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid request token.');
    }
}
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}
function login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
}
function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}
function require_login(?string $role = null): array
{
    $u = user();
    if (!$u) {
        redirect('/login.php');
    }

    $statement = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
    $statement->execute([$u['id']]);
    $currentUser = $statement->fetch();

    if (!$currentUser) {
        logout_user();
        redirect('/login.php');
    }

    $_SESSION['user'] = $currentUser;

    if ($role && $currentUser['role'] !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }

    return $currentUser;
}
function money(float|string $amount): string
{
    return '৳'.number_format((float) $amount);
}
function advance_hold_label(): string
{
    return ADVANCE_HOLD_MINUTES === 1
        ? '1 minute'
        : ADVANCE_HOLD_MINUTES.' minutes';
}
function property_image(array $property): string
{
    return $property['cover_image'] ? url($property['cover_image']) : 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80';
}
function upload_image(string $field, string $folder): ?string
{
    if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must be smaller than 5 MB.');
    }
    $mime = mime_content_type($_FILES[$field]['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) {
        throw new RuntimeException('Only JPG, PNG, and WebP images are allowed.');
    }
    $directory = UPLOAD_PATH.'/'.$folder;
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Upload folder could not be created.');
    }
    $name = bin2hex(random_bytes(16)).'.'.$ext;
    $destination = $directory.'/'.$name;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
        throw new RuntimeException('Upload failed.');
    }

    return '/storage/uploads/'.$folder.'/'.$name;
}
function upload_property_video(string $field): ?string
{
    if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($_FILES[$field]['size'] > 80 * 1024 * 1024) {
        throw new RuntimeException('Video must be smaller than 80 MB.');
    }
    $mime = mime_content_type($_FILES[$field]['tmp_name']);
    $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$mime] ?? null;
    if (!$ext) {
        throw new RuntimeException('Only MP4, WebM, and MOV videos are allowed.');
    }
    $directory = UPLOAD_PATH.'/properties/videos';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Video upload folder could not be created.');
    }
    $name = bin2hex(random_bytes(16)).'.'.$ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $directory.'/'.$name)) {
        throw new RuntimeException('Video upload failed.');
    }

    return '/storage/uploads/properties/videos/'.$name;
}
function audit(string $event, ?int $userId = null, array $payload = []): void
{
    $stmt = db()->prepare('INSERT INTO audit_logs (user_id,event,payload) VALUES (?,?,?)');
    $stmt->execute([$userId, $event, json_encode($payload)]);
}

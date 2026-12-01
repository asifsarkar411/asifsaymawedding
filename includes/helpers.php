<?php
/**
 * Core Helper Functions: Escaping, CSRF, Rate Limiting, Uploads, Maps, Settings, i18n
 */

require_once __DIR__ . '/db.php';

/**
 * Start a secure PHP session if not already started
 */
function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * HTML output escaping (XSS protection)
 */
function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or retrieve CSRF token
 */
function csrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verify CSRF token from POST or header
 */
function verifyCsrf(?string $token = null): bool
{
    ensureSession();
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Get client IP address safely
 */
function getClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Database-backed rate limiter
 * Returns true if allowed, false if rate-limited.
 */
function checkRateLimit(string $actionKey, int $maxAttempts = 10, int $windowSeconds = 300): bool
{
    $pdo = getDB();
    $ip  = getClientIp();
    $now = time();

    $stmt = $pdo->prepare('SELECT attempts, window_start FROM rate_limits WHERE action_key = ? AND ip_address = ?');
    $stmt->execute([$actionKey, $ip]);
    $row = $stmt->fetch();

    if (!$row) {
        $ins = $pdo->prepare('INSERT INTO rate_limits (action_key, ip_address, attempts, window_start) VALUES (?, ?, 1, ?)');
        $ins->execute([$actionKey, $ip, $now]);
        return true;
    }

    if (($now - (int)$row['window_start']) > $windowSeconds) {
        $upd = $pdo->prepare('UPDATE rate_limits SET attempts = 1, window_start = ? WHERE action_key = ? AND ip_address = ?');
        $upd->execute([$now, $actionKey, $ip]);
        return true;
    }

    if ((int)$row['attempts'] >= $maxAttempts) {
        return false;
    }

    $upd = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE action_key = ? AND ip_address = ?');
    $upd->execute([$actionKey, $ip]);
    return true;
}

/**
 * Reset rate limit counter on success
 */
function resetRateLimit(string $actionKey): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare('DELETE FROM rate_limits WHERE action_key = ? AND ip_address = ?');
    $stmt->execute([$actionKey, getClientIp()]);
}

/**
 * Load all site settings as an associative array
 */
function getSettings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $pdo = getDB();
    $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }
    return $cache;
}

/**
 * Update or insert a single setting
 */
function saveSetting(string $key, ?string $value): void
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

/**
 * Localized field helper: returns Bangla field if lang == 'bn' and non-empty
 */
function tField(array $row, string $field, string $lang = 'en'): string
{
    if ($lang === 'bn') {
        $bnKey = $field . '_bn';
        if (!empty($row[$bnKey])) {
            return (string)$row[$bnKey];
        }
    }
    return (string)($row[$field] ?? '');
}

/**
 * Secure image upload handler
 * Returns relative path e.g. 'assets/uploads/img_xxx.jpg' or throws RuntimeException
 */
function handleImageUpload(array $file, string $prefix = 'img'): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error code: ' . ($file['error'] ?? 'unknown'));
    }
    if ($file['size'] > MAX_IMAGE_SIZE) {
        throw new RuntimeException('Image exceeds maximum allowed size of 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid image format. Allowed: JPG, PNG, WEBP, GIF, ICO.');
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $ext      = $allowed[$mime];
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest     = UPLOAD_PATH . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded image.');
    }

    return 'assets/uploads/' . $filename;
}

/**
 * Secure audio upload handler (MP3 / OGG / WAV)
 */
function handleAudioUpload(array $file): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Audio upload error.');
    }
    if ($file['size'] > MAX_AUDIO_SIZE) {
        throw new RuntimeException('Audio file exceeds maximum allowed size of 12 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'audio/mpeg' => 'mp3',
        'audio/mp3'  => 'mp3',
        'audio/ogg'  => 'ogg',
        'audio/wav'  => 'wav',
        'audio/x-wav' => 'wav',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid audio format. Allowed: MP3, OGG, WAV.');
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $ext      = $allowed[$mime];
    $filename = 'music_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest     = UPLOAD_PATH . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded audio.');
    }

    return 'assets/uploads/' . $filename;
}

/**
 * Delete an uploaded file safely if inside assets/uploads
 */
function deleteUploadedFile(?string $relPath): void
{
    if (empty($relPath) || strpos($relPath, 'assets/uploads/') !== 0) {
        return;
    }
    $full = ROOT_PATH . '/' . $relPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * Build Google Maps Embed URL, Open URL, and Directions URL from venue record
 */
function getVenueMapLinks(array $venue): array
{
    $embedUrl = trim((string)($venue['map_embed_url'] ?? ''));
    $lat      = trim((string)($venue['latitude'] ?? ''));
    $lng      = trim((string)($venue['longitude'] ?? ''));
    $address  = trim((string)($venue['address'] ?? ''));

    // Extract src if user pasted a full <iframe src="..."> tag
    if (stripos($embedUrl, '<iframe') !== false && preg_match('/src=["\']([^"\']+)["\']/i', $embedUrl, $m)) {
        $embedUrl = $m[1];
    }

    if ($embedUrl === '' && $lat !== '' && $lng !== '') {
        $embedUrl = 'https://maps.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) . '&z=15&output=embed';
    } elseif ($embedUrl === '' && $address !== '') {
        $embedUrl = 'https://maps.google.com/maps?q=' . rawurlencode($address) . '&z=15&output=embed';
    }

    if ($lat !== '' && $lng !== '') {
        $openUrl       = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lat . ',' . $lng);
        $directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
    } else {
        $q             = $address !== '' ? $address : ($venue['name'] ?? '');
        $openUrl       = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
        $directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($q);
    }

    return [
        'embed'      => $embedUrl,
        'open'       => $openUrl,
        'directions' => $directionsUrl,
    ];
}

/**
 * Generate a unique URL-safe guest token
 */
function generateGuestToken(string $name): string
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
    $slug = substr($slug, 0, 18) ?: 'guest';
    return $slug . '-' . bin2hex(random_bytes(4));
}

/**
 * Build full invitation link for a guest
 */
function getGuestInviteUrl(string $token): string
{
    return BASE_URL . '/invite/' . rawurlencode($token);
}

/**
 * Flash message helpers for admin
 */
function setFlash(string $type, string $message): void
{
    ensureSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    ensureSession();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Convert relative asset path to full URL
 */
function assetUrl(?string $path): string
{
    if (empty($path)) {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

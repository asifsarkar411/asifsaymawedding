<?php
/**
 * AJAX RSVP Submission Handler
 * Validates CSRF, rate limits, prevents duplicate guest RSVPs, and saves to MySQL.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (!verifyCsrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security token expired. Please refresh the page.']);
    exit;
}

if (!checkRateLimit('rsvp_submit', 5, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many RSVP attempts. Please wait a few minutes.']);
    exit;
}

$pdo = getDB();

$token     = trim((string)($_POST['guest_token'] ?? ''));
$guestName = trim((string)($_POST['guest_name'] ?? ''));
$phone     = trim((string)($_POST['phone'] ?? ''));
$status    = trim((string)($_POST['status'] ?? ''));
$numGuests = max(1, min(20, (int)($_POST['num_guests'] ?? 1)));
$message   = trim((string)($_POST['message'] ?? ''));
$venueChoice = trim((string)($_POST['venue_choice'] ?? 'both'));

if (!in_array($status, ['yes', 'no', 'maybe'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Please select whether you will be attending.']);
    exit;
}

$guestId = null;
if ($token !== '') {
    $stmt = $pdo->prepare('SELECT id, name, phone, assigned_venue, max_guests FROM guests WHERE unique_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $guest = $stmt->fetch();

    if (!$guest) {
        echo json_encode(['ok' => false, 'error' => 'Invalid invitation token.']);
        exit;
    }

    $guestId     = (int)$guest['id'];
    $guestName   = $guest['name'];
    $venueChoice = $guest['assigned_venue'];
    if ($phone === '' && !empty($guest['phone'])) {
        $phone = $guest['phone'];
    }
    if ((int)$guest['max_guests'] > 0 && $numGuests > (int)$guest['max_guests']) {
        $numGuests = (int)$guest['max_guests'];
    }

    // Prevent duplicate submission for this invited guest
    $dup = $pdo->prepare('SELECT id FROM rsvps WHERE guest_id = ? LIMIT 1');
    $dup->execute([$guestId]);
    if ($dup->fetch()) {
        echo json_encode(['ok' => false, 'error' => 'You have already submitted your RSVP. Thank you!']);
        exit;
    }
} else {
    if ($guestName === '' || mb_strlen($guestName) < 2) {
        echo json_encode(['ok' => false, 'error' => 'Please enter your full name.']);
        exit;
    }
    if (!in_array($venueChoice, ['venue_1', 'venue_2', 'both'], true)) {
        $venueChoice = 'both';
    }
}

if ($status === 'no') {
    $numGuests = 0;
}

try {
    $ins = $pdo->prepare(
        'INSERT INTO rsvps (guest_id, guest_name, phone, venue_choice, status, num_guests, message, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $guestId,
        mb_substr($guestName, 0, 150),
        mb_substr($phone, 0, 40),
        $venueChoice,
        $status,
        $numGuests,
        mb_substr($message, 0, 1000),
        getClientIp(),
    ]);

    echo json_encode(['ok' => true, 'message' => 'Your RSVP has been recorded!']);
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'error' => 'Could not save your RSVP. Please try again.']);
}

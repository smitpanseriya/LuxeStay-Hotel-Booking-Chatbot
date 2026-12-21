<?php
require_once '../includes/config.php';
startSecureSession();
header('Content-Type: application/json');

if (!isLoggedIn()) { jsonResponse(['error' => true], 401); }

$action = $_GET['action'] ?? '';

if ($action === 'hotels') {
    // Return all hotels for dropdown
    $db   = getDB();
    $rows = $db->query("SELECT id, name, city FROM hotels WHERE is_active=1 ORDER BY city, name")->fetch_all(MYSQLI_ASSOC);
    jsonResponse(['hotels' => $rows]);
}

if ($action === 'room_types') {
    $hotelId = (int)($_GET['hotel_id'] ?? 0);
    if (!$hotelId) { jsonResponse(['room_types' => []]); }
    $db   = getDB();
    $stmt = $db->prepare("SELECT id, type_name FROM room_types WHERE hotel_id=? AND is_active=1 ORDER BY price_per_night");
    $stmt->bind_param("i", $hotelId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    jsonResponse(['room_types' => $rows]);
}

if ($action === 'rooms') {
    $hotelId    = (int)($_GET['hotel_id']    ?? 0);
    $roomTypeId = (int)($_GET['room_type_id']?? 0);
    if (!$hotelId) { jsonResponse(['floors' => []]); }

    $db = getDB();
    $sql = "SELECT r.*, rt.type_name, rt.price_per_night,
        CASE WHEN r.status = 'available' THEN 'available' ELSE r.status END AS display_status
      FROM rooms r
      JOIN room_types rt ON rt.id = r.room_type_id
      WHERE r.hotel_id = ?
      " . ($roomTypeId ? "AND r.room_type_id = ?" : "") . "
      ORDER BY r.floor ASC, r.room_number ASC";
    $stmt = $db->prepare($sql);
    if ($roomTypeId) {
        $stmt->bind_param("ii", $hotelId, $roomTypeId);
    } else {
        $stmt->bind_param("i", $hotelId);
    }
    $stmt->execute();
    $rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Group by floor
    $floors = [];
    foreach ($rooms as $r) {
        $f = $r['floor'];
        if (!isset($floors[$f])) $floors[$f] = [];
        $floors[$f][] = $r;
    }

    // Summary
    $summary = [
        'total'       => count($rooms),
        'available'   => count(array_filter($rooms, fn($r) => $r['status'] === 'available')),
        'occupied'    => count(array_filter($rooms, fn($r) => $r['status'] === 'occupied')),
        'maintenance' => count(array_filter($rooms, fn($r) => $r['status'] === 'maintenance')),
    ];

    jsonResponse(['floors' => $floors, 'summary' => $summary]);
}

jsonResponse(['error' => 'Unknown action']);

<?php
require_once '../includes/config.php';
startSecureSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { jsonResponse(['error' => true, 'message' => 'Unauthorized'], 401); }

$user  = currentUser();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

if ($action === 'cancel') {
    $id = (int)($input['id'] ?? 0);
    if (!$id) { jsonResponse(['success' => false, 'error' => 'Invalid booking ID']); }

    $db   = getDB();
    // Verify ownership (admins can cancel any)
    $chk  = $db->prepare("SELECT id, room_id, checkin_date, status FROM bookings WHERE id = ? AND (user_id = ? OR ? = 'admin')");
    $chk->bind_param("iis", $id, $user['id'], $user['role']);
    $chk->execute();
    $bk = $chk->get_result()->fetch_assoc();

    if (!$bk) { jsonResponse(['success' => false, 'error' => 'Booking not found or access denied']); }
    if ($bk['status'] === 'cancelled') { jsonResponse(['success' => false, 'error' => 'Already cancelled']); }
    if ($bk['checkin_date'] <= date('Y-m-d')) { jsonResponse(['success' => false, 'error' => 'Cannot cancel a past or current booking']); }

    $db->begin_transaction();
    try {
        $upd = $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
        $upd->bind_param("i", $id); $upd->execute();

        // Free the room allocations
        $db->query("DELETE FROM room_allocations WHERE booking_id=$id");

        // Mark room available again
        $db->query("UPDATE rooms SET status='available' WHERE id={$bk['room_id']}");

        $db->commit();
        jsonResponse(['success' => true]);
    } catch (Exception $e) {
        $db->rollback();
        jsonResponse(['success' => false, 'error' => $e->getMessage()]);
    }
}

jsonResponse(['error' => 'Unknown action']);

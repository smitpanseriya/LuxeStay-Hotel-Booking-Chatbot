<?php
// =============================================
//  LuxeStay — Chat API v2.1 (date fix + availability)
// =============================================
require_once '../includes/config.php';
startSecureSession();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['error' => true, 'message' => 'Please log in first.'], 401);
}

$user   = currentUser();
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$msg    = trim($input['message'] ?? '');
$action = $input['action'] ?? '';

// ── RESET ─────────────────────────────────────────────────────────────────────
if ($action === 'reset') {
    $_SESSION['chat_state']  = 'start';
    $_SESSION['chat_prefs']  = [];
    $_SESSION['chat_hotels'] = [];
    $_SESSION['chat_target'] = null;
    jsonResponse([
        'reply'   => "Let's start fresh, {$user['name']}! 🏨\n\nWhich **city** would you like to stay in?",
        'options' => getCityOptions(),
    ]);
}

// ── INIT SESSION ──────────────────────────────────────────────────────────────
if (!isset($_SESSION['chat_state'])) {
    $_SESSION['chat_state']  = 'start';
    $_SESSION['chat_prefs']  = [];
    $_SESSION['chat_hotels'] = [];
    $_SESSION['chat_target'] = null;
}

$state = &$_SESSION['chat_state'];
$prefs = &$_SESSION['chat_prefs'];
$resp  = [];
$msgL  = strtolower($msg);

// ── UNIVERSAL RESTART ─────────────────────────────────────────────────────────
if (in_array($msgL, ['restart','start over','new search','reset','new booking']) && $state !== 'start') {
    $state = 'start'; $prefs = [];
    $_SESSION['chat_hotels'] = [];
    $_SESSION['chat_target'] = null;
    jsonResponse([
        'reply'   => "Sure! Let's start a new search. 🔍\n\nWhich **city** are you looking in?",
        'options' => getCityOptions(),
    ]);
}

// ── STATE MACHINE ─────────────────────────────────────────────────────────────
switch ($state) {

    case 'start':
        $greet = ['hi','hello','hey','start','help','book','booking','search','yo'];
        if (empty($msg) || in_array($msgL, $greet)) {
            $resp['reply'] = "Hello, **{$user['name']}**! 👋 Welcome to **LuxeStay**.\n\nI'll help you find and book the perfect hotel. Which **city** would you like to stay in?";
            $resp['options'] = getCityOptions();
        } else {
            $city = matchCity($msg);
            if ($city) {
                $prefs['city'] = $city;
                $state = 'ask_checkin';
                $resp['reply'] = "Great choice! 📍 **{$city}** it is.\n\nWhat's your **check-in date**?";
                $resp['options'] = buildDateOptions(1, 7);
            } else {
                $resp['reply'] = "Welcome! Which **city** would you like to stay in?";
                $resp['options'] = getCityOptions();
            }
        }
        break;

    case 'ask_city':
        $city = matchCity($msg);
        if ($city) {
            $prefs['city'] = $city;
            $state = 'ask_checkin';
            $resp['reply'] = "Searching in **{$city}**. 📍\n\nWhat's your **check-in date**?";
            $resp['options'] = buildDateOptions(1, 7);
        } else {
            $resp['reply'] = "I couldn't find that city. Please choose from the list:";
            $resp['options'] = getCityOptions();
        }
        break;

    // ── CHECK-IN ──────────────────────────────────────────────────────────────
    case 'ask_checkin':
        $d = parseDate($msg);
        $today = date('Y-m-d');
        if (!$d) {
            $resp['reply'] = "Please select a **check-in date** from the options below or type it (e.g. 2025-12-25):";
            $resp['options'] = buildDateOptions(1, 7);
        } elseif ($d < $today) {
            $resp['reply'] = "⚠️ Check-in date cannot be in the past. Please choose a future date:";
            $resp['options'] = buildDateOptions(1, 7);
        } elseif ($d === $today) {
            // Allow today as check-in
            $prefs['checkin'] = $d;
            $state = 'ask_checkout';
            $resp['reply'] = "✅ Check-in: **" . fmtDate($d) . "**\n\nWhat's your **check-out date**?";
            $resp['options'] = buildDateOptions(1, 7, $d);
        } else {
            $prefs['checkin'] = $d;
            $state = 'ask_checkout';
            $resp['reply'] = "✅ Check-in: **" . fmtDate($d) . "**\n\nWhat's your **check-out date**?";
            $resp['options'] = buildDateOptions(1, 7, $d);
        }
        break;

    // ── CHECK-OUT ─────────────────────────────────────────────────────────────
    case 'ask_checkout':
        $d  = parseDate($msg);
        $ci = $prefs['checkin'] ?? date('Y-m-d');
        if (!$d) {
            $resp['reply'] = "Please select a **check-out date** or type it (e.g. 2025-12-27):";
            $resp['options'] = buildDateOptions(1, 7, $ci);
        } elseif (strtotime($d) <= strtotime($ci)) {
            // FIX: use strtotime for correct date comparison, not string compare
            $resp['reply'] = "⚠️ Check-out must be **after** " . fmtDate($ci) . ". Please choose again:";
            $resp['options'] = buildDateOptions(1, 7, $ci);
        } else {
            $prefs['checkout'] = $d;
            $nights = daysBetween($ci, $d);
            $state = 'ask_guests';
            $resp['reply'] = "✅ Check-out: **" . fmtDate($d) . "** · **{$nights} night" . ($nights > 1 ? 's' : '') . "**\n\nHow many **guests** will be staying?";
            $resp['options'] = ['1','2','3','4','5','6+'];
        }
        break;

    // ── GUESTS ────────────────────────────────────────────────────────────────
    case 'ask_guests':
        $n = parseGuests($msg);
        if ($n < 1) {
            $resp['reply'] = "Please enter the number of guests:";
            $resp['options'] = ['1','2','3','4','5','6+'];
        } else {
            $prefs['guests'] = $n;
            $state = 'ask_room_type';
            $resp['reply'] = "👥 **{$n} guest" . ($n > 1 ? 's' : '') . "** noted!\n\nWhat **room type** do you prefer?";
            $resp['options'] = ['Standard Room','Deluxe Room','Executive Suite','Family Room','Any (show all)'];
        }
        break;

    // ── ROOM TYPE ─────────────────────────────────────────────────────────────
    case 'ask_room_type':
        $rt = parseRoomType($msg);
        $prefs['room_type'] = $rt;
        $state = 'ask_budget';
        $rtLabel = $rt ?? 'Any';
        $resp['reply'] = "🛏️ Room type: **{$rtLabel}**\n\nWhat's your **max budget per night** (₹)?";
        $resp['options'] = [
            ['label' => 'Under ₹3,000',  'value' => 'under 3000'],
            ['label' => 'Under ₹6,000',  'value' => 'under 6000'],
            ['label' => 'Under ₹12,000', 'value' => 'under 12000'],
            ['label' => 'Under ₹25,000', 'value' => 'under 25000'],
            ['label' => 'No limit',       'value' => 'no limit'],
        ];
        break;

    // ── BUDGET ────────────────────────────────────────────────────────────────
    case 'ask_budget':
        $budget = parseBudget($msg);
        $prefs['budget'] = $budget;
        $budgetLabel = $budget === null ? 'No limit' : '₹' . number_format($budget);

        $hotels = searchHotelsWithRooms($prefs);
        $_SESSION['chat_hotels'] = $hotels;
        $state = 'show_results';

        if (empty($hotels)) {
            // Relax filters and try again
            $relaxed = $prefs;
            $relaxed['budget'] = null;
            $relaxed['room_type'] = null;
            $hotels = searchHotelsWithRooms($relaxed);
            $_SESSION['chat_hotels'] = $hotels;
        }

        if (empty($hotels)) {
            $state = 'ask_city';
            $resp['reply'] = "😔 No hotels found in **{$prefs['city']}** for those dates. Try another city?";
            $resp['options'] = getCityOptions();
        } else {
            $nights = daysBetween($prefs['checkin'], $prefs['checkout']);
            $total  = count($hotels);
            $resp['reply'] = "💰 Budget: **{$budgetLabel}/night**\n\n🏨 Found **{$total} hotel" . ($total > 1 ? 's' : '') . "** in **{$prefs['city']}** for **{$nights} night" . ($nights > 1 ? 's' : '') . "**!\n\n✅ = rooms available for your dates. Click **Book Now** to proceed:";
            $resp['hotels'] = $hotels;
        }
        break;

    // ── RESULTS ───────────────────────────────────────────────────────────────
    case 'show_results':
        $hotels = $_SESSION['chat_hotels'] ?? [];

        if (preg_match('/start|restart|new/i', $msgL)) {
            $state = 'ask_city'; $prefs = [];
            $resp['reply'] = "Sure! Which **city** next?";
            $resp['options'] = getCityOptions();
            break;
        }

        if ($msgL === 'show hotels' || preg_match('/show.*(hotel|list|option)/i', $msgL)) {
            $resp['reply'] = "Here are the available hotels:";
            $resp['hotels'] = $hotels;
            break;
        }

        $picked = findHotel($hotels, $msg);

        if (!$picked) {
            $resp['reply'] = "Please pick a hotel by number or name. Here are your options:";
            $resp['hotels'] = $hotels;
            break;
        }

        $_SESSION['chat_target'] = $picked;
        $state = 'ask_room';
        $rooms = $picked['room_types'] ?? [];
        $resp['reply'] = "🏨 **{$picked['name']}** — great choice!\n\nPlease select a **room type** to continue booking:";
        $resp['room_types'] = $rooms;
        break;

    // ── ROOM SELECTION ────────────────────────────────────────────────────────
    case 'ask_room':
        $hotel    = $_SESSION['chat_target'] ?? null;
        $roomType = findRoomType($hotel['room_types'] ?? [], $msg);
        if (!$roomType) {
            $resp['reply'] = "Please select a room type:";
            $resp['room_types'] = $hotel['room_types'] ?? [];
            break;
        }

        if ($roomType['available_count'] < 1) {
            $resp['reply'] = "⚠️ Sorry, **{$roomType['type_name']}** is fully booked for your dates. Please choose another:";
            $resp['room_types'] = $hotel['room_types'] ?? [];
            break;
        }

        $room = findAvailableRoom($roomType['id'], $prefs['checkin'], $prefs['checkout']);
        if (!$room) {
            $resp['reply'] = "⚠️ No available rooms of type **{$roomType['type_name']}** for those dates. Please choose another:";
            $resp['room_types'] = $hotel['room_types'] ?? [];
            break;
        }

        $prefs['room_type_id']   = $roomType['id'];
        $prefs['room_type_name'] = $roomType['type_name'];
        $prefs['room_id']        = $room['id'];
        $prefs['room_number']    = $room['room_number'];
        $prefs['room_floor']     = $room['floor'];
        $prefs['price']          = $roomType['price_per_night'];
        $state = 'confirm_booking';

        $nights  = daysBetween($prefs['checkin'], $prefs['checkout']);
        $sub     = $roomType['price_per_night'] * $nights;
        $tax     = round($sub * 0.18);
        $total   = $sub + $tax;
        $prefs['subtotal'] = $sub;
        $prefs['tax']      = $tax;
        $prefs['total']    = $total;

        $resp['reply'] = "📋 **Booking Summary**\n\n🏨 **{$hotel['name']}**\n📍 {$hotel['city']}, {$hotel['state']}\n\n🛏️ Room Type: **{$roomType['type_name']}**\n🛏️ Bed: {$roomType['bed_type']} · {$roomType['area_sqft']} sq.ft\n🚪 Room #**{$room['room_number']}** · Floor **{$room['floor']}**\n\n📅 Check-in:  **" . fmtDate($prefs['checkin']) . "** at {$hotel['check_in_time']}\n📅 Check-out: **" . fmtDate($prefs['checkout']) . "** at {$hotel['check_out_time']}\n🌙 **{$nights} night" . ($nights > 1 ? 's' : '') . "**\n👥 **{$prefs['guests']} guest" . ($prefs['guests'] > 1 ? 's' : '') . "**\n\n💵 ₹" . number_format($roomType['price_per_night']) . "/night\n🧾 Subtotal: ₹" . number_format($sub) . "\n📊 GST (18%): ₹" . number_format($tax) . "\n💰 **Total: ₹" . number_format($total) . "**\n\nShall I confirm this booking?";
        $resp['options'] = [
            ['label' => '✅ Yes, Confirm Booking!', 'value' => 'confirm yes', 'primary' => true],
            ['label' => '❌ Cancel',                'value' => 'cancel'],
            ['label' => '← Choose different room', 'value' => 'change room'],
        ];
        break;

    // ── CONFIRM ───────────────────────────────────────────────────────────────
    case 'confirm_booking':
        $hotel = $_SESSION['chat_target'] ?? null;
        if (preg_match('/yes|confirm|book/i', $msgL)) {
            $result = createBooking($user, $hotel, $prefs);
            if ($result['success']) {
                $state = 'ask_feedback';
                $resp['reply'] = "🎉 **Booking Confirmed!** Thank you, {$user['name']}!\n\nYour stay at **{$hotel['name']}** is all set. Have a wonderful trip!";
                $resp['booking_confirmed'] = $result['booking'];
                $resp['options'] = ['⭐⭐⭐⭐⭐ Excellent!','⭐⭐⭐⭐ Good','⭐⭐⭐ Average'];
            } else {
                $resp['reply'] = "❌ Booking failed: " . ($result['error'] ?? 'Unknown error') . ". Please try again.";
                $resp['options'] = ['Try again','Cancel'];
            }
        } elseif (preg_match('/change|room|different/i', $msgL)) {
            $state = 'ask_room';
            $resp['reply'] = "Sure! Please choose a room type:";
            $resp['room_types'] = $hotel['room_types'] ?? [];
        } else {
            $state = 'show_results';
            $_SESSION['chat_target'] = null;
            $resp['reply'] = "Booking cancelled. Here are the hotels again:";
            $resp['hotels'] = $_SESSION['chat_hotels'] ?? [];
        }
        break;

    // ── FEEDBACK ──────────────────────────────────────────────────────────────
    case 'ask_feedback':
        $state = 'start'; $prefs = [];
        $_SESSION['chat_hotels'] = [];
        $_SESSION['chat_target'] = null;
        $resp['reply'] = "Thank you for your feedback! 😊\n\nWould you like to make another booking?";
        $resp['options'] = [
            ['label' => '🔍 Search Again', 'value' => 'new search', 'primary' => true],
            ['label' => '📋 My Bookings',  'value' => 'bookings'],
            ['label' => 'No, thanks',       'value' => 'done'],
        ];
        break;

    default:
        $state = 'start';
        $resp['reply'] = "Let's start fresh! Which **city** are you interested in?";
        $resp['options'] = getCityOptions();
}

session_write_close();
echo json_encode($resp);

// ════════════════════════════════════════════════════════════
//  HELPER FUNCTIONS
// ════════════════════════════════════════════════════════════

function searchHotelsWithRooms(array $prefs): array {
    $db       = getDB();
    $city     = $prefs['city']      ?? '';
    $budget   = $prefs['budget']    ?? null;
    $roomType = $prefs['room_type'] ?? null;
    $checkin  = $prefs['checkin']   ?? null;
    $checkout = $prefs['checkout']  ?? null;
    $guests   = $prefs['guests']    ?? 1;
    $nights   = ($checkin && $checkout) ? daysBetween($checkin, $checkout) : 1;

    $sql  = "SELECT h.* FROM hotels h WHERE LOWER(h.city) = LOWER(?) AND h.is_active = 1 ORDER BY h.rating DESC LIMIT 10";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $city);
    $stmt->execute();
    $hotels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if (empty($hotels)) return [];

    $result = [];
    foreach ($hotels as $h) {
        $rtSql = "SELECT rt.*,
            (SELECT COUNT(*) FROM rooms r
             WHERE r.room_type_id = rt.id
             AND r.status = 'available'
             AND r.id NOT IN (
               SELECT ra.room_id FROM room_allocations ra
               WHERE ra.alloc_date >= ? AND ra.alloc_date < ?
             )
            ) AS available_count
          FROM room_types rt
          WHERE rt.hotel_id = ? AND rt.is_active = 1
          " . ($roomType ? "AND rt.type_name LIKE ?" : "") . "
          " . ($budget   ? "AND rt.price_per_night <= ?" : "") . "
          " . ($guests   ? "AND rt.max_guests >= ?" : "") . "
          ORDER BY rt.price_per_night ASC";

        $params = [$checkin, $checkout, $h['id']];
        $types  = "ssi";
        if ($roomType) { $params[] = "%{$roomType}%"; $types .= "s"; }
        if ($budget)   { $params[] = $budget;          $types .= "d"; }
        if ($guests)   { $params[] = $guests;          $types .= "i"; }

        $rtStmt = $db->prepare($rtSql);
        $rtStmt->bind_param($types, ...$params);
        $rtStmt->execute();
        $roomTypes = $rtStmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Count total available rooms across all matching types
        $totalAvail = array_sum(array_column($roomTypes, 'available_count'));

        $minPrice = !empty($roomTypes) ? min(array_column($roomTypes, 'price_per_night')) : 0;
        $h['room_types']       = $roomTypes;
        $h['min_price']        = $minPrice;
        $h['total_available']  = $totalAvail; // pass to frontend
        $result[] = $h;
    }
    return $result;
}

function findAvailableRoom(int $roomTypeId, string $checkin, string $checkout): ?array {
    $db  = getDB();
    $sql = "SELECT r.* FROM rooms r
        WHERE r.room_type_id = ?
        AND r.status = 'available'
        AND r.id NOT IN (
          SELECT ra.room_id FROM room_allocations ra
          WHERE ra.alloc_date >= ? AND ra.alloc_date < ?
        )
        ORDER BY r.floor ASC, r.room_number ASC
        LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("iss", $roomTypeId, $checkin, $checkout);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function createBooking(array $user, array $hotel, array $prefs): array {
    $db  = getDB();
    $ref = 'LX-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $nights   = daysBetween($prefs['checkin'], $prefs['checkout']);
    $subtotal = (float)$prefs['subtotal'];
    $tax      = (float)$prefs['tax'];
    $total    = (float)$prefs['total'];
    $guests   = (int)$prefs['guests'];
    $pricePer = (float)$prefs['price'];
    $roomId   = (int)$prefs['room_id'];
    $rtId     = (int)$prefs['room_type_id'];
    $hotelId  = (int)$hotel['id'];
    $userId   = (int)$user['id'];
    $checkin  = $prefs['checkin'];
    $checkout = $prefs['checkout'];
    $gname    = $user['name'];
    $gemail   = $user['email'];
    $status   = 'confirmed';

    $db->begin_transaction();
    try {
        $chk = $db->prepare("SELECT id FROM room_allocations WHERE room_id=? AND alloc_date>=? AND alloc_date<? LIMIT 1");
        $chk->bind_param("iss", $roomId, $checkin, $checkout);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $db->rollback();
            return ['success' => false, 'error' => 'Room was just taken by another guest. Please select again.'];
        }

        $ins = $db->prepare("INSERT INTO bookings
          (booking_ref, user_id, hotel_id, room_id, room_type_id, guest_name, guest_email,
           checkin_date, checkout_date, nights, guests, price_per_night, subtotal, taxes, total_amount, status)
          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->bind_param("siiiissssiiiddds",
            $ref,$userId,$hotelId,$roomId,$rtId,$gname,$gemail,
            $checkin,$checkout,$nights,$guests,$pricePer,$subtotal,$tax,$total,$status);
        $ins->execute();
        $bookingId = $db->insert_id;

        $allocStmt = $db->prepare("INSERT INTO room_allocations (booking_id, room_id, alloc_date) VALUES (?,?,?)");
        $ci = new DateTime($checkin);
        $co = new DateTime($checkout);
        for ($d = clone $ci; $d < $co; $d->modify('+1 day')) {
            $day = $d->format('Y-m-d');
            $allocStmt->bind_param("iis", $bookingId, $roomId, $day);
            $allocStmt->execute();
        }

        $db->query("UPDATE rooms SET status='occupied' WHERE id={$roomId}");
        $db->commit();

        return [
            'success' => true,
            'booking' => [
                'ref'       => $ref,
                'hotel'     => $hotel['name'],
                'city'      => $hotel['city'],
                'room_type' => $prefs['room_type_name'],
                'room_no'   => $prefs['room_number'],
                'floor'     => $prefs['room_floor'],
                'checkin'   => $checkin,
                'checkout'  => $checkout,
                'nights'    => $nights,
                'guests'    => $guests,
                'subtotal'  => $subtotal,
                'tax'       => $tax,
                'total'     => $total,
            ],
        ];
    } catch (Exception $e) {
        $db->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function findHotel(array $hotels, string $msg): ?array {
    if (empty($hotels)) return null;
    $l = strtolower($msg);
    if (preg_match('/(\d+)/', $l, $m)) {
        $idx = (int)$m[1] - 1;
        if (isset($hotels[$idx])) return $hotels[$idx];
    }
    foreach ($hotels as $h) {
        if (stripos($l, strtolower($h['name'])) !== false) return $h;
        foreach (explode(' ', $h['name']) as $w) {
            if (strlen($w) > 3 && stripos($l, $w) !== false) return $h;
        }
    }
    return null;
}

function findRoomType(array $types, string $msg): ?array {
    if (empty($types)) return null;
    $l = strtolower($msg);
    if (preg_match('/(\d+)/', $l, $m)) {
        $idx = (int)$m[1] - 1;
        if (isset($types[$idx])) return $types[$idx];
    }
    foreach ($types as $t) {
        if (stripos($l, strtolower($t['type_name'])) !== false) return $t;
        if (stripos($l, 'standard') !== false && stripos($t['type_name'], 'standard') !== false) return $t;
        if (stripos($l, 'deluxe')   !== false && stripos($t['type_name'], 'deluxe')   !== false) return $t;
        if (stripos($l, 'suite')    !== false && stripos($t['type_name'], 'suite')     !== false) return $t;
        if (stripos($l, 'family')   !== false && stripos($t['type_name'], 'family')    !== false) return $t;
    }
    return null;
}

function matchCity(string $msg): ?string {
    $cities = ['Mumbai','Delhi','Bengaluru','Goa','Surat','Dubai','Bangalore','Bombay','New Delhi'];
    $map    = ['Bangalore' => 'Bengaluru','Bombay' => 'Mumbai','New Delhi' => 'Delhi'];
    foreach ($cities as $c) {
        if (stripos($msg, $c) !== false) return $map[$c] ?? $c;
    }
    return null;
}

function parseRoomType(string $msg): ?string {
    $l = strtolower($msg);
    if (str_contains($l,'standard')) return 'Standard';
    if (str_contains($l,'deluxe'))   return 'Deluxe';
    if (str_contains($l,'suite'))    return 'Suite';
    if (str_contains($l,'family'))   return 'Family';
    return null;
}

function parseBudget(string $str): ?float {
    $l = strtolower(trim($str));
    if (preg_match('/no.?limit|any|all/i', $l)) return null;
    preg_match('/[\d,]+/', $l, $m);
    if (!empty($m)) {
        $v = (float)str_replace(',', '', $m[0]);
        return $v > 0 ? $v : null;
    }
    return null;
}

function parseGuests(string $str): int {
    if (str_contains(strtolower($str), '6+')) return 6;
    $n = (int)preg_replace('/\D/', '', $str);
    return $n > 0 ? min($n, 20) : 0;
}

function parseDate(string $str): ?string {
    $str = trim($str);
    // Accept YYYY-MM-DD directly
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
        $d = DateTime::createFromFormat('Y-m-d', $str);
        if ($d && $d->format('Y-m-d') === $str) return $str;
    }
    // Accept readable format like "25 Dec 2025" or "Dec 25 2025"
    $formats = ['d M Y','M d Y','d-m-Y','d/m/Y','Y/m/d'];
    foreach ($formats as $fmt) {
        $d = DateTime::createFromFormat($fmt, $str);
        if ($d) return $d->format('Y-m-d');
    }
    // Fallback to strtotime
    $ts = strtotime($str);
    if ($ts && $ts > 0) return date('Y-m-d', $ts);
    return null;
}

function fmtDate(string $d): string {
    return (new DateTime($d))->format('D, d M Y');
}

function daysBetween(string $a, string $b): int {
    return (int)(new DateTime($a))->diff(new DateTime($b))->days;
}

// FIX: Build date option buttons with READABLE labels and YYYY-MM-DD values
function buildDateOptions(int $start, int $count, ?string $baseDate = null): array {
    $opts = [];
    $base = $baseDate ? new DateTime($baseDate) : new DateTime();
    for ($i = $start; $i < $start + $count; $i++) {
        $d    = (clone $base)->modify("+{$i} days");
        $val  = $d->format('Y-m-d');
        $lbl  = $d->format('D, d M'); // e.g. "Mon, 25 Dec"
        $opts[] = ['label' => $lbl, 'value' => $val];
    }
    return $opts;
}

function getCityOptions(): array {
    return [
        ['label' => '🏙️ Mumbai',   'value' => 'Mumbai'],
        ['label' => '🕌 Delhi',     'value' => 'Delhi'],
        ['label' => '🌿 Bengaluru', 'value' => 'Bengaluru'],
        ['label' => '🏖️ Goa',      'value' => 'Goa'],
        ['label' => '💎 Surat',     'value' => 'Surat'],
        ['label' => '🌆 Dubai',     'value' => 'Dubai'],
    ];
}

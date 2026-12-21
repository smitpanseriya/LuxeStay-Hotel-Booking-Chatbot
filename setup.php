<?php
// =============================================
//  LuxeStay — Database Setup v2.1
//  5+ hotels per city, fixed room seeding
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','luxestay');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die("<h2 style='color:red'>❌ MySQL connection failed: ".$conn->connect_error."<br>Make sure XAMPP MySQL is running!</h2>");
}

$log = [];
function run(mysqli $db, string $sql, string $label=''): void {
    global $log;
    $db->query($sql) ? $log[] = "✅ $label" : $log[] = "❌ $label — ".$db->error;
}

run($conn, "CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci", "Create DB");
run($conn, "USE `".DB_NAME."`", "Select DB");

foreach (['chat_sessions','room_allocations','bookings','rooms','room_types','hotels','users'] as $t) {
    run($conn, "DROP TABLE IF EXISTS `$t`", "Drop $t");
}

// ── TABLES ────────────────────────────────────────────────────────────────────
run($conn,"CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create users");

run($conn,"CREATE TABLE hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    country VARCHAR(100) DEFAULT 'India',
    address TEXT,
    stars TINYINT NOT NULL DEFAULT 3,
    rating DECIMAL(2,1) NOT NULL DEFAULT 4.0,
    total_reviews INT DEFAULT 0,
    description TEXT,
    amenities TEXT,
    image_url VARCHAR(500),
    check_in_time TIME DEFAULT '14:00:00',
    check_out_time TIME DEFAULT '11:00:00',
    cancellation_policy TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create hotels");

run($conn,"CREATE TABLE room_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT NOT NULL,
    type_name VARCHAR(100) NOT NULL,
    description TEXT,
    max_guests TINYINT NOT NULL DEFAULT 2,
    bed_type VARCHAR(80),
    area_sqft SMALLINT,
    price_per_night DECIMAL(10,2) NOT NULL,
    amenities TEXT,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create room_types");

run($conn,"CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT NOT NULL,
    room_type_id INT NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    floor TINYINT NOT NULL DEFAULT 1,
    status ENUM('available','occupied','maintenance','reserved') DEFAULT 'available',
    UNIQUE KEY uniq_hotel_room (hotel_id, room_number),
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create rooms");

run($conn,"CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    user_id INT,
    hotel_id INT NOT NULL,
    room_id INT NOT NULL,
    room_type_id INT NOT NULL,
    guest_name VARCHAR(150) NOT NULL,
    guest_email VARCHAR(180) NOT NULL,
    guest_phone VARCHAR(20),
    checkin_date DATE NOT NULL,
    checkout_date DATE NOT NULL,
    nights SMALLINT NOT NULL,
    guests TINYINT NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    taxes DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','checked_in','checked_out','cancelled') DEFAULT 'confirmed',
    payment_method VARCHAR(60) DEFAULT 'Pay at Hotel',
    special_requests TEXT,
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create bookings");

run($conn,"CREATE TABLE room_allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    room_id INT NOT NULL,
    alloc_date DATE NOT NULL,
    UNIQUE KEY uniq_room_date (room_id, alloc_date),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create room_allocations");

run($conn,"CREATE TABLE chat_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_key VARCHAR(64) NOT NULL UNIQUE,
    state VARCHAR(60) DEFAULT 'start',
    prefs JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4","Create chat_sessions");

// ── USERS ─────────────────────────────────────────────────────────────────────
$ap = password_hash('Admin@123', PASSWORD_BCRYPT);
$up = password_hash('User@123',  PASSWORD_BCRYPT);
$conn->query("INSERT INTO users (name,email,password,phone,role) VALUES
  ('Admin User','admin@luxestay.com','$ap','9900000001','admin'),
  ('Rahul Sharma','rahul@example.com','$up','9900000002','user'),
  ('Priya Patel','priya@example.com','$up','9900000003','user')");
$log[] = "✅ Seeded 3 users";

// ── HOTELS — 5+ per city ──────────────────────────────────────────────────────
// [name, city, state, country, address, stars, rating, reviews, description, amenities, image_url, checkin_time, checkout_time, cancel_policy]
$hotels = [
  // ══ MUMBAI (6 hotels) ══
  ['Taj Mahal Palace','Mumbai','Maharashtra','India','Apollo Bunder, Colaba, Mumbai 400001',
   5,4.9,3820,'One of the world\'s most iconic luxury hotels overlooking the Gateway of India. Since 1903, the Taj Mahal Palace has been a landmark of Mumbai offering unparalleled luxury, heritage dining, and legendary service.',
   'Pool,Spa,Multiple Restaurants,Bar,Butler Service,Gym,WiFi,Valet,Concierge,Business Centre',
   'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Trident Nariman Point','Mumbai','Maharashtra','India','Nariman Point, Mumbai 400021',
   5,4.7,2100,'Sweeping views of Marine Drive and the Arabian Sea from the commercial heart of Mumbai.',
   'Pool,Spa,Restaurant,Bar,Gym,WiFi,Business Centre,Airport Transfer',
   'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['ITC Grand Central','Mumbai','Maharashtra','India','287 Dr B A Road, Parel, Mumbai 400012',
   5,4.6,1650,'A distinguished address in the Parel business district with signature ITC hospitality and award-winning Kebabs & Kurries restaurant.',
   'Pool,Spa,3 Restaurants,Bar,Gym,WiFi,Business Centre,Meeting Rooms',
   'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['The Oberoi Mumbai','Mumbai','Maharashtra','India','Nariman Point, Mumbai 400021',
   5,4.8,1980,'Ultra-luxury on the waterfront with panoramic Arabian Sea views, Michelin-standard dining, and an exceptional spa.',
   'Infinity Pool,Spa,Restaurant,Bar,Gym,WiFi,Butler,Concierge',
   'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Novotel Mumbai Juhu Beach','Mumbai','Maharashtra','India','Balraj Sahani Marg, Juhu, Mumbai 400049',
   4,4.2,1120,'A relaxed 4-star beachfront hotel on the famous Juhu Beach, close to Bollywood studios.',
   'Pool,Restaurant,Bar,Gym,WiFi,Beach Access,Parking',
   'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Hotel Suba Palace','Mumbai','Maharashtra','India','Battery Street, Colaba, Mumbai 400001',
   3,4.0,840,'Budget-friendly comfort in heritage Colaba, minutes from the Gateway of India and Leopold Cafe.',
   'WiFi,Restaurant,24hr Front Desk,AC,Laundry',
   'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600&q=80','12:00','10:00','Free cancellation up to 24 hrs'],

  // ══ DELHI (6 hotels) ══
  ['The Imperial New Delhi','Delhi','Delhi','India','Janpath, New Delhi 110001',
   5,4.8,2650,'A colonial-era masterpiece on Janpath blending Art Deco grandeur with contemporary luxury. Home to one of India\'s finest art collections.',
   'Pool,Spa,5 Restaurants,Bar,Gym,WiFi,Valet,Heritage Walk,Business Centre',
   'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Leela Palace New Delhi','Delhi','Delhi','India','Diplomatic Enclave, Chanakyapuri, New Delhi 110023',
   5,4.7,1980,'Regal luxury in the Diplomatic Enclave with palatial architecture, award-winning dining and a world-class spa.',
   'Pool,Spa,Multiple Restaurants,Bar,Gym,WiFi,Butler,Helipad,Business Centre',
   'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['The Oberoi New Delhi','Delhi','Delhi','India','Dr Zakir Hussain Marg, New Delhi 110003',
   5,4.8,2200,'Overlooking the Delhi Golf Club with impeccable service, fine dining, and a tranquil spa in the heart of the city.',
   'Pool,Spa,2 Restaurants,Bar,Gym,WiFi,Concierge,Business Centre',
   'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Hyatt Regency Delhi','Delhi','Delhi','India','Bhikaiji Cama Place, New Delhi 110066',
   5,4.5,1760,'A popular business and leisure hotel near Ring Road with excellent connectivity to major Delhi landmarks.',
   'Pool,Spa,Multiple Restaurants,Bar,Gym,WiFi,Business Centre,Meeting Rooms',
   'https://images.unsplash.com/photo-1496417263034-38ec4f0b665a?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Vivanta New Delhi Dwarka','Delhi','Delhi','India','Sector 21, Dwarka, New Delhi 110077',
   4,4.3,920,'A contemporary 4-star hotel near the airport and metro with a lively dining scene and modern amenities.',
   'Pool,Restaurant,Bar,Gym,WiFi,Airport Shuttle,Business Centre',
   'https://images.unsplash.com/photo-1499856871958-5b9627545d1a?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Hotel Bloomrooms Connaught Place','Delhi','Delhi','India','Janpath Lane, Connaught Place, New Delhi 110001',
   3,4.0,610,'Smart design-forward budget hotel in the heart of Connaught Place with metro connectivity.',
   'WiFi,Café,AC,24hr Front Desk,Luggage Storage',
   'https://images.unsplash.com/photo-1596436889106-be35e843f974?w=600&q=80','12:00','10:00','Free cancellation up to 24 hrs'],

  // ══ BENGALURU (5 hotels) ══
  ['The Oberoi Bengaluru','Bengaluru','Karnataka','India','37-39 MG Road, Bengaluru 560001',
   5,4.8,1740,'A contemporary urban resort on MG Road offering sophisticated luxury in the heart of India\'s Silicon Valley.',
   'Pool,Spa,Restaurant,Bar,Gym,WiFi,Valet,Concierge,Business Centre',
   'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['ITC Windsor Bengaluru','Bengaluru','Karnataka','India','25 Golf Course Road, Bengaluru 560052',
   5,4.6,1320,'A regal property overlooking the Bangalore Golf Club, blending Victorian architecture with modern luxury.',
   'Pool,Spa,3 Restaurants,Bar,Gym,WiFi,Business Centre,Golf Access',
   'https://images.unsplash.com/photo-1551632436-cbf8dd35adfa?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Taj MG Road Bengaluru','Bengaluru','Karnataka','India','41 MG Road, Bengaluru 560001',
   5,4.7,1580,'An elegant Taj property on the most prestigious address in Bangalore with a famous rooftop bar.',
   'Pool,Spa,2 Restaurants,Bar,Rooftop,Gym,WiFi,Concierge',
   'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Lemon Tree Premier Ulsoor','Bengaluru','Karnataka','India','Ulsoor Road, Bengaluru 560042',
   4,4.2,890,'A stylish midscale hotel near the IT corridor with a vibrant rooftop pool and trendy dining.',
   'Rooftop Pool,Restaurant,Bar,Gym,WiFi,Meeting Rooms,24hr Desk',
   'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Lemon Tree Hotel Electronic City','Bengaluru','Karnataka','India','Electronic City Phase 1, Bengaluru 560100',
   3,4.0,920,'Smart business hotel in Electronic City, the IT hub of Bengaluru, with easy highway access.',
   'WiFi,Restaurant,Bar,Gym,Pool,Meeting Room,24hr Front Desk',
   'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  // ══ GOA (5 hotels) ══
  ['Grand Hyatt Goa','Goa','Goa','India','Bambolim Bay, North Goa 403206',
   5,4.7,2310,'Sprawling beachside resort on 30 acres of tropical gardens with multiple pools and stunning bay views.',
   'Beach,4 Pools,Spa,6 Restaurants,Bar,Gym,WiFi,Water Sports,Kids Club,Valet',
   'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80','15:00','11:00','Free cancellation up to 72 hrs'],

  ['The LaLiT Golf & Spa Resort','Goa','Goa','India','Raj Baga, Canacona, South Goa 403702',
   5,4.5,1120,'A 26-acre estate in South Goa with a 9-hole golf course, world-class spa, and private Rajbaga beach.',
   'Golf Course,Private Beach,Spa,3 Restaurants,Bar,3 Pools,Gym,WiFi,Yoga,Kids Club',
   'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Taj Fort Aguada Resort','Goa','Goa','India','Sinquerim, Bardez, North Goa 403519',
   5,4.6,1890,'Historic 17th-century Portuguese fort converted into a Taj luxury resort with private beach access.',
   'Private Beach,Pool,Spa,3 Restaurants,Bar,Gym,WiFi,Water Sports,Fort Heritage Walk',
   'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Novotel Goa Candolim','Goa','Goa','India','Candolim Beach Road, North Goa 403515',
   4,4.3,1040,'A vibrant 4-star resort steps from Candolim Beach with a large pool and lively beach bar.',
   'Beach Access,Pool,Restaurant,Bar,Gym,WiFi,Water Sports,Parking',
   'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['O Hotel Goa','Goa','Goa','India','Dando, Calangute, North Goa 403516',
   4,4.1,780,'A boutique design hotel near Calangute Beach with a stunning infinity pool and contemporary art decor.',
   'Infinity Pool,Restaurant,Bar,Gym,WiFi,Beach Shuttle,24hr Desk',
   'https://images.unsplash.com/photo-1551632436-cbf8dd35adfa?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  // ══ SURAT (5 hotels) ══
  ['Lords Inn Surat','Surat','Gujarat','India','Ring Road, Surat 395002',
   4,4.2,530,'Premium business hotel in the heart of Surat city, known as the diamond capital of the world.',
   'WiFi,Restaurant,Bar,Gym,Meeting Room,24hr Front Desk,Parking',
   'https://images.unsplash.com/photo-1499856871958-5b9627545d1a?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Vivanta Surat','Surat','Gujarat','India','Athwalines, Surat 395001',
   5,4.5,720,'The finest luxury address in Surat offering Taj-group hospitality, a rooftop pool, and fine dining.',
   'Rooftop Pool,Spa,2 Restaurants,Bar,Gym,WiFi,Business Centre,Valet',
   'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Holiday Inn Surat','Surat','Gujarat','India','Vesu, Surat 395007',
   4,4.1,480,'A reliable 4-star international brand hotel in the growing Vesu suburb with excellent amenities.',
   'Pool,Restaurant,Bar,Gym,WiFi,Business Centre,Meeting Rooms,Parking',
   'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Four Points by Sheraton Surat','Surat','Gujarat','India','Dumas Road, Surat 395007',
   4,4.0,390,'A contemporary Marriott-group property near the beach with modern rooms and a lively bar.',
   'Pool,Restaurant,Bar,Gym,WiFi,Business Centre,Airport Shuttle',
   'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],

  ['Hotel Regenta Inn Surat','Surat','Gujarat','India','Adajan, Surat 395009',
   3,3.9,310,'A comfortable 3-star hotel in the Adajan residential area with easy access to Diamond Bourse.',
   'WiFi,Restaurant,AC,24hr Front Desk,Parking,Laundry',
   'https://images.unsplash.com/photo-1596436889106-be35e843f974?w=600&q=80','12:00','10:00','Free cancellation up to 24 hrs'],

  // ══ DUBAI (5 hotels) ══
  ['Burj Al Arab Jumeirah','Dubai','Dubai','UAE','Jumeirah Beach Road, Dubai',
   5,4.9,5600,'The world\'s most iconic hotel rising above the Arabian Gulf on its own private island. An ultra-luxury experience unlike any other.',
   'Private Beach,Helipad,9 Restaurants,Spa,Infinity Pool,Butler,Chauffeur,Gym,WiFi,Submarine Excursion',
   'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=600&q=80','15:00','12:00','Free cancellation up to 72 hrs'],

  ['Atlantis The Palm Dubai','Dubai','Dubai','UAE','Crescent Road, The Palm Jumeirah, Dubai',
   5,4.7,4200,'A legendary resort on The Palm with its own water park, marine habitat, and over 30 restaurants.',
   'Private Beach,Aquaventure Waterpark,Marine Habitat,17 Restaurants,Spa,Multiple Pools,Gym,WiFi,Kids Club',
   'https://images.unsplash.com/photo-1551632436-cbf8dd35adfa?w=600&q=80','15:00','11:00','Free cancellation up to 72 hrs'],

  ['Jumeirah Emirates Towers','Dubai','Dubai','UAE','Sheikh Zayed Road, Trade Centre, Dubai',
   5,4.6,2850,'Twin iconic towers dominating the Dubai skyline with a luxury hotel, boutique shopping boulevard, and rooftop views.',
   'Pool,Spa,Multiple Restaurants,Bar,Gym,WiFi,Butler,Business Centre,Shopping Boulevard',
   'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Address Downtown Dubai','Dubai','Dubai','UAE','Sheikh Mohammed bin Rashid Blvd, Downtown Dubai',
   5,4.8,3100,'Steps from the Burj Khalifa and Dubai Fountain with breathtaking views of the world\'s tallest building.',
   'Infinity Pool,Spa,4 Restaurants,Bar,Gym,WiFi,Concierge,Valet,Business Centre',
   'https://images.unsplash.com/photo-1506929562872-bb421503ef21?w=600&q=80','14:00','12:00','Free cancellation up to 48 hrs'],

  ['Premier Inn Dubai Al Jaddaf','Dubai','Dubai','UAE','Al Jaddaf, Dubai Healthcare City, Dubai',
   3,4.0,820,'A reliable 3-star budget option in Dubai with metro access, clean modern rooms, and a rooftop pool.',
   'Rooftop Pool,Restaurant,WiFi,Gym,24hr Front Desk,Metro Access,Parking',
   'https://images.unsplash.com/photo-1499856871958-5b9627545d1a?w=600&q=80','14:00','12:00','Free cancellation up to 24 hrs'],
];

$hStmt = $conn->prepare("INSERT INTO hotels
  (name,city,state,country,address,stars,rating,total_reviews,description,amenities,image_url,check_in_time,check_out_time,cancellation_policy)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

$hotelIds = [];
foreach ($hotels as $h) {
    $hStmt->bind_param("sssssidissssss",
        $h[0],$h[1],$h[2],$h[3],$h[4],$h[5],$h[6],$h[7],$h[8],$h[9],$h[10],$h[11],$h[12],$h[13]);
    $hStmt->execute();
    $hotelIds[] = $conn->insert_id;
}
$log[] = "✅ Seeded ".count($hotels)." hotels (".count(array_unique(array_column($hotels,1)))." cities)";

// ── ROOM TYPES per hotel ────────────────────────────────────────────────────────
// [type_name, desc, max_guests, bed_type, area_sqft, price_multiplier, amenities]
$tiers = [
  'std'    => ['Standard Room',    'Comfortable room with all essentials, city or garden view.', 2,'Queen',280, 1.0, 'WiFi,AC,TV,Safe,Minibar'],
  'dlx'   => ['Deluxe Room',      'Spacious room with premium furnishings and upgraded bath.',  2,'King', 380, 1.6, 'WiFi,AC,TV,Safe,Minibar,Bathtub,Balcony'],
  'suite' => ['Executive Suite',  'Separate living area with butler service and lounge access.',3,'King', 600, 2.8, 'WiFi,AC,TV,Safe,Minibar,Bathtub,Living Room,Butler,Lounge Access'],
  'fam'   => ['Family Room',      'Interconnecting rooms perfect for families.',                4,'Twin+Double',480,2.0,'WiFi,AC,TV,Safe,Extra Bed,Kids Amenities'],
];

// Base price per night (Standard) per hotel — one per hotel in same order
$basePrices = [
  // Mumbai
  2800, 2000, 2200, 3000, 1400, 900,
  // Delhi
  3200, 2800, 3000, 2400, 1600, 700,
  // Bengaluru
  2600, 2200, 2400, 1400, 1100,
  // Goa
  4000, 3500, 3800, 1800, 1600,
  // Surat
  1400, 2400, 1600, 1500, 900,
  // Dubai
  18000, 15000, 9000, 11000, 3500,
];

$rtStmt = $conn->prepare("INSERT INTO room_types
  (hotel_id,type_name,description,max_guests,bed_type,area_sqft,price_per_night,amenities)
  VALUES (?,?,?,?,?,?,?,?)");

$roomTypeMap = []; // [hotelIdx][tier] => room_type_id
foreach ($hotelIds as $hi => $hotelId) {
    $base = $basePrices[$hi] ?? 1500;
    $roomTypeMap[$hi] = [];
    foreach ($tiers as $key => $tier) {
        [$tName,$tDesc,$tGuests,$tBed,$tArea,$tMult,$tAmen] = $tier;
        $price = round($base * $tMult);
        $rtStmt->bind_param("isssidds",$hotelId,$tName,$tDesc,$tGuests,$tBed,$tArea,$price,$tAmen);
        $rtStmt->execute();
        $roomTypeMap[$hi][$key] = $conn->insert_id;
    }
}
$log[] = "✅ Seeded room types";

// ── ROOMS ─────────────────────────────────────────────────────────────────────
// Each hotel: 10 Standard (floors 1-2), 8 Deluxe (floors 3-4), 4 Suite (floor 5), 4 Family (floor 6)
$rStmt = $conn->prepare("INSERT INTO rooms (hotel_id,room_type_id,room_number,floor,status) VALUES (?,?,?,?,?)");
$totalRooms = 0;

foreach ($hotelIds as $hi => $hotelId) {
    $config = [
        ['std',  10, [1,2]],
        ['dlx',  8,  [3,4]],
        ['suite',4,  [5]  ],
        ['fam',  4,  [6]  ],
    ];
    $counters = ['std'=>1,'dlx'=>1,'suite'=>1,'fam'=>1];
    foreach ($config as [$tier, $count, $floors]) {
        $rtId = $roomTypeMap[$hi][$tier];
        for ($r = 0; $r < $count; $r++) {
            $floor   = $floors[$r % count($floors)];
            $roomNum = $floor . sprintf('%02d', $counters[$tier]++);
            // Make ~10% of rooms maintenance for realism
            $status  = (rand(1,10) === 1) ? 'maintenance' : 'available';
            $rStmt->bind_param("iisis",$hotelId,$rtId,$roomNum,$floor,$status);
            $rStmt->execute();
            $totalRooms++;
        }
    }
}
$log[] = "✅ Seeded {$totalRooms} rooms across ".count($hotelIds)." hotels";

$conn->close();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>LuxeStay Setup</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#0a0d14;color:#e8e4dc;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#12161f;border:1px solid rgba(201,168,76,.25);border-radius:16px;padding:36px;max-width:680px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.5)}
h1{font-size:1.5em;color:#c9a84c;margin-bottom:6px}
.sub{color:#8a8799;font-size:.85em;margin-bottom:22px}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:22px}
.stat{background:#1a1f2e;border:1px solid rgba(201,168,76,.15);border-radius:10px;padding:14px;text-align:center}
.stat .n{font-size:1.8em;font-weight:700;color:#c9a84c}
.stat .l{font-size:.72em;color:#8a8799;margin-top:2px}
.creds{background:#1a1f2e;border-radius:10px;padding:12px 14px;font-size:.8em;margin-bottom:20px;border-left:3px solid #c9a84c}
.creds h3{color:#c9a84c;font-size:.85em;margin-bottom:6px}
.creds p{color:#8a8799;margin:2px 0}.creds strong{color:#e8e4dc}
.log{list-style:none;font-size:.8em;display:flex;flex-direction:column;gap:5px;margin-bottom:24px;max-height:280px;overflow-y:auto}
.log li{padding:5px 9px;background:#1a1f2e;border-radius:5px}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-block;padding:11px 20px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.88em;transition:opacity .2s}
.btn-gold{background:linear-gradient(135deg,#c9a84c,#a07830);color:#0a0d14}
.btn-ghost{background:rgba(201,168,76,.1);color:#c9a84c;border:1px solid rgba(201,168,76,.3)}
.btn:hover{opacity:.85}
</style>
</head>
<body>
<div class="card">
  <h1>🏨 LuxeStay — Setup Complete!</h1>
  <p class="sub">Database <strong>luxestay</strong> created and seeded.</p>

  <div class="stats">
    <div class="stat"><div class="n"><?= count($hotels) ?></div><div class="l">Hotels</div></div>
    <div class="stat"><div class="n"><?= count($hotels)*4 ?></div><div class="l">Room Types</div></div>
    <div class="stat"><div class="n"><?= $totalRooms ?></div><div class="l">Rooms</div></div>
  </div>

  <?php
  $byCityCount = array_count_values(array_column($hotels,1));
  echo '<div class="creds"><h3>🏙️ Hotels per City</h3>';
  foreach ($byCityCount as $city=>$cnt) echo "<p><strong>{$city}:</strong> {$cnt} hotels</p>";
  echo '</div>';
  ?>

  <div class="creds">
    <h3>🔐 Test Credentials</h3>
    <p><strong>Admin:</strong> admin@luxestay.com / Admin@123</p>
    <p><strong>User 1:</strong> rahul@example.com / User@123</p>
    <p><strong>User 2:</strong> priya@example.com / User@123</p>
  </div>

  <ul class="log">
    <?php foreach ($log as $l): ?>
    <li><?= htmlspecialchars($l) ?></li>
    <?php endforeach; ?>
  </ul>

  <div class="btns">
    <a class="btn btn-gold" href="index.php">🚀 Launch Chatbot</a>
    <a class="btn btn-ghost" href="auth/login.php">🔐 Login</a>
    <a class="btn btn-ghost" href="admin/dashboard.php">⚙️ Admin</a>
  </div>
</div>
</body>
</html>

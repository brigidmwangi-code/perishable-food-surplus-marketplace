<?php
// Database connection (default XAMPP: user root, empty password)
date_default_timezone_set('Africa/Nairobi');
$conn = new mysqli("localhost", "root", "", "food_surplus_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+03:00'");
session_start();

function require_role($role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header("Location: login.php");
        exit;
    }
}

function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function show_flash() {
    if (isset($_SESSION['flash'])) {
        echo "<div class='msg {$_SESSION['flash'][1]}'>" . htmlspecialchars($_SESSION['flash'][0]) . "</div>";
        unset($_SESSION['flash']);
    }
}

// Runs on every page: expires old listings/reservations, logs waste, and
// recalculates the dynamic discount from the discount_rules table.
function refresh_listings($conn) {
    // 1. Expire listings past their expiry time and log the leftover stock as wasted
    $res = $conn->query("SELECT listing_id, quantity, unit_weight_kg FROM food_listings WHERE status='Active' AND expiry_datetime < NOW()");
    while ($r = $res->fetch_assoc()) {
        if ($r['quantity'] > 0) {
            $w = $r['quantity'] * $r['unit_weight_kg'];
            $stmt = $conn->prepare("INSERT INTO waste_logs (listing_id, outcome, quantity, weight_kg, revenue_recovered) VALUES (?, 'Wasted', ?, ?, 0)");
            $stmt->bind_param("iid", $r['listing_id'], $r['quantity'], $w);
            $stmt->execute();
        }
        $conn->query("UPDATE food_listings SET status='Expired' WHERE listing_id=" . (int)$r['listing_id']);
    }
    // 2. Reservations not collected by the pickup deadline become Expired and are logged as wasted
    $res = $conn->query("SELECT r.reservation_id, r.listing_id, r.quantity, f.unit_weight_kg FROM reservations r JOIN food_listings f ON f.listing_id=r.listing_id WHERE r.status='Reserved' AND r.pickup_deadline < NOW()");
    while ($r = $res->fetch_assoc()) {
        $w = $r['quantity'] * $r['unit_weight_kg'];
        $stmt = $conn->prepare("INSERT INTO waste_logs (listing_id, reservation_id, outcome, quantity, weight_kg, revenue_recovered) VALUES (?, ?, 'Wasted', ?, ?, 0)");
        $stmt->bind_param("iiid", $r['listing_id'], $r['reservation_id'], $r['quantity'], $w);
        $stmt->execute();
        $conn->query("UPDATE reservations SET status='Expired' WHERE reservation_id=" . (int)$r['reservation_id']);
    }
    // 3. Dynamic pricing: discount depends on hours left before expiry
    $conn->query("UPDATE food_listings f
        LEFT JOIN discount_rules d ON d.is_active = 1
          AND TIMESTAMPDIFF(MINUTE, NOW(), f.expiry_datetime) / 60 >= d.min_hours_left
          AND TIMESTAMPDIFF(MINUTE, NOW(), f.expiry_datetime) / 60 < d.max_hours_left
        SET f.discount_percent = IFNULL(d.discount_percent, 0),
            f.current_price = ROUND(f.original_price * (1 - IFNULL(d.discount_percent, 0) / 100), 2)
        WHERE f.status = 'Active'");
}
refresh_listings($conn);
?>

<?php include 'db.php'; require_role('Buyer');
$bid = $_SESSION['user_id'];
$lid = (int)($_POST['listing_id'] ?? 0);
$qty = max(1, (int)($_POST['quantity'] ?? 1));

$conn->begin_transaction();
$stmt = $conn->prepare("SELECT quantity, current_price, expiry_datetime FROM food_listings WHERE listing_id=? AND status='Active' AND expiry_datetime > NOW() FOR UPDATE");
$stmt->bind_param("i", $lid); $stmt->execute();
$f = $stmt->get_result()->fetch_assoc();

if ($f && $f['quantity'] >= $qty) {
    $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $price = $f['current_price']; $deadline = $f['expiry_datetime'];   // price is locked at reservation time
    $ins = $conn->prepare("INSERT INTO reservations (listing_id, buyer_id, quantity, locked_price, claim_code, pickup_deadline) VALUES (?,?,?,?,?,?)");
    $ins->bind_param("iiidss", $lid, $bid, $qty, $price, $code, $deadline);
    $ins->execute();
    $upd = $conn->prepare("UPDATE food_listings SET quantity = quantity - ? WHERE listing_id=?");
    $upd->bind_param("ii", $qty, $lid); $upd->execute();
    $conn->commit();
    flash("Reserved! Your claim code is $code. Show it at the store to collect.");
    header("Location: buyer_dashboard.php");
} else {
    $conn->rollback();
    flash("Sorry, that item is no longer available in that quantity.", 'err');
    header("Location: search.php");
}

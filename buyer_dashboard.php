<?php include 'db.php'; require_role('Buyer');
$bid = $_SESSION['user_id'];
if (isset($_GET['cancel'])) {
    $rid = (int)$_GET['cancel'];
    $stmt = $conn->prepare("SELECT listing_id, quantity FROM reservations WHERE reservation_id=? AND buyer_id=? AND status='Reserved'");
    $stmt->bind_param("ii", $rid, $bid); $stmt->execute();
    if ($r = $stmt->get_result()->fetch_assoc()) {
        $conn->query("UPDATE reservations SET status='Cancelled' WHERE reservation_id=$rid");
        $conn->query("UPDATE food_listings SET quantity = quantity + " . (int)$r['quantity'] . " WHERE listing_id=" . (int)$r['listing_id'] . " AND status='Active'");
        flash("Reservation cancelled.");
    }
    header("Location: buyer_dashboard.php"); exit;
}
$res = $conn->query("SELECT r.*, f.item_name, v.business_name, v.address FROM reservations r
   JOIN food_listings f ON f.listing_id=r.listing_id JOIN vendor_profiles v ON v.vendor_id=f.vendor_id
   WHERE r.buyer_id=$bid ORDER BY r.reserved_at DESC");
include 'header.php'; ?>
<h1>Buyer dashboard</h1>
<?php show_flash(); ?>
<p><a class="btn" href="search.php">Browse available food</a></p>
<h2>My reservations</h2>
<p>Show your claim code at the store to collect your item and pay there.</p>
<table>
<tr><th>Item</th><th>Shop</th><th>Qty</th><th>Locked price</th><th>Claim code</th><th>Collect by</th><th>Status</th><th></th></tr>
<?php while ($r = $res->fetch_assoc()): ?>
<tr><td><?= htmlspecialchars($r['item_name']) ?></td>
<td><?= htmlspecialchars($r['business_name']) ?><br><span class="small"><?= htmlspecialchars($r['address']) ?></span></td>
<td><?= $r['quantity'] ?></td><td>Ksh <?= number_format($r['locked_price'], 0) ?></td>
<td><strong><?= $r['claim_code'] ?></strong></td><td><?= $r['pickup_deadline'] ?></td>
<td><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span></td>
<td><?php if ($r['status'] === 'Reserved'): ?><a class="btn danger" style="margin:0" href="?cancel=<?= $r['reservation_id'] ?>" onclick="return confirm('Cancel this reservation?')">Cancel</a><?php endif; ?></td></tr>
<?php endwhile; ?>
</table>
<?php include 'footer.php'; ?>

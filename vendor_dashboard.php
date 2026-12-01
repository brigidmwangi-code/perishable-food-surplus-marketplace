<?php include 'db.php'; require_role('Vendor');
$uid = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM vendor_profiles WHERE user_id=?");
$stmt->bind_param("i", $uid); $stmt->execute();
$vp = $stmt->get_result()->fetch_assoc();
if (!$vp) { die("No vendor profile found for this account."); }
$vid = (int)$vp['vendor_id'];

// Add a listing (discount and current price are worked out automatically)
if (isset($_POST['add'])) {
    $exp = str_replace('T', ' ', $_POST['expiry_datetime']) . ':00';
    $cur = $_POST['original_price'];
    $stmt = $conn->prepare("INSERT INTO food_listings (vendor_id, category_id, item_name, description, original_price, current_price, quantity, unit_weight_kg, expiry_datetime) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("iissddids", $vid, $_POST['category_id'], $_POST['item_name'], $_POST['description'], $_POST['original_price'], $cur, $_POST['quantity'], $_POST['unit_weight_kg'], $exp);
    $stmt->execute();
    refresh_listings($conn);
    flash("Listing added. The discount is applied automatically from the expiry time.");
    header("Location: vendor_dashboard.php"); exit;
}
// Remove a listing
if (isset($_GET['remove'])) {
    $stmt = $conn->prepare("UPDATE food_listings SET status='Removed' WHERE listing_id=? AND vendor_id=? AND status='Active'");
    $stmt->bind_param("ii", $_GET['remove'], $vid); $stmt->execute();
    flash("Listing removed.");
    header("Location: vendor_dashboard.php"); exit;
}
// Verify a buyer's claim code
if (isset($_POST['verify'])) {
    $code = strtoupper(trim($_POST['code']));
    $stmt = $conn->prepare("SELECT r.reservation_id, r.listing_id, r.quantity, r.locked_price, f.unit_weight_kg
        FROM reservations r JOIN food_listings f ON f.listing_id=r.listing_id
        WHERE r.claim_code=? AND f.vendor_id=? AND r.status='Reserved'");
    $stmt->bind_param("si", $code, $vid); $stmt->execute();
    if ($r = $stmt->get_result()->fetch_assoc()) {
        $conn->query("UPDATE reservations SET status='Collected', collected_at=NOW() WHERE reservation_id=" . (int)$r['reservation_id']);
        $w = $r['quantity'] * $r['unit_weight_kg']; $rev = $r['quantity'] * $r['locked_price'];
        $log = $conn->prepare("INSERT INTO waste_logs (listing_id, reservation_id, outcome, quantity, weight_kg, revenue_recovered) VALUES (?,?, 'Saved', ?, ?, ?)");
        $log->bind_param("iiidd", $r['listing_id'], $r['reservation_id'], $r['quantity'], $w, $rev);
        $log->execute();
        flash("Code $code is valid. Item handed over and marked as collected.");
    } else {
        flash("Code $code is not valid for your shop (wrong code, already used, cancelled or expired).", 'err');
    }
    header("Location: vendor_dashboard.php"); exit;
}

$cats = $conn->query("SELECT * FROM categories ORDER BY category_name");
$items = $conn->query("SELECT f.*, c.category_name, TIMESTAMPDIFF(SECOND, NOW(), f.expiry_datetime) AS secs FROM food_listings f JOIN categories c ON c.category_id=f.category_id WHERE f.vendor_id=$vid ORDER BY f.created_at DESC");
$resv = $conn->query("SELECT r.*, f.item_name, u.full_name FROM reservations r JOIN food_listings f ON f.listing_id=r.listing_id JOIN users u ON u.user_id=r.buyer_id WHERE f.vendor_id=$vid ORDER BY r.reserved_at DESC");
include 'header.php'; ?>
<h1><?= htmlspecialchars($vp['business_name']) ?> &ndash; vendor dashboard</h1>
<?php show_flash(); ?>

<h2>Verify a claim code</h2>
<form method="post" style="display:flex;gap:10px;align-items:end;max-width:480px">
  <div style="flex:1"><label style="margin:0">Buyer's claim code</label><input name="code" maxlength="8" required></div>
  <button name="verify" type="submit" style="margin:0">Verify</button>
</form>

<h2>Add surplus item</h2>
<form method="post">
  <label>Item name</label><input name="item_name" required>
  <label>Category</label>
  <select name="category_id"><?php while ($c = $cats->fetch_assoc()) echo "<option value='{$c['category_id']}'>" . htmlspecialchars($c['category_name']) . "</option>"; ?></select>
  <label>Description</label><input name="description">
  <label>Original price (Ksh)</label><input type="number" step="0.01" name="original_price" required>
  <label>Quantity</label><input type="number" name="quantity" min="1" required>
  <label>Weight of one unit (kg)</label><input type="number" step="0.01" name="unit_weight_kg" value="0.5" required>
  <label>Expiry date and time</label><input type="datetime-local" name="expiry_datetime" required>
  <button name="add" type="submit">Add item</button>
</form>

<h2>My listings</h2>
<table>
<tr><th>Item</th><th>Category</th><th>Qty</th><th>Original</th><th>Discount</th><th>Current price</th><th>Expires in</th><th>Status</th><th></th></tr>
<?php while ($r = $items->fetch_assoc()): ?>
<tr><td><?= htmlspecialchars($r['item_name']) ?></td><td><?= htmlspecialchars($r['category_name']) ?></td><td><?= $r['quantity'] ?></td>
<td><?= number_format($r['original_price'], 0) ?></td><td><?= round($r['discount_percent']) ?>%</td><td><strong><?= number_format($r['current_price'], 0) ?></strong></td>
<td><?php if ($r['status'] === 'Active'): ?><span data-secs="<?= max(0, (int)$r['secs']) ?>"></span><?php else: echo '-'; endif; ?></td>
<td><span class="badge <?= $r['status'] ?>"><?= $r['status'] ?></span></td>
<td><?php if ($r['status'] === 'Active'): ?><a class="btn danger" style="margin:0" href="?remove=<?= $r['listing_id'] ?>" onclick="return confirm('Remove this listing?')">Remove</a><?php endif; ?></td></tr>
<?php endwhile; ?>
</table>

<h2>Reservations on my items</h2>
<table>
<tr><th>Item</th><th>Buyer</th><th>Qty</th><th>Price</th><th>Claim code</th><th>Status</th></tr>
<?php while ($c = $resv->fetch_assoc()): ?>
<tr><td><?= htmlspecialchars($c['item_name']) ?></td><td><?= htmlspecialchars($c['full_name']) ?></td><td><?= $c['quantity'] ?></td>
<td><?= number_format($c['locked_price'], 0) ?></td><td><?= $c['claim_code'] ?></td><td><span class="badge <?= $c['status'] ?>"><?= $c['status'] ?></span></td></tr>
<?php endwhile; ?>
</table>
<?php include 'footer.php'; ?>

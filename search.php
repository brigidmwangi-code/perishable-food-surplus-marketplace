<?php include 'db.php';
// Buyer search page: filter by keyword, category, area, and sort
$q = trim($_GET['q'] ?? ''); $area = trim($_GET['area'] ?? ''); $cat = (int)($_GET['cat'] ?? 0);
$sort = $_GET['sort'] ?? 'expiry';
$orders = ['expiry' => 'f.expiry_datetime ASC', 'price' => 'f.current_price ASC', 'discount' => 'f.discount_percent DESC'];
$order = $orders[$sort] ?? $orders['expiry'];

$sql = "SELECT f.*, v.business_name, v.area, c.category_name FROM food_listings f
        JOIN vendor_profiles v ON v.vendor_id=f.vendor_id
        JOIN users u ON u.user_id=v.user_id
        JOIN categories c ON c.category_id=f.category_id
        WHERE f.status='Active' AND f.expiry_datetime > NOW() AND f.quantity > 0 AND u.status='Active'";
$types = ''; $params = [];
if ($q !== '')    { $sql .= " AND (f.item_name LIKE ? OR v.business_name LIKE ?)"; $types .= 'ss'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($area !== '') { $sql .= " AND v.area LIKE ?"; $types .= 's'; $params[] = "%$area%"; }
if ($cat > 0)     { $sql .= " AND f.category_id = ?"; $types .= 'i'; $params[] = $cat; }
$sql .= " ORDER BY $order";
$stmt = $conn->prepare($sql);
if ($types !== '') { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$rows = $stmt->get_result();
$cats = $conn->query("SELECT * FROM categories ORDER BY category_name");
include 'header.php'; ?>
<h1>Browse surplus food</h1>
<?php show_flash(); ?>
<form class="filters" method="get">
  <input name="q" placeholder="Search item or shop" value="<?= htmlspecialchars($q) ?>">
  <input name="area" placeholder="Area" value="<?= htmlspecialchars($area) ?>">
  <select name="cat">
    <option value="0">All categories</option>
    <?php while ($c = $cats->fetch_assoc()): ?>
      <option value="<?= $c['category_id'] ?>" <?= $cat == $c['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['category_name']) ?></option>
    <?php endwhile; ?>
  </select>
  <select name="sort">
    <option value="expiry" <?= $sort=='expiry'?'selected':'' ?>>Expiring soonest</option>
    <option value="price" <?= $sort=='price'?'selected':'' ?>>Lowest price</option>
    <option value="discount" <?= $sort=='discount'?'selected':'' ?>>Biggest discount</option>
  </select>
  <button type="submit">Search</button>
</form>

<table>
<tr><th>Item</th><th>Shop</th><th>Area</th><th>Category</th><th>Price (Ksh)</th><th>Left</th><th>Expires in</th><th>Reserve</th></tr>
<?php $n = 0; while ($r = $rows->fetch_assoc()): $n++; ?>
<tr>
  <td><?= htmlspecialchars($r['item_name']) ?><br><span class="small"><?= htmlspecialchars($r['description']) ?></span></td>
  <td><?= htmlspecialchars($r['business_name']) ?></td>
  <td><?= htmlspecialchars($r['area']) ?></td>
  <td><?= htmlspecialchars($r['category_name']) ?></td>
  <td><s class="small"><?= number_format($r['original_price'], 0) ?></s> <strong><?= number_format($r['current_price'], 0) ?></strong> (-<?= round($r['discount_percent']) ?>%)</td>
  <td><?= $r['quantity'] ?></td>
  <td><span data-secs="<?= max(0, strtotime($r['expiry_datetime']) - time()) ?>"></span></td>
  <td>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Buyer'): ?>
      <form method="post" action="reserve.php" style="padding:0;background:none;display:flex;gap:6px">
        <input type="hidden" name="listing_id" value="<?= $r['listing_id'] ?>">
        <input type="number" name="quantity" value="1" min="1" max="<?= $r['quantity'] ?>" style="width:60px;margin:0">
        <button type="submit" style="margin:0">Reserve</button>
      </form>
    <?php else: ?>
      <a class="btn light" href="login.php">Log in to reserve</a>
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>
</table>
<?php if ($n === 0) echo "<p>No listings match your search.</p>"; ?>
<?php include 'footer.php'; ?>

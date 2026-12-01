<?php include 'db.php'; include 'header.php';
$feat = $conn->query("SELECT f.*, v.business_name FROM food_listings f JOIN vendor_profiles v ON v.vendor_id=f.vendor_id
   JOIN users u ON u.user_id=v.user_id
   WHERE f.status='Active' AND f.expiry_datetime > NOW() AND f.quantity > 0 AND u.status='Active'
   ORDER BY f.discount_percent DESC, f.expiry_datetime ASC LIMIT 4");
?>
<div class="hero">
  <h1>Save surplus food. Pay less.</h1>
  <p>Local bakeries and grocery stores list food close to its expiry date at a lower price. Reserve online and pay in store.</p>
  <form action="search.php" method="get">
    <input name="area" placeholder="Enter your area (for example, Westlands)">
    <button type="submit">Search</button>
    <a class="btn light" href="register.php">Register as Vendor</a>
  </form>
</div>

<h2>How it works</h2>
<div class="steps">
  <div class="step"><strong>1. Vendors list surplus food</strong><p>Vendors add items that are close to their expiry date.</p></div>
  <div class="step"><strong>2. Prices drop automatically</strong><p>The discount grows as the expiry time gets closer.</p></div>
  <div class="step"><strong>3. Reserve and collect</strong><p>Buyers reserve online, get a claim code and pay in store.</p></div>
</div>

<h2>Featured discounted items</h2>
<div class="cards">
<?php while ($r = $feat->fetch_assoc()): ?>
  <div class="card">
    <div class="name"><?= htmlspecialchars($r['item_name']) ?></div>
    <div class="meta"><?= htmlspecialchars($r['business_name']) ?></div>
    <div class="price">Ksh <?= number_format($r['current_price'], 0) ?> (-<?= round($r['discount_percent']) ?>%)</div>
    <div class="meta">Expires in <span data-secs="<?= max(0, strtotime($r['expiry_datetime']) - time()) ?>"></span></div>
    <a class="btn" href="search.php?q=<?= urlencode($r['item_name']) ?>">View details</a>
  </div>
<?php endwhile; ?>
</div>
<?php include 'footer.php'; ?>

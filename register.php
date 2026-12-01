<?php include 'db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']); $email = trim($_POST['email']); $phone = trim($_POST['phone']);
    $role = ($_POST['role'] === 'Vendor') ? 'Vendor' : 'Buyer';
    $area = trim($_POST['area']);
    $biz  = trim($_POST['business_name'] ?? '');
    if ($name === '' || $email === '' || strlen($_POST['password']) < 6 || ($role === 'Vendor' && $biz === '')) {
        $msg = "<div class='msg err'>Fill all required fields. Password must be at least 6 characters.</div>";
    } else {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $status = ($role === 'Vendor') ? 'Pending' : 'Active';   // vendors must be approved by the admin
        $conn->begin_transaction();
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status, preferred_area) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $name, $email, $phone, $hash, $role, $status, $area);
        if ($stmt->execute()) {
            if ($role === 'Vendor') {
                $uid = $conn->insert_id;
                $type = trim($_POST['business_type']); $addr = trim($_POST['address']);
                $vp = $conn->prepare("INSERT INTO vendor_profiles (user_id, business_name, business_type, address, area) VALUES (?,?,?,?,?)");
                $vp->bind_param("issss", $uid, $biz, $type, $addr, $area);
                $vp->execute();
            }
            $conn->commit();
            $extra = ($role === 'Vendor') ? " Your vendor account must be approved by the admin before you can log in." : "";
            $msg = "<div class='msg ok'>Account created.$extra <a href='login.php'>Log in</a></div>";
        } else {
            $conn->rollback();
            $msg = "<div class='msg err'>That email is already registered.</div>";
        }
    }
}
include 'header.php'; ?>
<h1>Register</h1>
<?= $msg ?>
<form method="post">
  <label>Full name *</label><input name="full_name" required>
  <label>Email *</label><input type="email" name="email" required>
  <label>Phone</label><input name="phone">
  <label>Password * (at least 6 characters)</label><input type="password" name="password" required>
  <label>Area (for example, Westlands)</label><input name="area">
  <label>I am a *</label>
  <select name="role" id="role" onchange="document.getElementById('vendorBox').style.display = this.value=='Vendor' ? 'block' : 'none'">
    <option value="Buyer">Buyer</option><option value="Vendor">Vendor</option>
  </select>
  <div id="vendorBox" style="display:none">
    <label>Business name *</label><input name="business_name">
    <label>Business type</label>
    <select name="business_type"><option>Bakery</option><option>Grocery store</option><option>Supermarket</option><option>Other</option></select>
    <label>Address</label><input name="address">
  </div>
  <button type="submit">Create account</button>
</form>
<?php include 'footer.php'; ?>

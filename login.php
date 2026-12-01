<?php include 'db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $_POST['email']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($_POST['password'], $user['password_hash'])) {
        if ($user['status'] === 'Pending')   { $msg = "<div class='msg err'>Your account is waiting for admin approval.</div>"; }
        elseif ($user['status'] === 'Suspended') { $msg = "<div class='msg err'>Your account has been suspended. Contact the admin.</div>"; }
        else {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header("Location: " . strtolower($user['role']) . "_dashboard.php");
            exit;
        }
    } else {
        $msg = "<div class='msg err'>Wrong email or password.</div>";
    }
}
include 'header.php'; ?>
<h1>Log in</h1>
<?= $msg ?>
<form method="post">
  <label>Email</label><input type="email" name="email" required>
  <label>Password</label><input type="password" name="password" required>
  <button type="submit">Log in</button>
</form>
<?php include 'footer.php'; ?>

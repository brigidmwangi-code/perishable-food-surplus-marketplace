<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Surplus Food Marketplace</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
  <a class="brand" href="index.php">Surplus Food Marketplace</a>
  <span>
    <a href="index.php">Home</a>
    <a href="search.php">Browse Listings</a>
  <?php if (isset($_SESSION['user_id'])): ?>
    <a href="<?= strtolower($_SESSION['role']) ?>_dashboard.php">Dashboard</a>
    <a href="logout.php">Log out</a>
    <strong><?= htmlspecialchars($_SESSION['name']) ?> (<?= strtolower($_SESSION['role']) ?>)</strong>
  <?php else: ?>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
  <?php endif; ?>
  </span>
</nav>
<main>

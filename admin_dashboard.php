<?php include 'db.php'; require_role('Admin');
// Activate / suspend accounts
if (isset($_GET['set']) && isset($_GET['id'])) {
    $new = in_array($_GET['set'], ['Active', 'Suspended']) ? $_GET['set'] : 'Active';
    $stmt = $conn->prepare("UPDATE users SET status=? WHERE user_id=? AND role<>'Admin'");
    $stmt->bind_param("si", $new, $_GET['id']); $stmt->execute();
    flash("Account updated.");
    header("Location: admin_dashboard.php"); exit;
}
$users = $conn->query("SELECT u.*, v.business_name FROM users u LEFT JOIN vendor_profiles v ON v.user_id=u.user_id ORDER BY FIELD(u.status,'Pending','Active','Suspended'), u.role");
$w = $conn->query("SELECT outcome, IFNULL(SUM(weight_kg),0) kg, IFNULL(SUM(revenue_recovered),0) rev FROM waste_logs GROUP BY outcome");
$saved = 0; $wasted = 0; $rev = 0;
while ($r = $w->fetch_assoc()) { if ($r['outcome'] === 'Saved') { $saved = (float)$r['kg']; $rev = (float)$r['rev']; } else { $wasted = (float)$r['kg']; } }
$rs = $conn->query("SELECT status, COUNT(*) n FROM reservations GROUP BY status");
$rl = []; $rc = [];
while ($r = $rs->fetch_assoc()) { $rl[] = $r['status']; $rc[] = (int)$r['n']; }
$tot = [
 'Users' => $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'],
 'Active listings' => $conn->query("SELECT COUNT(*) c FROM food_listings WHERE status='Active'")->fetch_assoc()['c'],
 'Reservations' => $conn->query("SELECT COUNT(*) c FROM reservations")->fetch_assoc()['c'],
];
include 'header.php'; ?>
<h1>Admin analytics dashboard</h1>
<?php show_flash(); ?>
<p><?php foreach ($tot as $k => $v) echo "<strong>$k:</strong> $v &nbsp; "; ?></p>
<p><strong>Total kg saved:</strong> <?= number_format($saved, 1) ?> kg &nbsp;
   <strong>Total kg wasted:</strong> <?= number_format($wasted, 1) ?> kg &nbsp;
   <strong>Revenue recovered:</strong> Ksh <?= number_format($rev, 0) ?></p>

<div class="chart-row">
  <div class="chart-box"><canvas id="kgChart"></canvas></div>
  <div class="chart-box"><canvas id="resChart"></canvas></div>
</div>

<h2>Accounts</h2>
<table>
<tr><th>Name</th><th>Business</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
<?php while ($u = $users->fetch_assoc()): ?>
<tr><td><?= htmlspecialchars($u['full_name']) ?></td><td><?= htmlspecialchars($u['business_name'] ?? '-') ?></td>
<td><?= htmlspecialchars($u['email']) ?></td><td><?= $u['role'] ?></td><td><span class="badge <?= $u['status'] ?>"><?= $u['status'] ?></span></td>
<td><?php if ($u['role'] !== 'Admin'):
  if ($u['status'] !== 'Active') echo "<a class='btn' style='margin:0' href='?set=Active&id={$u['user_id']}'>" . ($u['status']==='Pending' ? 'Approve' : 'Activate') . "</a> ";
  if ($u['status'] !== 'Suspended') echo "<a class='btn danger' style='margin:0' href='?set=Suspended&id={$u['user_id']}'>Suspend</a>";
endif; ?></td></tr>
<?php endwhile; ?>
</table>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('kgChart'), {
  type: 'bar',
  data: { labels: ['Saved (kg)', 'Wasted (kg)'], datasets: [{ label: 'Food weight', data: [<?= $saved ?>, <?= $wasted ?>] }] },
  options: { plugins: { title: { display: true, text: 'Food saved vs wasted' } }, scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('resChart'), {
  type: 'bar',
  data: { labels: <?= json_encode($rl) ?>, datasets: [{ label: 'Reservations', data: <?= json_encode($rc) ?> }] },
  options: { plugins: { title: { display: true, text: 'Reservations by status' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php include 'footer.php'; ?>

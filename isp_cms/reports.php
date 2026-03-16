<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){ header("Location: dashboard.php"); exit; }

// Daily, weekly, monthly total tickets
$daily = $conn->query("SELECT COUNT(*) AS total, DATE(created_at) AS day FROM tickets GROUP BY day ORDER BY day DESC LIMIT 7");
$weekly = $conn->query("SELECT COUNT(*) AS total, WEEK(created_at) AS week FROM tickets GROUP BY week ORDER BY week DESC LIMIT 4");
$monthly = $conn->query("SELECT COUNT(*) AS total, MONTH(created_at) AS month FROM tickets GROUP BY month ORDER BY month DESC LIMIT 12");

// Tickets resolved by each agent
$agent_daily = $conn->query("SELECT assigned_to, u.name, COUNT(*) AS resolved
                             FROM tickets t
                             JOIN users u ON t.assigned_to=u.user_id
                             WHERE t.status='resolved' AND DATE(updated_at)=CURDATE()
                             GROUP BY assigned_to");

$agent_weekly = $conn->query("SELECT assigned_to, u.name, COUNT(*) AS resolved
                              FROM tickets t
                              JOIN users u ON t.assigned_to=u.user_id
                              WHERE t.status='resolved' AND WEEK(updated_at)=WEEK(CURDATE())
                              GROUP BY assigned_to");

$agent_monthly = $conn->query("SELECT assigned_to, u.name, COUNT(*) AS resolved
                               FROM tickets t
                               JOIN users u ON t.assigned_to=u.user_id
                               WHERE t.status='resolved' AND MONTH(updated_at)=MONTH(CURDATE())
                               GROUP BY assigned_to");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reports</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h2>Reports</h2>

<h3>Total Tickets</h3>
<h4>Daily (Last 7 days)</h4>
<table border="1"><tr><th>Date</th><th>Total Tickets</th></tr>
<?php while($r = $daily->fetch_assoc()){ ?>
<tr><td><?= $r['day'] ?></td><td><?= $r['total'] ?></td></tr>
<?php } ?></table>

<h4>Weekly (Last 4 weeks)</h4>
<table border="1"><tr><th>Week</th><th>Total Tickets</th></tr>
<?php while($r = $weekly->fetch_assoc()){ ?>
<tr><td><?= $r['week'] ?></td><td><?= $r['total'] ?></td></tr>
<?php } ?></table>

<h4>Monthly (Last 12 months)</h4>
<table border="1"><tr><th>Month</th><th>Total Tickets</th></tr>
<?php while($r = $monthly->fetch_assoc()){ ?>
<tr><td><?= $r['month'] ?></td><td><?= $r['total'] ?></td></tr>
<?php } ?></table>

<h3>Resolved Tickets by Agents</h3>
<h4>Daily</h4>
<table border="1"><tr><th>Agent</th><th>Resolved Tickets</th></tr>
<?php while($r = $agent_daily->fetch_assoc()){ ?>
<tr><td><?= $r['name'] ?></td><td><?= $r['resolved'] ?></td></tr>
<?php } ?></table>

<h4>Weekly</h4>
<table border="1"><tr><th>Agent</th><th>Resolved Tickets</th></tr>
<?php while($r = $agent_weekly->fetch_assoc()){ ?>
<tr><td><?= $r['name'] ?></td><td><?= $r['resolved'] ?></td></tr>
<?php } ?></table>

<h4>Monthly</h4>
<table border="1"><tr><th>Agent</th><th>Resolved Tickets</th></tr>
<?php while($r = $agent_monthly->fetch_assoc()){ ?>
<tr><td><?= $r['name'] ?></td><td><?= $r['resolved'] ?></td></tr>
<?php } ?></table>

</body>
</html>
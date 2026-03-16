<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id'])) header("Location: index.html");
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Language support
if(isset($_GET['lang']) && in_array($_GET['lang'],['en','fa'])) $_SESSION['lang'] = $_GET['lang'];
elseif(!isset($_SESSION['lang'])) $_SESSION['lang']='en';
$L = include('lang/'.$_SESSION['lang'].'.php');

// Role-based tickets query
if($role=='admin'){
    $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, u.name AS customer, a.name AS agent
            FROM tickets t
            LEFT JOIN users u ON t.user_id=u.user_id
            LEFT JOIN users a ON t.assigned_to=a.user_id
            ORDER BY t.created_at DESC";
} elseif($role=='agent'){
    $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, u.name AS customer
            FROM tickets t
            LEFT JOIN users u ON t.user_id=u.user_id
            WHERE t.assigned_to=$user_id
            ORDER BY t.created_at DESC";
} else{
    $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, a.name AS agent
            FROM tickets t
            LEFT JOIN users a ON t.assigned_to=a.user_id
            WHERE t.user_id=$user_id
            ORDER BY t.created_at DESC";
}
$result = $conn->query($sql);

// Charts data
$daily_chart = $conn->query("SELECT DATE(created_at) as day, COUNT(*) as total FROM tickets GROUP BY day ORDER BY day DESC LIMIT 7");
$agent_chart = $conn->query("SELECT u.name as agent, COUNT(*) as resolved FROM tickets t JOIN users u ON t.assigned_to=u.user_id WHERE t.status='resolved' GROUP BY t.assigned_to");

$daily_labels=[]; $daily_values=[];
while($row=$daily_chart->fetch_assoc()){ $daily_labels[]=$row['day']; $daily_values[]=$row['total']; }

$agent_labels=[]; $agent_values=[];
while($row=$agent_chart->fetch_assoc()){ $agent_labels[]=$row['agent']; $agent_values[]=$row['resolved']; }
?>
<!DOCTYPE html>
<html>
<head>
<title><?= $L['dashboard'] ?></title>
<link rel="stylesheet" href="style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<?php
if(isset($_GET['lang']) && in_array($_GET['lang'], ['en','fa'])){
    $_SESSION['lang'] = $_GET['lang'];
} elseif(!isset($_SESSION['lang'])){
    $_SESSION['lang'] = 'en'; // default
}

$lang_file = 'lang/'.$_SESSION['lang'].'.php';
$L = include($lang_file);
?>
<nav>
<h1>ISP Complaint System</h1>
<ul>
<li><a href="dashboard.php"><?= $L['dashboard'] ?></a></li>
<li><a href="assign_ticket.php"><?= $L['assign_ticket'] ?></a></li>
<li><a href="create_ticket.php"><?= $L['create_ticket'] ?></a></li>
<li><a href="logout.php"><?= $L['logout'] ?></a></li>
<li>
<form method="GET" style="display:inline;">
<select name="lang" onchange="this.form.submit()">
<option value="en" <?= $_SESSION['lang']=='en'?'selected':'' ?>>English</option>
<option value="fa" <?= $_SESSION['lang']=='fa'?'selected':'' ?>>فارسی</option>
</select>
</form>
</li>
</ul>
</nav>

<nav>
<h1>ISP CMS</h1>
<ul>
<li><a href="dashboard.php"><?= $L['dashboard'] ?></a></li>
<?php if($role=='admin'){ ?>
<li><a href="assign_ticket.php"><?= $L['assign_ticket'] ?></a></li>
<li><a href="create_ticket.php"><?= $L['create_ticket'] ?></a></li>
<li><a href="upload_users.php"><?= $L['upload_users'] ?></a></li>
<li><a href="reports.php"><?= $L['reports'] ?></a></li>
<?php } elseif($role=='customer'){ ?>
<li><a href="create_ticket.php"><?= $L['create_ticket'] ?></a></li>
<?php } ?>
<li><a href="logout.php"><?= $L['logout'] ?></a></li>
<li>
<form method="GET"><select name="lang" onchange="this.form.submit()">
<option value="en" <?= $_SESSION['lang']=='en'?'selected':'' ?>>English</option>
<option value="fa" <?= $_SESSION['lang']=='fa'?'selected':'' ?>>فارسی</option>
</select></form>
</li>
</ul>
</nav>

<main>
<h2><?= ucfirst($role)." ".$L['dashboard'] ?></h2>

<!-- Dashboard Cards -->
<div class="cards">
<div class="card">Total Tickets: <?= $conn->query("SELECT COUNT(*) as total FROM tickets")->fetch_assoc()['total'] ?></div>
<div class="card">Open: <?= $conn->query("SELECT COUNT(*) as total FROM tickets WHERE status='open'")->fetch_assoc()['total'] ?></div>
<div class="card">Resolved: <?= $conn->query("SELECT COUNT(*) as total FROM tickets WHERE status='resolved'")->fetch_assoc()['total'] ?></div>
<div class="card">Closed: <?= $conn->query("SELECT COUNT(*) as total FROM tickets WHERE status='closed'")->fetch_assoc()['total'] ?></div>
</div>

<!-- Charts -->
<h3>Tickets Last 7 Days</h3>
<canvas id="dailyTicketsChart" width="400" height="200"></canvas>
<h3>Resolved Tickets by Agent</h3>
<canvas id="agentResolvedChart" width="400" height="200"></canvas>

<!-- Tickets Table -->
<table>
<tr><th>ID</th><th>Subject</th><th><?= $L['status'] ?></th><th><?= $L['priority'] ?></th>
<?php if($role=='admin'){ echo "<th>".$L['customer']."</th><th>".$L['agent']."</th><th>".$L['action']."</th>"; }
elseif($role=='agent'){ echo "<th>".$L['customer']."</th><th>".$L['action']."</th>"; }
else{ echo "<th>".$L['agent']."</th><th>".$L['action']."</th>"; } ?>
</tr>
<?php while($row=$result->fetch_assoc()){ ?>
<tr class="<?= $row['status'] ?>">
<td><?= $row['ticket_id'] ?></td>
<td><?= $row['subject'] ?></td>
<td><?= ucfirst(str_replace('_',' ',$row['status'])) ?></td>
<td><?= ucfirst($row['priority']) ?></td>
<?php if($role=='admin'){ ?>
<td><?= $row['customer'] ?></td><td><?= $row['agent'] ?? 'Unassigned' ?></td>
<td><a class="btn" href="javascript:void(0)" onclick="openModal(<?= $row['ticket_id'] ?>,'<?= $row['status'] ?>')"><?= $L['update_ticket'] ?></a></td>
<?php } elseif($role=='agent'){ ?>
<td><?= $row['customer'] ?></td><td><a class="btn" href="javascript:void(0)" onclick="openModal(<?= $row['ticket_id'] ?>,'<?= $row['status'] ?>')"><?= $L['update_ticket'] ?></a></td>
<?php } else{ ?>
<td><?= $row['agent'] ?? 'Unassigned' ?></td>
<td><a class="btn" href="javascript:void(0)" onclick="openModal(<?= $row['ticket_id'] ?>,'<?= $row['status'] ?>')"><?= $L['update_ticket'] ?></a></td>
<?php } ?>
</tr>
<?php
// Total tickets per day (last 7 days)
$daily_chart = $conn->query("
    SELECT DATE(created_at) as day, COUNT(*) as total
    FROM tickets
    GROUP BY day
    ORDER BY day DESC
    LIMIT 7
");

// Tickets resolved by each agent (last 7 days)
$agent_chart = $conn->query("
    SELECT u.name as agent, COUNT(*) as resolved
    FROM tickets t
    JOIN users u ON t.assigned_to=u.user_id
    WHERE t.status='resolved' AND t.assigned_to IS NOT NULL
    GROUP BY t.assigned_to
");

// Convert PHP results to JS arrays
$daily_labels = []; $daily_values = [];
while($row = $daily_chart->fetch_assoc()){ 
    $daily_labels[] = $row['day']; 
    $daily_values[] = $row['total'];
}

$agent_labels = []; $agent_values = [];
while($row = $agent_chart->fetch_assoc()){ 
    $agent_labels[] = $row['agent']; 
    $agent_values[] = $row['resolved'];
}
?>
<?php } ?>
</table>

<script>
// Daily Tickets Chart
var ctx = document.getElementById('dailyTicketsChart').getContext('2d');
var dailyChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_reverse($daily_labels)) ?>,
        datasets: [{
            label: 'Tickets',
            data: <?= json_encode(array_reverse($daily_values)) ?>,
            backgroundColor: 'rgba(52, 152, 219, 0.6)',
            borderColor: 'rgba(41, 128, 185, 1)',
            borderWidth: 1
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});

// Resolved Tickets by Agent
var ctx2 = document.getElementById('agentResolvedChart').getContext('2d');
var agentChart = new Chart(ctx2, {
    type: 'pie',
    data: {
        labels: <?= json_encode($agent_labels) ?>,
        datasets: [{
            label: 'Resolved Tickets',
            data: <?= json_encode($agent_values) ?>,
            backgroundColor: [
                '#27ae60','#f39c12','#c0392b','#8e44ad','#3498db','#16a085'
            ]
        }]
    },
    options: { responsive: true }
});
</script>

<!-- Update Modal -->
<div id="updateModal" class="modal">
<div class="modal-content">
<span class="close">&times;</span>
<h3><?= $L['update_ticket'] ?></h3>
<form id="updateForm" method="POST" action="update_ticket_modal.php">
<input type="hidden" name="ticket_id" id="modal_ticket_id">
<label><?= $L['status'] ?></label>
<select name="status" id="modal_status">
<option value="open"><?= $L['open'] ?></option>
<option value="in_progress"><?= $L['in_progress'] ?></option>
<option value="resolved"><?= $L['resolved'] ?></option>
<option value="closed"><?= $L['closed'] ?></option>
</select><br><br>
<button type="submit" class="btn"><?= $L['submit'] ?></button>
</form>
</div>
</div>

<script>
// Modal JS
var modal = document.getElementById("updateModal");
var closeBtn = document.getElementsByClassName("close")[0];
function openModal(ticket_id,status){
document.getElementById("modal_ticket_id").value = ticket_id;
document.getElementById("modal_status").value = status;
modal.style.display = "block";
}
closeBtn.onclick=function(){modal.style.display="none";}
window.onclick=function(e){if(e.target==modal){modal.style.display="none";}}

// Charts
var ctx=document.getElementById('dailyTicketsChart').getContext('2d');
var dailyChart=new Chart(ctx,{type:'bar',data:{labels:<?= json_encode(array_reverse($daily_labels)) ?>,datasets:[{label:'Tickets',data:<?= json_encode(array_reverse($daily_values)) ?>,backgroundColor:'rgba(52,152,219,0.6)',borderColor:'rgba(41,128,185,1)',borderWidth:1}]},options:{scales:{y:{beginAtZero:true}}}});
var ctx2=document.getElementById('agentResolvedChart').getContext('2d');
var agentChart=new Chart(ctx2,{type:'pie',data:{labels:<?= json_encode($agent_labels) ?>,datasets:[{label:'Resolved Tickets',data:<?= json_encode($agent_values) ?>,backgroundColor:['#27ae60','#f39c12','#c0392b','#8e44ad','#3498db','#16a085']}]},options:{responsive:true}});
</script>

<h3>Tickets Over Last 7 Days</h3>
<canvas id="dailyTicketsChart" width="400" height="200"></canvas>

<h3>Resolved Tickets by Agents</h3>
<canvas id="agentResolvedChart" width="400" height="200"></canvas>

</main>
<script>
// Daily Tickets Chart
var ctx = document.getElementById('dailyTicketsChart').getContext('2d');
var dailyChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_reverse($daily_labels)) ?>,
        datasets: [{
            label: 'Tickets',
            data: <?= json_encode(array_reverse($daily_values)) ?>,
            backgroundColor: 'rgba(52, 152, 219, 0.6)',
            borderColor: 'rgba(41, 128, 185, 1)',
            borderWidth: 1
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});

// Resolved Tickets by Agent
var ctx2 = document.getElementById('agentResolvedChart').getContext('2d');
var agentChart = new Chart(ctx2, {
    type: 'pie',
    data: {
        labels: <?= json_encode($agent_labels) ?>,
        datasets: [{
            label: 'Resolved Tickets',
            data: <?= json_encode($agent_values) ?>,
            backgroundColor: [
                '#27ae60','#f39c12','#c0392b','#8e44ad','#3498db','#16a085'
            ]
        }]
    },
    options: { responsive: true }
});
</script>
</body>
</html>
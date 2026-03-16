<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){ 
    header("Location: index.html"); exit; 
}

require_once 'vendor/autoload.php';
use Twilio\Rest\Client;

if($_SERVER['REQUEST_METHOD']=='POST'){
    $ticket_id = $_POST['ticket_id'];
    $agent_id = $_POST['agent_id'];

    // Update ticket assignment
    $stmt = $conn->prepare("UPDATE tickets SET assigned_to=? WHERE ticket_id=?");
    $stmt->bind_param("ii", $agent_id, $ticket_id);
    $stmt->execute();

    // Get ticket and users info
    $res = $conn->query("SELECT t.subject, c.name AS customer_name, c.phone AS customer_phone, a.name AS agent_name, a.phone AS agent_phone 
                         FROM tickets t 
                         JOIN users c ON t.user_id=c.user_id 
                         JOIN users a ON a.user_id=$agent_id 
                         WHERE t.ticket_id=$ticket_id");
    $data = $res->fetch_assoc();

    $ticket_subject = $data['subject'];
    $customer_name = $data['customer_name'];
    $customer_phone = $data['customer_phone'];
    $agent_name = $data['agent_name'];
    $agent_phone = $data['agent_phone'];

    // Twilio WhatsApp
    $sid    = "YOUR_TWILIO_SID";
    $token  = "YOUR_TWILIO_AUTH_TOKEN";
    $twilio = new Client($sid, $token);

    $msg_customer = "Hello $customer_name, your ticket '$ticket_subject' has been assigned to agent $agent_name.";
    $msg_agent    = "Hello $agent_name, a new ticket '$ticket_subject' has been assigned to you.";

    try {
        $twilio->messages->create("whatsapp:+$customer_phone", ["from" => "whatsapp:+14155238886", "body" => $msg_customer]);
        $twilio->messages->create("whatsapp:+$agent_phone", ["from" => "whatsapp:+14155238886", "body" => $msg_agent]);
        echo "Ticket assigned and WhatsApp notifications sent!";
    } catch (Exception $e) {
        echo "Assignment done but WhatsApp failed: " . $e->getMessage();
    }
}

// Get all agents and tickets for dropdown
$agents = $conn->query("SELECT * FROM users WHERE role='agent'");
$tickets = $conn->query("SELECT * FROM tickets WHERE status!='closed'");
?>
<!DOCTYPE html>
<html>
<head><title>Assign Ticket</title></head>
<body>
<h2>Assign Ticket to Agent</h2>
<form method="POST">
<select name="ticket_id">
<?php while($t = $tickets->fetch_assoc()){ ?>
<option value="<?= $t['ticket_id'] ?>"><?= $t['ticket_id'] ?> - <?= $t['subject'] ?></option>
<?php } ?>
</select><br>
<select name="agent_id">
<?php while($a = $agents->fetch_assoc()){ ?>
<option value="<?= $a['user_id'] ?>"><?= $a['name'] ?></option>
<?php } ?>
</select><br>
<button type="submit">Assign Ticket</button>
</form>
</body>
</html>
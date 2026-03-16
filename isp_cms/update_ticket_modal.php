<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.html"); exit; }
require_once 'vendor/autoload.php';
use Twilio\Rest\Client;

$ticket_id = $_POST['ticket_id'];
$status = $_POST['status'];

// Update ticket
$stmt = $conn->prepare("UPDATE tickets SET status=?, updated_at=NOW() WHERE ticket_id=?");
$stmt->bind_param("si", $status, $ticket_id);
$stmt->execute();

// Get customer & agent info
$res = $conn->query("SELECT t.subject, c.name AS customer_name, c.phone AS customer_phone,
                            a.name AS agent_name, a.phone AS agent_phone
                     FROM tickets t
                     JOIN users c ON t.user_id=c.user_id
                     LEFT JOIN users a ON t.assigned_to=a.user_id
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

$msg_customer = "Hello $customer_name, your ticket '$ticket_subject' status is now: $status";
try { $twilio->messages->create("whatsapp:+$customer_phone", ["from"=>"whatsapp:+14155238886", "body"=>$msg_customer]); } catch(Exception $e){}

if($agent_phone){
    $msg_agent = "Hello $agent_name, ticket '$ticket_subject' status updated to: $status";
    try { $twilio->messages->create("whatsapp:+$agent_phone", ["from"=>"whatsapp:+14155238886", "body"=>$msg_agent]); } catch(Exception $e){}
}

header("Location: dashboard.php");
exit;
?>
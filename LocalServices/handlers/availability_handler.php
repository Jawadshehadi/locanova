<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';
verify_csrf();

$pid=(int)$_SESSION['provider_id'];
$action=$_POST['action'] ?? '';

try {
  if ($action==='add') {
    $from=s($_POST['available_from'] ?? '');
    $to  =s($_POST['available_to'] ?? '');
    if (!$from || !$to || strtotime($to)<=strtotime($from)) throw new RuntimeException('End time must be after start time.');
    $stmt=$conn->prepare("INSERT INTO availability (owner_id, available_from, available_to) VALUES (?,?,?)");
    $stmt->bind_param('iss',$pid,$from,$to);
    $stmt->execute();
    $_SESSION['success_message']='Availability added successfully!';
  } elseif ($action==='delete') {
    $id=(int)($_POST['availability_id'] ?? 0);
    $stmt=$conn->prepare("DELETE FROM availability WHERE id=? AND owner_id=?");
    $stmt->bind_param('ii',$id,$pid);
    $stmt->execute();
    $_SESSION['success_message']='Availability deleted successfully!';
  } else {
    throw new RuntimeException('Invalid action.');
  }
} catch (Throwable $e) {
  $_SESSION['error_message']='Error: '.$e->getMessage();
}
header('Location: ../dashboard.php?section=availability');
exit;

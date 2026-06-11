<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';
verify_csrf();

$pid=(int)$_SESSION['provider_id'];
$action=$_POST['action'] ?? '';

try {
  if ($action==='create') {
    $sid=(int)($_POST['service_id']??0);
    $title=s($_POST['title']??''); $desc=s($_POST['description']??'');
    $pct=(float)($_POST['discount_percent']??0);
    $sd=s($_POST['start_date']??''); $ed=s($_POST['end_date']??'');
    if (!$sid||!$title||!$desc||!$sd||!$ed) throw new RuntimeException('Missing fields.');

    // verify service ownership
    if (!guard_owner_row($conn,'services',$sid,$pid,'id')) throw new RuntimeException('Invalid service.');

    $stmt=$conn->prepare("INSERT INTO discounts (owner_id, service_id, title, description, discount_percent, start_date, end_date) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param('iissdss',$pid,$sid,$title,$desc,$pct,$sd,$ed);
    $stmt->execute();

    $_SESSION['success_message']='Discount posted successfully!';
    header('Location: ../dashboard.php?section=discounts'); exit;

  } elseif ($action==='delete') {
    $id=(int)($_POST['discount_id']??0);
    $stmt=$conn->prepare("DELETE FROM discounts WHERE discount_id=? AND owner_id=?");
    $stmt->bind_param('ii',$id,$pid); $stmt->execute();
    $_SESSION['success_message']='Discount deleted successfully!';
    header('Location: ../dashboard.php?section=discounts'); exit;

  } else {
    throw new RuntimeException('Invalid action.');
  }
} catch(Throwable $e){
  $_SESSION['error_message']='Error: '.$e->getMessage();
  header('Location: ../dashboard.php?section=discounts'); exit;
}

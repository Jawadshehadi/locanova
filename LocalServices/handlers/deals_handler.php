<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';
verify_csrf();

$pid=(int)$_SESSION['provider_id'];
$action=$_POST['action'] ?? '';

try {
  if ($action==='create') {
    $title=s($_POST['title']??''); $desc=s($_POST['description']??'');
    $sd=s($_POST['start_date']??''); $ed=s($_POST['end_date']??'');
    if (!$title || !$desc || !$sd || !$ed) throw new RuntimeException('Missing fields.');
    $img=null;
    if (!empty($_FILES['image']['name'])) {
      $img=safe_image_upload('image', __DIR__.'/../uploads/deals');
    }
    $stmt=$conn->prepare("INSERT INTO deals (owner_id,title,description,image,start_date,end_date) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param('isssss',$pid,$title,$desc,$img,$sd,$ed);
    $stmt->execute();
    $_SESSION['success_message']='Deal posted successfully!';
    header('Location: ../dashboard.php?section=deals'); exit;

  } elseif ($action==='delete') {
    $id=(int)($_POST['deal_id']??0);
    $q=$conn->prepare("SELECT image FROM deals WHERE deal_id=? AND owner_id=?");
    $q->bind_param('ii',$id,$pid); $q->execute();
    $img=$q->get_result()->fetch_assoc()['image']??null; $q->close();

    $stmt=$conn->prepare("DELETE FROM deals WHERE deal_id=? AND owner_id=?");
    $stmt->bind_param('ii',$id,$pid); $stmt->execute();

    if ($img && file_exists(__DIR__.'/../uploads/deals/'.$img)) @unlink(__DIR__.'/../uploads/deals/'.$img);
    $_SESSION['success_message']='Deal deleted successfully!';
    header('Location: ../dashboard.php?section=deals'); exit;

  } else {
    throw new RuntimeException('Invalid action.');
  }
} catch(Throwable $e){
  $_SESSION['error_message']='Error: '.$e->getMessage();
  header('Location: ../dashboard.php?section=deals'); exit;
}

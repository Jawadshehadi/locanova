<?php
require_once __DIR__ . '/../auth_provider.php';
require_once __DIR__ . '/../db_connect.php';
verify_csrf();

$pid=(int)$_SESSION['provider_id'];
$action=$_POST['action'] ?? '';

try {
  if ($action==='create') {
    $name=s($_POST['name']??''); $description=s($_POST['description']??'');
    $email=s($_POST['email']??''); $phone=s($_POST['phone']??'');
    $hours=s($_POST['working_hours']??''); $addr=s($_POST['address']??'');
    $cat=s($_POST['category']??''); $price=(float)($_POST['price']??0);
    $loc= s($_POST['location_link']??'') ?: null;
    if (!$name||!$description||!$email||!$phone||!$hours||!$addr||!$cat) throw new RuntimeException('Missing required fields.');

    $img=null;
    if (!empty($_FILES['profile_image']['name'])) {
      $img = safe_image_upload('profile_image', __DIR__ . '/../uploads/services');
      $img = $img ? $img : null;
    }

    $stmt=$conn->prepare("INSERT INTO services (owner_id,name,description,email,phone,working_hours,profile_image,location_link,address,category,price) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param('isssssssssd',$pid,$name,$description,$email,$phone,$hours,$img,$loc,$addr,$cat,$price);
    $stmt->execute();

    $_SESSION['success_message']='Service added successfully!';
    header('Location: ../dashboard.php?section=services'); exit;

  } elseif ($action==='delete_service') {
    $sid=(int)($_POST['service_id']??0);
    if (!$sid) throw new RuntimeException('Invalid service');
    // fetch image
    $stmt=$conn->prepare("SELECT profile_image FROM services WHERE id=? AND owner_id=?");
    $stmt->bind_param('ii',$sid,$pid); $stmt->execute();
    $img=$stmt->get_result()->fetch_assoc()['profile_image'] ?? null; $stmt->close();

    $stmt=$conn->prepare("DELETE FROM services WHERE id=? AND owner_id=?");
    $stmt->bind_param('ii',$sid,$pid); $stmt->execute();

    if ($img && file_exists(__DIR__.'/../uploads/services/'.$img)) @unlink(__DIR__.'/../uploads/services/'.$img);
    $_SESSION['success_message']='Service deleted successfully!';
    header('Location: ../dashboard.php?section=services'); exit;

  } elseif ($action==='update') {
    $sid=(int)($_POST['service_id']??0);
    if (!$sid) throw new RuntimeException('Invalid service');

    // existing image
    $q=$conn->prepare("SELECT profile_image FROM services WHERE id=? AND owner_id=?");
    $q->bind_param('ii',$sid,$pid); $q->execute();
    $old=$q->get_result()->fetch_assoc()['profile_image']??null; $q->close();

    $name=s($_POST['name']??''); $description=s($_POST['description']??'');
    $email=s($_POST['email']??''); $phone=s($_POST['phone']??'');
    $hours=s($_POST['working_hours']??''); $addr=s($_POST['address']??'');
    $cat=s($_POST['category']??''); $price=(float)($_POST['price']??0);
    $loc= s($_POST['location_link']??'') ?: null;

    $img=$old;
    if (!empty($_FILES['profile_image']['name'])) {
      $new = safe_image_upload('profile_image', __DIR__ . '/../uploads/services');
      if ($new) {
        if ($old && file_exists(__DIR__.'/../uploads/services/'.$old)) @unlink(__DIR__.'/../uploads/services/'.$old);
        $img=$new;
      }
    }

    $stmt=$conn->prepare("UPDATE services SET name=?,description=?,email=?,phone=?,working_hours=?,profile_image=?,location_link=?,address=?,category=?,price=? WHERE id=? AND owner_id=?");
    $stmt->bind_param('sssssssssdii',$name,$description,$email,$phone,$hours,$img,$loc,$addr,$cat,$price,$sid,$pid);
    $stmt->execute();

    $_SESSION['success_message']='Service updated successfully!';
    header('Location: ../dashboard.php?section=services'); exit;

  } else {
    throw new RuntimeException('Invalid action.');
  }
} catch(Throwable $e){
  $_SESSION['error_message']='Error: '.$e->getMessage();
  header('Location: ../dashboard.php?section=services'); exit;
}

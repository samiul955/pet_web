<?php
session_start();
require 'config.php';
$stmt=$pdo->prepare("SELECT * FROM `user` WHERE email=? AND status='Active'");
$stmt->execute([$_POST['email']]);
$user=$stmt->fetch(PDO::FETCH_ASSOC);
if($user && password_verify($_POST['password'],$user['password'])){
 session_regenerate_id(true);
 $_SESSION['user_id']=$user['user_id'];
 $_SESSION['name']=$user['name'];
 $_SESSION['role']=$user['role'];
 $_SESSION['csrf_token']=bin2hex(random_bytes(32));
 try{
  $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Account')")
   ->execute([$user['user_id'],'You signed in to PetCare. Welcome back, '.$user['name'].'.']);
  $_SESSION['login_notification_saved']=true;
 }catch(PDOException $error){
  error_log('PetCare login notification could not be saved: '.$error->getMessage());
 }
 $staff=$pdo->prepare('SELECT 1 FROM shelter_staff WHERE user_id=? LIMIT 1');
 $staff->execute([$user['user_id']]);
 $destination=$user['role']==='Shelter_Staff'||$staff->fetchColumn()?'../add-pet.html':'../index.html';
 header('Location: '.$destination);
 exit;
}
die('Invalid email or password. <a href="../login.html">Try again</a>');
?>

<?php
session_start();
header('Content-Type: application/json');
if(empty($_SESSION['user_id'])){
 http_response_code(401);
 echo json_encode(['error'=>'Please log in to view available pets.']);
 exit;
}
require 'config.php';
if(empty($_SESSION['csrf_token'])){
 $_SESSION['csrf_token']=bin2hex(random_bytes(32));
}
$stmt=$pdo->query("SELECT p.pet_id,p.name,p.species,p.breed,p.age,p.gender,p.size,p.activity_level,p.behavior,p.special_needs,p.status,s.name AS shelter_name FROM pet p JOIN shelter s ON p.shelter_id=s.shelter_id WHERE p.status='Available' ORDER BY p.pet_id DESC");
echo json_encode([
 'pets'=>$stmt->fetchAll(PDO::FETCH_ASSOC),
 'csrf_token'=>$_SESSION['csrf_token']
]);
?>

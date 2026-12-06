<?php
session_start();
require 'config.php';

function stopWithError($message, $code=400) {
 http_response_code($code);
 header('Content-Type: text/html; charset=utf-8');
 $safe=htmlspecialchars($message,ENT_QUOTES,'UTF-8');
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pet intake | PetCare</title><link rel="stylesheet" href="../css/style.css?v=shelter-signup-1"></head><body><main class="form-box"><h1>Pet not added</h1><p>'.$safe.'</p><a class="btn" href="../add-pet.html">Return to shelter intake</a><p><a href="../shelter-register.html">Create a shelter staff account</a></p><p><a href="../login.html">Sign in with a shelter staff account</a></p></main></body></html>';
 exit;
}

function isValidPetDate($value) {
 $date=DateTime::createFromFormat('!Y-m-d',$value);
 return $date && $date->format('Y-m-d')===$value;
}

if($_SERVER['REQUEST_METHOD']!=='POST') stopWithError('Use the shelter intake form to continue.',405);
if(empty($_SESSION['user_id'])) stopWithError('Log in with an account connected to a shelter to add a pet.',401);
if(empty($_SESSION['csrf_token']) || !isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'],(string)$_POST['csrf_token'])) stopWithError('Refresh the form and try again.',403);

$name=trim((string)($_POST['name']??''));
$species=(string)($_POST['species']??'');
$breed=trim((string)($_POST['breed']??''));
$ageInput=trim((string)($_POST['age']??''));
$age=$ageInput===''?null:filter_var($ageInput,FILTER_VALIDATE_INT);
$gender=(string)($_POST['gender']??'Unknown');
$size=(string)($_POST['size']??'Medium');
$activity=(string)($_POST['activity_level']??'Medium');
$behavior=trim((string)($_POST['behavior']??''));
$specialNeeds=trim((string)($_POST['special_needs']??''));
$vaccineName=trim((string)($_POST['vaccine_name']??''));
$vaccinationDate=trim((string)($_POST['vaccination_date']??''));
$nextDueInput=trim((string)($_POST['next_due_date']??''));
$nextDueDate=$nextDueInput===''?null:$nextDueInput;
$medicalDate=trim((string)($_POST['medical_date']??''));
$diagnosis=trim((string)($_POST['diagnosis']??''));
$treatment=trim((string)($_POST['treatment']??''));
$vetName=trim((string)($_POST['vet_name']??''));
$vetLicense=trim((string)($_POST['vet_license']??''));
$vetSpecialization=trim((string)($_POST['vet_specialization']??''));
if($name==='' || strlen($name)>100 || !in_array($species,['Dog','Cat'],true) || $breed==='' || strlen($breed)>100 || ($ageInput!=='' && ($age===false || $age<0)) || !in_array($gender,['Male','Female','Unknown'],true) || !in_array($size,['Small','Medium','Large'],true) || !in_array($activity,['Low','Medium','High'],true) || $behavior==='' || strlen($behavior)>255) stopWithError('Check the pet details and try again.');
if(strlen($specialNeeds)>255) stopWithError('Special needs must be 255 characters or fewer.');
if($vaccineName==='' || strlen($vaccineName)>120 || !isValidPetDate($vaccinationDate) || $vaccinationDate>date('Y-m-d') || ($nextDueDate!==null && (!isValidPetDate($nextDueDate) || $nextDueDate<$vaccinationDate)) || !isValidPetDate($medicalDate) || $medicalDate>date('Y-m-d') || $diagnosis==='' || strlen($diagnosis)>2000 || $treatment==='' || strlen($treatment)>2000) stopWithError('Provide valid vaccination and medical details. Examination and vaccination dates cannot be in the future.');
if($vetName==='' || strlen($vetName)>100 || $vetLicense==='' || strlen($vetLicense)>100 || strlen($vetSpecialization)>100) stopWithError('Enter the veterinarian name and license or registration number shown on the health record.');

try {
 $pdo->beginTransaction();
 $staff=$pdo->prepare('SELECT shelter_id FROM shelter_staff WHERE user_id=? FOR UPDATE');
 $staff->execute([$_SESSION['user_id']]);
 $shelterId=$staff->fetchColumn();
 if(!$shelterId) {
  $pdo->rollBack();
  stopWithError('Your staff account is not assigned to a shelter. Contact the administrator.',403);
 }
 $capacity=$pdo->prepare('SELECT current_capacity,max_capacity FROM shelter WHERE shelter_id=? FOR UPDATE');
 $capacity->execute([$shelterId]);
 $shelter=$capacity->fetch(PDO::FETCH_ASSOC);
 if(!$shelter || (int)$shelter['current_capacity'] >= (int)$shelter['max_capacity']) {
  $pdo->rollBack();
  stopWithError('The shelter has reached its current capacity and cannot accept another pet listing.',409);
 }

 $provider=$pdo->prepare('SELECT v.vet_id,u.name FROM veterinarian v JOIN `user` u ON u.user_id=v.user_id WHERE v.license_number=? FOR UPDATE');
 $provider->execute([$vetLicense]);
 $providerRow=$provider->fetch(PDO::FETCH_ASSOC);
 if($providerRow){
  if(strcasecmp(trim($providerRow['name']),$vetName)!==0){
   $pdo->rollBack();
   stopWithError('That license number is already linked to a different veterinarian name. Check the details or contact support.',409);
  }
  $vetId=(int)$providerRow['vet_id'];
 }else{
  $providerEmail='vet-'.hash('sha256',strtolower($vetLicense)).'@provider.petcare.invalid';
  $pdo->prepare("INSERT INTO `user`(name,email,password,role,status) VALUES(?,?,?,'Veterinarian','Inactive')")
   ->execute([$vetName,$providerEmail,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
  $vetUserId=(int)$pdo->lastInsertId();
  $pdo->prepare('INSERT INTO veterinarian(user_id,license_number,specialization) VALUES(?,?,?)')
   ->execute([$vetUserId,$vetLicense,$vetSpecialization===''?null:$vetSpecialization]);
  $vetId=(int)$pdo->lastInsertId();
 }

 $stmt=$pdo->prepare("INSERT INTO pet(shelter_id,name,species,breed,age,gender,size,activity_level,behavior,special_needs,status) VALUES(?,?,?,?,?,?,?,?,?,?, 'Available')");
 $stmt->execute([$shelterId,$name,$species,$breed,$age,$gender,$size,$activity,$behavior,$specialNeeds===''?null:$specialNeeds]);
 $petId=(int)$pdo->lastInsertId();
 $pdo->prepare('INSERT INTO vaccination(pet_id,vet_id,vaccine_name,vaccination_date,next_due_date) VALUES(?,?,?,?,?)')
  ->execute([$petId,$vetId,$vaccineName,$vaccinationDate,$nextDueDate]);
 $pdo->prepare('INSERT INTO medical_record(pet_id,vet_id,diagnosis,treatment,medical_date) VALUES(?,?,?,?,?)')
  ->execute([$petId,$vetId,$diagnosis,$treatment,$medicalDate]);
 $pdo->prepare('UPDATE shelter SET current_capacity=current_capacity+1 WHERE shelter_id=?')->execute([$shelterId]);
 $pdo->commit();
 header('Location: ../add-pet.html?added=1&pet_id='.$petId,true,303);
} catch(Throwable $error) {
 if($pdo->inTransaction()) $pdo->rollBack();
 error_log('Pet listing failed: '.$error->getMessage());
 stopWithError('A database error prevented this pet from being added. Please try again.',500);
}

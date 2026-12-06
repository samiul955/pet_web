<?php
session_start();
require 'config.php';

function renderAdoptionResult($title, $message, $statusCode, $links)
{
 http_response_code($statusCode);
 header('Content-Type: text/html; charset=utf-8');
 $safeTitle=htmlspecialchars($title,ENT_QUOTES,'UTF-8');
 $safeMessage=htmlspecialchars($message,ENT_QUOTES,'UTF-8');
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
 echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
 echo '<title>'.$safeTitle.' | PetCare</title><link rel="stylesheet" href="../css/style.css">';
 echo '</head><body><nav class="site-nav"><a class="logo" href="../index.html">🐾 PetCare</a></nav>';
 echo '<main class="container listings-page"><section class="form-box adoption-result">';
 echo '<span class="eyebrow eyebrow-dark">PetCare adoption</span><h1>'.$safeTitle.'</h1><p>'.$safeMessage.'</p><div class="result-links">';
 foreach($links as $link){
  $href=htmlspecialchars($link[0],ENT_QUOTES,'UTF-8');
  $label=htmlspecialchars($link[1],ENT_QUOTES,'UTF-8');
  echo '<a class="btn" href="'.$href.'">'.$label.'</a>';
 }
 echo '</div></section></main></body></html>';
 exit;
}

if($_SERVER['REQUEST_METHOD']!=='POST'){
 renderAdoptionResult('Application not submitted','Use the adoption button on an available pet to start an application.',405,[['../pets.html','Browse available pets']]);
}

if(!isset($_SESSION['user_id'])){
 renderAdoptionResult('Please log in first','Sign in or create an adopter account, then return to choose a pet.',401,[['../login.html','Log in'],['../register.html','Create account'],['../pets.html','Browse pets']]);
}

if(!isset($_SESSION['csrf_token']) || !isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])){
 renderAdoptionResult('Please refresh the pet list','Your application could not be verified. Return to the pet listings and submit it again.',403,[['../pets.html','Return to pets']]);
}

if(($_SESSION['role']??'')!=='Adopter'){
 renderAdoptionResult('Adopter account required','Only registered adopter accounts can submit adoption applications.',403,[['../pets.html','Browse available pets']]);
}

$petId=filter_input(INPUT_POST,'pet_id',FILTER_VALIDATE_INT);
if(!$petId || $petId<1){
 renderAdoptionResult('Invalid pet','Choose an available pet from the listings and try again.',400,[['../pets.html','Browse available pets']]);
}

try{
 $pdo->beginTransaction();

 $stmt=$pdo->prepare('SELECT adopter_id FROM adopter WHERE user_id=?');
 $stmt->execute([$_SESSION['user_id']]);
 $adopterId=$stmt->fetchColumn();
 if(!$adopterId){
  throw new DomainException('Your account does not have an adopter profile. Please register as an adopter.');
 }

 $stmt=$pdo->prepare('SELECT name,status FROM pet WHERE pet_id=? FOR UPDATE');
 $stmt->execute([$petId]);
 $pet=$stmt->fetch(PDO::FETCH_ASSOC);
 if(!$pet){
  throw new OutOfBoundsException('That pet could not be found.');
 }
 if($pet['status']!=='Available'){
  throw new DomainException('This pet is no longer available. Please choose another pet.');
 }

 $stmt=$pdo->prepare("INSERT INTO adoption_application(adopter_id,pet_id,application_date,status) VALUES(?,?,CURDATE(),'Pending')");
 $stmt->execute([$adopterId,$petId]);
 $pdo->commit();
 $petName=$pet['name'];
 renderAdoptionResult('Application sent', 'Your application for '.$petName.' has been saved and sent to the shelter. Track its status and history from My applications.', 200, [['../applications.php','My applications'],['../pets.html','Browse other pets']]);
}catch(DomainException $error){
 if($pdo->inTransaction())$pdo->rollBack();
 renderAdoptionResult('Application not submitted',$error->getMessage(),409,[['../pets.html','Browse available pets']]);
}catch(OutOfBoundsException $error){
 if($pdo->inTransaction())$pdo->rollBack();
 renderAdoptionResult('Pet not found',$error->getMessage(),404,[['../pets.html','Browse available pets']]);
}catch(PDOException $error){
 if($pdo->inTransaction())$pdo->rollBack();
 error_log('Adoption application database error: '.$error->getMessage());
 renderAdoptionResult('Could not submit application','A database error prevented your application from being saved. Please try again later.',500,[['../pets.html','Return to pets']]);
}catch(Throwable $error){
 if($pdo->inTransaction())$pdo->rollBack();
 error_log('Unexpected adoption application error: '.$error->getMessage());
 renderAdoptionResult('Could not submit application','An unexpected error prevented your application from being saved. Please try again later.',500,[['../pets.html','Return to pets']]);
}

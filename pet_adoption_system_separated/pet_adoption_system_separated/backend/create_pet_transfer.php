<?php
session_start();
require 'config.php';

function transferRedirect($query)
{
    header('Location: ../rescue-center.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
$isAdmin = ($_SESSION['role'] ?? '') === 'Admin';
$staff = $pdo->prepare('SELECT shelter_id FROM shelter_staff WHERE user_id=? LIMIT 1');
$staff->execute([$_SESSION['user_id']]);
$staffShelterId = $staff->fetchColumn();
if (!$isAdmin && !$staffShelterId) {
    http_response_code(403);
    exit('Connect this login to a shelter before managing pet transfers.');
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    transferRedirect('error=invalid');
}
$petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT);
$destinationId = filter_input(INPUT_POST, 'to_shelter_id', FILTER_VALIDATE_INT);
$transferInput = trim((string)($_POST['transfer_date'] ?? ''));
$reason = trim((string)($_POST['reason'] ?? ''));
$siteTimezone = new DateTimeZone('Asia/Dhaka');
$transferDate = DateTime::createFromFormat('!Y-m-d\TH:i', $transferInput, $siteTimezone);
$now = new DateTimeImmutable('now', $siteTimezone);
if (!$petId || $petId < 1 || !$destinationId || $destinationId < 1 || !$transferDate || $transferDate->format('Y-m-d\TH:i') !== $transferInput || $transferDate > $now || $reason === '' || strlen($reason) > 2000) {
    transferRedirect('error=invalid');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT p.pet_id,p.name,p.status,p.shelter_id,s.name AS source_name,s.current_capacity FROM pet p JOIN shelter s ON s.shelter_id=p.shelter_id WHERE p.pet_id=? FOR UPDATE');
    $stmt->execute([$petId]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pet || $pet['status'] !== 'Available') {
        throw new DomainException('Only available pets can be transferred.');
    }
    $sourceId = (int)$pet['shelter_id'];
    if (!$isAdmin) {
        if ((int)$staffShelterId !== $sourceId) {
            throw new DomainException('This pet is not assigned to your shelter.');
        }
    }
    if ($sourceId === (int)$destinationId) {
        throw new DomainException('Choose a different destination shelter.');
    }
    $stmt = $pdo->prepare('SELECT name,current_capacity,max_capacity FROM shelter WHERE shelter_id=? FOR UPDATE');
    $stmt->execute([$destinationId]);
    $destination = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$destination) {
        throw new OutOfBoundsException('Destination shelter not found.');
    }
    if ((int)$destination['current_capacity'] >= (int)$destination['max_capacity']) {
        throw new LengthException('Destination shelter is at capacity.');
    }

    $mysqlDateTime = $transferDate->format('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO pet_transfer(pet_id,from_shelter_id,to_shelter_id,transfer_date,reason,status) VALUES(?,?,?,?,?,'Completed')")
        ->execute([$petId, $sourceId, $destinationId, $mysqlDateTime, $reason]);
    $pdo->prepare('UPDATE pet SET shelter_id=? WHERE pet_id=?')->execute([$destinationId, $petId]);
    $pdo->prepare('UPDATE shelter SET current_capacity=GREATEST(current_capacity-1,0) WHERE shelter_id=?')->execute([$sourceId]);
    $pdo->prepare('UPDATE shelter SET current_capacity=current_capacity+1 WHERE shelter_id=?')->execute([$destinationId]);

    $message = 'Pet ' . $pet['name'] . ' was transferred to ' . $destination['name'] . '.';
    $notify = $pdo->prepare("INSERT INTO notification(user_id,message,type) SELECT DISTINCT user_id,?,'Rescue' FROM shelter_staff WHERE shelter_id IN (?,?)");
    $notify->execute([$message, $sourceId, $destinationId]);
    $pdo->commit();
    transferRedirect('saved=transfer');
} catch (LengthException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    transferRedirect('error=capacity');
} catch (DomainException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    transferRedirect('error=invalid');
} catch (OutOfBoundsException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    transferRedirect('error=invalid');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Pet transfer failed: ' . $error->getMessage());
    transferRedirect('error=invalid');
}

<?php
session_start();
require 'config.php';

function rescueRecordRedirect($query)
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
    exit('Connect this login to a shelter before managing rescue records.');
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    rescueRecordRedirect('error=invalid');
}
$petId = filter_input(INPUT_POST, 'pet_id', FILTER_VALIDATE_INT);
$organizationId = filter_input(INPUT_POST, 'organization_id', FILTER_VALIDATE_INT);
$rescueDate = trim((string)($_POST['rescue_date'] ?? ''));
$location = trim((string)($_POST['rescue_location'] ?? ''));
$condition = trim((string)($_POST['condition_found'] ?? ''));
$date = DateTime::createFromFormat('!Y-m-d', $rescueDate);
if (!$petId || $petId < 1 || !$organizationId || $organizationId < 1 || !$date || $date->format('Y-m-d') !== $rescueDate || $rescueDate > date('Y-m-d') || strlen($location) > 255 || $condition === '' || strlen($condition) > 5000) {
    rescueRecordRedirect('error=invalid');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT pet_id,name,shelter_id FROM pet WHERE pet_id=? FOR UPDATE');
    $stmt->execute([$petId]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pet) {
        throw new OutOfBoundsException('Pet not found.');
    }
    if (!$isAdmin) {
        if ((int)$pet['shelter_id'] !== (int)$staffShelterId) {
            throw new DomainException('Pet is not in this shelter.');
        }
    }
    $stmt = $pdo->prepare('SELECT name FROM rescue_organization WHERE organization_id=?');
    $stmt->execute([$organizationId]);
    if (!$stmt->fetchColumn()) {
        throw new OutOfBoundsException('Rescue organization not found.');
    }
    $stmt = $pdo->prepare('INSERT INTO rescue_record(pet_id,organization_id,rescue_date,rescue_location,condition_found) VALUES(?,?,?,?,?)');
    $stmt->execute([$petId, $organizationId, $rescueDate, $location === '' ? null : $location, $condition]);
    $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Rescue')")
        ->execute([$_SESSION['user_id'], 'A rescue record for ' . $pet['name'] . ' was saved.']);
    $pdo->commit();
    rescueRecordRedirect('saved=rescue');
} catch (DomainException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    rescueRecordRedirect('error=invalid');
} catch (OutOfBoundsException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    rescueRecordRedirect('error=invalid');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Rescue record save failed: ' . $error->getMessage());
    rescueRecordRedirect('error=invalid');
}

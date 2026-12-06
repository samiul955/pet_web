<?php
session_start();
require 'config.php';

function returnToRescueCenter($params)
{
    header('Location: ../rescue-center.php' . ($params !== '' ? '?' . $params : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
$isAdmin = ($_SESSION['role'] ?? '') === 'Admin';
$staff = $pdo->prepare('SELECT shelter_id FROM shelter_staff WHERE user_id=? LIMIT 1');
$staff->execute([$_SESSION['user_id']]);
if (!$isAdmin && !$staff->fetchColumn()) {
    http_response_code(403);
    exit('Connect this login to a shelter before managing rescue organizations.');
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    returnToRescueCenter('error=invalid');
}
$name = trim((string)($_POST['name'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
if ($name === '' || strlen($name) > 150 || strlen($phone) > 30 || strlen($email) > 120 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) || strlen($address) > 255) {
    returnToRescueCenter('error=invalid');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT organization_id FROM rescue_organization WHERE LOWER(name)=LOWER(?) LIMIT 1');
    $stmt->execute([$name]);
    if ($stmt->fetchColumn()) {
        $pdo->rollBack();
        returnToRescueCenter('error=duplicate');
    }
    $stmt = $pdo->prepare('INSERT INTO rescue_organization(name,phone,email,address) VALUES(?,?,?,?)');
    $stmt->execute([$name, $phone === '' ? null : $phone, $email === '' ? null : $email, $address === '' ? null : $address]);
    $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Rescue')")
        ->execute([$_SESSION['user_id'], 'Rescue organization ' . $name . ' was added to PetCare.']);
    $pdo->commit();
    returnToRescueCenter('saved=organization');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Rescue organization save failed: ' . $error->getMessage());
    returnToRescueCenter('error=invalid');
}

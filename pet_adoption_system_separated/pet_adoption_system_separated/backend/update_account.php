<?php
session_start();
require 'config.php';

function returnToAccount($error = '')
{
    header('Location: ../account.php' . ($error !== '' ? '?error=' . rawurlencode($error) : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    returnToAccount('invalid');
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$currentPassword = (string)($_POST['current_password'] ?? '');
$newPassword = (string)($_POST['new_password'] ?? '');
if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120 || strlen($phone) > 30) {
    returnToAccount('invalid');
}
if (($currentPassword !== '' || $newPassword !== '') && ($currentPassword === '' || strlen($newPassword) < 8)) {
    returnToAccount('invalid');
}

try {
    $stmt = $pdo->prepare('SELECT password FROM `user` WHERE user_id=? AND status=\'Active\'');
    $stmt->execute([$_SESSION['user_id']]);
    $storedPassword = $stmt->fetchColumn();
    if ($storedPassword === false) {
        returnToAccount('invalid');
    }
    if ($newPassword !== '' && !password_verify($currentPassword, $storedPassword)) {
        returnToAccount('invalid');
    }

    if ($newPassword === '') {
        $stmt = $pdo->prepare('UPDATE `user` SET name=?,email=?,phone=? WHERE user_id=?');
        $stmt->execute([$name, $email, $phone === '' ? null : $phone, $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare('UPDATE `user` SET name=?,email=?,phone=?,password=? WHERE user_id=?');
        $stmt->execute([$name, $email, $phone === '' ? null : $phone, password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    }
    $_SESSION['name'] = $name;
    session_regenerate_id(true);
    header('Location: ../account.php?updated=1');
    exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        returnToAccount('email');
    }
    error_log('PetCare account update failed: ' . $e->getMessage());
    returnToAccount('invalid');
}

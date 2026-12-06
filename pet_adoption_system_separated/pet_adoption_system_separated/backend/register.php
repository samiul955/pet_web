<?php
session_start();
require 'config.php';

function returnToRegistration($code)
{
    $page = ($_POST['account_type'] ?? '') === 'shelter' ? 'shelter-register.html' : 'register.html';
    header('Location: ../' . $page . '?error=' . rawurlencode($code));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    returnToRegistration('invalid');
}

$accountType = (string)($_POST['account_type'] ?? 'adopter');
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$shelterName = trim((string)($_POST['shelter_name'] ?? ''));
$shelterAddress = trim((string)($_POST['shelter_address'] ?? ''));
$capacity = filter_var($_POST['shelter_capacity'] ?? null, FILTER_VALIDATE_INT);
$position = trim((string)($_POST['shelter_position'] ?? 'Shelter Manager'));

// A signed-in adopter can add shelter staff access to the same login. The
// existing user role and adopter record remain intact; shelter access comes
// from the existing shelter_staff relationship.
if ($accountType === 'shelter' && ($_POST['existing_account'] ?? '') === '1') {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['user_id'])) {
        returnToRegistration('account_required');
    }
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        returnToRegistration('invalid');
    }
    if ($shelterName === '' || strlen($shelterName) > 150 || $shelterAddress === '' || strlen($shelterAddress) > 255
        || $capacity === false || $capacity === null || $capacity < 1 || $capacity > 100000
        || $position === '' || strlen($position) > 100) {
        returnToRegistration('invalid');
    }

    try {
        $stmt = $pdo->prepare("SELECT name,status,role FROM `user` WHERE user_id=?");
        $stmt->execute([$_SESSION['user_id']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existingUser || $existingUser['status'] !== 'Active' || !in_array($existingUser['role'], ['Adopter', 'Admin'], true)) {
            returnToRegistration('account_required');
        }
        if ($existingUser['role'] === 'Adopter') {
            $stmt = $pdo->prepare('SELECT 1 FROM adopter WHERE user_id=? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            if (!$stmt->fetchColumn()) {
                returnToRegistration('account_required');
            }
        }
        $stmt = $pdo->prepare('SELECT 1 FROM shelter_staff WHERE user_id=? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        if ($stmt->fetchColumn()) {
            returnToRegistration('already_linked');
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO shelter(name,address,max_capacity) VALUES(?,?,?)');
        $stmt->execute([$shelterName, $shelterAddress, $capacity]);
        $shelterId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO shelter_staff(user_id,shelter_id,position) VALUES(?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $shelterId, $position]);
        $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Account')")
            ->execute([$_SESSION['user_id'], 'Your shelter profile was connected to your PetCare account.']);
        $pdo->commit();
        $_SESSION['login_notification_saved'] = true;
        header('Location: ../add-pet.html?shelter=created', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('PetCare shelter profile creation failed: ' . $e->getMessage());
        returnToRegistration('failed');
    }
}

$valid = in_array($accountType, ['adopter', 'shelter'], true)
    && $name !== '' && strlen($name) <= 100
    && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 120
    && strlen($phone) <= 30 && strlen($password) >= 8;
if ($accountType === 'shelter') {
    $valid = $valid && $shelterName !== '' && strlen($shelterName) <= 150
        && $shelterAddress !== '' && strlen($shelterAddress) <= 255
        && $capacity !== false && $capacity !== null && $capacity >= 1 && $capacity <= 100000
        && $position !== '' && strlen($position) <= 100;
}
if (!$valid) {
    returnToRegistration('invalid');
}

$role = $accountType === 'shelter' ? 'Shelter_Staff' : 'Adopter';
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO `user`(name,email,phone,password,role,status) VALUES(?,?,?,?,?,'Active')");
    $stmt->execute([$name, $email, $phone === '' ? null : $phone, password_hash($password, PASSWORD_DEFAULT), $role]);
    $userId = (int)$pdo->lastInsertId();

    if ($accountType === 'shelter') {
        $stmt = $pdo->prepare('INSERT INTO shelter(name,address,max_capacity) VALUES(?,?,?)');
        $stmt->execute([$shelterName, $shelterAddress, $capacity]);
        $shelterId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO shelter_staff(user_id,shelter_id,position) VALUES(?,?,?)');
        $stmt->execute([$userId, $shelterId, $position]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO adopter(user_id) VALUES(?)');
        $stmt->execute([$userId]);
        $adopterId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO adopter_preference(adopter_id) VALUES(?)');
        $stmt->execute([$adopterId]);
    }

    $welcomeMessage = $accountType === 'shelter'
        ? 'Your PetCare shelter account has been created. Welcome to the community.'
        : 'Your PetCare adopter account has been created. Start exploring when you are ready.';
    $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Account')")
        ->execute([$userId, $welcomeMessage]);

    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = $role;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['login_notification_saved'] = true;
    header('Location: ' . ($accountType === 'shelter' ? '../add-pet.html?shelter=created' : '../index.html'));
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        returnToRegistration('duplicate');
    }
    error_log('PetCare registration failed: ' . $e->getMessage());
    returnToRegistration('failed');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('PetCare registration failed: ' . $e->getMessage());
    returnToRegistration('failed');
}

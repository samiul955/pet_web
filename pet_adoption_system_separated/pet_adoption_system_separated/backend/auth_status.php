<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!empty($_SESSION['user_id']) && empty($_SESSION['login_notification_saved'])) {
    try {
        require_once __DIR__ . '/config.php';
        $stmt = $pdo->prepare("INSERT INTO notification(user_id,message,type) VALUES(?,?,'Account')");
        $stmt->execute([$_SESSION['user_id'], 'You are signed in to PetCare.']);
        $_SESSION['login_notification_saved'] = true;
    } catch (Throwable $error) {
        error_log('PetCare sign-in notification could not be saved: ' . $error->getMessage());
    }
}

$hasShelter = false;
$accountEmail = null;
if (!empty($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/config.php';
        $stmt = $pdo->prepare('SELECT u.email,u.phone,EXISTS(SELECT 1 FROM shelter_staff ss WHERE ss.user_id=u.user_id) AS has_shelter FROM `user` u WHERE u.user_id=? AND u.status=\'Active\'');
        $stmt->execute([$_SESSION['user_id']]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($account) {
            $accountEmail = $account['email'];
            $accountPhone = $account['phone'];
            $hasShelter = (bool)$account['has_shelter'];
        }
    } catch (Throwable $error) {
        error_log('PetCare shelter access could not be checked: ' . $error->getMessage());
    }
}

echo json_encode([
    'authenticated' => isset($_SESSION['user_id']),
    'name' => $_SESSION['name'] ?? null,
    'email' => $accountEmail,
    'phone' => $accountPhone ?? null,
    'role' => $_SESSION['role'] ?? null,
    'has_shelter' => $hasShelter,
    'csrf_token' => $_SESSION['csrf_token'] ?? null
], JSON_UNESCAPED_UNICODE);

<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in to view notifications.']);
    exit;
}

require 'config.php';
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT notification_id, message, type, is_read, created_at FROM notification WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT 30');
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $unread = $pdo->prepare('SELECT COUNT(*) FROM notification WHERE user_id = ? AND is_read = 0');
    $unread->execute([$userId]);
    echo json_encode(['notifications' => $notifications, 'unread_count' => (int)$unread->fetchColumn()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Your session could not be verified. Refresh and try again.']);
        exit;
    }

    if (($_POST['action'] ?? '') === 'read_all') {
        $stmt = $pdo->prepare('UPDATE notification SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
    } else {
        $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
        if (!$notificationId || $notificationId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a valid notification.']);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE notification SET is_read = 1 WHERE notification_id = ? AND user_id = ?');
        $stmt->execute([$notificationId, $userId]);
    }

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
header('Allow: GET, POST');
echo json_encode(['error' => 'Method not allowed.']);

<?php
session_start();
require 'config.php';

function returnToApplications($message = '')
{
    header('Location: ../applications.php' . ($message !== '' ? '?message=' . rawurlencode($message) : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Adopter') {
    header('Location: ../login.html');
    exit;
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    returnToApplications('refresh');
}
$applicationId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
if (!$applicationId || $applicationId < 1) {
    returnToApplications('error');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT ad.adopter_id FROM adopter ad WHERE ad.user_id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $adopterId = $stmt->fetchColumn();
    if (!$adopterId) {
        throw new DomainException('Your adopter profile was not found.');
    }

    $stmt = $pdo->prepare('SELECT aa.application_id,aa.pet_id,aa.application_date,aa.status,p.name AS pet_name,p.status AS pet_status,p.shelter_id FROM adoption_application aa JOIN pet p ON p.pet_id=aa.pet_id WHERE aa.application_id=? AND aa.adopter_id=? FOR UPDATE');
    $stmt->execute([$applicationId, $adopterId]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$application) {
        throw new OutOfBoundsException('That application was not found on your account.');
    }
    if (!in_array($application['status'], ['Pending', 'Under Review'], true)) {
        throw new DomainException('Only applications waiting for shelter review can be cancelled.');
    }

    $pdo->prepare("UPDATE adoption_application SET status='Cancelled' WHERE application_id=?")
        ->execute([$applicationId]);
    $pdo->commit();
    returnToApplications('cancelled');
} catch (DomainException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    returnToApplications('not_cancellable');
} catch (OutOfBoundsException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    returnToApplications('not_found');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Adoption cancellation failed: ' . $error->getMessage());
    returnToApplications('error');
}

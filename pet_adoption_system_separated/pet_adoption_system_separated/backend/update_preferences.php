<?php
session_start();
require 'config.php';

function returnToPreferences($error = false)
{
    header('Location: ../account.php' . ($error ? '?preference_error=1' : '?preferences=saved'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Adopter') {
    header('Location: ../login.html');
    exit;
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    returnToPreferences(true);
}

$species = trim((string)($_POST['preferred_species'] ?? ''));
$breed = trim((string)($_POST['preferred_breed'] ?? ''));
$minimumInput = trim((string)($_POST['min_age'] ?? ''));
$maximumInput = trim((string)($_POST['max_age'] ?? ''));
$size = trim((string)($_POST['preferred_size'] ?? ''));
$activity = trim((string)($_POST['preferred_activity_level'] ?? ''));
$minimum = $minimumInput === '' ? null : filter_var($minimumInput, FILTER_VALIDATE_INT);
$maximum = $maximumInput === '' ? null : filter_var($maximumInput, FILTER_VALIDATE_INT);
$acceptsSpecialNeeds = isset($_POST['accepts_special_needs']) && $_POST['accepts_special_needs'] === '1' ? 1 : 0;

$valid = in_array($species, ['', 'Dog', 'Cat'], true)
    && strlen($breed) <= 100
    && in_array($size, ['', 'Small', 'Medium', 'Large'], true)
    && in_array($activity, ['', 'Low', 'Medium', 'High'], true)
    && ($minimumInput === '' || ($minimum !== false && $minimum >= 0 && $minimum <= 100))
    && ($maximumInput === '' || ($maximum !== false && $maximum >= 0 && $maximum <= 100))
    && ($minimum === null || $maximum === null || $minimum <= $maximum);
if (!$valid) {
    returnToPreferences(true);
}

try {
    $stmt = $pdo->prepare('SELECT adopter_id FROM adopter WHERE user_id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $adopterId = $stmt->fetchColumn();
    if (!$adopterId) {
        returnToPreferences(true);
    }
    $stmt = $pdo->prepare('INSERT INTO adopter_preference(adopter_id,preferred_species,preferred_breed,min_age,max_age,preferred_size,preferred_activity_level,accepts_special_needs) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE preferred_species=VALUES(preferred_species),preferred_breed=VALUES(preferred_breed),min_age=VALUES(min_age),max_age=VALUES(max_age),preferred_size=VALUES(preferred_size),preferred_activity_level=VALUES(preferred_activity_level),accepts_special_needs=VALUES(accepts_special_needs)');
    $stmt->execute([$adopterId, $species === '' ? null : $species, $breed === '' ? null : $breed, $minimum, $maximum, $size === '' ? null : $size, $activity === '' ? null : $activity, $acceptsSpecialNeeds]);
    returnToPreferences();
} catch (Throwable $error) {
    error_log('PetCare preference save failed: ' . $error->getMessage());
    returnToPreferences(true);
}

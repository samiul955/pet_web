<?php
require __DIR__ . '/backend/require_login.php';
require __DIR__ . '/backend/config.php';
$isAdopter = ($_SESSION['role'] ?? '') === 'Adopter';
$applications = [];
$historyByAdoption = [];
if ($isAdopter) {
    $stmt = $pdo->prepare('SELECT adopter_id FROM adopter WHERE user_id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $adopterId = $stmt->fetchColumn();
    if ($adopterId) {
        $stmt = $pdo->prepare('SELECT aa.application_id,aa.application_date,aa.status AS application_status,p.pet_id,p.name AS pet_name,p.species,p.breed,s.name AS shelter_name,a.adoption_id,a.adoption_status FROM adoption_application aa JOIN pet p ON p.pet_id=aa.pet_id JOIN shelter s ON s.shelter_id=p.shelter_id LEFT JOIN adoption a ON a.application_id=aa.application_id WHERE aa.adopter_id=? ORDER BY aa.application_date DESC,aa.application_id DESC');
        $stmt->execute([$adopterId]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $historyStmt = $pdo->prepare('SELECT event_type,event_date,description FROM adoption_history WHERE adoption_id=? ORDER BY event_date,history_id');
        foreach ($applications as $application) {
            if ($application['adoption_id']) {
                $historyStmt->execute([$application['adoption_id']]);
                $historyByAdoption[$application['adoption_id']] = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
}
$escape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Track your PetCare adoption applications."><title>My applications | PetCare</title><link rel="stylesheet" href="css/style.css?v=notifications-live-1"></head>
<body>
  <nav class="site-nav"><a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a><div class="nav-links"><a href="index.html">Home</a><a href="pets.html">Adopt a pet</a></div></nav>
  <main class="container applications-page">
    <header class="applications-header"><span class="eyebrow eyebrow-dark">YOUR ADOPTION JOURNEY</span><h1>My applications</h1><p>Keep up with shelter decisions and see a clear history of every application.</p></header>
    <?php if (($_GET['message'] ?? '') === 'cancelled'): ?><p class="notice applications-feedback">Your application was cancelled. Its history has been saved.</p><?php elseif (isset($_GET['message'])): ?><p class="notice notice-error applications-feedback"><?php echo ($_GET['message'] ?? '') === 'not_cancellable' ? 'That application already has a final decision and cannot be cancelled.' : (($_GET['message'] ?? '') === 'not_found' ? 'We could not find that application in your account.' : 'We could not update the application. Refresh the page and try again.'); ?></p><?php endif; ?>
    <?php if (!$isAdopter): ?>
      <section class="applications-empty"><span aria-hidden="true">♡</span><h2>Adopter account required</h2><p>Applications are available from an adopter account.</p><a class="btn" href="pets.html">Browse pets</a></section>
    <?php elseif (!$applications): ?>
      <section class="applications-empty"><span aria-hidden="true">♡</span><h2>Your story starts with a hello</h2><p>You have not applied for a pet yet. Browse the available pets whenever you’re ready.</p><a class="btn" href="pets.html">Meet the pets <span aria-hidden="true">→</span></a></section>
    <?php else: foreach ($applications as $application):
      $status = $application['application_status'];
      $statusClass = strtolower(str_replace(' ', '-', $status));
      $canCancel = in_array($status, ['Pending', 'Under Review'], true);
    ?>
      <article class="application-card">
        <div class="application-card-top"><div><span class="application-kicker">APPLICATION #<?php echo (int)$application['application_id']; ?></span><h2><?php echo $escape($application['pet_name']); ?></h2><p><?php echo $escape($application['breed']); ?> · <?php echo $escape($application['species']); ?> · <?php echo $escape($application['shelter_name']); ?></p></div><span class="application-status status-<?php echo $escape($statusClass); ?>"><?php echo $escape($status); ?></span></div>
        <div class="application-card-meta"><span>Submitted <?php echo $escape(date('M j, Y', strtotime($application['application_date']))); ?></span><a href="pet-details.php?pet_id=<?php echo (int)$application['pet_id']; ?>">View pet care details <span aria-hidden="true">→</span></a></div>
        <?php $history = $historyByAdoption[$application['adoption_id']] ?? []; if ($history): ?>
          <ol class="application-timeline" aria-label="Application history">
            <?php foreach ($history as $event): ?><li><span class="timeline-dot" aria-hidden="true"></span><div><strong><?php echo $escape($event['event_type']); ?></strong><p><?php echo $escape($event['description']); ?></p><time><?php echo $escape(date('M j, Y · g:i a', strtotime($event['event_date']))); ?></time></div></li><?php endforeach; ?>
          </ol>
        <?php endif; ?>
        <?php if ($canCancel): ?><form class="application-cancel-form" action="backend/cancel_adoption.php" method="post" onsubmit="return confirm('Cancel this adoption application? The cancellation will be saved in your history.');"><input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['csrf_token'] ?? ''); ?>"><input type="hidden" name="application_id" value="<?php echo (int)$application['application_id']; ?>"><button type="submit" class="application-cancel-button">Cancel application</button></form><?php endif; ?>
      </article>
    <?php endforeach; endif; ?>
  </main>
  <footer class="site-footer"><a class="logo" href="index.html">PetCare</a><p>Helping good friends find each other.</p><span>&copy; 2026 PetCare Adoption System</span></footer>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

<?php
require __DIR__ . '/backend/require_login.php';
require __DIR__ . '/backend/config.php';
$petId = filter_input(INPUT_GET, 'pet_id', FILTER_VALIDATE_INT);
if (!$petId || $petId < 1) {
    http_response_code(400);
    exit('Choose a valid pet. <a href="pets.html">Return to pets</a>');
}
$stmt = $pdo->prepare('SELECT p.pet_id,p.name,p.species,p.breed,p.age,p.gender,p.size,p.activity_level,p.behavior,p.special_needs,p.status,s.name AS shelter_name FROM pet p JOIN shelter s ON s.shelter_id=p.shelter_id WHERE p.pet_id=?');
$stmt->execute([$petId]);
$pet = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pet) {
    http_response_code(404);
    exit('Pet not found. <a href="pets.html">Return to pets</a>');
}
$stmt = $pdo->prepare('SELECT v.vaccine_name,v.vaccination_date,v.next_due_date,u.name AS provider FROM vaccination v JOIN veterinarian vet ON vet.vet_id=v.vet_id JOIN `user` u ON u.user_id=vet.user_id WHERE v.pet_id=? ORDER BY v.vaccination_date DESC,v.vaccination_id DESC');
$stmt->execute([$petId]);
$vaccinations = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT m.diagnosis,m.treatment,m.medical_date,u.name AS provider FROM medical_record m JOIN veterinarian vet ON vet.vet_id=m.vet_id JOIN `user` u ON u.user_id=vet.user_id WHERE m.pet_id=? ORDER BY m.medical_date DESC,m.record_id DESC');
$stmt->execute([$petId]);
$medicalRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT t.transfer_date,t.reason,t.status,source.name AS source_name,destination.name AS destination_name FROM pet_transfer t JOIN shelter source ON source.shelter_id=t.from_shelter_id JOIN shelter destination ON destination.shelter_id=t.to_shelter_id WHERE t.pet_id=? ORDER BY t.transfer_date DESC,t.transfer_id DESC');
$stmt->execute([$petId]);
$transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT rr.rescue_date,rr.rescue_location,rr.condition_found,o.name AS organization_name,o.phone AS organization_phone,o.email AS organization_email FROM rescue_record rr JOIN rescue_organization o ON o.organization_id=rr.organization_id WHERE rr.pet_id=? ORDER BY rr.rescue_date DESC,rr.rescue_id DESC');
$stmt->execute([$petId]);
$rescueRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
$escape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$date = static function ($value) { return $value ? date('M j, Y', strtotime($value)) : 'Not listed'; };
$isSample = false;
foreach (array_merge($vaccinations, $medicalRecords, $transfers, $rescueRecords) as $record) {
    foreach ($record as $value) {
        if (is_string($value) && (stripos($value, 'SAMPLE ONLY') !== false || stripos($value, 'unverified') !== false || stripos($value, 'demo data') !== false)) {
            $isSample = true;
            break 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Care and transfer history for <?php echo $escape($pet['name']); ?>."><title><?php echo $escape($pet['name']); ?> | PetCare</title><link rel="stylesheet" href="css/style.css?v=notifications-live-1"></head>
<body>
  <nav class="site-nav"><a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a><div class="nav-links"><a href="index.html">Home</a><a class="active" href="pets.html">Adopt a pet</a></div></nav>
  <main class="container pet-history-page">
    <a class="pet-history-back" href="pets.html">← Back to available pets</a>
    <section class="pet-history-hero"><span class="eyebrow eyebrow-dark">PET PROFILE & CARE HISTORY</span><div class="pet-history-title-row"><div><h1><?php echo $escape($pet['name']); ?></h1><p><?php echo $escape($pet['breed']); ?> · <?php echo $escape($pet['species']); ?> · At <?php echo $escape($pet['shelter_name']); ?></p></div><span class="pet-history-status"><?php echo $escape($pet['status']); ?></span></div><p class="pet-history-description"><?php echo $escape($pet['behavior'] ?: 'No personality details provided.'); ?></p><div class="pet-history-facts"><span><?php echo $pet['age'] === null ? 'Age not listed' : ((int)$pet['age'] === 0 ? 'Under 1 year' : (int)$pet['age'] . ((int)$pet['age'] === 1 ? ' year old' : ' years old')); ?></span><span><?php echo $escape($pet['gender'] ?: 'Gender not listed'); ?></span><span><?php echo $escape($pet['size'] ?: 'Size not listed'); ?> size</span></div></section>
    <aside class="pet-history-sample-notice"><span aria-hidden="true">ⓘ</span><p><strong><?php echo $isSample ? 'Sample information:' : 'Shelter-reported information:'; ?></strong> <?php echo $isSample ? 'Some records below are demonstration entries and have not been verified by a shelter or veterinarian. Confirm health and transfer details with the shelter before relying on them.' : 'Health and vaccination details are supplied by the shelter and have not been independently verified. Please confirm them with the shelter or veterinarian.'; ?></p></aside>
    <div class="pet-history-grid">
      <section class="pet-history-card"><header><span class="pet-history-icon" aria-hidden="true">✚</span><div><h2>Vaccinations</h2><p>Recorded vaccine information</p></div></header>
        <?php if (!$vaccinations): ?><p class="pet-history-empty">No vaccination records have been added yet.</p><?php else: foreach ($vaccinations as $record): ?><article class="pet-history-record"><span class="pet-record-date"><?php echo $escape($date($record['vaccination_date'])); ?></span><h3><?php echo $escape($record['vaccine_name'] ?: 'Vaccine record'); ?></h3><p>Next due: <?php echo $escape($date($record['next_due_date'])); ?></p><small>Recorded by <?php echo $escape($record['provider']); ?></small></article><?php endforeach; endif; ?>
      </section>
      <section class="pet-history-card"><header><span class="pet-history-icon" aria-hidden="true">♡</span><div><h2>Medical records</h2><p>Health notes and care provided</p></div></header>
        <?php if (!$medicalRecords): ?><p class="pet-history-empty">No medical records have been added yet.</p><?php else: foreach ($medicalRecords as $record): ?><article class="pet-history-record"><span class="pet-record-date"><?php echo $escape($date($record['medical_date'])); ?></span><h3><?php echo $escape($record['diagnosis'] ?: 'Health record'); ?></h3><p><?php echo $escape($record['treatment'] ?: 'No treatment details provided.'); ?></p><small>Recorded by <?php echo $escape($record['provider']); ?></small></article><?php endforeach; endif; ?>
      </section>
      <section class="pet-history-card pet-history-transfer-card"><header><span class="pet-history-icon" aria-hidden="true">⇄</span><div><h2>Transfer history</h2><p>Previous shelter movements</p></div></header>
        <?php if (!$transfers): ?><p class="pet-history-empty">No shelter transfers have been recorded.</p><?php else: foreach ($transfers as $record): ?><article class="pet-history-record"><span class="pet-record-date"><?php echo $escape($date($record['transfer_date'])); ?></span><h3><?php echo $escape($record['source_name']); ?> <span aria-hidden="true">→</span> <?php echo $escape($record['destination_name']); ?></h3><p><?php echo $escape($record['reason'] ?: 'No transfer note provided.'); ?></p><small>Status: <?php echo $escape($record['status'] ?: 'Not listed'); ?></small></article><?php endforeach; endif; ?>
      </section>
      <section class="pet-history-card"><header><span class="pet-history-icon" aria-hidden="true">⌂</span><div><h2>Rescue history</h2><p>Rescue organization and intake details</p></div></header>
        <?php if (!$rescueRecords): ?><p class="pet-history-empty">No rescue history has been recorded for this pet.</p><?php else: foreach ($rescueRecords as $record): ?><article class="pet-history-record"><span class="pet-record-date"><?php echo $escape($date($record['rescue_date'])); ?></span><h3><?php echo $escape($record['organization_name']); ?></h3><?php if ($record['rescue_location']): ?><p>Found at <?php echo $escape($record['rescue_location']); ?></p><?php endif; ?><p><?php echo $escape($record['condition_found'] ?: 'No condition details provided.'); ?></p><?php if ($record['organization_phone'] || $record['organization_email']): ?><small><?php echo $escape(implode(' · ', array_filter([$record['organization_phone'], $record['organization_email']]))); ?></small><?php endif; ?></article><?php endforeach; endif; ?>
      </section>
    </div>
  </main>
  <footer class="site-footer"><a class="logo" href="index.html">PetCare</a><p>Helping good friends find each other.</p><span>&copy; 2026 PetCare Adoption System</span></footer>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

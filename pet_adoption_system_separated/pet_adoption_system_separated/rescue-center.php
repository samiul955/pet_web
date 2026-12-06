<?php
require __DIR__ . '/backend/require_login.php';
require __DIR__ . '/backend/config.php';
$role = $_SESSION['role'] ?? '';
$isAdmin = $role === 'Admin';
$shelterId = null;
if (!$isAdmin) {
    $stmt = $pdo->prepare('SELECT shelter_id FROM shelter_staff WHERE user_id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $shelterId = $stmt->fetchColumn();
    if (!$shelterId) {
        http_response_code(403);
        exit('Connect this account to a shelter before opening rescue tools. <a href="shelter-register.html">Create a shelter profile</a>');
    }
}

$organizations = $pdo->query('SELECT organization_id,name,phone,email,address FROM rescue_organization ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$petSql = "SELECT pet_id,name,species,breed,status,shelter_id FROM pet WHERE status NOT IN ('Adopted','Transferred')";
$petParams = [];
if (!$isAdmin) {
    $petSql .= ' AND shelter_id=?';
    $petParams[] = $shelterId;
}
$petSql .= ' ORDER BY name';
$stmt = $pdo->prepare($petSql);
$stmt->execute($petParams);
$pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
$transferPetSql = "SELECT pet_id,name,species,breed,status,shelter_id FROM pet WHERE status='Available'";
$transferPetParams = [];
if (!$isAdmin) {
    $transferPetSql .= ' AND shelter_id=?';
    $transferPetParams[] = $shelterId;
}
$transferPetSql .= ' ORDER BY name';
$stmt = $pdo->prepare($transferPetSql);
$stmt->execute($transferPetParams);
$transferPets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$shelterSql = 'SELECT shelter_id,name,current_capacity,max_capacity FROM shelter';
if (!$isAdmin) {
    $shelterSql .= ' WHERE shelter_id<>?';
}
$shelterSql .= ' ORDER BY name';
$stmt = $pdo->prepare($shelterSql);
$stmt->execute($isAdmin ? [] : [$shelterId]);
$destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rescueSql = 'SELECT rr.rescue_id,rr.pet_id,rr.rescue_date,rr.rescue_location,rr.condition_found,p.name AS pet_name,p.species,o.name AS organization_name FROM rescue_record rr JOIN pet p ON p.pet_id=rr.pet_id JOIN rescue_organization o ON o.organization_id=rr.organization_id';
$transferSql = 'SELECT t.transfer_id,t.pet_id,t.transfer_date,t.reason,t.status,p.name AS pet_name,source.name AS source_name,destination.name AS destination_name FROM pet_transfer t JOIN pet p ON p.pet_id=t.pet_id JOIN shelter source ON source.shelter_id=t.from_shelter_id JOIN shelter destination ON destination.shelter_id=t.to_shelter_id';
if (!$isAdmin) {
    $rescueSql .= ' WHERE p.shelter_id=? OR EXISTS (SELECT 1 FROM pet_transfer prior WHERE prior.pet_id=p.pet_id AND (prior.from_shelter_id=? OR prior.to_shelter_id=?))';
    $transferSql .= ' WHERE t.from_shelter_id=? OR t.to_shelter_id=?';
}
$rescueSql .= ' ORDER BY rr.rescue_date DESC,rr.rescue_id DESC LIMIT 30';
$transferSql .= ' ORDER BY t.transfer_date DESC,t.transfer_id DESC LIMIT 30';
$stmt = $pdo->prepare($rescueSql);
$stmt->execute($isAdmin ? [] : [$shelterId, $shelterId, $shelterId]);
$rescueRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare($transferSql);
$stmt->execute($isAdmin ? [] : [$shelterId, $shelterId]);
$transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$organizationCount = (int)$pdo->query('SELECT COUNT(*) FROM rescue_organization')->fetchColumn();
$rescueCountSql = 'SELECT COUNT(*) FROM rescue_record rr JOIN pet p ON p.pet_id=rr.pet_id';
$transferCountSql = 'SELECT COUNT(*) FROM pet_transfer t';
if (!$isAdmin) {
    $rescueCountSql .= ' WHERE p.shelter_id=? OR EXISTS (SELECT 1 FROM pet_transfer prior WHERE prior.pet_id=p.pet_id AND (prior.from_shelter_id=? OR prior.to_shelter_id=?))';
    $transferCountSql .= ' WHERE t.from_shelter_id=? OR t.to_shelter_id=?';
}
$stmt = $pdo->prepare($rescueCountSql);
$stmt->execute($isAdmin ? [] : [$shelterId, $shelterId, $shelterId]);
$rescueCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare($transferCountSql);
$stmt->execute($isAdmin ? [] : [$shelterId, $shelterId]);
$transferCount = (int)$stmt->fetchColumn();
$transferLocalNow = (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d\TH:i');
$escape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Manage rescue organizations, rescued pets, and shelter transfers in PetCare.">
  <title>Rescue center | PetCare</title>
  <link rel="stylesheet" href="css/style.css?v=rescue-center-1">
</head>
<body>
  <nav class="site-nav"><a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a><div class="nav-links"><a href="index.html">Home</a><a href="pets.html">Adopt a pet</a><a href="add-pet.html">Shelter intake</a></div></nav>
  <main class="container rescue-page">
    <header class="rescue-hero"><span class="eyebrow eyebrow-dark">SHELTER OPERATIONS</span><h1>Rescue center</h1><p>Keep rescue partners, intake records, and pet movements together. Each rescue and transfer is connected to its pet profile.</p><div class="rescue-stats"><div><strong><?php echo $organizationCount; ?></strong><span>Rescue organizations</span></div><div><strong><?php echo $rescueCount; ?></strong><span>Rescue records</span></div><div><strong><?php echo $transferCount; ?></strong><span>Recent transfers</span></div></div></header>

    <?php if (isset($_GET['saved'])): ?><p class="notice rescue-feedback" role="status"><?php echo $_GET['saved'] === 'organization' ? 'Rescue organization saved.' : ($_GET['saved'] === 'rescue' ? 'Rescue record saved and linked to the pet.' : 'Pet transfer completed and linked to the pet.'); ?></p><?php elseif (isset($_GET['error'])): ?><p class="notice notice-error rescue-feedback" role="alert"><?php echo $_GET['error'] === 'capacity' ? 'The destination shelter is at capacity.' : ($_GET['error'] === 'duplicate' ? 'That rescue organization is already registered.' : 'We could not save that record. Check the details and try again.'); ?></p><?php endif; ?>

    <div class="rescue-workspace">
      <section class="rescue-form-card">
        <header class="rescue-card-heading"><span class="rescue-card-icon" aria-hidden="true">＋</span><div><h2>Register a rescue organization</h2><p>Add a partner once, then link it to rescue records.</p></div></header>
        <form class="rescue-form" action="backend/create_rescue_organization.php" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['csrf_token'] ?? ''); ?>">
          <label for="organizationName">Organization name</label><input id="organizationName" name="name" maxlength="150" placeholder="e.g. City Animal Rescue" required>
          <div class="form-row"><div><label for="organizationPhone">Phone</label><input id="organizationPhone" name="phone" type="tel" maxlength="30" placeholder="Contact number"></div><div><label for="organizationEmail">Email</label><input id="organizationEmail" name="email" type="email" maxlength="120" placeholder="team@example.org"></div></div>
          <label for="organizationAddress">Address</label><input id="organizationAddress" name="address" maxlength="255" placeholder="Office or organization address">
          <button type="submit">Save organization <span aria-hidden="true">→</span></button>
        </form>
      </section>

      <section class="rescue-form-card">
        <header class="rescue-card-heading"><span class="rescue-card-icon" aria-hidden="true">♥</span><div><h2>Record a rescued pet</h2><p>Save the rescue organization and circumstances against a pet.</p></div></header>
        <?php if (!$organizations): ?><p class="rescue-inline-help">Register a rescue organization above before creating a rescue record.</p><?php endif; ?>
        <form class="rescue-form" action="backend/create_rescue_record.php" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['csrf_token'] ?? ''); ?>">
          <label for="rescuePet">Pet</label><select id="rescuePet" name="pet_id" required><option value="">Choose a pet</option><?php foreach ($pets as $pet): ?><option value="<?php echo (int)$pet['pet_id']; ?>"><?php echo $escape($pet['name'] . ' · ' . $pet['species'] . ' · ' . $pet['breed']); ?></option><?php endforeach; ?></select>
          <label for="rescueOrganization">Rescue organization</label><select id="rescueOrganization" name="organization_id" required><option value="">Choose an organization</option><?php foreach ($organizations as $organization): ?><option value="<?php echo (int)$organization['organization_id']; ?>"><?php echo $escape($organization['name']); ?></option><?php endforeach; ?></select>
          <div class="form-row"><div><label for="rescueDate">Rescue date</label><input id="rescueDate" name="rescue_date" type="date" required></div><div><label for="rescueLocation">Rescue location</label><input id="rescueLocation" name="rescue_location" maxlength="255" placeholder="Area or address"></div></div>
          <label for="conditionFound">Condition when found</label><textarea id="conditionFound" name="condition_found" maxlength="5000" rows="4" placeholder="Describe the pet's condition and any immediate needs" required></textarea>
          <button type="submit" <?php echo !$organizations || !$pets ? 'disabled' : ''; ?>>Save rescue record <span aria-hidden="true">→</span></button>
        </form>
      </section>

      <section class="rescue-form-card rescue-transfer-form-card">
        <header class="rescue-card-heading"><span class="rescue-card-icon" aria-hidden="true">⇄</span><div><h2>Record a completed shelter transfer</h2><p>A transfer shares the same pet ID as its rescue record and updates the pet's current shelter.</p></div></header>
        <?php if (!$destinations): ?><p class="rescue-inline-help">No other destination shelters are registered yet.</p><?php endif; ?>
        <form class="rescue-form" action="backend/create_pet_transfer.php" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['csrf_token'] ?? ''); ?>">
          <label for="transferPet">Available pet currently at this shelter</label><select id="transferPet" name="pet_id" required><option value="">Choose a pet</option><?php foreach ($transferPets as $pet): ?><option value="<?php echo (int)$pet['pet_id']; ?>"><?php echo $escape($pet['name'] . ' · ' . $pet['species'] . ' · ' . $pet['breed']); ?></option><?php endforeach; ?></select>
          <label for="destinationShelter">Destination shelter</label><select id="destinationShelter" name="to_shelter_id" required><option value="">Choose a shelter</option><?php foreach ($destinations as $destination): ?><option value="<?php echo (int)$destination['shelter_id']; ?>"><?php echo $escape($destination['name'] . ' · ' . $destination['current_capacity'] . '/' . $destination['max_capacity'] . ' pets'); ?></option><?php endforeach; ?></select>
          <div class="form-row"><div><label for="transferDate">Transfer date and time</label><input id="transferDate" name="transfer_date" type="datetime-local" value="<?php echo $escape($transferLocalNow); ?>" max="<?php echo $escape($transferLocalNow); ?>" required></div><div><label for="transferReason">Transfer reason</label><input id="transferReason" name="reason" maxlength="2000" placeholder="e.g. Capacity or specialist care" required></div></div>
          <button type="submit" <?php echo !$destinations || !$transferPets ? 'disabled' : ''; ?>>Complete and record transfer <span aria-hidden="true">→</span></button>
        </form>
      </section>
    </div>

    <section class="rescue-ledger">
      <div class="rescue-ledger-heading"><div><span class="eyebrow eyebrow-dark">LINKED DATABASE RECORDS</span><h2>Rescue and transfer history</h2><p>Records below are connected through the same pet record.</p></div></div>
      <div class="rescue-ledger-grid">
        <section class="rescue-ledger-card"><header><h3>Rescue records</h3><span><?php echo $rescueCount; ?></span></header>
          <?php if (!$rescueRecords): ?><p class="rescue-ledger-empty">No rescue records yet. Add a rescue record above to connect an organization with a pet.</p><?php else: foreach ($rescueRecords as $record): ?><article class="rescue-ledger-item"><div class="rescue-ledger-item-top"><strong><?php echo $escape($record['pet_name']); ?></strong><time><?php echo $escape($record['rescue_date'] ? date('M j, Y', strtotime($record['rescue_date'])) : 'Date not listed'); ?></time></div><p><?php echo $escape($record['organization_name']); ?><?php if ($record['rescue_location']): ?> · <?php echo $escape($record['rescue_location']); ?><?php endif; ?></p><small><?php echo $escape($record['condition_found']); ?></small><a href="pet-details.php?pet_id=<?php echo (int)$record['pet_id']; ?>">Open pet history →</a></article><?php endforeach; endif; ?>
        </section>
        <section class="rescue-ledger-card"><header><h3>Pet transfers</h3><span><?php echo $transferCount; ?></span></header>
          <?php if (!$transfers): ?><p class="rescue-ledger-empty">No shelter transfers have been recorded.</p><?php else: foreach ($transfers as $transfer): ?><article class="rescue-ledger-item"><div class="rescue-ledger-item-top"><strong><?php echo $escape($transfer['pet_name']); ?></strong><time><?php echo $escape(date('M j, Y', strtotime($transfer['transfer_date']))); ?></time></div><p><?php echo $escape($transfer['source_name']); ?> <span aria-hidden="true">→</span> <?php echo $escape($transfer['destination_name']); ?></p><small><?php echo $escape($transfer['reason']); ?> · <?php echo $escape($transfer['status']); ?></small><a href="pet-details.php?pet_id=<?php echo (int)$transfer['pet_id']; ?>">Open pet history →</a></article><?php endforeach; endif; ?>
        </section>
      </div>
    </section>
  </main>
  <footer class="site-footer"><a class="logo" href="index.html">PetCare</a><p>Helping good friends find each other.</p><span>&copy; 2026 PetCare Adoption System</span></footer>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

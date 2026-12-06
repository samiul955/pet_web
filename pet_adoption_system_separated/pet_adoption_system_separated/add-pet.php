<?php
require __DIR__ . '/backend/require_login.php';
require __DIR__ . '/backend/config.php';
$stmt = $pdo->prepare('SELECT 1 FROM shelter_staff WHERE user_id=? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$hasShelterAccess = (bool)$stmt->fetchColumn();
if (!$hasShelterAccess):
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Connect your shelter | PetCare</title><link rel="stylesheet" href="css/style.css?v=shelter-link-2"></head>
<body><main class="container listings-page"><section class="form-box shelter-access-card"><span class="eyebrow eyebrow-dark">Shelter tools</span><h1>Connect your shelter</h1><p>Your current login can be connected to a shelter profile. Keep using this same account for adoption and shelter work.</p><div class="shelter-access-actions"><a class="btn" href="shelter-register.html">Create a shelter profile <span aria-hidden="true">→</span></a><a class="text-link" href="login.html">Sign in with another account</a></div><p class="shelter-access-note">Already have a shelter profile? Sign in with the account connected to it.</p></section></main></body></html>
<?php exit; endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Add a pet to your shelter's PetCare adoption listings.">
  <title>Shelter intake | PetCare</title><link rel="stylesheet" href="css/style.css?v=shelter-link-2">
</head>
<body>
  <nav class="site-nav"><a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a><div class="nav-links"><a href="index.html">Home</a><a href="pets.html">Adopt a pet</a><a class="active" href="add-pet.html">Shelter intake</a><a data-auth-link href="login.html">Log in</a></div></nav>
  <main class="container listings-page">
    <?php if (($_GET['shelter'] ?? '') === 'created'): ?><p class="notice shelter-account-context" role="status">Your shelter profile is connected. You can now add pets to this shelter.</p><?php endif; ?>
    <section class="form-box add-pet-box">
      <span class="eyebrow eyebrow-dark">For shelter staff</span>
      <h1>Add a pet to your shelter</h1>
      <p>Enter the pet's details to add it to the shelter assigned to your staff account.</p>
      <div id="formMessage" class="notice notice-error" role="alert" hidden></div>
      <form action="backend/add_pet.php" method="post">
        <input type="hidden" name="csrf_token" id="csrfToken">
        <label for="name">Pet's name</label><input id="name" name="name" maxlength="100" required>
        <div class="form-row"><div><label for="species">Species</label><select id="species" name="species" required><option value="" selected disabled>Select a species</option><option value="Dog">Dog</option><option value="Cat">Cat</option></select></div><div><label for="breed">Breed</label><input id="breed" name="breed" maxlength="100" placeholder="e.g. German Shepherd" required></div></div>
        <div class="form-row"><div><label for="age">Age in years <span class="optional-label">(optional)</span></label><input id="age" name="age" type="number" min="0" step="1"></div><div><label for="gender">Gender</label><select id="gender" name="gender"><option value="Unknown">Unknown</option><option value="Male">Male</option><option value="Female">Female</option></select></div></div>
        <div class="form-row"><div><label for="size">Size</label><select id="size" name="size"><option value="Small">Small</option><option value="Medium" selected>Medium</option><option value="Large">Large</option></select></div><div><label for="activity">Activity level</label><select id="activity" name="activity_level"><option value="Low">Low</option><option value="Medium" selected>Medium</option><option value="High">High</option></select></div></div>
        <label for="behavior">Behavior and personality</label><input id="behavior" name="behavior" maxlength="255" placeholder="Friendly, calm, enjoys walks and play" required>
        <label for="specialNeeds">Special needs <span class="optional-label">(optional)</span></label><input id="specialNeeds" name="special_needs" maxlength="255" placeholder="Enter details or leave blank">

        <section class="intake-record-section" aria-labelledby="vaccinationHeading">
          <div class="intake-record-heading"><span aria-hidden="true">✚</span><div><h2 id="vaccinationHeading">Vaccination details</h2><p>Required to publish this pet's profile.</p></div></div>
          <label for="vaccineName">Vaccine and dose details</label><input id="vaccineName" name="vaccine_name" maxlength="120" placeholder="e.g. Rabies vaccine, 1-year dose" required>
          <div class="form-row"><div><label for="vaccinationDate">Vaccination date</label><input id="vaccinationDate" name="vaccination_date" type="date" required></div><div><label for="nextDueDate">Next due date <span class="optional-label">(optional)</span></label><input id="nextDueDate" name="next_due_date" type="date"></div></div>
        </section>

        <section class="intake-record-section" aria-labelledby="medicalHeading">
          <div class="intake-record-heading"><span aria-hidden="true">♡</span><div><h2 id="medicalHeading">Medical record</h2><p>Enter the latest health check or medical notes.</p></div></div>
          <label for="medicalDate">Examination date</label><input id="medicalDate" name="medical_date" type="date" required>
          <label for="diagnosis">Diagnosis or health findings</label><textarea id="diagnosis" name="diagnosis" maxlength="2000" rows="3" placeholder="Record the veterinarian's findings" required></textarea>
          <label for="treatment">Treatment or care instructions</label><textarea id="treatment" name="treatment" maxlength="2000" rows="3" placeholder="Record treatment, medication, or follow-up care" required></textarea>
        </section>

        <section class="intake-record-section intake-provider-section" aria-labelledby="providerHeading">
          <div class="intake-record-heading"><span aria-hidden="true">✦</span><div><h2 id="providerHeading">Veterinary provider</h2><p>We save the provider with both health records. Details are entered by the shelter and are not independently verified.</p></div></div>
          <label for="vetName">Veterinarian's name</label><input id="vetName" name="vet_name" maxlength="100" placeholder="Full name as shown on the record" required>
          <div class="form-row"><div><label for="vetLicense">License or registration number</label><input id="vetLicense" name="vet_license" maxlength="100" placeholder="Provider license number" required></div><div><label for="vetSpecialization">Specialization <span class="optional-label">(optional)</span></label><input id="vetSpecialization" name="vet_specialization" maxlength="100" placeholder="e.g. General practice"></div></div>
        </section>
        <button type="submit">Add pet and save care records</button>
      </form>
      <p class="add-pet-help">Shelter staff must <a href="login.html">log in</a> with an account assigned to a shelter. This page is not available to adopter accounts.</p>
    </section>
  </main>
  <footer class="site-footer"><a class="logo" href="index.html">PetCare</a><p>Helping good friends find each other.</p><span>&copy; 2026 PetCare Adoption System</span></footer>
  <script src="js/add-pet.js?v=health-intake-1"></script>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

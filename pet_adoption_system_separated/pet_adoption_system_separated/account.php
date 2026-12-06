<?php
require __DIR__ . '/backend/require_login.php';
require __DIR__ . '/backend/config.php';
$stmt = $pdo->prepare('SELECT name,email,phone,role FROM `user` WHERE user_id=? AND status=\'Active\'');
$stmt->execute([$_SESSION['user_id']]);
$account = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$account) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.html');
    exit;
}
$shelter = null;
$preference = null;
$stmt = $pdo->prepare('SELECT s.name,s.address,s.max_capacity,ss.position FROM shelter_staff ss JOIN shelter s ON s.shelter_id=ss.shelter_id WHERE ss.user_id=?');
$stmt->execute([$_SESSION['user_id']]);
$shelter = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
$stmt = $pdo->prepare('SELECT preferred_species,preferred_breed,min_age,max_age,preferred_size,preferred_activity_level,accepts_special_needs FROM adopter_preference WHERE adopter_id=(SELECT adopter_id FROM adopter WHERE user_id=?)');
$stmt->execute([$_SESSION['user_id']]);
$preference = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Manage your PetCare account details.">
  <title>My account | PetCare</title>
  <link rel="stylesheet" href="css/style.css?v=notifications-live-1">
</head>
<body>
  <nav class="site-nav"><a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a><div class="nav-links"><a href="index.html">Home</a><a href="pets.html">Adopt a pet</a><?php if ($shelter): ?><a href="add-pet.html">Shelter intake</a><?php endif; ?></div></nav>
  <main class="container listings-page account-page">
    <section class="account-card">
      <div class="account-card-top"><span class="account-avatar" aria-hidden="true"><?php echo htmlspecialchars(substr($account['name'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></span><div><span class="eyebrow eyebrow-dark">PETCARE ACCOUNT</span><h1>Account details</h1><p>Keep your contact information up to date.</p></div></div>
      <?php if (isset($_GET['updated'])): ?><p class="notice account-success" role="status">Your account details have been saved.</p><?php endif; ?>
      <?php if (isset($_GET['error'])): ?><p class="notice notice-error" role="alert"><?php echo $_GET['error'] === 'email' ? 'That email address is already being used by another account.' : 'We could not save those changes. Check the fields and try again.'; ?></p><?php endif; ?>
      <?php if (($_GET['preferences'] ?? '') === 'saved'): ?><p class="notice account-success" role="status">Your adoption preferences have been saved.</p><?php elseif (isset($_GET['preference_error'])): ?><p class="notice notice-error" role="alert">Check the preference fields and try again. Minimum age cannot exceed maximum age.</p><?php endif; ?>
      <form class="account-form" action="backend/update_account.php" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <div class="account-form-section"><span class="account-form-section-icon" aria-hidden="true">◎</span><div><h2>Personal information</h2><p>These details are stored securely with your account.</p></div></div>
        <label for="accountName">Full name</label><input id="accountName" name="name" maxlength="100" value="<?php echo htmlspecialchars($account['name'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required>
        <label for="accountEmail">Email address</label><input id="accountEmail" type="email" name="email" maxlength="120" value="<?php echo htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required>
        <label for="accountPhone">Phone <span class="optional-label">(optional)</span></label><input id="accountPhone" type="tel" name="phone" maxlength="30" value="<?php echo htmlspecialchars($account['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" autocomplete="tel">

        <?php if ($shelter): ?>
          <div class="account-form-section account-shelter-section"><span class="account-form-section-icon" aria-hidden="true">⌂</span><div><h2>Shelter account</h2><p>Your staff account is linked to this shelter.</p></div></div>
          <div class="account-shelter-summary"><strong><?php echo htmlspecialchars($shelter['name'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($shelter['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span><small><?php echo htmlspecialchars($shelter['position'] ?? 'Shelter staff', ENT_QUOTES, 'UTF-8'); ?> · Capacity <?php echo (int)$shelter['max_capacity']; ?></small></div>
        <?php endif; ?>

        <details class="account-password-details"><summary>Change password <span>Optional</span></summary><div class="account-password-fields"><label for="currentPassword">Current password</label><input id="currentPassword" type="password" name="current_password" autocomplete="current-password"><label for="newPassword">New password</label><input id="newPassword" type="password" name="new_password" minlength="8" autocomplete="new-password"><small>Enter your current password to set a new password. Use at least 8 characters.</small></div></details>
        <button type="submit">Save account details <span aria-hidden="true">→</span></button>
      </form>
      <?php if ($preference !== null): ?>
        <form class="account-form preference-form" action="backend/update_preferences.php" method="post">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
          <div class="account-form-section preference-section-title"><span class="account-form-section-icon" aria-hidden="true">⌕</span><div><h2>Adoption preferences</h2><p>Save what you’re looking for to keep it with your adopter profile.</p></div></div>
          <label for="preferredSpecies">Preferred species</label>
          <select id="preferredSpecies" name="preferred_species"><option value="">No preference</option><option value="Dog" <?php echo ($preference['preferred_species'] ?? '') === 'Dog' ? 'selected' : ''; ?>>Dog</option><option value="Cat" <?php echo ($preference['preferred_species'] ?? '') === 'Cat' ? 'selected' : ''; ?>>Cat</option></select>
          <label for="preferredBreed">Preferred breed <span class="optional-label">(optional)</span></label>
          <input id="preferredBreed" name="preferred_breed" maxlength="100" value="<?php echo htmlspecialchars($preference['preferred_breed'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Labrador">
          <div class="form-row account-preference-ages"><div><label for="minimumAge">Minimum age in years</label><input id="minimumAge" name="min_age" type="number" min="0" max="100" value="<?php echo htmlspecialchars((string)($preference['min_age'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Any age"></div><div><label for="maximumAge">Maximum age in years</label><input id="maximumAge" name="max_age" type="number" min="0" max="100" value="<?php echo htmlspecialchars((string)($preference['max_age'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Any age"></div></div>
          <div class="form-row"><div><label for="preferredSize">Preferred size</label><select id="preferredSize" name="preferred_size"><option value="">Any size</option><?php foreach (['Small','Medium','Large'] as $option): ?><option value="<?php echo $option; ?>" <?php echo ($preference['preferred_size'] ?? '') === $option ? 'selected' : ''; ?>><?php echo $option; ?></option><?php endforeach; ?></select></div><div><label for="preferredActivity">Activity level</label><select id="preferredActivity" name="preferred_activity_level"><option value="">Any activity level</option><?php foreach (['Low','Medium','High'] as $option): ?><option value="<?php echo $option; ?>" <?php echo ($preference['preferred_activity_level'] ?? '') === $option ? 'selected' : ''; ?>><?php echo $option; ?></option><?php endforeach; ?></select></div></div>
          <label class="preference-checkbox"><input type="checkbox" name="accepts_special_needs" value="1" <?php echo !isset($preference['accepts_special_needs']) || (int)$preference['accepts_special_needs'] === 1 ? 'checked' : ''; ?>><span>I’m open to pets with special needs</span></label>
          <button type="submit">Save adoption preferences <span aria-hidden="true">→</span></button>
        </form>
      <?php endif; ?>
    </section>
  </main>
  <footer class="site-footer"><a class="logo" href="index.html">PetCare</a><p>Helping good friends find each other.</p><span>&copy; 2026 PetCare Adoption System</span></footer>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

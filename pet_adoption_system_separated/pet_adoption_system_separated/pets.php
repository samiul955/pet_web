<?php require __DIR__ . '/backend/require_login.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Browse all pets available for adoption with PetCare.">
  <title>Available Pets | PetCare</title>
  <link rel="stylesheet" href="css/style.css?v=notifications-live-1">
</head>
<body>
  <nav class="site-nav">
    <a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a>
    <div class="nav-links">
      <a href="index.html">Home</a>
      <a class="active" href="pets.html">Adopt a pet</a>
      <a href="add-pet.html">Shelter intake</a>
      <a data-auth-link href="login.html">Log in</a>
      <a data-auth-link class="btn nav-cta" href="register.html">Join PetCare</a>
    </div>
  </nav>

  <main class="container listings-page">
    <span class="eyebrow eyebrow-dark">Meet your new best friend</span>
    <h1 id="pageTitle">Pets looking for a home</h1>
    <p class="page-intro" id="pageIntro">Take your time, explore the available pets, and find the one that feels like family.</p>
    <nav class="listing-toolbar" aria-label="Filter pets by type">
      <a class="pet-category-link" href="pets.html?species=all" data-species="all">All pets</a>
      <a class="pet-category-link" href="pets.html?species=Dog" data-species="Dog">Dogs</a>
      <a class="pet-category-link" href="pets.html?species=Cat" data-species="Cat">Cats</a>
      <span id="petCount" class="results-note" aria-live="polite"></span>
    </nav>
    <div id="petList" class="pet-grid" aria-live="polite">
      <p class="notice">Finding available pets...</p>
    </div>
  </main>

  <footer class="site-footer">
    <a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a>
    <p>Helping good friends find each other.</p>
    <span>&copy; 2026 PetCare Adoption System</span>
  </footer>
  <script src="js/script.js?v=pet-history-1"></script>
  <script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

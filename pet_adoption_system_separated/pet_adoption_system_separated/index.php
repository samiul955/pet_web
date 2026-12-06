<?php require __DIR__ . '/backend/require_login.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Meet adoptable pets in your area and find a friend to welcome home.">
  <meta name="theme-color" content="#f5f7f2">
  <title>PetCare | Find your new best friend</title>
  <link rel="stylesheet" href="css/style.css?v=notifications-live-1">
</head>
<body class="home-page">
  <nav class="site-nav home-nav">
    <a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a>
    <div class="nav-links">
      <a class="active" href="index.html">Home</a>
      <a href="pets.html">Adopt a pet</a>
      <a data-auth-link href="login.html">Log in</a>
      <a data-auth-link class="btn nav-cta" href="register.html">Join PetCare <span aria-hidden="true">→</span></a>
    </div>
  </nav>

  <main>
    <header class="home-hero">
      <div class="home-hero-inner">
        <div class="home-hero-copy">
          <span class="home-eyebrow"><span></span> A little love changes everything</span>
          <h1>Home is better<br>with <em> a little</em><br><em>more love.</em></h1>
          <p>Somewhere out there is a best friend who's been saving a spot just for you. Let's help you find each other.</p>
          <div class="home-hero-actions">
            <a class="btn home-primary-btn" href="pets.html">Meet the pets <span aria-hidden="true">→</span></a>
            <a class="home-secondary-link" href="#how-it-works">How adoption works <span aria-hidden="true">↓</span></a>
          </div>
          <div class="home-social-proof">
            <div class="home-avatar-stack" aria-hidden="true"><span>&#128062;</span><span>&#128062;</span><span>&#128062;</span></div>
            <p><strong>Good things happen here.</strong><br>Helping pets find loving homes.</p>
          </div>
        </div>
        <div class="home-hero-visual">
          <div class="home-photo-frame"><img src="assets/pets/bella-golden-retriever.jpg" alt="Bella, a golden retriever ready to meet her new family"></div>
          <div class="home-photo-wash"></div>
          <div class="home-photo-caption"><span class="caption-heart" aria-hidden="true">♥</span><span><strong>Meet Bella</strong><small>Your new adventure starts here</small></span><a href="pets.html" aria-label="Meet adoptable pets">↗</a></div>
          <span class="home-sparkle sparkle-one" aria-hidden="true">✦</span><span class="home-sparkle sparkle-two" aria-hidden="true">✧</span>
          <div class="home-photo-badge"><span>&#128062;</span><span>Best friend<br>energy</span></div>
        </div>
      </div>
      <div class="home-hero-bottom"><span>Find your companion</span><span class="hero-bottom-line"></span><span>Available for adoption</span></div>
    </header>

    <section class="home-find-section" id="find-a-friend">
      <div class="container">
        <div class="home-section-top">
          <div><span class="home-section-kicker">THE FIRST HELLO</span><h2>Who's joining your family?</h2><p>Every great friendship starts with a hello. Meet the pets ready for theirs.</p></div>
          <a class="home-browse-link" href="pets.html">Browse all pets <span aria-hidden="true">→</span></a>
        </div>
        <nav class="home-species-grid" aria-label="Choose a pet species">
          <a class="home-species-card species-all" href="pets.html?species=all"><span class="home-species-icon" aria-hidden="true">&#128062;</span><span class="home-species-copy"><small>MEET EVERYONE</small><strong>All friends</strong></span><span class="home-species-arrow" aria-hidden="true">↗</span></a>
          <a class="home-species-card species-dogs" href="pets.html?species=Dog"><span class="home-species-icon" aria-hidden="true">&#128062;</span><span class="home-species-copy"><small>LOYAL & LOVING</small><strong>Dogs</strong></span><span class="home-species-arrow" aria-hidden="true">↗</span></a>
          <a class="home-species-card species-cats" href="pets.html?species=Cat"><span class="home-species-icon" aria-hidden="true">&#128062;</span><span class="home-species-copy"><small>CURIOUS & SWEET</small><strong>Cats</strong></span><span class="home-species-arrow" aria-hidden="true">↗</span></a>
        </nav>
      </div>
    </section>

    <section class="home-process" id="how-it-works">
      <div class="container home-process-inner">
        <div class="home-process-intro"><span class="home-section-kicker">A SIMPLE, LOVELY JOURNEY</span><h2>Three little steps.<br>A whole lot of love.</h2><p>We make it easier to meet your match and start a new chapter together.</p><a class="home-browse-link" href="pets.html">Start exploring <span aria-hidden="true">→</span></a></div>
        <div class="home-steps">
          <article class="home-step"><span class="home-step-number">01</span><span class="home-step-icon" aria-hidden="true">⌕</span><h3>Meet your match</h3><p>Browse the pets looking for a home and find the one who feels right.</p></article>
          <article class="home-step"><span class="home-step-number">02</span><span class="home-step-icon" aria-hidden="true">♡</span><h3>Apply to adopt</h3><p>Sign in with your adopter account and apply for an available pet.</p></article>
          <article class="home-step"><span class="home-step-number">03</span><span class="home-step-icon" aria-hidden="true">⌂</span><h3>Wait for the shelter</h3><p>The shelter reviews your application and updates its status.</p></article>
        </div>
      </div>
    </section>

    <section class="home-cta-section">
      <div class="container home-cta-card"><div><span class="home-section-kicker">YOUR STORY STARTS WITH A HELLO</span><h2>Ready to meet your<br>new best friend?</h2><p>There's a whole lot of love waiting to come home.</p></div><a class="btn home-primary-btn" href="pets.html">Find your companion <span aria-hidden="true">→</span></a><span class="home-cta-paw" aria-hidden="true">&#128062;</span></div>
    </section>
  </main>

  <footer class="site-footer home-footer">
    <a class="logo" href="index.html"><span class="logo-mark" aria-hidden="true">&#128062;</span> PetCare</a>
    <p>Helping good friends find each other.</p>
    <span>&copy; 2026 PetCare Adoption System</span>
  </footer>
<script src="js/auth-nav.js?v=shelter-access-2"></script>
</body>
</html>

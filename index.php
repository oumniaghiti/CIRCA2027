
<?php
require_once "database.php";

// Conference information
$stmt = $pdo->query("SELECT * FROM conference_info WHERE id = 1");
$conference = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Conference sessions
$stmt = $pdo->query("SELECT * FROM sessions ORDER BY session_date, start_time");
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count registrations and calculate remaining places
$stmt = $pdo->query("SELECT COUNT(*) FROM registration");
$registeredCount = (int) $stmt->fetchColumn();

$capacity = (int) ($conference["capacity"] ?? 360);
$remainingPlaces = max(0, $capacity - $registeredCount);

// Conference dates
$startDate = new DateTimeImmutable($conference["conference_date"] ?? "2027-04-25");
$endDate = $startDate->modify("+2 days");

$startDay = $startDate->format("d");
$endDay = $endDate->format("d");
$monthYear = $startDate->format("F Y");

$fullDate = $startDate->format("F d, Y") . " – " . $endDate->format("d, Y");

// Venue information
$venue = $conference["venue"] ?? "Marriott Hotel";
$address = $conference["address"] ?? "Constantine, Algeria";

$mapLocation = urlencode($venue . " " . $address);

// Helper for safe HTML output
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Group sessions by conference day
$dailySessions = [];

for ($day = 1; $day <= 3; $day++) {
    $currentDate = $startDate->modify("+" . ($day - 1) . " days")->format("Y-m-d");
    $dailySessions[$day] = [];

    foreach ($sessions as $session) {
        if ($session["session_date"] === $currentDate) {
            $dailySessions[$day][] = $session;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Join CIRCA 2027 in Constantine, Algeria for three days of ideas in cybersecurity, intelligent systems, and robotics." />
  <title>CIRCA 2027 — Innovate Intelligence. Engineer Tomorrow.</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,700;0,9..40,800;1,9..40,800&display=swap" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
  <link rel="stylesheet" href="style.css" />
</head>

<body>

<header class="site-header">
  <a class="brand" href="#home" aria-label="CIRCA 2027 home">
    <span class="brand-mark" aria-hidden="true">
      <img src="brand-mark.png" alt="logo" />
    </span>
    <span class="brand-name">CIRCA <strong>2027</strong></span>
  </a>

  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">
    <span></span><span></span><span class="sr-only">Toggle navigation</span>
  </button>

  <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
    <a class="nav-link active" href="#home"><i class="fa-solid fa-house"></i>Home</a>
    <a class="nav-link" href="#about">About</a>
    <a class="nav-link" href="#speakers">Speakers</a>
    <a class="nav-link" href="#organizers">Organizers</a>
    <a class="nav-link" href="#venue">Venue &amp; Program</a>
    <a class="nav-link" href="#gallery">Gallery</a>
    <a class="nav-link" href="#faq">FAQ</a>
    <a class="nav-link" href="#contact">Contact</a>
  </nav>

  <button class="button button-small button-outline header-register" type="button" data-open-register>
    Register now <span aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
  </button>

  <button class="theme-toggle" type="button" aria-label="Switch to dark mode">
    <span class="ico-sun" aria-hidden="true">☀</span>
    <span class="ico-moon" aria-hidden="true"><i class="fa-solid fa-moon"></i></span>
  </button>
</header>

<main id="main">

  <!-- Hero -->
  <section class="hero section-shell" id="home">
    <div class="hero-copy">
      <p class="eyebrow">International conference</p>

      <h1>CIRCA <span>2027</span></h1>

      <p class="hero-title">Innovate Intelligence.<br />Engineer Tomorrow.</p>

      <p class="hero-emphasis">Secure the Future.</p>

      <p class="hero-description">
        <?= e($conference["description"] ?? "") ?>
      </p>

      <div class="hero-actions">
        <button class="button button-primary" type="button" data-open-register>
          <span aria-hidden="true"><i class="fa-solid fa-user-plus"></i></span>
          Register now
        </button>
      </div>
    </div>

    <img src="background.png" alt="our background" class="robot" />

    <div class="countdown" role="timer" aria-label="Countdown to CIRCA 2027">
      <div class="countdown-cell">
        <span class="countdown-icon"><i class="fa-regular fa-calendar"></i></span>
        <strong id="days">000</strong>
        <small>Days</small>
      </div>

      <div class="countdown-cell">
        <span class="countdown-icon"><i class="fa-regular fa-clock"></i></span>
        <strong id="hours">00</strong>
        <small>Hours</small>
      </div>

      <div class="countdown-cell">
        <span class="countdown-icon"><i class="fa-regular fa-clock"></i></span>
        <strong id="minutes">00</strong>
        <small>Minutes</small>
      </div>

      <div class="countdown-cell">
        <span class="countdown-icon"><i class="fa-solid fa-hourglass-end"></i></span>
        <strong id="seconds">00</strong>
        <small>Seconds</small>
      </div>
    </div>
  </section>

  <!-- Event details -->
  <section class="event-strip section-shell" aria-label="Event details">

    <div class="event-detail">
      <span class="detail-icon" aria-hidden="true">
        <i class="fa-regular fa-calendar"></i>
      </span>
      <p>
        <strong><?= e($startDay) ?> – <?= e($endDay) ?></strong>
        <span><?= e($monthYear) ?></span>
      </p>
    </div>

    <div class="event-detail">
      <span class="detail-icon pin-icon" aria-hidden="true">●</span>
      <p>
        <strong><?= e($venue) ?></strong>
        <span><?= e($address) ?></span>
      </p>
    </div>

    <div class="event-detail">
      <span class="detail-icon" aria-hidden="true">
        <i class="fa-solid fa-earth-americas"></i>
      </span>
      <p>
        <strong>International</strong>
        <span>Attendees</span>
      </p>
    </div>

    <div class="event-detail">
      <span class="detail-icon" aria-hidden="true">★</span>
      <p>
        <strong>3 Days</strong>
        <span>of Innovation</span>
      </p>
    </div>

  </section>

  <!-- About -->
  <section class="about section-shell section-space" id="about">

    <div class="conference-scene">
      <img src="CONFI.jpg" alt="A packed auditorium at the CIRCA conference" loading="lazy" />
    </div>

    <div class="about-copy">
      <p class="eyebrow eyebrow-pill">About CIRCA 2027</p>

      <h2>A Global Platform<br />for <span>Innovation</span></h2>

      <p>
        <?= nl2br(e($conference["objectives"] ?? "")) ?>
      </p>

      <a class="text-link" href="#about" data-open-about>
        Learn more <span aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>

    <div class="about-highlights">
      <article>
        <span class="highlight-icon"><i class="fa-solid fa-book-bookmark"></i></span>
        <p><strong>Share Knowledge</strong><span>with Global Experts</span></p>
      </article>

      <article>
        <span class="highlight-icon"><i class="fa-regular fa-calendar"></i></span>
        <p><strong>Discover Cutting-Edge</strong><span>Innovations</span></p>
      </article>

      <article>
        <span class="highlight-icon"><i class="fa-regular fa-comments"></i></span>
        <p><strong>Build Powerful</strong><span>Connections</span></p>
      </article>
    </div>

  </section>

  <!-- Themes -->
  <section class="themes section-shell section-space">

    <div class="section-heading">
      <p class="eyebrow">
        <?= e($conference["theme"] ?? "Our key themes") ?>
      </p>
      <h2>Explore the <span>Future</span></h2>
    </div>

    <div class="theme-grid">

      <article class="theme-card theme-cyber" data-theme="cyber">
        <div class="theme-art" aria-hidden="true">
          <img src="icon-shield.png" alt="" width="300" height="300" />
        </div>
        <div>
          <h3>Cybersecurity</h3>
          <p>Stronger security for a safer digital world.</p>
          <a>Explore <span><i class="fa-solid fa-arrow-right"></i></span></a>
        </div>
      </article>

      <article class="theme-card theme-intelligence" data-theme="ai">
        <div class="theme-art brain-art" aria-hidden="true">
          <img src="icon-brain.png" alt="" width="300" height="300" />
        </div>
        <div>
          <h3>Intelligent Systems</h3>
          <p>Smarter solutions for a smarter tomorrow.</p>
          <a>Explore <span><i class="fa-solid fa-arrow-right"></i></span></a>
        </div>
      </article>

      <article class="theme-card theme-robotics" data-theme="robotics">
        <div class="robot-arm" aria-hidden="true">
          <span></span><span></span><span></span><i></i>
        </div>
        <div>
          <h3>Robotics</h3>
          <p>Innovation in motion.</p>
          <a>Explore <span><i class="fa-solid fa-arrow-right"></i></span></a>
        </div>
      </article>

    </div>
  </section>

  <!-- Speakers -->
  <section class="speakers section-shell section-space" id="speakers">

    <div class="section-heading">
      <h2>Meet the minds <span>behind innovation</span></h2>

      <h4>
        Get inspired by distinguished experts sharing their knowledge
        <span class="titlespek">, research, and vision for a smarter and more secure future</span>
      </h4>

      <button class="button button-outline button-small" type="button" data-open-speakers>
        View all speakers
        <span aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </button>
    </div>

    <div class="spekers-grid">

      <article class="spekers-card">
        <div class="spekers-photo">
          <img src="speaker-1.jpg" alt="Dr. Sarah Chen" loading="lazy" onerror="this.remove()" />
          <span class="spekers-initials" aria-hidden="true">SC</span>
        </div>
        <h3>Dr. Sarah Chen</h3>
        <p>MIT</p>
        <small>AI for a Secure Future</small>
      </article>

      <article class="spekers-card">
        <div class="spekers-photo">
          <img src="speaker-2.jpg" alt="Prof. David Miller" loading="lazy" onerror="this.remove()" />
          <span class="spekers-initials" aria-hidden="true">DM</span>
        </div>
        <h3>Prof. David Miller</h3>
        <p>Stanford University</p>
        <small>Cybersecurity in the AI Era</small>
      </article>

      <article class="spekers-card">
        <div class="spekers-photo">
          <img src="speaker-3.jpg" alt="Dr. Amina Benali" loading="lazy" onerror="this.remove()" />
          <span class="spekers-initials" aria-hidden="true">AB</span>
        </div>
        <h3>Dr. Amina Benali</h3>
        <p>INRIA</p>
        <small>Robotics &amp; Society</small>
      </article>

      <article class="spekers-card">
        <div class="spekers-photo">
          <img src="speaker-4.jpg" alt="Dr. James Wilson" loading="lazy" onerror="this.remove()" />
          <span class="spekers-initials" aria-hidden="true">JW</span>
        </div>
        <h3>Dr. James Wilson</h3>
        <p>Google DeepMind</p>
        <small>Intelligent Systems</small>
      </article>

    </div>
  </section>

  <!-- Organizers -->
  <section class="organizers section-shell section-space" id="organizers">

    <div class="section-heading">
      <p class="eyebrow">Meet the team</p>
      <h2>Our <span>Organizers</span></h2>
    </div>

    <div class="organizer-grid">

      <article class="organizer-card">
        <div class="organizer-photo">
          <img src="organizer1.jpg" alt="Sophia Wildon" loading="lazy" onerror="this.remove()" />
          <span class="organizer-initials" aria-hidden="true">SW</span>
        </div>
        <h3>Sophia Wildon</h3>
        <p>Conference Chair</p>
      </article>

      <article class="organizer-card">
        <div class="organizer-photo">
          <img src="organizer2.jpg" alt="Leo Richardson" loading="lazy" onerror="this.remove()" />
          <span class="organizer-initials" aria-hidden="true">LR</span>
        </div>
        <h3>Leo Richardson</h3>
        <p>Program Committee Chair</p>
      </article>

      <article class="organizer-card">
        <div class="organizer-photo">
          <img src="organizer3.jpg" alt="Ethan Parker" loading="lazy" onerror="this.remove()" />
          <span class="organizer-initials" aria-hidden="true">EP</span>
        </div>
        <h3>Ethan Parker</h3>
        <p>Organizing Committee Chair</p>
      </article>

    </div>
  </section>

  <!-- Program and venue cards -->
  <section class="feature-panels section-shell">

    <article class="feature-card program-card">
      <span class="feature-symbol" aria-hidden="true">
        <i class="fa-solid fa-calendar-days"></i>
      </span>

      <div>
        <h2>Conference Program</h2>
        <p>Discover our exciting program of talks, workshops and panel discussions.</p>
        <a href="#program" data-open-program>
          View Program <span><i class="fa-solid fa-arrow-right"></i></span>
        </a>
      </div>

      <div class="mic-illustration" aria-hidden="true"><span></span><i></i></div>
    </article>

    <article class="feature-card venue-card" id="venue">
      <span class="feature-symbol" aria-hidden="true">
        <i class="fa-solid fa-location-dot"></i>
      </span>

      <div>
        <h2>Venue &amp; Location</h2>
        <p><strong><?= e($venue) ?></strong><br /><?= e($address) ?></p>
        <a href="#map">
          View on Map <span><i class="fa-solid fa-arrow-right"></i></span>
        </a>
      </div>

      <div class="bridge-illustration" aria-hidden="true"><i></i></div>
    </article>

  </section>

  <!-- Map -->
  <section class="map-section section-shell section-space" id="map">

    <div class="section-heading">
      <p class="eyebrow">Find us</p>
      <h2>Venue &amp; <span>Location</span></h2>
    </div>

    <div class="map-card">
      <iframe
        title="Map of conference venue"
        src="https://www.google.com/maps?q=<?= e($mapLocation) ?>&output=embed"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        allowfullscreen>
      </iframe>
    </div>

    <a class="button button-outline button-small map-link"
       target="_blank"
       rel="noopener"
       href="https://www.google.com/maps/search/?api=1&query=<?= e($mapLocation) ?>">
      Open in Google Maps
      <span aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
    </a>

  </section>

  <!-- Partners -->
  <section class="partners section-shell section-space" aria-label="Conference partners">

    <div class="section-heading">
      <p class="eyebrow">Our partners</p>
    </div>

    <div class="partner-logos">
      <span class="partner-marriot"><i class="fa-solid fa-hotel"></i> Marriott</span>
      <span class="partner-univ"><i class="fa-solid fa-building-columns"></i> University Abdelhamid Mehri Constantine 2</span>
      <span class="partner-marriot"><i class="fa-solid fa-school"></i> NTIC</span>
    </div>

  </section>

  <!-- Gallery -->
  <section id="gallery" class="gallery-section">

    <div class="gallery-heading">
      <span class="gallery-eyebrow">BEYOND THE MOMENT</span>
      <h2>Moments at <span>CIRCA</span></h2>
      <p>Explore the moments that bring innovation, creativity and technology together.</p>
    </div>

    <div class="gallery-track track-left">
      <div class="gallery-group">
        <img src="images/networking.jpg" alt="Networking event" />
        <img src="images/workshop.png" alt="Technology workshop 2025" />
        <img src="images/research.jpg" alt="Research presentation" />
        <img src="images/innovation.jpg" alt="Robotics demonstration" />
        <img src="images/conference_hall.jpg" alt="Conference hall" />
      </div>

      <div class="gallery-group" aria-hidden="true">
        <img src="images/networking.jpg" alt="Networking event" />
        <img src="images/workshop.png" alt="Technology workshop 2025" />
        <img src="images/research.jpg" alt="Research presentation" />
        <img src="images/innovation.jpg" alt="Robotics demonstration" />
        <img src="images/conference_hall.jpg" alt="Conference hall" />
      </div>
    </div>

  </section>

  <dialog class="gallery-modal" id="gallery-modal">
    <button class="gallery-close" type="button" aria-label="Close">×</button>
    <button class="gallery-prev" type="button" aria-label="Previous">‹</button>
    <img id="gallery-preview" src="" alt="" />
    <button class="gallery-next" type="button" aria-label="Next">›</button>
    <p id="gallery-caption"></p>
  </dialog>

  <!-- FAQ -->
  <section class="faq section-shell section-space" id="faq">

    <div class="section-heading">
      <p class="eyebrow">Good to know</p>
      <h2>Frequently asked <span>questions</span></h2>
    </div>

    <div class="faq-list">

      <details>
        <summary>When and where is CIRCA 2027?</summary>
        <p>
          CIRCA 2027 takes place <?= e($fullDate) ?>
          at <?= e($venue) ?> in <?= e($address) ?>.
        </p>
      </details>

      <details>
        <summary>Who should attend?</summary>
        <p>Researchers, students, engineers, founders and professionals working across AI, cybersecurity and robotics are welcome.</p>
      </details>

      <details>
        <summary>How can I register?</summary>
        <p>You can register by clicking on the <strong>"Register"</strong> button on our website and completing the online registration form.</p>
      </details>

      <details>
        <summary>Is registration for CIRCA 2027 free?</summary>
        <p>Yes, registration for CIRCA is completely free. Participants can register online through our website without any registration fees.</p>
      </details>

      <details>
        <summary>How can I contact the organizing team?</summary>
        <p>You can reach us through the <strong>Contact Us</strong> section on our website.</p>
      </details>

    </div>
  </section>

</main>

<!-- Footer -->
<footer class="site-footer" id="contact">

  <div class="footer-main section-shell">

    <a class="brand footer-brand" href="#home">
      <span class="brand-mark" aria-hidden="true"></span>

      <span>
        <span class="brand-name">CIRCA <strong>2027</strong></span>
        <p>A collaborative web development project for CIRCA 2027, an international conference dedicated to Cybersecurity, Intelligent Systems, and Robotics</p>
        <small>Innovate · Collaborate · Build a Smarter Tomorrow</small>
      </span>
    </a>

    <div class="social-links" aria-label="Social links">
      <a href="https://linkedin.com" aria-label="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
      <a href="#twitter" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a>
      <a href="#instagram" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
      <a href="#facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
    </div>

    <nav class="footer-links" aria-label="Footer links">

      <fieldset class="footer">
        <legend class="h12">Platform</legend>

        <ul class="our-site-links">
          <li><a href="#home">home</a></li>
          <li><a href="#about">about</a></li>
          <li><a href="#speakers">speakers</a></li>
          <li><a href="#organizers">organizers</a></li>
          <li><a href="#venue">venue &amp; Program</a></li>
          <li><a href="#gallery">Gallery</a></li>
          <li><a href="#faq">FAQ</a></li>
        </ul>
      </fieldset>

      <fieldset class="others">
        <legend>Legal</legend>

        <ul>
          <li><a href="#terms">term &amp; condition</a></li>
          <li><a id="contactLink" href="#">contact us</a></li>
          <li><a href="#help">help center</a></li>
        </ul>
      </fieldset>

      <div class="fixnum">
        <i class="fa-solid fa-phone"></i>
        <span>+213 31 XX XX XX</span>
      </div>

      <small>&copy; 2027 CIRCA. All rights reserved.</small>

    </nav>
  </div>
</footer>

<!-- Registration dialog -->
<dialog class="modal" id="register-modal" aria-labelledby="register-title">

  <button class="modal-close" type="button" aria-label="Close registration form">×</button>

  <p class="eyebrow eyebrow-pill">Join us in Constantine</p>
  <h2 id="register-title">Register for <span>CIRCA 2027</span></h2>
  <p class="modal-intro">Save your place for three days of ideas, research and innovation.</p>

  <form id="register-form" novalidate action="register.php" method="post" enctype="multipart/form-data">

    <label>Full name
      <input name="name" autocomplete="name" required placeholder="Your name" />
    </label>

    <label>Email address
      <input name="email" type="email" autocomplete="email" required placeholder="you@example.com" />
      <p id="email-error" class="field-error"></p>
    </label>

    <label>Phone number
      <input name="phonenumber" type="tel" required placeholder="000000000" />
    </label>

    <label>Participant Category
      <select name="category" required>
        <option value="" selected disabled>Select your category</option>
        <option value="student">Student</option>
        <option value="professional">Professional</option>
        <option value="academic">Academic</option>
      </select>
    </label>

    <div id="student-certificate" hidden>
      <label for="certificate">Upload Enrollment Certificate
        <input type="file" id="certificate" name="certificate" accept=".pdf,image/*" />
        <small>Accepted formats: PDF or image files.</small>
      </label>
    </div>

    <label><strong>Organization / Institution</strong>
      <input name="organization" required placeholder="University or company name" />
    </label>

    <fieldset class="sessions-box">
      <legend><strong>Desired Sessions</strong></legend>

      <label class="checkbox">
        <input type="checkbox" name="sessions[]" value="cybersecurity" />
        Cybersecurity
      </label>

      <label>
        <input type="checkbox" name="sessions[]" value="robotics" />
        Robotics
      </label>

      <label>
        <input type="checkbox" name="sessions[]" value="Intelligent Systems" />
        Intelligent Systems
      </label>
    </fieldset>

    <fieldset class="termsbox">
      <legend>Terms and Conditions</legend>

      <label>
        <input type="checkbox" name="conditions" id="conditions" required />
        <span>I agree to the terms of use and privacy policy.</span>
      </label>
    </fieldset>

    <div class="remaining-places" id="remaining-places">
      Remaining places:
      <strong id="places-count"><?= e($remainingPlaces) ?></strong>
    </div>

    <button class="button button-primary modal-submit" type="submit" <?= $remainingPlaces <= 0 ? "disabled" : "" ?>>
      Reserve my place
      <span aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
    </button>

    <p class="form-note">Please complete all required fields before submitting.</p>

  </form>

  <div class="success-message" id="register-success" hidden>
    <span class="success-check">✓</span>
    <h3>You're on the list!</h3>
    <p>Thanks for your interest. We look forward to seeing you at CIRCA 2027.</p>
  </div>

</dialog>

<!-- About dialog -->
<dialog class="modal about-modal" id="about-modal" aria-labelledby="about-title">

  <button class="modal-close" type="button" aria-label="Close about">×</button>

  <p class="eyebrow eyebrow-pill">About CIRCA</p>
  <h2 id="about-title">Discover <span>CIRCA</span></h2>

  <p class="modal-intro">
    <?= nl2br(e($conference["description"] ?? "")) ?>
  </p>

  <h3>Our Previous Editions</h3>

  <div class="past-editions">
    <img src="confi2026.jpg" alt="Previous conference" loading="lazy" onerror="this.remove()" />
    <img src="&amp;.jpg" alt="Previous conference" loading="lazy" onerror="this.remove()" />
  </div>

  <h3>Our Achievements</h3>
  <p class="modal-intro">
    <strong>Hundreds of participants, inspiring speakers and innovative ideas.</strong>
  </p>

</dialog>

<!-- Theme dialog -->
<dialog class="modal theme-modal" id="theme-modal" aria-labelledby="theme-title">

  <button class="modal-close" type="button" aria-label="Close theme details">×</button>

  <div class="theme-modal-image">
    <img id="theme-img" src="" alt="" />
  </div>

  <div class="theme-modal-info">
    <span class="theme-modal-label">CIRCA 2027 THEME</span>
    <h2 id="theme-title"></h2>
    <p id="theme-description"></p>
    <h3>What You'll Discover</h3>
    <ul id="theme-topics"></ul>
  </div>

</dialog>

<!-- Program dialog -->
<dialog class="modal program-modal" id="program-modal" aria-labelledby="program-title">

  <button class="modal-close" type="button" aria-label="Close program">×</button>

  <p class="eyebrow eyebrow-pill"><?= e($fullDate) ?></p>
  <h2 id="program-title">Conference <span>Program</span></h2>

  <div class="day-tabs" role="tablist" aria-label="Conference days">

    <?php for ($day = 1; $day <= 3; $day++):
        $dayDate = $startDate->modify("+" . ($day - 1) . " days");
    ?>
      <button
        class="day-tab <?= $day === 1 ? "active" : "" ?>"
        type="button"
        role="tab"
        aria-selected="<?= $day === 1 ? "true" : "false" ?>"
        data-day="<?= $day ?>">

        Day <?= $day ?>
        <small><?= e($dayDate->format("d M")) ?></small>

      </button>
    <?php endfor; ?>

  </div>

  <?php for ($day = 1; $day <= 3; $day++): ?>

    <div
      class="day-panel <?= $day === 1 ? "active" : "" ?>"
      data-panel="<?= $day ?>"
      role="tabpanel"
      <?= $day === 1 ? "" : "hidden" ?>>

      <ul class="schedule">

        <?php if (!empty($dailySessions[$day])): ?>

          <?php foreach ($dailySessions[$day] as $session): ?>

            <li>
              <time><?= e(date("H:i", strtotime($session["start_time"]))) ?></time>

              <div>
                <strong><?= e($session["title"]) ?></strong>

                <?php if (!empty($session["speaker"])): ?>
                  <span><?= e($session["speaker"]) ?></span>
                <?php endif; ?>

                <?php if (!empty($session["location"])): ?>
                  <span><?= e($session["location"]) ?></span>
                <?php endif; ?>

              </div>
            </li>

          <?php endforeach; ?>

        <?php else: ?>

          <li>
            <div>
              <strong>Program to be announced</strong>
              <span>Sessions for this day will be published soon.</span>
            </div>
          </li>

        <?php endif; ?>

      </ul>
    </div>

  <?php endfor; ?>

</dialog>

<!-- Speakers dialog -->
<dialog class="modal speakers-modal" id="speakers-modal" aria-labelledby="speakers-title">

  <button class="modal-close" type="button" aria-label="Close speakers">×</button>

  <p class="eyebrow eyebrow-pill">Keynote speakers</p>
  <h2 id="speakers-title">Meet our <span>Speakers</span></h2>

  <div class="speaker-details">

    <article class="speaker-detail">
      <div class="speaker-detail-photo">
        <img src="speaker-1.jpg" alt="Dr. Sarah Chen" loading="lazy" onerror="this.remove()" />
        <span>SC</span>
      </div>

      <div>
        <h3>Dr. Sarah Chen</h3>
        <p class="speaker-org">MIT</p>
        <p class="speaker-bio">Short biography here: research area, achievements, publications.</p>
        <p class="speaker-talk">
          <strong>AI for a Secure Future</strong>
          <span>Day 1 · 25 Apr · 11:00</span>
        </p>
      </div>
    </article>

    <article class="speaker-detail">
      <div class="speaker-detail-photo">
        <img src="speaker-2.jpg" alt="Prof. David Miller" loading="lazy" onerror="this.remove()" />
        <span>DM</span>
      </div>

      <div>
        <h3>Prof. David Miller</h3>
        <p class="speaker-org">Stanford University</p>
        <p class="speaker-bio">Short biography here: research area, achievements, publications.</p>
        <p class="speaker-talk">
          <strong>Cybersecurity in the AI Era</strong>
          <span>Day 2 · 26 Apr · 09:00</span>
        </p>
      </div>
    </article>

    <article class="speaker-detail">
      <div class="speaker-detail-photo">
        <img src="speaker-3.jpg" alt="Dr. Amina Benali" loading="lazy" onerror="this.remove()" />
        <span>AB</span>
      </div>

      <div>
        <h3>Dr. Amina Benali</h3>
        <p class="speaker-org">INRIA</p>
        <p class="speaker-bio">Short biography here: research area, achievements, publications.</p>
        <p class="speaker-talk">
          <strong>Robotics &amp; Society</strong>
          <span>Day 3 · 27 Apr · 09:00</span>
        </p>
      </div>
    </article>

    <article class="speaker-detail">
      <div class="speaker-detail-photo">
        <img src="speaker-4.jpg" alt="Dr. James Wilson" loading="lazy" onerror="this.remove()" />
        <span>JW</span>
      </div>

      <div>
        <h3>Dr. James Wilson</h3>
        <p class="speaker-org">Google DeepMind</p>
        <p class="speaker-bio">Short biography here: research area, achievements, publications.</p>
        <p class="speaker-talk">
          <strong>Intelligent Systems</strong>
          <span>Day 3 · 27 Apr · 14:00</span>
        </p>
      </div>
    </article>

  </div>
</dialog>

<!-- Contact dialog -->
<dialog class="modal" id="contactDialog" aria-labelledby="contact-title">

  <button class="modal-close" type="button" aria-label="Close contact form">×</button>

  <p class="eyebrow eyebrow-pill">Contact Form</p>
  <h2 id="contact-title">Contact Us</h2>

  <form id="contact-form" action="contacts.php" method="post">

    <label>Full name:
      <input type="text" name="name" autocomplete="name" required placeholder="Your full name" />
    </label>

    <label>Email address:
      <input type="email" name="email" autocomplete="email" required placeholder="you@example.com" />
    </label>

    <label>Subject:
      <input type="text" name="subject" required placeholder="Your subject .." />
    </label>

    <label>Message:
      <textarea name="message" placeholder="Your message..." required></textarea>
    </label>

    <button class="modal-submit button-primary button" type="submit">
      Send Message
    </button>

  </form>

  <div class="success-message" id="contact-success" hidden>
    <span class="success-check">✓</span>
    <h3>Message sent!</h3>
    <p>Thank you. Our team will get back to you soon.</p>
  </div>

</dialog>

<script src="script.js" defer></script>

</body>
</html>

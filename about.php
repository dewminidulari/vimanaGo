<?php
require_once 'connection.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>About us — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
<link rel="stylesheet" href="css/about.css">

</head>
<body>

<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand">
      <span class="brand-mark">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z" />
        </svg>
      </span>
      VimanaGo
    </a>
    <nav class="nav-links">
      <a href="index.php">Search flights</a>
      <a href="my-bookings.php">My bookings</a>
      <a href="dashboard.php">For agents</a>
      <a href="about.php" class="active">About us</a>
      <a href="contact.php">Contact us</a>
    </nav>
    <div class="nav-cta">
      <?php if (isset($_SESSION['user_id'])): ?>
        <span style="font-size:.9rem;color:var(--muted);margin-right:12px;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        <a href="logout.php" class="btn btn-ghost">Sign out</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-ghost">Sign in</a>
        <a href="register.php" class="btn btn-primary">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<div class="about-hero">
  <div class="container">
    <div class="crumbs"><a href="index.php">Home</a> / About us</div>
    <h1 style="margin-top: 12px;">Redefining Air Travel in Sri Lanka</h1>
    <p class="lead">VimanaGo is a modern ticketing platform designed to connect Sri Lankan travelers and local airline agents with seamless, real-time flight bookings and analytics.</p>
  </div>
</div>

<div class="container about-layout">
  <!-- Our Story -->
  <section class="about-grid-2">
    <div>
      <h2 style="margin-bottom: 16px;">Our Story</h2>
      <p style="color:var(--ink-2);font-size:1.02rem;line-height:1.6;margin-bottom:14px;">
        Founded in Colombo, Sri Lanka, VimanaGo was created to address the gaps in the local travel distribution ecosystem. While global booking portals overlooked the unique, operational demands of regional travel agencies and domestic operators, we built a solution focused specifically on local integration.
      </p>
      <p style="color:var(--ink-2);font-size:1.02rem;line-height:1.6;">
        Today, VimanaGo connects thousands of passengers with key regional hubs, empowering local independent agents with automated backend controls, flight capacity logs, and real-time revenue analytics dashboards.
      </p>
    </div>
    <div class="about-media-box">
      <h3>100% Sri Lankan Built</h3>
      <p>Headquartered at the WTC Colombo WTC East Tower, our team develops local flight inventory APIs, custom seat-grid selectors, and multi-tier role authentications completely in-house.</p>
    </div>
  </section>

  <!-- Core Pillars -->
  <section>
    <h2 style="text-align:center;margin-bottom:32px;">Our Core Pillars</h2>
    <div class="pillars-grid">
      <div class="pillar-card">
        <div class="pillar-icon">🇱🇰</div>
        <h3>Localized Solutions</h3>
        <p>Tailored options designed for Sri Lankan travelers, matching localized payments options like eZ Cash, Frimi, and direct local bank transfers.</p>
      </div>
      <div class="pillar-card">
        <div class="pillar-icon">⚙</div>
        <h3>Agent Empowerment</h3>
        <p>Providing independent travel agents and domestic operators with a fully-functional console to scale listings, handle seat maps, and manage status.</p>
      </div>
      <div class="pillar-card">
        <div class="pillar-icon">🔒</div>
        <h3>Security & Trust</h3>
        <p>Robust database transactions managing flight availability, secure password hashing, and encrypted cookies for traveler security.</p>
      </div>
    </div>
  </section>

  <!-- Timeline -->
  <section class="timeline-section">
    <h2 style="text-align:center;margin-bottom:32px;">Our Journey</h2>
    <div class="timeline-container">
      <div class="timeline-item">
        <div class="timeline-year">2024</div>
        <h4>Platform Launch</h4>
        <p>VimanaGo launched as a domestic flight scheduling tracker, streamlining routes Colombo (CMB) to local destinations.</p>
      </div>
      <div class="timeline-item">
        <div class="timeline-year">2025</div>
        <h4>Database Migration</h4>
        <p>Transitioned from client-side mock logs to a fully integrated database backend supporting secure traveler checkouts and transactions.</p>
      </div>
      <div class="timeline-item">
        <div class="timeline-year">2026</div>
        <h4>Fully Functional Agent Side</h4>
        <p>Released the complete Agent Console featuring SVG revenue trends, live load factor percentages, and full flight management control.</p>
      </div>
    </div>
  </section>

</div>

<footer class="footer" id="help">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand" style="margin-bottom:16px;">
          <span class="brand-mark">
            <svg viewBox="0 0 24 24" fill="currentColor">
              <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z" />
            </svg>
          </span>
          VimanaGo
        </div>
        <p style="opacity:.75;max-width:32ch;font-size:.92rem;">A flight booking platform built in Sri Lanka, for Sri Lankan travelers and agents.</p>
      </div>
      <div>
        <h4>Travelers</h4>
        <ul>
          <li><a href="index.php">Search flights</a></li>
          <li><a href="my-bookings.php">My bookings</a></li>
        </ul>
      </div>
      <div>
        <h4>Agents</h4>
        <ul>
          <li><a href="dashboard.php">Agent dashboard</a></li>
          <li><a href="register.php">Register as agent</a></li>
        </ul>
      </div>
      <div>
        <h4>Company</h4>
        <ul>
          <li><a href="about.php">About</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 VimanaGo</span>
    </div>
  </div>
</footer>

</body>
</html>

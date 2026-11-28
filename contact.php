<?php
require_once 'connection.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Contact us — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
<link rel="stylesheet" href="css/contact.css">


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
      <a href="about.php">About us</a>
      <a href="contact.php" class="active">Contact us</a>
    </nav>
  </div>
</header>

<div class="page-header">
  <div class="container">
    <div class="crumbs"><a href="index.php">Home</a> / Contact us</div>
    <h1>Get in Touch</h1>
    <p style="color:var(--muted);margin-top:6px;">Have questions about booking flights, refunds, or agent partnerships? Our team is ready to help.</p>
  </div>
</div>

<div class="container contact-layout">
  <main>


    <div class="faq-section">
      <h3>Frequently Asked Questions</h3>
      <div class="faq-accordion">
        <div class="faq-item">
          <div class="faq-question">
            <span>How do I cancel my booking and request a refund?</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
          </div>
          <div class="faq-answer">
            You can cancel any upcoming booking directly from your <strong>My Bookings</strong> page. If eligible, refunds are processed back to the original payment method (bank cards, frimi, or eZ Cash) within 3-5 business days.
          </div>
        </div>

        <div class="faq-item">
          <div class="faq-question">
            <span>Can I book a flight without signing in?</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
          </div>
          <div class="faq-answer">
            To view search results you do not need an account. However, to complete a booking, you must sign in or register to tie the booking to your traveler profile for security and session tracking.
          </div>
        </div>

        <div class="faq-item">
          <div class="faq-question">
            <span>How can I register as a travel agent?</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
          </div>
          <div class="faq-answer">
            Travel agents can register through our standard sign-up page by choosing the "Agent / Airline" role. This will unlock the agent dashboard to add flight listings, manage capacity, and track sales metrics.
          </div>
        </div>
      </div>
    </div>
  </main>

  <aside>
    <div class="contact-info-card">
      <div>
        <h3>Contact Information</h3>
        <p class="card-sub">Reach out via any of our channels or visit our Colombo headquarters.</p>
      </div>

      <div class="contact-item">
        <div class="contact-item-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
        </div>
        <div class="contact-item-content">
          <h5>Phone support</h5>
          <p><a href="tel:+94112345678">+94 11 234 5678</a></p>
          <p style="font-size:0.85rem;opacity:0.8;margin-top:2px;">Available daily 8:00 AM – 8:00 PM</p>
        </div>
      </div>

      <div class="contact-item">
        <div class="contact-item-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
        </div>
        <div class="contact-item-content">
          <h5>Email support</h5>
          <p><a href="mailto:support@vimanago.com">support@vimanago.com</a></p>
        </div>
      </div>

      <div class="contact-item">
        <div class="contact-item-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
        </div>
        <div class="contact-item-content">
          <h5>Headquarters</h5>
          <p>Level 14, East Tower<br />World Trade Center<br />Colombo 01, Sri Lanka</p>
        </div>
      </div>

      <div class="contact-item" style="margin-top:auto;padding-top:16px;border-top:1px solid rgba(255,255,255,0.1);">
        <div class="contact-item-content" style="width:100%;">
          <h5>Connect with us</h5>
          <div class="social-links">
            <a href="" class="social-icon" aria-label="Facebook">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
            </a>
            <a href="" class="social-icon" aria-label="Twitter">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 3a10.9 10.9 0 0 1-3.14 1.53 4.48 4.48 0 0 0-7.86 3v1A10.66 10.66 0 0 1 3 4s-4 9 5 13a11.64 11.64 0 0 1-7 2c9 5 20 0 20-11.5a4.5 4.5 0 0 0-.08-.83A7.72 7.72 0 0 0 23 3z"></path></svg>
            </a>
            <a href="" class="social-icon" aria-label="Instagram">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
            </a>
          </div>
        </div>
      </div>
    </div>
  </aside>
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

<script>

document.querySelectorAll('.faq-item').forEach(item => {
  item.addEventListener('click', () => {
    const isActive = item.classList.contains('active');    
    
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('active'));
  
    if (!isActive) {
      item.classList.add('active');
    }
  });
});
</script>

</body>
</html>

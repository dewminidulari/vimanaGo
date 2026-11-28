<?php 
require_once 'connection.php'; 
try {
    $resultAirports = mysqli_query($con, "SELECT * FROM airpots ORDER BY city ASC");
    $airports = $resultAirports ? mysqli_fetch_all($resultAirports, MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $airports = [];
}

if (!function_exists('getMinPrice')) {
    function getMinPrice($con, $from, $to, $default) {
        try {
            $from = mysqli_real_escape_string($con, $from);
            $to = mysqli_real_escape_string($con, $to);
            $stmt = mysqli_query($con, "
                SELECT MIN(f.price) 
                FROM flights f
                JOIN airpots dep ON f.departure_airport_id = dep.airpot_id
                JOIN airpots arr ON f.arrival_airport_id = arr.airpot_id
                WHERE dep.airpot_code = '" . $from . "' AND arr.airpot_code = '" . $to . "'
            ");
            $row = $stmt ? mysqli_fetch_row($stmt) : null;
            $price = $row ? $row[0] : null;
            return $price ? "Rs. " . number_format($price, 0) : "Rs. " . number_format($default, 0);
        } catch (Exception $e) {
            return "Rs. " . number_format($default, 0);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>VimanaGo — Smart flight booking for Sri Lanka</title>
  <meta name="description" content="Search, compare and book domestic and international flights from Sri Lanka. Built for Sri Lankan travelers." />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css" />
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
        <a href="index.php" class="active">Home</a>
        <a href="my-bookings.php">My bookings</a>
        <a href="dashboard.php">For agents</a>
        <a href="about.php">About us</a>
        <a href="contact.php">Contact us</a>
      </nav>


    </div>
  </header>

  <section class="hero">
    <div class="container hero-grid">
      <div>

        <h1>Find your next <span class="accent">flight</span>,<br />book it in minutes.</h1>
        <p class="lead">Compare fares across SriLankan Airlines, Emirates, Qatar, Singapore Airlines and more. Pay in rupees. Manage everything from one dashboard.</p>
        <div class="hero-cta">
          <a href="#search" class="btn btn-accent btn-lg">Search flights</a>
          <a href="dashboard.php" class="btn btn-outline btn-lg">I'm a travel agent</a>
        </div>
      </div>
      <div class="hero-art">
        
        <div class="badge-fly">
          <div>
            <small style="color:var(--muted);">Lowest fare today</small><br />
            <strong>CMB → DXB · Rs. 64,200</strong>
          </div>
          <span style="color:var(--orange);font-weight:600;">−18%</span>
        </div>
      </div>
    </div>
  </section>

  <div class="container" id="search">
    <div class="search-card">
      <div class="search-tabs">
        <button class="search-tab active" type="button">Round trip</button>
        <button class="search-tab" type="button">One way</button>
        <button class="search-tab" type="button">Multi-city</button>
      </div>
      <form id="searchForm" class="search-form">
        <div class="search-field">
          <label>From</label>
          <select name="from">
            <?php foreach ($airports as $airport): ?>
              <option value="<?php echo htmlspecialchars($airport['airpot_code']); ?>">
                <?php echo htmlspecialchars($airport['airpot_code'] . ' — ' . $airport['city']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="search-field">
          <label>To</label>
          <select name="to">
            <?php foreach ($airports as $airport): ?>
              <option value="<?php echo htmlspecialchars($airport['airpot_code']); ?>" <?php echo $airport['airpot_code'] === 'DXB' ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($airport['airpot_code'] . ' — ' . $airport['city']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="search-field">
          <label>Depart</label>
          <input type="date" id="sf-date" name="date" />
        </div>
        <div class="search-field">
          <label>Passengers</label>
          <select name="pax">
            <option>1 Adult, Economy</option>
            <option>2 Adults, Economy</option>
            <option>1 Adult, Business</option>
          </select>
        </div>
        <button type="submit" class="search-submit">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <circle cx="11" cy="11" r="7" />
            <path d="m21 21-4.3-4.3" />
          </svg>
          Search
        </button>
      </form>
    </div>
  </div>

  <section class="section container">

    <div class="section-head">
      <div>
        <h2>Why travelers choose VimanaGo</h2>
        <p class="subtitle">A platform designed around the way Sri Lankans actually plan and pay for travel.</p>
      </div>
    </div>

    <div class="features-grid">

      <div class="feature">
        <div class="feature-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 2v6m0 0 3-3m-3 3L9 5" />
            <rect x="3" y="10" width="18" height="12" rx="2" />
          </svg></div>
        <h3>Pay in rupees</h3>
        <p>Local payment options — bank cards, frimi, eZ Cash.</p>
      </div>

      <div class="feature">
        <div class="feature-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20" />
          </svg></div>
        <h3>Local + international</h3>
        <p>Domestic hops to Jaffna and Hambantota alongside long-haul to London, Dubai, Bangkok.</p>
      </div>

      <div class="feature">
        <div class="feature-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 22s8-4 8-12V5l-8-3-8 3v5c0 8 8 12 8 12z" />
          </svg></div>
        <h3>Secure sessions</h3>
        <p>Keeps your bookings private. Cancel within 24 hours, no questions asked.</p>
      </div>

    </div>

  </section>

  <section class="section container" style="padding-top:0;">
    <div class="section-head">
      <div>
        <h2>Popular from Colombo</h2>
        <p class="subtitle">Lowest fares spotted this week.</p>
      </div>
      <a href="results.php" class="btn btn-ghost">View all →</a>
    </div>
    <div class="dest-grid">
      <div class="dest-card big" data-dest="dxb" onclick="location.href='results.php?from=CMB&to=DXB'">
        <div class="meta">
          <small>Sri Lanka → UAE</small>
          <h3>Dubai</h3>
          <div class="price">from <?php echo getMinPrice($con, 'CMB', 'DXB', 64200); ?></div>
        </div>
      </div>
      <div class="dest-card" data-dest="sin" onclick="location.href='results.php?from=CMB&to=SIN'">
        <div class="meta"><small>Singapore</small>
          <h3>Singapore</h3>
          <div class="price"><?php echo getMinPrice($con, 'CMB', 'SIN', 68900); ?></div>
        </div>
      </div>
      <div class="dest-card" data-dest="bkk" onclick="location.href='results.php?from=CMB&to=BKK'">
        <div class="meta"><small>Thailand</small>
          <h3>Bangkok</h3>
          <div class="price"><?php echo getMinPrice($con, 'CMB', 'BKK', 58700); ?></div>
        </div>
      </div>
      <div class="dest-card" data-dest="lhr" onclick="location.href='results.php?from=CMB&to=LHR'">
        <div class="meta"><small>United Kingdom</small>
          <h3>London</h3>
          <div class="price"><?php echo getMinPrice($con, 'CMB', 'LHR', 198400); ?></div>
        </div>
      </div>
      <div class="dest-card" data-dest="hri" onclick="location.href='results.php?from=CMB&to=HRI'">
        <div class="meta"><small>Domestic</small>
          <h3>Hambantota</h3>
          <div class="price"><?php echo getMinPrice($con, 'CMB', 'HRI', 18500); ?></div>
        </div>
      </div>
    </div>
  </section>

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


  <script src="js/script.js"></script>
</body>

</html>
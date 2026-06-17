<?php
require_once 'connection.php';

$flight_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!$flight_id) {
    // If no ID or not integer, redirect to index
    header("Location: index.php");
    exit;
}

try {
    $result = Database::search("
        SELECT 
            f.*, 
            a.airline_name, 
            dep_air.airpot_code AS departure_code,
            dep_air.airpot_name AS departure_name,
            dep_air.city AS departure_city,
            arr_air.airpot_code AS arrival_code,
            arr_air.airpot_name AS arrival_name,
            arr_air.city AS arrival_city
        FROM flights f
        JOIN airlines a ON f.airlines_airline_id = a.airline_id
        JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
        JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
        WHERE f.flight_id = '" . $flight_id . "'
    ");
    $f = $result ? $result->fetch() : null;
    
    if (!$f) {
        header("Location: index.php");
        exit;
    }
} catch (Exception $e) {
    header("Location: index.php");
    exit;
}

$price_formatted = "Rs. " . number_format($f['price'], 0);
$base_price_formatted = "Rs. " . number_format($f['price'] * 0.78, 0);
$tax_price_formatted = "Rs. " . number_format($f['price'] * 0.22, 0);
$dep_time = date('H:i', strtotime($f['departure_time']));
$arr_time = date('H:i', strtotime($f['arrival_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Flight details — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
</head>
<body>

<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <nav class="nav-links">
      <a href="index.php">Search flights</a>
      <a href="my-bookings.php">My bookings</a>
      <a href="dashboard.php">For agents</a>
      <a href="about.php">About us</a>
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

<div class="page-header">
  <div class="container">
    <div class="crumbs"><a href="index.php">Home</a> / <a href="results.php">Results</a> / Flight details</div>
    <h1>Flight details</h1>
  </div>
</div>

<div class="container detail-layout">
  <main id="flightDetail">
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
          <h2><?php echo htmlspecialchars($f['departure_code'] . ' → ' . $f['arrival_code']); ?></h2>
          <p style="color:var(--muted);"><?php echo htmlspecialchars($f['airline_name']); ?> · Flight <?php echo htmlspecialchars($f['flight_name']); ?></p>
        </div>
        <div class="status confirmed"><?php echo $f['stops'] === 0 ? "Non-stop" : $f['stops'] . " stop"; ?></div>
      </div>
      <div class="timeline">
        <div class="timeline-row">
          <div><div class="dot"></div><div class="line"></div></div>
          <div>
            <strong><?php echo htmlspecialchars($dep_time); ?></strong> · Depart <?php echo htmlspecialchars($f['departure_code']); ?>
            <div style="color:var(--muted);font-size:.88rem;"><?php echo htmlspecialchars($f['departure_name'] . ', ' . $f['departure_city']); ?></div>
          </div>
        </div>
        <div class="timeline-row">
          <div><div class="dot" style="background:var(--orange)"></div></div>
          <div>
            <strong><?php echo htmlspecialchars($arr_time); ?></strong> · Arrive <?php echo htmlspecialchars($f['arrival_code']); ?>
            <div style="color:var(--muted);font-size:.88rem;">Total duration <?php echo htmlspecialchars($f['duration']); ?></div>
            <div style="color:var(--muted);font-size:.88rem;"><?php echo htmlspecialchars($f['arrival_name'] . ', ' . $f['arrival_city']); ?></div>
          </div>
        </div>
      </div>
      <div class="detail-info">
        <div class="info-item"><small>Aircraft</small><strong>Airbus A330-200</strong></div>
        <div class="info-item"><small>Cabin baggage</small><strong>7 kg</strong></div>
        <div class="info-item"><small>Check-in</small><strong><?php echo htmlspecialchars($f['baggage_allowance']); ?></strong></div>
        <div class="info-item"><small>Class</small><strong>Economy</strong></div>
      </div>
    </div>

    <div class="card">
      <h3>Fare details</h3>
      <div class="summary-line"><span>Base fare</span><span><?php echo $base_price_formatted; ?></span></div>
      <div class="summary-line"><span>Taxes & fees</span><span><?php echo $tax_price_formatted; ?></span></div>
      <div class="summary-line total"><span>Total</span><span class="price"><?php echo $price_formatted; ?></span></div>
    </div>
  </main>

  <aside id="sidePrice">
    <div class="card summary-card">
      <h3>Your selection</h3>
      <div class="summary-line"><span><?php echo htmlspecialchars($f['departure_code'] . ' → ' . $f['arrival_code']); ?></span><span><?php echo htmlspecialchars($dep_time); ?></span></div>
      <div class="summary-line"><span>Passenger</span><span>1 Adult</span></div>
      <div class="summary-line total"><span>Total</span><span class="price"><?php echo $price_formatted; ?></span></div>
      <a href="booking.php?id=<?php echo htmlspecialchars($f['flight_id']); ?>" class="btn btn-accent btn-block btn-lg" style="margin-top:14px;">Continue to booking</a>
      <p style="font-size:.8rem;color:var(--muted);margin-top:10px;text-align:center;">Free cancellation within 24 hours</p>
    </div>
  </aside>
</div>

<script src="js/script.js"></script>
</body>
</html>

<?php
require_once 'connection.php';

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
}

$ref = trim($_GET['ref'] ?? '');
if (empty($ref)) {
    header("Location: index.php");
    exit;
}

try {
    $result = mysqli_query($con, "
        SELECT 
            b.booking_id,
            b.booking_reference,
            b.booking_date,
            b.total_amount,
            bs.booking_status_name,
            f.flight_name,
            f.departure_time,
            f.arrival_time,
            a.airline_name,
            dep_air.airpot_code AS departure_code,
            dep_air.airpot_name AS departure_airport,
            dep_air.city AS departure_city,
            arr_air.airpot_code AS arrival_code,
            arr_air.airpot_name AS arrival_airport,
            arr_air.city AS arrival_city,
            p.first_name,
            p.last_name,
            p.seat_number,
            p.passport_number,
            g.gender_type
        FROM bookings b
        JOIN flights f ON b.flights_flight_id = f.flight_id
        JOIN airlines a ON f.airlines_airline_id = a.airline_id
        JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
        JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
        JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
        LEFT JOIN passengers p ON p.bookings_booking_id = b.booking_id
        LEFT JOIN gender g ON p.gender_gender_id = g.gender_id
        WHERE b.booking_reference = '" . mysqli_real_escape_string($con, $ref) . "' AND b.users_user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'
    ");
    $booking = $result ? mysqli_fetch_assoc($result) : null;
    
    if (!$booking) {
        header("Location: index.php");
        exit;
    }
} catch (Exception $e) {
    header("Location: index.php");
    exit;
}

$dep_time_formatted = date('H:i', strtotime($booking['departure_time']));
$arr_time_formatted = date('H:i', strtotime($booking['arrival_time']));
$dep_date_formatted = date('d M Y', strtotime($booking['departure_time']));
$arr_date_formatted = date('d M Y', strtotime($booking['arrival_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Booking confirmed — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <nav class="nav-links">
      <a href="index.php">Search flights</a>
      <a href="my-bookings.php">My bookings</a>
      <a href="contact.php">Contact us</a>
    </nav>
    <div class="nav-cta">
      <span style="font-size:.9rem;color:var(--muted);margin-right:12px;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
      <a href="logout.php" class="btn btn-ghost">Sign out</a>
    </div>
  </div>
</header>

<div class="container" style="max-width:820px;padding:48px 24px 80px;">
  <div id="confirmation">
    <div class="confirm-hero">
      <div class="confirm-check">✓</div>
      <h1>Booking confirmed</h1>
      <p style="color:var(--muted);margin-top:8px;">Your e-ticket has been sent to your email.</p>
      <div class="confirm-ref"><?php echo htmlspecialchars($booking['booking_reference']); ?></div>
      <small style="color:var(--muted);">Booking reference</small>
    </div>

    <div class="boarding-pass">
      <div class="bp-main">
        <div class="bp-route">
          <span><?php echo htmlspecialchars($booking['departure_code']); ?></span>
          <span style="color:var(--teal-500);"><i class="fa-solid fa-plane"></i></span>
          <span><?php echo htmlspecialchars($booking['arrival_code']); ?></span>
        </div>
        <div class="bp-row"><span>Passenger</span><strong><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></strong></div>
        <div class="bp-row"><span>Flight</span><strong><?php echo htmlspecialchars($booking['flight_name'] . ' · ' . $booking['airline_name']); ?></strong></div>
        <div class="bp-row"><span>Departure</span><strong><?php echo htmlspecialchars($dep_date_formatted . ' · ' . $dep_time_formatted); ?></strong></div>
        <div class="bp-row"><span>Arrival</span><strong><?php echo htmlspecialchars($arr_date_formatted . ' · ' . $arr_time_formatted); ?></strong></div>
        <div class="bp-row"><span>Gate</span><strong>B12 (opens 1h before)</strong></div>
        <div style="margin-top:20px;display:flex;gap:10px;">
          <button class="btn btn-outline" onclick="window.print();">Print Ticket</button>
          <a href="my-bookings.php" class="btn btn-ghost">View my bookings</a>
        </div>
      </div>
      <div class="bp-stub">
        <div>
          <small style="opacity:.7;">Seat</small>
          <div style="font-family:var(--font-display);font-size:2.4rem;"><?php echo htmlspecialchars($booking['seat_number']); ?></div>
        </div>
        <div>
          <small style="opacity:.7;">Boarding</small>
          <div style="font-family:var(--font-display);font-size:1.4rem;"><?php echo htmlspecialchars($dep_time_formatted); ?></div>
        </div>
        <div class="barcode"></div>
      </div>
    </div>
  </div>
</div>

<script src="js/script.js"></script>
</body>
</html>

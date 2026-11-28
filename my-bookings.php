<?php
require_once 'connection.php';

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Ensure Traveler role (ID 1)
if ($_SESSION['user_role_user_role_id'] != 1) {
    header("Location: dashboard.php");
    exit;
}

// Handle booking cancellation
if (isset($_GET['cancel_id'])) {
    $cancel_id = filter_var($_GET['cancel_id'], FILTER_VALIDATE_INT);
    if ($cancel_id) {
        try {
            // Verify ownership and status is not already cancelled
            $resVerify = mysqli_query($con, "SELECT flights_flight_id, booking_status_booking_status_id FROM bookings WHERE booking_id = '" . mysqli_real_escape_string($con, $cancel_id) . "' AND users_user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'");
            $booking = $resVerify ? mysqli_fetch_assoc($resVerify) : null;
            
            if ($booking && $booking['booking_status_booking_status_id'] != 3) {
                mysqli_begin_transaction($con);
                
                // Update booking status to Cancelled (3)
                mysqli_query($con, "UPDATE bookings SET booking_status_booking_status_id = 3 WHERE booking_id = '" . mysqli_real_escape_string($con, $cancel_id) . "'");
                
                // Restore flight seat availability
                mysqli_query($con, "UPDATE flights SET available_seats = available_seats + 1 WHERE flight_id = '" . mysqli_real_escape_string($con, $booking['flights_flight_id']) . "'");
                
                mysqli_commit($con);
                $_SESSION['success_msg'] = "Booking cancelled successfully.";
            }
        } catch (Exception $e) {
            mysqli_rollback($con);
            $_SESSION['error_msg'] = "Cancellation failed: " . $e->getMessage();
        }
    }
    header("Location: my-bookings.php");
    exit;
}

// Retrieve bookings
try {
    $resultBookings = mysqli_query($con, "
        SELECT 
            b.booking_id,
            b.booking_reference,
            b.booking_date,
            b.total_amount,
            bs.booking_status_name,
            b.booking_status_booking_status_id,
            f.flight_id,
            f.flight_name,
            f.departure_time,
            a.airline_name,
            dep_air.airpot_code AS departure_code,
            arr_air.airpot_code AS arrival_code,
            p.seat_number
        FROM bookings b
        JOIN flights f ON b.flights_flight_id = f.flight_id
        JOIN airlines a ON f.airlines_airline_id = a.airline_id
        JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
        JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
        JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
        LEFT JOIN passengers p ON p.bookings_booking_id = b.booking_id
        WHERE b.users_user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'
        ORDER BY b.booking_date DESC
    ");
    $bookings = $resultBookings ? mysqli_fetch_all($resultBookings, MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $bookings = [];
}

$upcoming_bookings = [];
$past_bookings = [];
$now = time();

foreach ($bookings as $b) {
    $dep_ts = strtotime($b['departure_time']);
    if ($dep_ts >= $now && $b['booking_status_booking_status_id'] != 3) {
        $upcoming_bookings[] = $b;
    } else {
        $past_bookings[] = $b;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>My bookings — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <nav class="nav-links">
      <a href="index.php">Search flights</a>
      <a href="my-bookings.php" class="active">My bookings</a>
      <a href="dashboard.php">For agents</a>
      <a href="about.php">About us</a>
      <a href="contact.php">Contact us</a>
    </nav>
    <div class="nav-cta">
      <span style="font-size:.9rem;color:var(--muted);margin-right:12px;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
      <a href="logout.php" class="btn btn-ghost">Sign out</a>
    </div>
  </div>
</header>

<div class="page-header">
  <div class="container">
    <div class="crumbs"><a href="index.php">Home</a> / My bookings</div>
    <h1>My bookings</h1>
    <p style="color:var(--muted);margin-top:6px;">Upcoming and past flights tied to your account.</p>
  </div>
</div>

<div class="container" style="padding:32px 24px 80px;">
  
  <?php if (isset($_SESSION['success_msg'])): ?>
    <div style="color:var(--success);background:rgba(16,185,129,0.1);padding:12px;border-radius:6px;margin-bottom:20px;font-weight:500;">
        <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error_msg'])): ?>
    <div style="color:var(--danger);background:rgba(239,68,68,0.1);padding:12px;border-radius:6px;margin-bottom:20px;font-weight:500;">
        <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
    </div>
  <?php endif; ?>

  <div class="results-toolbar">
    <div class="results-count"><strong><?php echo count($upcoming_bookings); ?></strong> upcoming · <?php echo count($past_bookings); ?> past/cancelled</div>
  </div>

  <?php if (empty($upcoming_bookings)): ?>
    <div class="card" style="padding:40px;text-align:center;color:var(--muted);margin-bottom:24px;">
        <h3>No upcoming bookings</h3>
        <p style="margin-top:8px;font-size:0.95rem;">You don't have any upcoming trips scheduled. Go ahead and find your next flight!</p>
        <a href="index.php" class="btn btn-accent" style="margin-top:16px;display:inline-block;">Search Flights</a>
    </div>
  <?php else: ?>
    <?php foreach ($upcoming_bookings as $b): ?>
      <?php 
      $dep_time_formatted = date('d M Y · H:i', strtotime($b['departure_time']));
      ?>
      <div class="booking-row">
        <div>
          <div class="route"><?php echo htmlspecialchars($b['departure_code'] . ' → ' . $b['arrival_code']); ?> <span style="color:var(--teal-500);font-size:1rem;"><i class="fa-solid fa-plane"></i></span></div>
          <div class="meta"><?php echo htmlspecialchars($b['airline_name'] . ' ' . $b['flight_name']); ?> · <?php echo htmlspecialchars($dep_time_formatted); ?> · Seat <?php echo htmlspecialchars($b['seat_number'] ? $b['seat_number'] : 'Assigned'); ?> · Ref <?php echo htmlspecialchars($b['booking_reference']); ?></div>
          <div style="margin-top:8px;"><span class="status confirmed"><?php echo htmlspecialchars($b['booking_status_name']); ?></span></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <a href="confirmation.php?ref=<?php echo htmlspecialchars($b['booking_reference']); ?>" class="btn btn-outline">View ticket</a>
          <a href="my-bookings.php?cancel_id=<?php echo htmlspecialchars($b['booking_id']); ?>" onclick="return confirm('Are you sure you want to cancel this booking?');" class="btn btn-ghost" style="color:var(--danger);">Cancel</a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <h2 style="margin:32px 0 16px;font-size:1.3rem;">Past or Cancelled flights</h2>

  <?php if (empty($past_bookings)): ?>
    <div style="color:var(--muted);font-size:0.95rem;">No past or cancelled bookings.</div>
  <?php else: ?>
    <?php foreach ($past_bookings as $b): ?>
      <?php 
      $dep_time_formatted = date('d M Y · H:i', strtotime($b['departure_time']));
      $status_class = $b['booking_status_booking_status_id'] == 3 ? 'cancelled' : 'confirmed';
      ?>
      <div class="booking-row" style="opacity:.75;">
        <div>
          <div class="route"><?php echo htmlspecialchars($b['departure_code'] . ' → ' . $b['arrival_code']); ?> <span style="font-size:0.9rem;"><i class="fa-solid fa-plane"></i></span></div>
          <div class="meta"><?php echo htmlspecialchars($b['airline_name'] . ' ' . $b['flight_name']); ?> · <?php echo htmlspecialchars($dep_time_formatted); ?> · Seat <?php echo htmlspecialchars($b['seat_number']); ?> · Ref <?php echo htmlspecialchars($b['booking_reference']); ?></div>
          <div style="margin-top:8px;"><span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($b['booking_status_name']); ?></span></div>
        </div>
        <a href="confirmation.php?ref=<?php echo htmlspecialchars($b['booking_reference']); ?>" class="btn btn-ghost">View ticket</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script src="js/script.js"></script>
</body>
</html>

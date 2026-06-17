<?php
require_once 'connection.php';

// Protect page - require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$flight_id = filter_var($_GET['id'] ?? ($_POST['flight_id'] ?? ''), FILTER_VALIDATE_INT);
if (!$flight_id) {
    header("Location: index.php");
    exit;
}

$db = Database::getPDO();

// Handle POST booking submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $title = trim($_POST['title'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $passport_number = trim($_POST['passport_number'] ?? '');
    $seat_number = trim($_POST['seat_number'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    
    $errors = [];
    if (empty($first_name)) $errors['first_name'] = 'First name is required.';
    if (empty($last_name)) $errors['last_name'] = 'Last name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email is required.';
    if (empty($phone)) $errors['phone'] = 'Phone number is required.';
    if (empty($passport_number)) $errors['passport_number'] = 'Passport/NIC number is required.';
    
    $age = 30; // default
    if (!empty($dob)) {
        try {
            $birthdate = new DateTime($dob);
            $today = new DateTime('today');
            $age = $birthdate->diff($today)->y;
        } catch (Exception $e) {}
    }
    
    if (!empty($errors)) {
        echo json_encode(['status' => 'error', 'errors' => $errors]);
        exit;
    }
    
    try {
        // Fetch flight price
        $resFlight = Database::search("SELECT price, available_seats FROM flights WHERE flight_id = '" . $flight_id . "'");
        $flight = $resFlight ? $resFlight->fetch() : null;
        if (!$flight) {
            echo json_encode(['status' => 'error', 'message' => 'Flight not found.']);
            exit;
        }
        
        if ($flight['available_seats'] <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sorry, this flight is sold out.']);
            exit;
        }
        
        // Check if seat is taken
        if (!empty($seat_number) && $seat_number !== 'Assigned at check-in') {
            $resSeatCheck = Database::search("
                SELECT COUNT(*) 
                FROM passengers p
                JOIN bookings b ON p.bookings_booking_id = b.booking_id
                WHERE b.flights_flight_id = '" . $flight_id . "' AND p.seat_number = '" . $seat_number . "' AND b.booking_status_booking_status_id != 3
            ");
            if ($resSeatCheck && $resSeatCheck->fetchColumn() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Seat ' . htmlspecialchars($seat_number) . ' is already selected by another passenger. Please select another seat.']);
                exit;
            }
        }
        
        $gender_id = 3;
        if (strcasecmp($title, 'Mr') === 0) {
            $gender_id = 2;
        } elseif (strcasecmp($title, 'Mrs') === 0 || strcasecmp($title, 'Ms') === 0) {
            $gender_id = 1;
        }
        
        $db = Database::getPDO();
        $db->beginTransaction();
        
        $booking_reference = "VG" . strtoupper(bin2hex(random_bytes(3))); // e.g. VG4A1B6D
        
        Database::iud("
            INSERT INTO bookings (booking_reference, booking_date, total_passengers, total_amount, booking_status_booking_status_id, users_user_id, flights_flight_id)
            VALUES ('" . $booking_reference . "', NOW(), 1, '" . $flight['price'] . "', 2, '" . $_SESSION['user_id'] . "', '" . $flight_id . "')
        ");
        $booking_id = $db->lastInsertId();
        
        $final_seat = $seat_number ? $seat_number : 'Assigned at check-in';
        Database::iud("
            INSERT INTO passengers (first_name, last_name, passport_number, age, seat_number, gender_gender_id, bookings_booking_id)
            VALUES ('" . $first_name . "', '" . $last_name . "', '" . $passport_number . "', '" . $age . "', '" . $final_seat . "', '" . $gender_id . "', '" . $booking_id . "')
        ");
        
        $final_payment = $payment_method ? $payment_method : 'Card';
        Database::iud("
            INSERT INTO payments (payment_method, payment_date, amount, payment_status_payment_status_id, bookings_booking_id)
            VALUES ('" . $final_payment . "', NOW(), '" . $flight['price'] . "', 2, '" . $booking_id . "')
        ");
        
        Database::iud("UPDATE flights SET available_seats = available_seats - 1 WHERE flight_id = '" . $flight_id . "'");
        
        $db->commit();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Booking placed successfully!',
            'redirect' => 'confirmation.php?ref=' . $booking_reference
        ]);
        exit;
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Booking failed: ' . $e->getMessage()]);
        exit;
    }
}

// GET request - fetch details for rendering
try {
    $result = Database::search("
        SELECT 
            f.*, 
            a.airline_name, 
            dep_air.airpot_code AS departure_code,
            arr_air.airpot_code AS arrival_code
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
    
    // Fetch taken seats
    $resSeats = Database::search("
        SELECT p.seat_number 
        FROM passengers p
        JOIN bookings b ON p.bookings_booking_id = b.booking_id
        WHERE b.flights_flight_id = '" . $flight_id . "' AND b.booking_status_booking_status_id != 3
    ");
    $taken_seats = $resSeats ? $resSeats->fetchAll(PDO::FETCH_COLUMN) : [];
    $taken_seats = array_values(array_filter(array_map('trim', $taken_seats)));
} catch (Exception $e) {
    header("Location: index.php");
    exit;
}

$price_formatted = "Rs. " . number_format($f['price'], 0);
$base_price_formatted = "Rs. " . number_format($f['price'] * 0.78, 0);
$tax_price_formatted = "Rs. " . number_format($f['price'] * 0.22, 0);
$dep_time = date('H:i', strtotime($f['departure_time']));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Passenger & seat selection — VimanaGo</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css" />
</head>

<body>

  <header class="nav">
    <div class="nav-inner">
      <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor">
            <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z" />
          </svg></span>VimanaGo</a>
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
      <div class="crumbs"><a href="index.php">Home</a> / <a href="results.php">Results</a> / Booking</div>
      <h1>Passenger details</h1>
    </div>
  </div>

  <div class="container detail-layout">
    <main>
      <form id="bookingForm">
        <input type="hidden" name="flight_id" value="<?php echo htmlspecialchars($f['flight_id']); ?>" />
        <input type="hidden" name="seat_number" id="selectedSeatInput" value="" />
        
        <div class="card">
          <h2>Lead passenger</h2>
          <p style="color:var(--muted);margin-bottom:16px;font-size:.92rem;">Use the exact name shown on your passport / NIC.</p>
          <div class="form-grid">
            <div class="field">
              <label>Title</label>
              <select required name="title">
                <option value="Mr">Mr</option>
                <option value="Mrs">Mrs</option>
                <option value="Ms">Ms</option>
                <option value="Dr">Dr</option>
              </select>
            </div>

            <div class="field">
              <label>Date of birth</label>
              <input type="date" name="dob" required />
            </div>

            <div class="field">
              <label>First & middle name</label>
              <input type="text" name="first_name" placeholder="N. J. D." required />
            </div>

            <div class="field">
              <label>Last name</label>
              <input type="text" name="last_name" placeholder="Silva" required />
            </div>

            <div class="field">
              <label>Email</label>
              <input type="email" name="email" placeholder="you@example.com" required />
            </div>

            <div class="field">
              <label>Phone</label>
              <input type="tel" name="phone" placeholder="+94 77 123 4567" required />
            </div>

            <div class="field">
              <label>Nationality</label>
              <select name="nationality">
                <option value="Sri Lankan">Sri Lankan</option>
                <option value="Indian">Indian</option>
                <option value="Other">Other</option>
              </select>
            </div>

            <div class="field">
              <label>Passport / NIC number</label>
              <input type="text" name="passport_number" placeholder="N1234567" required />
            </div>

          </div>
        </div>

        <div class="card">
          <h2>Choose your seat</h2>
          <p style="color:var(--muted);font-size:.92rem;">Tap a seat. Selecting a seat is optional — one will be assigned at check-in.</p>
          <div class="seatmap">
            <div class="seat-rows" id="seatGrid" data-taken='<?php echo json_encode($taken_seats); ?>'></div>

            <div class="seat-legend">
              <span class="key"><span class="swatch"></span> Available</span>
              <span class="key"><span class="swatch taken"></span> Taken</span>
              <span class="key"><span class="swatch sel"></span> Selected</span>
            </div>

          </div>
        </div>

        <div class="card">
          <h2>Payment</h2>
          <div class="form-grid">
            <div class="field" style="grid-column:1/-1;">
              <label>Method</label>
              <select name="payment_method">
                <option value="Visa / Mastercard">Visa / Mastercard</option>
                <option value="frimi">frimi</option>
                <option value="eZ Cash">eZ Cash</option>
                <option value="Bank transfer">Bank transfer</option>
              </select>
            </div>

            <div class="field" style="grid-column:1/-1;">
              <label>Card number</label>
              <input type="text" name="card_number" placeholder="4242 4242 4242 4242" />
            </div>

            <div class="field">
              <label>Expiry</label>
              <input type="text" name="expiry" placeholder="MM / YY" />
            </div>
            <div class="field">
              <label>CVV</label>
              <input type="text" name="cvv" placeholder="123" />
            </div>
          </div>
          <button type="submit" class="btn btn-accent btn-block btn-lg" style="margin-top:20px;">Confirm & pay</button>
        </div>
      </form>
    </main>
    <aside>
      <div class="card summary-card" id="bookSummary">
        <h3>Booking summary</h3>
        <div class="summary-line"><span>Flight</span><span><?php echo htmlspecialchars($f['flight_name']); ?></span></div>
        <div class="summary-line"><span><?php echo htmlspecialchars($f['departure_code'] . ' → ' . $f['arrival_code']); ?></span><span><?php echo htmlspecialchars($dep_time); ?></span></div>
        <div class="summary-line"><span>Seat</span><span id="selectedSeat">—</span></div>
        <div class="summary-line"><span>Base fare</span><span><?php echo $base_price_formatted; ?></span></div>
        <div class="summary-line"><span>Taxes</span><span><?php echo $tax_price_formatted; ?></span></div>
        <div class="summary-line total"><span>Total</span><span class="price"><?php echo $price_formatted; ?></span></div>
      </div>
    </aside>
  </div>

  <script src="js/script.js"></script>
</body>

</html>
<?php
require_once 'connection.php';

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Ensure Agent / Airline role (ID 2)
if ($_SESSION['user_role_user_role_id'] != 2) {
    header("Location: my-bookings.php");
    exit;
}

$db = Database::getPDO();

// Determine view
$view = $_GET['view'] ?? 'overview';
if (!in_array($view, ['overview', 'flights', 'bookings', 'customers', 'revenue', 'settings'])) {
    $view = 'overview';
}

// ----------------------------------------------------
// AJAX / POST ENDPOINTS
// ----------------------------------------------------

// Endpoint: Booking details (GET)
if (isset($_GET['get_booking_details'])) {
    header('Content-Type: application/json');
    $booking_id = filter_var($_GET['get_booking_details'], FILTER_VALIDATE_INT);
    if (!$booking_id) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid booking ID.']);
        exit;
    }
    try {
        // Fetch booking info
        $resBooking = Database::search("
            SELECT 
                b.booking_id,
                b.booking_reference,
                b.booking_date,
                b.total_passengers,
                b.total_amount,
                bs.booking_status_name,
                f.flight_name,
                f.departure_time,
                f.arrival_time,
                dep_air.airpot_code AS departure_code,
                dep_air.city AS departure_city,
                arr_air.airpot_code AS arrival_code,
                arr_air.city AS arrival_city,
                u.full_name AS customer_name,
                u.email AS customer_email,
                u.phone AS customer_phone
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
            JOIN users u ON b.users_user_id = u.user_id
            LEFT JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            LEFT JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            WHERE b.booking_id = '" . $booking_id . "'
        ");
        $booking = $resBooking ? $resBooking->fetch(PDO::FETCH_ASSOC) : null;
        if (!$booking) {
            echo json_encode(['status' => 'error', 'message' => 'Booking not found.']);
            exit;
        }

        // Fetch passengers
        $resPassengers = Database::search("
            SELECT p.first_name, p.last_name, p.passport_number, p.age, p.seat_number, g.gender_type AS gender_name
            FROM passengers p
            LEFT JOIN gender g ON p.gender_gender_id = g.gender_id
            WHERE p.bookings_booking_id = '" . $booking_id . "'
        ");
        $passengers = $resPassengers ? $resPassengers->fetchAll(PDO::FETCH_ASSOC) : [];

        // Fetch payment details
        $resPayment = Database::search("
            SELECT pay.payment_method, pay.payment_date, pay.amount, ps.payment_status_name
            FROM payments pay
            LEFT JOIN payment_status ps ON pay.payment_status_payment_status_id = ps.payment_status_id
            WHERE pay.bookings_booking_id = '" . $booking_id . "'
            LIMIT 1
        ");
        $payment = $resPayment ? $resPayment->fetch(PDO::FETCH_ASSOC) : null;

        echo json_encode([
            'status' => 'success',
            'booking' => $booking,
            'passengers' => $passengers,
            'payment' => $payment
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Handling POST methods
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // Action: Delete flight
    if ($action === 'delete_flight') {
        $flight_id = filter_var($_POST['flight_id'] ?? '', FILTER_VALIDATE_INT);
        if (!$flight_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid flight ID.']);
            exit;
        }
        // Constraint verification
        $resCheck = Database::search("SELECT COUNT(*) FROM bookings WHERE flights_flight_id = '" . $flight_id . "'");
        $bookingsCount = $resCheck ? $resCheck->fetchColumn() : 0;
        if ($bookingsCount > 0) {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Cannot delete flight because it has ' . $bookingsCount . ' active booking(s). You must cancel them before deleting.'
            ]);
            exit;
        }
        try {
            Database::iud("DELETE FROM flights WHERE flight_id = '" . $flight_id . "'");
            echo json_encode(['status' => 'success', 'message' => 'Flight deleted successfully!']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // Action: Update booking status
    if ($action === 'update_booking_status') {
        $booking_id = filter_var($_POST['booking_id'] ?? '', FILTER_VALIDATE_INT);
        $new_status_id = filter_var($_POST['status_id'] ?? '', FILTER_VALIDATE_INT);
        if (!$booking_id || !$new_status_id) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
            exit;
        }
        try {
            $db = Database::getPDO();
            $db->beginTransaction();
            // Get booking details
            $resBooking = Database::search("SELECT flights_flight_id, booking_status_booking_status_id, total_passengers FROM bookings WHERE booking_id = '" . $booking_id . "'");
            $booking = $resBooking ? $resBooking->fetch() : null;
            if (!$booking) {
                echo json_encode(['status' => 'error', 'message' => 'Booking not found.']);
                exit;
            }

            $old_status_id = $booking['booking_status_booking_status_id'];
            $flight_id = $booking['flights_flight_id'];
            $passengers = $booking['total_passengers'];

            if ($old_status_id != $new_status_id) {
                // Changing to Cancelled
                if ($new_status_id == 3) {
                    Database::iud("UPDATE flights SET available_seats = available_seats + '" . $passengers . "' WHERE flight_id = '" . $flight_id . "'");
                }
                // Changing from Cancelled back to active
                elseif ($old_status_id == 3) {
                    // Check seat availability
                    $resFlight = Database::search("SELECT available_seats FROM flights WHERE flight_id = '" . $flight_id . "'");
                    $avail = $resFlight ? $resFlight->fetchColumn() : 0;
                    if ($avail < $passengers) {
                        echo json_encode(['status' => 'error', 'message' => 'Cannot re-activate. Not enough available seats on flight.']);
                        exit;
                    }
                    Database::iud("UPDATE flights SET available_seats = available_seats - '" . $passengers . "' WHERE flight_id = '" . $flight_id . "'");
                }

                // Save new booking status
                Database::iud("UPDATE bookings SET booking_status_booking_status_id = '" . $new_status_id . "' WHERE booking_id = '" . $booking_id . "'");
            }

            $db->commit();
            echo json_encode(['status' => 'success', 'message' => 'Booking status updated successfully.']);
            exit;
        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // Action: Update agent profile
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (empty($full_name) || empty($email) || empty($phone)) {
            echo json_encode(['status' => 'error', 'message' => 'All profile fields are required.']);
            exit;
        }
        try {
            // Check email constraint
            $resMail = Database::search("SELECT COUNT(*) FROM users WHERE email = '" . $email . "' AND user_id != '" . $_SESSION['user_id'] . "'");
            $mailCount = $resMail ? $resMail->fetchColumn() : 0;
            if ($mailCount > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Email is already in use by another account.']);
                exit;
            }

            Database::iud("UPDATE users SET full_name = '" . $full_name . "', email = '" . $email . "', phone = '" . $phone . "' WHERE user_id = '" . $_SESSION['user_id'] . "'");
            $_SESSION['full_name'] = $full_name;

            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // Action: Change agent password
    if ($action === 'change_password') {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw = $_POST['new_password'] ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';
        if (empty($current_pw) || empty($new_pw) || empty($confirm_pw)) {
            echo json_encode(['status' => 'error', 'message' => 'All password fields are required.']);
            exit;
        }
        if ($new_pw !== $confirm_pw) {
            echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
            exit;
        }
        try {
            $resUser = Database::search("SELECT password FROM users WHERE user_id = '" . $_SESSION['user_id'] . "'");
            $user = $resUser ? $resUser->fetch() : null;
            if (!$user || !password_verify($current_pw, $user['password'])) {
                echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
                exit;
            }

            $new_hash = password_hash($new_pw, PASSWORD_DEFAULT);
            Database::iud("UPDATE users SET password = '" . $new_hash . "' WHERE user_id = '" . $_SESSION['user_id'] . "'");

            echo json_encode(['status' => 'success', 'message' => 'Password changed successfully.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // Action: Add or Edit Flight
    if (isset($_POST['airlines_airline_id'])) {
        $flight_id = filter_var($_POST['flight_id'] ?? '', FILTER_VALIDATE_INT);
        $flight_name = trim($_POST['flight_name'] ?? '');
        $airline_id = filter_var($_POST['airlines_airline_id'] ?? '', FILTER_VALIDATE_INT);
        $departure_airport_id = filter_var($_POST['departure_airport_id'] ?? '', FILTER_VALIDATE_INT);
        $arrival_airport_id = filter_var($_POST['arrival_airport_id'] ?? '', FILTER_VALIDATE_INT);
        $departure_time = trim($_POST['departure_time'] ?? '');
        $arrival_time = trim($_POST['arrival_time'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $total_seats = filter_var($_POST['total_seats'] ?? '', FILTER_VALIDATE_INT);
        $available_seats = filter_var($_POST['available_seats'] ?? '', FILTER_VALIDATE_INT);
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
        $stops = filter_var($_POST['stops'] ?? '', FILTER_VALIDATE_INT);
        $baggage_allowance = trim($_POST['baggage_allowance'] ?? '');

        $errors = [];
        if (empty($flight_name)) $errors['flight_name'] = 'Flight name/code is required.';
        if (!$airline_id) $errors['airlines_airline_id'] = 'Airline is required.';
        if (!$departure_airport_id) $errors['departure_airport_id'] = 'Departure airport is required.';
        if (!$arrival_airport_id) $errors['arrival_airport_id'] = 'Arrival airport is required.';
        if ($departure_airport_id && $arrival_airport_id && $departure_airport_id === $arrival_airport_id) {
            $errors['arrival_airport_id'] = 'Departure and arrival airports cannot be the same.';
        }
        if (empty($departure_time)) $errors['departure_time'] = 'Departure time is required.';
        if (empty($arrival_time)) $errors['arrival_time'] = 'Arrival time is required.';
        if (empty($duration)) $errors['duration'] = 'Duration is required.';
        if ($total_seats === false || $total_seats < 0) $errors['total_seats'] = 'Invalid total seats.';
        if ($available_seats === false || $available_seats < 0 || $available_seats > $total_seats) {
            $errors['available_seats'] = 'Available seats must be between 0 and total seats.';
        }
        if ($price === false || $price < 0) $errors['price'] = 'Invalid price.';
        if ($stops === false || $stops < 0) $errors['stops'] = 'Invalid stops count.';
        if (empty($baggage_allowance)) $errors['baggage_allowance'] = 'Baggage allowance is required.';

        if (!empty($errors)) {
            echo json_encode(['status' => 'error', 'errors' => $errors]);
            exit;
        }

        try {
            if ($flight_id) {
                // Update flight
                Database::iud("
                    UPDATE flights SET 
                        flight_name = '" . $flight_name . "', 
                        airlines_airline_id = '" . $airline_id . "', 
                        departure_airport_id = '" . $departure_airport_id . "', 
                        arrival_airport_id = '" . $arrival_airport_id . "', 
                        departure_time = '" . $departure_time . "', 
                        arrival_time = '" . $arrival_time . "', 
                        duration = '" . $duration . "', 
                        total_seats = '" . $total_seats . "', 
                        available_seats = '" . $available_seats . "', 
                        price = '" . $price . "', 
                        stops = '" . $stops . "', 
                        baggage_allowance = '" . $baggage_allowance . "' 
                    WHERE flight_id = '" . $flight_id . "'
                ");
                echo json_encode(['status' => 'success', 'message' => 'Flight updated successfully!']);
            } else {
                // Add flight
                Database::iud("
                    INSERT INTO flights (
                        flight_name, 
                        airlines_airline_id, 
                        departure_airport_id, 
                        arrival_airport_id, 
                        departure_time, 
                        arrival_time, 
                        duration, 
                        total_seats, 
                        available_seats, 
                        price, 
                        stops, 
                        baggage_allowance
                    ) VALUES (
                        '" . $flight_name . "', 
                        '" . $airline_id . "', 
                        '" . $departure_airport_id . "', 
                        '" . $arrival_airport_id . "', 
                        '" . $departure_time . "', 
                        '" . $arrival_time . "', 
                        '" . $duration . "', 
                        '" . $total_seats . "', 
                        '" . $available_seats . "', 
                        '" . $price . "', 
                        '" . $stops . "', 
                        '" . $baggage_allowance . "'
                    )
                ");
                echo json_encode(['status' => 'success', 'message' => 'Flight added successfully!']);
            }
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

// Get agent first name
$name_parts = explode(' ', $_SESSION['full_name']);
$agent_first_name = htmlspecialchars($name_parts[0]);

// Helper functions
if (!function_exists('getFlightCode')) {
    function getFlightCode($airline_name, $flight_id) {
        if (str_contains($airline_name, 'SriLankan')) return "UL" . (200 + $flight_id);
        if (str_contains($airline_name, 'Emirates')) return "EK" . (300 + $flight_id);
        if (str_contains($airline_name, 'Singapore')) return "SQ" . (400 + $flight_id);
        if (str_contains($airline_name, 'Thai')) return "TG" . (500 + $flight_id);
        if (str_contains($airline_name, 'Qatar')) return "QR" . (600 + $flight_id);
        return "FL" . $flight_id;
    }
}

if (!function_exists('getFlightRoute')) {
    function getFlightRoute($row) {
        if (!empty($row['departure_code']) && !empty($row['arrival_code'])) {
            return $row['departure_code'] . ' → ' . $row['arrival_code'];
        }
        return 'CMB → DXB';
    }
}

// ----------------------------------------------------
// DATA FETCHING BY ACTIVE VIEW
// ----------------------------------------------------
try {
    // Dropdowns (always needed for forms)
    // Dropdowns (always needed for forms)
    $stmtAirlines = Database::search("SELECT * FROM airlines ORDER BY airline_name ASC");
    $airlines_list = $stmtAirlines ? $stmtAirlines->fetchAll(PDO::FETCH_ASSOC) : [];

    $stmtAirports = Database::search("SELECT * FROM airpots ORDER BY city ASC");
    $airports_list = $stmtAirports ? $stmtAirports->fetchAll(PDO::FETCH_ASSOC) : [];

    // Compute live global metrics (Active Flights, Bookings Count, Total Revenue, Load Factor)
    $stmtActive = Database::search("SELECT COUNT(*) FROM flights");
    $active_flights_count = $stmtActive ? $stmtActive->fetchColumn() : 0;

    $stmtBookingsCount = Database::search("SELECT COUNT(*) FROM bookings WHERE booking_status_booking_status_id != 3");
    $total_bookings = $stmtBookingsCount ? $stmtBookingsCount->fetchColumn() : 0;

    $stmtRevenue = Database::search("SELECT SUM(total_amount) FROM bookings WHERE booking_status_booking_status_id != 3");
    $total_revenue = $stmtRevenue ? $stmtRevenue->fetchColumn() : 0;
    $total_revenue = $total_revenue ?: 0;
    $revenue_formatted = number_format($total_revenue / 1000000, 1) . 'M';

    $stmtCapacity = Database::search("SELECT SUM(total_seats) FROM flights");
    $total_capacity = $stmtCapacity ? $stmtCapacity->fetchColumn() : 1;
    $total_capacity = $total_capacity ?: 1;
    $stmtSold = Database::search("SELECT SUM(total_seats - available_seats) FROM flights");
    $total_sold = $stmtSold ? $stmtSold->fetchColumn() : 0;
    $total_sold = $total_sold ?: 0;
    $load_factor = round(($total_sold / $total_capacity) * 100);

    // 1. Overview View Data
    if ($view === 'overview') {
        $stmtFlights = Database::search("
            SELECT f.*, a.airline_name, dep_air.airpot_code AS departure_code, arr_air.airpot_code AS arrival_code
            FROM flights f 
            JOIN airlines a ON f.airlines_airline_id = a.airline_id 
            LEFT JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            LEFT JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            ORDER BY f.flight_id DESC LIMIT 5
        ");
        $flights_list = $stmtFlights ? $stmtFlights->fetchAll(PDO::FETCH_ASSOC) : [];

        $stmtRecent = Database::search("
            SELECT b.booking_id, b.booking_reference, b.booking_date, b.total_amount, bs.booking_status_name, b.booking_status_booking_status_id, f.flight_name, p.first_name, p.last_name
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
            LEFT JOIN passengers p ON p.bookings_booking_id = b.booking_id
            ORDER BY b.booking_date DESC LIMIT 5
        ");
        $recent_bookings = $stmtRecent ? $stmtRecent->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // 2. Flights View Data
    if ($view === 'flights') {
        $stmtAllFlights = Database::search("
            SELECT f.*, a.airline_name, dep_air.airpot_code AS departure_code, arr_air.airpot_code AS arrival_code
            FROM flights f
            JOIN airlines a ON f.airlines_airline_id = a.airline_id
            LEFT JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            LEFT JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            ORDER BY f.flight_id DESC
        ");
        $flights_list = $stmtAllFlights ? $stmtAllFlights->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // 3. Bookings View Data
    if ($view === 'bookings') {
        $stmtAllBookings = Database::search("
            SELECT b.booking_id, b.booking_reference, b.booking_date, b.total_passengers, b.total_amount, bs.booking_status_name, b.booking_status_booking_status_id, f.flight_name, u.full_name AS customer_name
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
            JOIN users u ON b.users_user_id = u.user_id
            ORDER BY b.booking_date DESC
        ");
        $bookings_list = $stmtAllBookings ? $stmtAllBookings->fetchAll(PDO::FETCH_ASSOC) : [];
        
        $stmtStatuses = Database::search("SELECT * FROM booking_status ORDER BY booking_status_id ASC");
        $statuses_list = $stmtStatuses ? $stmtStatuses->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // 4. Customers View Data
    if ($view === 'customers') {
        $stmtCustomers = Database::search("
            SELECT 
                u.user_id, u.full_name, u.email, u.phone, u.created_at,
                COUNT(b.booking_id) AS total_bookings,
                COALESCE(SUM(CASE WHEN b.booking_status_booking_status_id != 3 THEN b.total_amount ELSE 0 END), 0) AS total_spent
            FROM users u
            LEFT JOIN bookings b ON u.user_id = b.users_user_id
            WHERE u.user_role_user_role_id = 1
            GROUP BY u.user_id
            ORDER BY total_spent DESC, total_bookings DESC
        ");
        $customers_list = $stmtCustomers ? $stmtCustomers->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // 5. Revenue View Data
    if ($view === 'revenue') {
        // Monthly breakdown
        $stmtMonths = Database::search("
            SELECT DATE_FORMAT(booking_date, '%M %Y') AS month_year, SUM(total_amount) AS monthly_revenue
            FROM bookings
            WHERE booking_status_booking_status_id != 3
            GROUP BY DATE_FORMAT(booking_date, '%Y-%m'), DATE_FORMAT(booking_date, '%M %Y')
            ORDER BY DATE_FORMAT(booking_date, '%Y-%m') ASC
            LIMIT 6
        ");
        $monthly_revenue = $stmtMonths ? $stmtMonths->fetchAll(PDO::FETCH_ASSOC) : [];

        // Revenue by Route
        $stmtRoutes = Database::search("
            SELECT dep_air.airpot_code AS departure_code, arr_air.airpot_code AS arrival_code, SUM(b.total_amount) AS route_revenue
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            WHERE b.booking_status_booking_status_id != 3
            GROUP BY f.departure_airport_id, f.arrival_airport_id
            ORDER BY route_revenue DESC
            LIMIT 5
        ");
        $route_revenue = $stmtRoutes ? $stmtRoutes->fetchAll(PDO::FETCH_ASSOC) : [];

        // Revenue by Airline
        $stmtAirlinesRev = Database::search("
            SELECT a.airline_name, SUM(b.total_amount) AS airline_revenue
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN airlines a ON f.airlines_airline_id = a.airline_id
            WHERE b.booking_status_booking_status_id != 3
            GROUP BY a.airline_id
            ORDER BY airline_revenue DESC
            LIMIT 5
        ");
        $airline_revenue = $stmtAirlinesRev ? $stmtAirlinesRev->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // 6. Settings View Data
    if ($view === 'settings') {
        $stmtAgent = Database::search("SELECT * FROM users WHERE user_id = '" . $_SESSION['user_id'] . "'");
        $agent_profile = $stmtAgent ? $stmtAgent->fetch(PDO::FETCH_ASSOC) : null;
    }

} catch (Exception $e) {
    // Handle database error gracefully
    $error_msg = "Database retrieval error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Agent Dashboard — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>VimanaGo</a>
    <nav class="nav-links">
      <a href="dashboard.php" class="active">Dashboard</a>
      <a href="my-bookings.php">My bookings</a>
      <a href="contact.php">Contact us</a>
    </nav>
    <div class="nav-cta">
      <span style="font-size:.9rem;color:var(--muted);margin-right:12px;">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
      <a href="logout.php" class="btn btn-ghost">Sign out</a>
    </div>
  </div>
</header>

<div class="container dash-grid">
  <!-- SIDEBAR NAVIGATION -->
  <aside class="sidebar">
    <a href="dashboard.php?view=overview" class="side-link <?php echo $view === 'overview' ? 'active' : ''; ?>">📊 Overview</a>
    <a href="dashboard.php?view=flights" class="side-link <?php echo $view === 'flights' ? 'active' : ''; ?>">✈ Flight listings</a>
    <a href="dashboard.php?view=bookings" class="side-link <?php echo $view === 'bookings' ? 'active' : ''; ?>">🎫 Incoming bookings</a>
    <a href="dashboard.php?view=customers" class="side-link <?php echo $view === 'customers' ? 'active' : ''; ?>">👥 Customers</a>
    <a href="dashboard.php?view=revenue" class="side-link <?php echo $view === 'revenue' ? 'active' : ''; ?>">💰 Revenue</a>
    <a href="dashboard.php?view=settings" class="side-link <?php echo $view === 'settings' ? 'active' : ''; ?>">⚙ Settings</a>
  </aside>

  <main>
    <!-- TOP NOTIFICATION ALERT -->
    <?php if (isset($error_msg)): ?>
      <div style="color:var(--danger);background:rgba(220,38,38,0.1);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:20px;font-weight:500;">
        <?php echo $error_msg; ?>
      </div>
    <?php endif; ?>

    <!-- VIEW 1: OVERVIEW -->
    <?php if ($view === 'overview'): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
          <h1 style="font-size:1.8rem;">Good morning, <?php echo $agent_first_name; ?></h1>
          <p style="color:var(--muted);">Here's how your flights performed this week.</p>
        </div>
        <button class="btn btn-accent" id="addFlightBtn">+ Add new flight</button>
      </div>

      <div class="stats-grid">
        <div class="stat"><small>Active flights</small><div class="val"><?php echo $active_flights_count; ?></div><div class="delta">+3 this week</div></div>
        <div class="stat"><small>Bookings</small><div class="val"><?php echo $total_bookings; ?></div><div class="delta">+12% vs last week</div></div>
        <div class="stat"><small>Revenue (LKR)</small><div class="val"><?php echo $revenue_formatted; ?></div><div class="delta">+18%</div></div>
        <div class="stat"><small>Avg. load factor</small><div class="val"><?php echo $load_factor; ?>%</div><div class="delta">+4 pts</div></div>
      </div>

      <div class="table-card" style="margin-bottom:24px;">
        <div class="table-head">
          <h3 style="font-family:var(--font-body);font-size:1.05rem;">Flight Listings Summary</h3>
          <a href="dashboard.php?view=flights" class="btn btn-outline" style="padding:8px 14px;font-size:.85rem;">Manage all</a>
        </div>
        <table class="data">
          <thead><tr><th>Flight</th><th>Route</th><th>Schedule</th><th>Seats sold</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($flights_list)): ?>
              <tr><td colspan="5" style="text-align:center;color:var(--muted);">No flights scheduled yet.</td></tr>
            <?php else: ?>
              <?php foreach ($flights_list as $row): ?>
                <?php
                $f_code = !empty($row['flight_name']) ? $row['flight_name'] : getFlightCode($row['airline_name'], $row['flight_id']);
                $f_route = getFlightRoute($row);
                $f_schedule = date('D · H:i', strtotime($row['departure_time']));
                $seats_sold = ($row['total_seats'] - $row['available_seats']) . ' / ' . $row['total_seats'];
                $status_class = $row['available_seats'] <= 0 ? "cancelled" : ($row['available_seats'] < 15 ? "pending" : "confirmed");
                $status_text = $row['available_seats'] <= 0 ? "Sold out" : ($row['available_seats'] < 15 ? "Low seats" : "Active");
                ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($f_code); ?></strong></td>
                  <td><?php echo htmlspecialchars($f_route); ?></td>
                  <td><?php echo htmlspecialchars($f_schedule); ?></td>
                  <td><?php echo htmlspecialchars($seats_sold); ?></td>
                  <td><span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="table-card">
        <div class="table-head">
          <h3 style="font-family:var(--font-body);font-size:1.05rem;">Recent Bookings</h3>
          <a href="dashboard.php?view=bookings" class="btn btn-outline" style="padding:8px 14px;font-size:.85rem;">Manage all</a>
        </div>
        <table class="data">
          <thead><tr><th>Ref</th><th>Passenger</th><th>Flight</th><th>Booked</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($recent_bookings)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--muted);">No bookings found.</td></tr>
            <?php else: ?>
              <?php foreach ($recent_bookings as $booking): ?>
                <?php 
                $b_ref = htmlspecialchars($booking['booking_reference']);
                $b_passenger = htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']);
                $b_flight = htmlspecialchars($booking['flight_name']);
                $b_date = date('d M Y', strtotime($booking['booking_date']));
                $b_amount = 'Rs. ' . number_format($booking['total_amount'], 0);
                $b_status = htmlspecialchars($booking['booking_status_name']);
                $b_status_class = $booking['booking_status_booking_status_id'] == 3 ? 'cancelled' : ($booking['booking_status_booking_status_id'] == 1 ? 'pending' : 'confirmed');
                ?>
                <tr>
                  <td><strong><?php echo $b_ref; ?></strong></td>
                  <td><?php echo $b_passenger; ?></td>
                  <td><?php echo $b_flight; ?></td>
                  <td><?php echo $b_date; ?></td>
                  <td><?php echo $b_amount; ?></td>
                  <td><span class="status <?php echo $b_status_class; ?>"><?php echo $b_status; ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>


    <!-- VIEW 2: FLIGHT LISTINGS -->
    <?php if ($view === 'flights'): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
          <h1 style="font-size:1.8rem;">Flight Listings</h1>
          <p style="color:var(--muted);">Manage the active schedule of available flights.</p>
        </div>
        <button class="btn btn-accent" id="addFlightBtn">+ Add new flight</button>
      </div>

      <div class="search-bar-wrap">
        <input type="text" id="flightsSearchInput" placeholder="🔍 Search flights by code, route, or airline..." />
      </div>

      <div class="table-card">
        <table class="data" id="flightsTable">
          <thead>
            <tr>
              <th>Flight</th>
              <th>Airline</th>
              <th>Route</th>
              <th>Schedule</th>
              <th>Seats Sold</th>
              <th>Price</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($flights_list)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--muted);">No flights found.</td></tr>
            <?php else: ?>
              <?php foreach ($flights_list as $row): ?>
                <?php
                $f_code = !empty($row['flight_name']) ? $row['flight_name'] : getFlightCode($row['airline_name'], $row['flight_id']);
                $f_route = getFlightRoute($row);
                $f_schedule = date('d M · H:i', strtotime($row['departure_time']));
                $seats_sold = ($row['total_seats'] - $row['available_seats']) . ' / ' . $row['total_seats'];
                $status_class = $row['available_seats'] <= 0 ? "cancelled" : ($row['available_seats'] < 15 ? "pending" : "confirmed");
                $status_text = $row['available_seats'] <= 0 ? "Sold out" : ($row['available_seats'] < 15 ? "Low seats" : "Active");
                ?>
                <tr class="flight-row">
                  <td><strong><?php echo htmlspecialchars($f_code); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['airline_name']); ?></td>
                  <td><?php echo htmlspecialchars($f_route); ?></td>
                  <td><?php echo htmlspecialchars($f_schedule); ?></td>
                  <td><?php echo htmlspecialchars($seats_sold); ?></td>
                  <td>Rs. <?php echo number_format($row['price'], 0); ?></td>
                  <td><span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($status_text); ?></span></td>
                  <td>
                    <div style="display:flex;gap:8px;">
                      <a href="#" class="action-link edit edit-flight-btn" 
                         data-id="<?php echo $row['flight_id']; ?>"
                         data-name="<?php echo htmlspecialchars($row['flight_name']); ?>"
                         data-airline="<?php echo $row['airlines_airline_id']; ?>"
                         data-dep-airport="<?php echo $row['departure_airport_id']; ?>"
                         data-arr-airport="<?php echo $row['arrival_airport_id']; ?>"
                         data-dep-time="<?php echo str_replace(' ', 'T', substr($row['departure_time'], 0, 16)); ?>"
                         data-arr-time="<?php echo str_replace(' ', 'T', substr($row['arrival_time'], 0, 16)); ?>"
                         data-duration="<?php echo htmlspecialchars($row['duration']); ?>"
                         data-price="<?php echo (int)$row['price']; ?>"
                         data-seats="<?php echo $row['total_seats']; ?>"
                         data-avail="<?php echo $row['available_seats']; ?>"
                         data-stops="<?php echo $row['stops']; ?>"
                         data-baggage="<?php echo htmlspecialchars($row['baggage_allowance']); ?>">Edit</a>
                      <a href="#" class="action-link delete delete-flight-btn" data-id="<?php echo $row['flight_id']; ?>">Delete</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>


    <!-- VIEW 3: INCOMING BOOKINGS -->
    <?php if ($view === 'bookings'): ?>
      <div style="margin-bottom:24px;">
        <h1 style="font-size:1.8rem;">Incoming Bookings</h1>
        <p style="color:var(--muted);">Process passenger ticket bookings and status approvals.</p>
      </div>

      <div class="search-bar-wrap">
        <input type="text" id="bookingsSearchInput" placeholder="🔍 Search bookings by reference or customer..." />
      </div>

      <div class="table-card">
        <table class="data" id="bookingsTable">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Customer</th>
              <th>Flight</th>
              <th>Passengers</th>
              <th>Date Booked</th>
              <th>Total Amount</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($bookings_list)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--muted);">No bookings found.</td></tr>
            <?php else: ?>
              <?php foreach ($bookings_list as $b): ?>
                <?php
                $status_class = $b['booking_status_booking_status_id'] == 3 ? 'cancelled' : ($b['booking_status_booking_status_id'] == 1 ? 'pending' : 'confirmed');
                ?>
                <tr class="booking-row-data">
                  <td><strong><?php echo htmlspecialchars($b['booking_reference']); ?></strong></td>
                  <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                  <td><?php echo htmlspecialchars($b['flight_name']); ?></td>
                  <td><?php echo $b['total_passengers']; ?></td>
                  <td><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                  <td>Rs. <?php echo number_format($b['total_amount'], 0); ?></td>
                  <td>
                    <select class="change-status-select sort-select" style="padding:6px 10px;font-size:0.85rem;" 
                            data-id="<?php echo $b['booking_id']; ?>">
                      <?php foreach ($statuses_list as $s): ?>
                        <option value="<?php echo $s['booking_status_id']; ?>" <?php echo $b['booking_status_booking_status_id'] == $s['booking_status_id'] ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($s['booking_status_name']); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <button class="btn btn-outline view-booking-details-btn" style="padding:6px 12px;font-size:0.82rem;" data-id="<?php echo $b['booking_id']; ?>">Details</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>


    <!-- VIEW 4: CUSTOMERS -->
    <?php if ($view === 'customers'): ?>
      <div style="margin-bottom:24px;">
        <h1 style="font-size:1.8rem;">Customers Directory</h1>
        <p style="color:var(--muted);">Overview of registered travelers and their metrics.</p>
      </div>

      <div class="search-bar-wrap">
        <input type="text" id="customersSearchInput" placeholder="🔍 Search customers by name or email..." />
      </div>

      <div class="table-card">
        <table class="data" id="customersTable">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Member Since</th>
              <th>Total Bookings</th>
              <th>Total Spent</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($customers_list)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--muted);">No customers registered yet.</td></tr>
            <?php else: ?>
              <?php foreach ($customers_list as $c): ?>
                <tr class="customer-row">
                  <td><strong><?php echo htmlspecialchars($c['full_name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($c['email']); ?></td>
                  <td><?php echo htmlspecialchars($c['phone']); ?></td>
                  <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                  <td><?php echo $c['total_bookings']; ?> booking(s)</td>
                  <td><strong>Rs. <?php echo number_format($c['total_spent'], 0); ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>


    <!-- VIEW 5: REVENUE ANALYTICS -->
    <?php if ($view === 'revenue'): ?>
      <div style="margin-bottom:24px;">
        <h1 style="font-size:1.8rem;">Revenue Analytics</h1>
        <p style="color:var(--muted);">Track earnings, route shares, and airline performance.</p>
      </div>

      <div class="stats-grid" style="margin-bottom:32px;">
        <div class="stat"><small>Total Sales</small><div class="val">Rs. <?php echo number_format($total_revenue, 0); ?></div><div class="delta">Active bookings</div></div>
        <div class="stat"><small>Avg Booking Value</small><div class="val">Rs. <?php echo $total_bookings ? number_format($total_revenue / $total_bookings, 0) : '0'; ?></div><div class="delta">Per confirmed booking</div></div>
        <div class="stat"><small>Total Passengers</small><div class="val"><?php echo $total_sold; ?></div><div class="delta">Flown or booked seats</div></div>
        <div class="stat"><small>Seat Load Factor</small><div class="val"><?php echo $load_factor; ?>%</div><div class="delta">Capacity ratio</div></div>
      </div>

      <div class="analytics-grid">
        <!-- Monthly Revenue Chart -->
        <div class="chart-card">
          <div class="chart-title">Monthly Earning Trend (LKR)</div>
          <div class="chart-bars">
            <?php if (empty($monthly_revenue)): ?>
              <div style="width:100%;height:100%;display:grid;place-items:center;color:var(--muted);">No booking trends recorded.</div>
            <?php else: ?>
              <?php 
              $max_rev = max(array_column($monthly_revenue, 'monthly_revenue')) ?: 1;
              foreach ($monthly_revenue as $idx => $m): 
                $height_percent = round(($m['monthly_revenue'] / $max_rev) * 100);
                $bar_val = 'Rs. ' . number_format($m['monthly_revenue'], 0);
                $is_even = ($idx % 2 === 0);
              ?>
                <div class="chart-bar-col">
                  <div class="chart-bar <?php echo $is_even ? '' : 'chart-bar-orange'; ?>" 
                       style="height: <?php echo max($height_percent, 5); ?>%;" 
                       data-value="<?php echo $bar_val; ?>"></div>
                  <div class="chart-label"><?php echo htmlspecialchars($m['month_year']); ?></div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Share metrics list -->
        <div class="chart-card">
          <div class="chart-title">Route Performance Share</div>
          <div class="gauges-list">
            <?php if (empty($route_revenue)): ?>
              <div style="color:var(--muted);text-align:center;padding:20px;">No route sales records.</div>
            <?php else: ?>
              <?php 
              $total_route_rev = array_sum(array_column($route_revenue, 'route_revenue')) ?: 1;
              foreach ($route_revenue as $idx => $r):
                $pct = round(($r['route_revenue'] / $total_route_rev) * 100);
                $is_even = ($idx % 2 === 0);
              ?>
                <div class="gauge-item">
                  <div class="gauge-meta">
                    <span><?php echo htmlspecialchars($r['departure_code'] . ' → ' . $r['arrival_code']); ?></span>
                    <small>Rs. <?php echo number_format($r['route_revenue'], 0); ?> (<?php echo $pct; ?>%)</small>
                  </div>
                  <div class="gauge-track">
                    <div class="gauge-bar <?php echo $is_even ? '' : 'orange'; ?>" style="width: <?php echo $pct; ?>%;"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="chart-card" style="max-width: 600px;">
        <div class="chart-title">Sales by Operating Airline</div>
        <div class="gauges-list">
          <?php if (empty($airline_revenue)): ?>
            <div style="color:var(--muted);text-align:center;padding:20px;">No airline sales records.</div>
          <?php else: ?>
            <?php 
            $total_air_rev = array_sum(array_column($airline_revenue, 'airline_revenue')) ?: 1;
            foreach ($airline_revenue as $idx => $a):
              $pct = round(($a['airline_revenue'] / $total_air_rev) * 100);
              $is_even = ($idx % 2 === 0);
            ?>
              <div class="gauge-item">
                <div class="gauge-meta">
                  <span><?php echo htmlspecialchars($a['airline_name']); ?></span>
                  <small>Rs. <?php echo number_format($a['airline_revenue'], 0); ?> (<?php echo $pct; ?>%)</small>
                </div>
                <div class="gauge-track">
                  <div class="gauge-bar <?php echo $is_even ? 'orange' : ''; ?>" style="width: <?php echo $pct; ?>%;"></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>


    <!-- VIEW 6: SETTINGS -->
    <?php if ($view === 'settings'): ?>
      <div style="margin-bottom:24px;">
        <h1 style="font-size:1.8rem;">Agent Profile & Settings</h1>
        <p style="color:var(--muted);">Manage your administrator settings and personal profile details.</p>
      </div>

      <div class="card settings-card">
        <div class="settings-section-title">Edit Personal Details</div>
        <form id="profileSettingsForm">
          <input type="hidden" name="action" value="update_profile" />
          <div class="form-grid">
            <div class="field">
              <label>Full Name</label>
              <input type="text" name="full_name" value="<?php echo htmlspecialchars($agent_profile['full_name']); ?>" required />
            </div>
            <div class="field">
              <label>Email Address</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($agent_profile['email']); ?>" required />
            </div>
          </div>
          <div class="form-grid">
            <div class="field" style="max-width: 50%;">
              <label>Phone Number</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($agent_profile['phone']); ?>" required />
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top: 10px;">Save Profile Changes</button>
        </form>
      </div>

      <div class="card settings-card">
        <div class="settings-section-title">Change Password</div>
        <form id="changePasswordForm">
          <input type="hidden" name="action" value="change_password" />
          <div class="form-grid">
            <div class="field">
              <label>Current Password</label>
              <input type="password" name="current_password" required />
            </div>
          </div>
          <div class="form-grid">
            <div class="field">
              <label>New Password</label>
              <input type="password" name="new_password" required />
            </div>
            <div class="field">
              <label>Confirm New Password</label>
              <input type="password" name="confirm_password" required />
            </div>
          </div>
          <button type="submit" class="btn btn-accent" style="margin-top: 10px;">Update Password</button>
        </form>
      </div>
    <?php endif; ?>
  </main>
</div>

<!-- ==================================================== -->
<!-- DIALOGS & MODALS -->
<!-- ==================================================== -->

<!-- Modal: Add / Edit Flight -->
<div id="addFlightModal" class="modal-backdrop">
  <div class="card modal-content" style="max-width: 600px; width: 100%;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid var(--line);">
      <h2 id="modalTitle" style="margin: 0; font-size: 1.6rem;">Add new flight</h2>
      <button id="closeModalBtn" style="font-size: 1.8rem; color: var(--muted); font-weight: bold; cursor: pointer; border: none; background: none;">&times;</button>
    </div>
    
    <form id="addFlightForm">
      <input type="hidden" name="flight_id" id="flightIdInput" value="" />
      
      <div class="form-grid">
        <div class="field">
          <label>Flight Name / Code</label>
          <input type="text" name="flight_name" id="fName" placeholder="e.g., UL225" required />
        </div>
        <div class="field">
          <label>Airline</label>
          <select name="airlines_airline_id" id="fAirline" required>
            <option value="">Select an airline</option>
            <?php foreach ($airlines_list as $airline): ?>
              <option value="<?php echo $airline['airline_id']; ?>"><?php echo htmlspecialchars($airline['airline_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-grid">
        <div class="field">
          <label>Departure Airport</label>
          <select name="departure_airport_id" id="fDepAirport" required>
            <option value="">Select departure airport</option>
            <?php foreach ($airports_list as $airport): ?>
              <option value="<?php echo $airport['airpot_id']; ?>"><?php echo htmlspecialchars($airport['airpot_code'] . ' — ' . $airport['city']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Arrival Airport</label>
          <select name="arrival_airport_id" id="fArrAirport" required>
            <option value="">Select arrival airport</option>
            <?php foreach ($airports_list as $airport): ?>
              <option value="<?php echo $airport['airpot_id']; ?>"><?php echo htmlspecialchars($airport['airpot_code'] . ' — ' . $airport['city']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      
      <div class="form-grid">
        <div class="field">
          <label>Departure Time</label>
          <input type="datetime-local" name="departure_time" id="fDepTime" required />
        </div>
        <div class="field">
          <label>Arrival Time</label>
          <input type="datetime-local" name="arrival_time" id="fArrTime" required />
        </div>
      </div>
      
      <div class="form-grid">
        <div class="field">
          <label>Duration</label>
          <input type="text" name="duration" id="fDuration" placeholder="Calculated automatically" readonly required />
        </div>
        <div class="field">
          <label>Price (LKR)</label>
          <input type="number" name="price" id="fPrice" placeholder="e.g., 64200" required />
        </div>
      </div>
      
      <div class="form-grid">
        <div class="field">
          <label>Total Seats</label>
          <input type="number" name="total_seats" id="fSeats" placeholder="e.g., 180" required />
        </div>
        <div class="field">
          <label>Available Seats</label>
          <input type="number" name="available_seats" id="fAvail" placeholder="e.g., 180" required />
        </div>
      </div>
      
      <div class="form-grid">
        <div class="field">
          <label>Stops</label>
          <input type="number" name="stops" id="fStops" value="0" min="0" required />
        </div>
        <div class="field">
          <label>Baggage Allowance</label>
          <input type="text" name="baggage_allowance" id="fBaggage" placeholder="e.g., 30KG" required />
        </div>
      </div>
      
      <button type="submit" class="btn btn-accent btn-block btn-lg" style="margin-top: 20px;">Save Flight</button>
    </form>
  </div>
</div>

<!-- Modal: Booking Details View -->
<div id="bookingDetailsModal" class="modal-backdrop">
  <div class="card modal-content modal-lg">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid var(--line);">
      <h2 style="margin: 0; font-size: 1.6rem;">Booking Details</h2>
      <button id="closeBookingModalBtn" style="font-size: 1.8rem; color: var(--muted); font-weight: bold; cursor: pointer; border: none; background: none;">&times;</button>
    </div>
    
    <div id="bookingDetailsContent">
      <!-- Loaded dynamically via AJAX -->
      <div style="text-align:center;padding:40px;color:var(--muted);">Loading details...</div>
    </div>
  </div>
</div>

<script src="js/script.js"></script>
</body>
</html>

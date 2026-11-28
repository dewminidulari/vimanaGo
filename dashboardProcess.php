<?php
// Ensure this file is included within an authenticated context
if (!isset($_SESSION['user_id']) || $_SESSION['user_role_user_role_id'] != 2) {
    header("Location: login.php");
    exit;
}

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
        $resBooking = mysqli_query($con, "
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
            WHERE b.booking_id = '" . mysqli_real_escape_string($con, $booking_id) . "'
        ");
        $booking = $resBooking ? mysqli_fetch_assoc($resBooking) : null;
        if (!$booking) {
            echo json_encode(['status' => 'error', 'message' => 'Booking not found.']);
            exit;
        }

        // Fetch passengers
        $resPassengers = mysqli_query($con, "
            SELECT p.first_name, p.last_name, p.passport_number, p.age, p.seat_number, g.gender_type AS gender_name
            FROM passengers p
            LEFT JOIN gender g ON p.gender_gender_id = g.gender_id
            WHERE p.bookings_booking_id = '" . mysqli_real_escape_string($con, $booking_id) . "'
        ");
        $passengers = $resPassengers ? mysqli_fetch_all($resPassengers, MYSQLI_ASSOC) : [];

        // Fetch payment details
        $resPayment = mysqli_query($con, "
            SELECT pay.payment_method, pay.payment_date, pay.amount, ps.payment_status_name
            FROM payments pay
            LEFT JOIN payment_status ps ON pay.payment_status_payment_status_id = ps.payment_status_id
            WHERE pay.bookings_booking_id = '" . mysqli_real_escape_string($con, $booking_id) . "'
            LIMIT 1
        ");
        $payment = $resPayment ? mysqli_fetch_assoc($resPayment) : null;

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
        echo json_encode(['status' => 'error', 'message' => 'Deleting flights is not allowed.']);
        exit;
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
            mysqli_begin_transaction($con);
            // Get booking details
            $resBooking = mysqli_query($con, "SELECT flights_flight_id, booking_status_booking_status_id, total_passengers FROM bookings WHERE booking_id = '" . mysqli_real_escape_string($con, $booking_id) . "'");
            $booking = $resBooking ? mysqli_fetch_assoc($resBooking) : null;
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
                    mysqli_query($con, "UPDATE flights SET available_seats = available_seats + '" . mysqli_real_escape_string($con, $passengers) . "' WHERE flight_id = '" . mysqli_real_escape_string($con, $flight_id) . "'");
                }
                // Changing from Cancelled back to active
                elseif ($old_status_id == 3) {
                    // Check seat availability
                    $resFlight = mysqli_query($con, "SELECT available_seats FROM flights WHERE flight_id = '" . mysqli_real_escape_string($con, $flight_id) . "'");
                    $flightRow = $resFlight ? mysqli_fetch_row($resFlight) : null;
                    $avail = $flightRow ? $flightRow[0] : 0;
                    if ($avail < $passengers) {
                        echo json_encode(['status' => 'error', 'message' => 'Cannot re-activate. Not enough available seats on flight.']);
                        exit;
                    }
                    mysqli_query($con, "UPDATE flights SET available_seats = available_seats - '" . mysqli_real_escape_string($con, $passengers) . "' WHERE flight_id = '" . mysqli_real_escape_string($con, $flight_id) . "'");
                }

                // Save new booking status
                mysqli_query($con, "UPDATE bookings SET booking_status_booking_status_id = '" . mysqli_real_escape_string($con, $new_status_id) . "' WHERE booking_id = '" . mysqli_real_escape_string($con, $booking_id) . "'");
            }

            mysqli_commit($con);
            echo json_encode(['status' => 'success', 'message' => 'Booking status updated successfully.']);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($con);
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
            echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'A valid email is required.']);
            exit;
        }

        $phone_clean = preg_replace('/[^0-9+]/', '', $phone);
        if (!preg_match('/^(?:\+94|0)?[1-9][0-9]{8}$/', $phone_clean)) {
            echo json_encode(['status' => 'error', 'message' => 'Enter a valid Sri Lankan phone number.']);
            exit;
        }
        try {
            // Check email constraint
            $resMail = mysqli_query($con, "SELECT COUNT(*) FROM users WHERE email = '" . mysqli_real_escape_string($con, $email) . "' AND user_id != '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'");
            $mailRow = $resMail ? mysqli_fetch_row($resMail) : null;
            $mailCount = $mailRow ? $mailRow[0] : 0;
            if ($mailCount > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Email is already in use by another account.']);
                exit;
            }

            mysqli_query($con, "UPDATE users SET full_name = '" . mysqli_real_escape_string($con, $full_name) . "', email = '" . mysqli_real_escape_string($con, $email) . "', phone = '" . mysqli_real_escape_string($con, $phone) . "' WHERE user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'");
            $_SESSION['full_name'] = $full_name;

            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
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
        if (!empty($departure_time) && !empty($arrival_time)) {
            $dep_ts = strtotime($departure_time);
            $arr_ts = strtotime($arrival_time);
            if ($arr_ts <= $dep_ts) {
                $errors['arrival_time'] = 'Arrival time must be after departure time.';
            }
        }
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
                mysqli_query($con, "
                    UPDATE flights SET 
                        flight_name = '" . mysqli_real_escape_string($con, $flight_name) . "', 
                        airlines_airline_id = '" . mysqli_real_escape_string($con, $airline_id) . "', 
                        departure_airport_id = '" . mysqli_real_escape_string($con, $departure_airport_id) . "', 
                        arrival_airport_id = '" . mysqli_real_escape_string($con, $arrival_airport_id) . "', 
                        departure_time = '" . mysqli_real_escape_string($con, $departure_time) . "', 
                        arrival_time = '" . mysqli_real_escape_string($con, $arrival_time) . "', 
                        duration = '" . mysqli_real_escape_string($con, $duration) . "', 
                        total_seats = '" . mysqli_real_escape_string($con, $total_seats) . "', 
                        available_seats = '" . mysqli_real_escape_string($con, $available_seats) . "', 
                        price = '" . mysqli_real_escape_string($con, $price) . "', 
                        stops = '" . mysqli_real_escape_string($con, $stops) . "', 
                        baggage_allowance = '" . mysqli_real_escape_string($con, $baggage_allowance) . "' 
                    WHERE flight_id = '" . mysqli_real_escape_string($con, $flight_id) . "'
                ");
                echo json_encode(['status' => 'success', 'message' => 'Flight updated successfully!']);
            } else {
                // Add flight
                mysqli_query($con, "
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
                        '" . mysqli_real_escape_string($con, $flight_name) . "', 
                        '" . mysqli_real_escape_string($con, $airline_id) . "', 
                        '" . mysqli_real_escape_string($con, $departure_airport_id) . "', 
                        '" . mysqli_real_escape_string($con, $arrival_airport_id) . "', 
                        '" . mysqli_real_escape_string($con, $departure_time) . "', 
                        '" . mysqli_real_escape_string($con, $arrival_time) . "', 
                        '" . mysqli_real_escape_string($con, $duration) . "', 
                        '" . mysqli_real_escape_string($con, $total_seats) . "', 
                        '" . mysqli_real_escape_string($con, $available_seats) . "', 
                        '" . mysqli_real_escape_string($con, $price) . "', 
                        '" . mysqli_real_escape_string($con, $stops) . "', 
                        '" . mysqli_real_escape_string($con, $baggage_allowance) . "'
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


try {
    // Dropdowns 
    $stmtAirlines = mysqli_query($con, "SELECT * FROM airlines ORDER BY airline_name ASC");
    $airlines_list = $stmtAirlines ? mysqli_fetch_all($stmtAirlines, MYSQLI_ASSOC) : [];

    $stmtAirports = mysqli_query($con, "SELECT * FROM airpots ORDER BY city ASC");
    $airports_list = $stmtAirports ? mysqli_fetch_all($stmtAirports, MYSQLI_ASSOC) : [];

    // Compute live global metrics (Active Flights, Bookings Count, Total Revenue, Load Factor)
    $stmtActive = mysqli_query($con, "SELECT COUNT(*) FROM flights");
    $activeRow = $stmtActive ? mysqli_fetch_row($stmtActive) : null;
    $active_flights_count = $activeRow ? $activeRow[0] : 0;

    $stmtBookingsCount = mysqli_query($con, "SELECT COUNT(*) FROM bookings WHERE booking_status_booking_status_id != 3");
    $bookingsCountRow = $stmtBookingsCount ? mysqli_fetch_row($stmtBookingsCount) : null;
    $total_bookings = $bookingsCountRow ? $bookingsCountRow[0] : 0;

    $stmtRevenue = mysqli_query($con, "SELECT SUM(total_amount) FROM bookings WHERE booking_status_booking_status_id != 3");
    $revenueRow = $stmtRevenue ? mysqli_fetch_row($stmtRevenue) : null;
    $total_revenue = $revenueRow ? $revenueRow[0] : 0;
    $total_revenue = $total_revenue ?: 0;
    $revenue_formatted = number_format($total_revenue / 1000000, 1) . 'M';

    $stmtCapacity = mysqli_query($con, "SELECT SUM(total_seats) FROM flights");
    $capacityRow = $stmtCapacity ? mysqli_fetch_row($stmtCapacity) : null;
    $total_capacity = $capacityRow ? $capacityRow[0] : 1;
    $total_capacity = $total_capacity ?: 1;
    
    $stmtSold = mysqli_query($con, "SELECT SUM(total_seats - available_seats) FROM flights");
    $soldRow = $stmtSold ? mysqli_fetch_row($stmtSold) : null;
    $total_sold = $soldRow ? $soldRow[0] : 0;
    $total_sold = $total_sold ?: 0;
    $load_factor = round(($total_sold / $total_capacity) * 100);

    // 1. Overview View Data
    if ($view === 'overview') {
        $stmtFlights = mysqli_query($con, "
            SELECT f.*, a.airline_name, dep_air.airpot_code AS departure_code, arr_air.airpot_code AS arrival_code
            FROM flights f 
            JOIN airlines a ON f.airlines_airline_id = a.airline_id 
            LEFT JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            LEFT JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            ORDER BY f.flight_id DESC LIMIT 5
        ");
        $flights_list = $stmtFlights ? mysqli_fetch_all($stmtFlights, MYSQLI_ASSOC) : [];

        $stmtRecent = mysqli_query($con, "
            SELECT b.booking_id, b.booking_reference, b.booking_date, b.total_amount, bs.booking_status_name, b.booking_status_booking_status_id, f.flight_name, p.first_name, p.last_name
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
            LEFT JOIN passengers p ON p.bookings_booking_id = b.booking_id
            ORDER BY b.booking_date DESC LIMIT 5
        ");
        $recent_bookings = $stmtRecent ? mysqli_fetch_all($stmtRecent, MYSQLI_ASSOC) : [];
    }

    // 2. Flights View Data
    if ($view === 'flights') {
        $stmtAllFlights = mysqli_query($con, "
            SELECT f.*, a.airline_name, dep_air.airpot_code AS departure_code, arr_air.airpot_code AS arrival_code
            FROM flights f
            JOIN airlines a ON f.airlines_airline_id = a.airline_id
            LEFT JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            LEFT JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            ORDER BY f.flight_id DESC
        ");
        $flights_list = $stmtAllFlights ? mysqli_fetch_all($stmtAllFlights, MYSQLI_ASSOC) : [];
    }

    // 3. Bookings View Data
    if ($view === 'bookings') {
        $stmtAllBookings = mysqli_query($con, "
            SELECT b.booking_id, b.booking_reference, b.booking_date, b.total_passengers, b.total_amount, bs.booking_status_name, b.booking_status_booking_status_id, f.flight_name, u.full_name AS customer_name
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN booking_status bs ON b.booking_status_booking_status_id = bs.booking_status_id
            JOIN users u ON b.users_user_id = u.user_id
            ORDER BY b.booking_date DESC
        ");
        $bookings_list = $stmtAllBookings ? mysqli_fetch_all($stmtAllBookings, MYSQLI_ASSOC) : [];
        
        $stmtStatuses = mysqli_query($con, "SELECT * FROM booking_status ORDER BY booking_status_id ASC");
        $statuses_list = $stmtStatuses ? mysqli_fetch_all($stmtStatuses, MYSQLI_ASSOC) : [];
    }

    // 4. Customers View Data
    if ($view === 'customers') {
        $stmtCustomers = mysqli_query($con, "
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
        $customers_list = $stmtCustomers ? mysqli_fetch_all($stmtCustomers, MYSQLI_ASSOC) : [];
    }

    // 5. Revenue View Data
    if ($view === 'revenue') {
        // Monthly breakdown
        $stmtMonths = mysqli_query($con, "
            SELECT DATE_FORMAT(booking_date, '%M %Y') AS month_year, SUM(total_amount) AS monthly_revenue
            FROM bookings
            WHERE booking_status_booking_status_id != 3
            GROUP BY DATE_FORMAT(booking_date, '%Y-%m'), DATE_FORMAT(booking_date, '%M %Y')
            ORDER BY DATE_FORMAT(booking_date, '%Y-%m') ASC
            LIMIT 6
        ");
        $monthly_revenue = $stmtMonths ? mysqli_fetch_all($stmtMonths, MYSQLI_ASSOC) : [];

        // Revenue by Route
        $stmtRoutes = mysqli_query($con, "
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
        $route_revenue = $stmtRoutes ? mysqli_fetch_all($stmtRoutes, MYSQLI_ASSOC) : [];

        // Revenue by Airline
        $stmtAirlinesRev = mysqli_query($con, "
            SELECT a.airline_name, SUM(b.total_amount) AS airline_revenue
            FROM bookings b
            JOIN flights f ON b.flights_flight_id = f.flight_id
            JOIN airlines a ON f.airlines_airline_id = a.airline_id
            WHERE b.booking_status_booking_status_id != 3
            GROUP BY a.airline_id
            ORDER BY airline_revenue DESC
            LIMIT 5
        ");
        $airline_revenue = $stmtAirlinesRev ? mysqli_fetch_all($stmtAirlinesRev, MYSQLI_ASSOC) : [];
    }

    // 6. Settings View Data
    if ($view === 'settings') {
        $stmtAgent = mysqli_query($con, "SELECT * FROM users WHERE user_id = '" . mysqli_real_escape_string($con, $_SESSION['user_id']) . "'");
        $agent_profile = $stmtAgent ? mysqli_fetch_assoc($stmtAgent) : null;
    }

} catch (Exception $e) {
    // Handle database error gracefully
    $error_msg = "Database retrieval error: " . $e->getMessage();
}
?>

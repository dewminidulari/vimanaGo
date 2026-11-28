<?php
require 'connection.php';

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

// Determine view
$view = $_GET['view'] ?? 'overview';
if (!in_array($view, ['overview', 'flights', 'bookings', 'customers', 'revenue', 'settings'])) {
    $view = 'overview';
}


require 'dashboardProcess.php';


// Get agent first name
$name_parts = explode(' ', $_SESSION['full_name']);
$agent_first_name = htmlspecialchars($name_parts[0]);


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


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Agent Dashboard — VimanaGo</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
  <a href="dashboard.php?view=overview" class="side-link <?php echo $view === 'overview' ? 'active' : ''; ?>">
    <i class="fa-solid fa-chart-line"></i> Overview
  </a>

  <a href="dashboard.php?view=flights" class="side-link <?php echo $view === 'flights' ? 'active' : ''; ?>">
    <i class="fa-solid fa-plane"></i> Flight listings
  </a>

  <a href="dashboard.php?view=bookings" class="side-link <?php echo $view === 'bookings' ? 'active' : ''; ?>">
    <i class="fa-solid fa-ticket"></i> Incoming bookings
  </a>

  <a href="dashboard.php?view=customers" class="side-link <?php echo $view === 'customers' ? 'active' : ''; ?>">
    <i class="fa-solid fa-users"></i> Customers
  </a>

  <a href="dashboard.php?view=revenue" class="side-link <?php echo $view === 'revenue' ? 'active' : ''; ?>">
    <i class="fa-solid fa-sack-dollar"></i> Revenue
  </a>

  <a href="dashboard.php?view=settings" class="side-link <?php echo $view === 'settings' ? 'active' : ''; ?>">
    <i class="fa-solid fa-gear"></i> Settings
  </a>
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

      <div class="stats-grid-3">
        <div class="stat"><small>Active flights</small><div class="val"><?php echo $active_flights_count; ?></div></div>
        <div class="stat"><small>Bookings</small><div class="val"><?php echo $total_bookings; ?></div></div>
        <div class="stat"><small>Revenue (LKR)</small><div class="val"><?php echo $revenue_formatted; ?></div></div>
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
          <input type="text" id="flightsSearchInput" placeholder="Search flights by code, route, or airline..." />
          <i class="fa-solid fa-magnifying-glass search-icon"></i>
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
        <input type="text" id="bookingsSearchInput" placeholder="Search bookings by reference or customer..." />
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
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
                    <span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($b['booking_status_name']); ?></span>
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
        <input type="text" id="customersSearchInput" placeholder="Search customers by name or email..." />
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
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


    <?php endif; ?>
  </main>
</div>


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

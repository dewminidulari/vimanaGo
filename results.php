<?php 
require_once 'connection.php'; 

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$date = $_GET['date'] ?? '';

// Get departure city name and arrival city name for header
$from_city = 'Colombo';
$to_city = 'Destination';

if (!empty($from)) {
    $from_esc = mysqli_real_escape_string($con, $from);
    $res = mysqli_query($con, "SELECT city FROM airpots WHERE airpot_code = '" . $from_esc . "'");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if ($row) $from_city = trim($row['city']);
}
if (!empty($to)) {
    $to_esc = mysqli_real_escape_string($con, $to);
    $res = mysqli_query($con, "SELECT city FROM airpots WHERE airpot_code = '" . $to_esc . "'");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if ($row) $to_city = trim($row['city']);
}

// Build SQL query to search flights
$sql = "
    SELECT 
        f.*, 
        a.airline_name, 
        dep_air.airpot_code AS departure_code,
        arr_air.airpot_code AS arrival_code
    FROM flights f
    JOIN airlines a ON f.airlines_airline_id = a.airline_id
    JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
    JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
    WHERE 1=1
";

if (!empty($from)) {
    $sql .= " AND dep_air.airpot_code = '" . mysqli_real_escape_string($con, $from) . "'";
}
if (!empty($to)) {
    $sql .= " AND arr_air.airpot_code = '" . mysqli_real_escape_string($con, $to) . "'";
}
if (!empty($date)) {
    $sql .= " AND DATE(f.departure_time) = '" . mysqli_real_escape_string($con, $date) . "'";
}

$sql .= " ORDER BY f.price ASC";
$result = mysqli_query($con, $sql);
$flights = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

// If no results, show fallback options
$fallback_type = 'none';
if (empty($flights)) {
    if (!empty($from) && !empty($to)) {
        // Try showing same route on other dates first
        $resultFallback = mysqli_query($con, "
            SELECT 
                f.*, 
                a.airline_name, 
                dep_air.airpot_code AS departure_code,
                arr_air.airpot_code AS arrival_code
            FROM flights f
            JOIN airlines a ON f.airlines_airline_id = a.airline_id
            JOIN airpots dep_air ON f.departure_airport_id = dep_air.airpot_id
            JOIN airpots arr_air ON f.arrival_airport_id = arr_air.airpot_id
            WHERE dep_air.airpot_code = '" . mysqli_real_escape_string($con, $from) . "' AND arr_air.airpot_code = '" . mysqli_real_escape_string($con, $to) . "'
            ORDER BY f.price ASC
        ");
        $flights = $resultFallback ? mysqli_fetch_all($resultFallback, MYSQLI_ASSOC) : [];
        if (!empty($flights)) {
            $fallback_type = 'route';
        }
    }
}

// Get unique airlines present in the results to populate checkboxes dynamically
$result_airlines = array_unique(array_column($flights, 'airline_name'));

// Helper to get airline abbreviation
function getAirlineCode($name) {
    if (str_contains($name, 'SriLankan')) return "UL";
    if (str_contains($name, 'Emirates')) return "EK";
    if (str_contains($name, 'Singapore')) return "SQ";
    if (str_contains($name, 'Thai')) return "TG";
    if (str_contains($name, 'Qatar')) return "QR";
    if (str_contains($name, 'Fits')) return "8D";
    return "FL";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Search results — VimanaGo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/styles.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header class="nav">
  <div class="nav-inner">
    <a href="index.php" class="brand">
      <span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 1 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1L15 22v-1.5L13 19v-5.5l8 2.5z"/></svg></span>
      VimanaGo
    </a>
    <nav class="nav-links">
      <a href="index.php" class="active">Search flights</a>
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
    <div class="crumbs"><a href="index.php">Home</a> / Search results</div>
    <h1>Flights from <?php echo htmlspecialchars($from_city); ?> to <?php echo htmlspecialchars($to_city); ?></h1>
    <p style="color:var(--muted);margin-top:6px;">Choose from non-stop and 1-stop options. Prices include taxes.</p>
  </div>
</div>

<div class="container results-layout">
  <aside class="filter-card">
    <div class="filter-group" id="stopsFilter">
      <h4>Stops</h4>
      <label class="check"><input type="checkbox" name="stops" value="0" checked /> Non-stop</label>
      <label class="check"><input type="checkbox" name="stops" value="1" checked /> 1 stop</label>
      <label class="check"><input type="checkbox" name="stops" value="2" /> 2+ stops</label>
    </div>
    <div class="filter-group" id="airlineFilter">
      <h4>Airline</h4>
      <?php foreach ($result_airlines as $al): ?>
        <label class="check"><input type="checkbox" name="airline" value="<?php echo htmlspecialchars($al); ?>" checked /> <?php echo htmlspecialchars($al); ?></label>
      <?php endforeach; ?>
    </div>
    <div class="filter-group" id="depFilter">
      <h4>Departure time</h4>
      <label class="check"><input type="checkbox" name="dep" value="morning" checked /> Morning (06–12)</label>
      <label class="check"><input type="checkbox" name="dep" value="afternoon" checked /> Afternoon (12–18)</label>
      <label class="check"><input type="checkbox" name="dep" value="evening" checked /> Evening (18–24)</label>
      <label class="check"><input type="checkbox" name="dep" value="night" checked /> Night (00–06)</label>
    </div>
    <div class="filter-group price-range">
      <h4>Max price</h4>
      <input type="range" id="priceRange" min="15000" max="250000" value="250000" step="5000" />
      <div style="display:flex;justify-content:space-between;font-size:.8rem;color:var(--muted);margin-top:6px;">
        <span>Rs. 15k</span><span id="priceLabel">Rs. 250k</span>
      </div>
    </div>
  </aside>

  <main>
    <div class="results-toolbar">
      <div class="results-count" id="resultsCount">
        <?php if ($fallback_type === 'route'): ?>
            No direct flights found on the selected date. Showing <strong><?php echo count($flights); ?></strong> available flights on this route for other dates:
        <?php elseif ($fallback_type === 'all'): ?>
            No direct flights found for this route. Showing all <strong><?php echo count($flights); ?></strong> scheduled flights:
        <?php else: ?>
            <strong><?php echo count($flights); ?></strong> flights from <?php echo htmlspecialchars($from_city); ?> to <?php echo htmlspecialchars($to_city); ?>
        <?php endif; ?>
      </div>
      <select class="sort-select" id="sortSelect">
        <option value="cheapest">Sort: Cheapest first</option>
        <option value="earliest">Sort: Earliest departure</option>
      </select>
    </div>
    <div id="flightList">
      <?php if (empty($flights)): ?>
        <div class="card" style="padding: 48px; text-align: center; color: var(--muted); background: white;">
          <div style="font-size: 3.5rem; margin-bottom: 20px; color: var(--muted);"><i class="fa-solid fa-plane-slash"></i></div>
          <h3 style="margin-bottom: 10px; color: var(--ink); font-family: var(--font-display); font-size: 1.5rem;">No Flights Found</h3>
          <p style="max-width: 45ch; margin: 0 auto 24px; font-size: 0.95rem; line-height: 1.6;">We couldn't find any scheduled flights matching your route from <strong><?php echo htmlspecialchars($from_city); ?></strong> to <strong><?php echo htmlspecialchars($to_city); ?></strong>.</p>
          <a href="index.php" class="btn btn-accent">Modify Search</a>
        </div>
      <?php else: ?>
        <?php foreach ($flights as $f): ?>
            <?php 
            $code = getAirlineCode($f['airline_name']);
            $price_formatted = "Rs. " . number_format($f['price'], 0);
            $dep_time = date('H:i', strtotime($f['departure_time']));
            $arr_time = date('H:i', strtotime($f['arrival_time']));
            
            // Get departure hour for filtering
            $dep_hour = (int)date('H', strtotime($f['departure_time']));
            $dep_period = 'night';
            if ($dep_hour >= 6 && $dep_hour < 12) {
                $dep_period = 'morning';
            } elseif ($dep_hour >= 12 && $dep_hour < 18) {
                $dep_period = 'afternoon';
            } elseif ($dep_hour >= 18 && $dep_hour < 24) {
                $dep_period = 'evening';
            }
            ?>
            <article class="flight-card" 
                     data-price="<?php echo (float)$f['price']; ?>" 
                     data-stops="<?php echo (int)$f['stops']; ?>" 
                     data-airline="<?php echo htmlspecialchars($f['airline_name']); ?>" 
                     data-dep="<?php echo htmlspecialchars($dep_period); ?>"
                     data-time="<?php echo strtotime($f['departure_time']); ?>">
              <div class="flight-logo"><?php echo htmlspecialchars($code); ?></div>
              <div>
                <div class="flight-route">
                  <div>
                    <div class="flight-time"><?php echo htmlspecialchars($dep_time); ?></div>
                    <div class="flight-loc"><?php echo htmlspecialchars($f['departure_code']); ?></div>
                  </div>
                  <div class="flight-mid">
                    <div><?php echo htmlspecialchars($f['duration']); ?></div>
                    <span class="line"></span>
                    <div><?php echo $f['stops'] == 0 ? "Non-stop" : $f['stops'] . " stop"; ?></div>
                  </div>
                  <div>
                    <div class="flight-time"><?php echo htmlspecialchars($arr_time); ?></div>
                    <div class="flight-loc"><?php echo htmlspecialchars($f['arrival_code']); ?></div>
                  </div>
                </div>
                <div class="flight-airline"><?php echo htmlspecialchars($f['airline_name']); ?> · <?php echo htmlspecialchars($f['flight_name']); ?> · Baggage <?php echo htmlspecialchars($f['baggage_allowance']); ?></div>
              </div>
              <div class="flight-price">
                <div class="price"><?php echo htmlspecialchars($price_formatted); ?></div>
                <small>per passenger</small>
                <a href="flight.php?id=<?php echo htmlspecialchars($f['flight_id']); ?>" class="btn btn-primary">Select</a>
              </div>
            </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
</div>

<script src="js/script.js"></script>
</body>
</html>

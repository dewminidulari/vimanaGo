# VimanaGo ✈️

VimanaGo is a modern, lightweight, and premium Flight Booking & Management System built from the ground up using vanilla technologies. It features a complete booking flow for passengers and an interactive administration dashboard for airline agents.


## 🚀 Key Features

### 👤 User Roles
* **Passengers (Customers):** Search flights, view pricing details, select seats interactively, book flights, complete mock payments, and track personal bookings.
* **Airlines & Agents:** Access a secure management panel to add, edit, or delete flights, search passenger information, update booking statuses, and view real-time business metrics (revenue, active flights, capacity vs. sales, etc.).

### 🛫 Core Functionality
* **Real-time Flight Search:** Search by origin, destination, dates, and passengers.
* **Interactive Seat Selection:** Built dynamically in JavaScript. Tracks available, selected, and occupied seats using backend database state.
* **AJAX-Driven Forms:** Registration, Login, Bookings, Search filters, Settings, and Flight Management are fully handled via asynchronous JavaScript requests (`fetch` API) for a modern, fluid user experience (no page refreshes).
* **Comprehensive Dashboards:** Analytical metrics including revenue summaries, route performance, and seat capacity utilization graphs.

---

## 🛠️ Technology Stack

This application is built entirely using **pure native web technologies** without complex frameworks or external dependencies:

* **Backend:** Vanilla PHP (PDO for secure MySQL connections, prepared queries, transaction safety, and session handling).
* **Frontend Logic:** Native JavaScript (Vanilla JS DOM manipulation, Event handlers, and Fetch API for AJAX).
* **Styling & UI:** Pure CSS3 (featuring HSL color palettes, custom utility tokens, CSS variables, glassmorphic accents, responsive grid/flexbox layouts, and Google Fonts integration).
* **Database:** MySQL relational database.

---

## 📂 Directory Structure

```plaintext
vimanaGo/
├── css/
│   ├── styles.css           # Core design system, grids, and global component layouts
│   └── about.css            # Styles specific to the About Us page
├── js/
│   └── script.js            # Client-side AJAX handlers, interactive seat grid, modal controls
├── images/                  # Graphical assets, logo icons, and placeholder media
├── index.php                # Homepage & Flight Search interface
├── results.php              # Flight search results with real-time filters
├── booking.php              # Seat map selection and passenger checkout (AJAX)
├── confirmation.php          # Booking success page with generated reference number
├── my-bookings.php          # Customer booking history panel
├── dashboard.php            # Agent dashboard for flight & booking management
├── login.php                # Authentication page (Login)
├── register.php             # Authentication page (Sign up)
├── logout.php               # Ends session and clears auth cookies
├── connection.php           # Core PDO database connection singleton
└── check_constraints.php    # Database foreign keys constraint check utility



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
<img width="1901" height="910" alt="Screenshot 2026-11-28 204613" src="https://github.com/user-attachments/assets/58cde3e4-b998-4b35-a922-c57d62af9835" />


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

<img width="1901" height="910" alt="Screenshot 2026-11-28 204613" src="https://github.com/user-attachments/assets/c4b04797-71c4-4206-8286-ca443d27475f" />
<img width="1900" height="960" alt="Screenshot 2026-11-28 204641" src="https://github.com/user-attachments/assets/fd2e1333-a45c-4cb4-b75b-4d0d426ac872" />
<img width="1900" height="916" alt="Screenshot 2026-11-28 204714" src="https://github.com/user-attachments/assets/3ce80e24-0ebd-462f-a1a4-a4ca15fc4bae" />
<img width="1900" height="906" alt="Screenshot 2026-11-28 204655" src="https://github.com/user-attachments/assets/3e3f7b59-1998-4e9e-befb-cf6ffb3c8bc7" />
<img width="1892" height="917" alt="Screenshot 2026-11-28 204905" src="https://github.com/user-attachments/assets/4189985b-7688-4412-9a16-8a6797d4c16e" />
<img width="1917" height="911" alt="Screenshot 2026-11-28 210817" src="https://github.com/user-attachments/assets/a945a86c-8af4-4df5-9914-d3d7834c5a63" />
<img width="1917" height="915" alt="Screenshot 2026-11-28 210804" src="https://github.com/user-attachments/assets/53496cdb-8d4e-4964-bb75-f4646d6fe02f" />
<img width="1896" height="907" alt="Screenshot 2026-11-28 210755" src="https://github.com/user-attachments/assets/b058eec3-0c27-4478-864e-b3de16095206" />
<img width="1917" height="911" alt="Screenshot 2026-11-28 210746" src="https://github.com/user-attachments/assets/577f0c89-4c9f-4cff-aa74-e4d3c4721f0f" />
<img width="1917" height="911" alt="Screenshot 2026-11-28 210620" src="https://github.com/user-attachments/assets/b61af3bd-d93a-4295-8ade-bcf37c192da3" />
<img width="1897" height="906" alt="Screenshot 2026-11-28 210437" src="https://github.com/user-attachments/assets/b54c4e2a-9919-4737-977f-e6e29ced2102" />
<img width="1911" height="912" alt="Screenshot 2026-11-28 210403" src="https://github.com/user-attachments/assets/9d50aa74-84f3-499b-a5c6-c34adea52f5c" />
<img width="1901" height="907" alt="Screenshot 2026-11-28 210326" src="https://github.com/user-attachments/assets/041aed1f-3f66-4d36-9228-3e012184724a" />
<img width="1897" height="906" alt="Screenshot 2026-11-28 210315" src="https://github.com/user-attachments/assets/f9ef8750-70b1-4e59-9b0d-35cbb8d56db0" />
<img width="1902" height="906" alt="Screenshot 2026-11-28 210305" src="https://github.com/user-attachments/assets/cec630d5-1faf-46c1-8549-3b17ab1bc672" />
<img width="1917" height="911" alt="Screenshot 2026-11-28 205644" src="https://github.com/user-attachments/assets/861835fe-3b0e-41fb-890c-cf2eee6df5cc" />








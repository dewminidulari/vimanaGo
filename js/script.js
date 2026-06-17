// VimanaGo — main client logic and AJAX authentication

document.addEventListener("DOMContentLoaded", () => {
  // ---- Home: search form date default
  const searchForm = document.getElementById("searchForm");
  if (searchForm) {
    const today = new Date().toISOString().split("T")[0];
    const dateEl = document.getElementById("sf-date");
    if (dateEl) { dateEl.min = today; dateEl.value = today; }
    searchForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const data = new FormData(searchForm);
      const qs = new URLSearchParams(data).toString();
      location.href = "results.php?" + qs;
    });
  }

  // ---- Results: client-side filtering and sorting
  const flightList = document.getElementById("flightList");
  if (flightList) {
    const priceRange = document.getElementById("priceRange");
    const priceLabel = document.getElementById("priceLabel");
    const stopsCheckboxes = document.querySelectorAll('#stopsFilter input');
    const airlineCheckboxes = document.querySelectorAll('#airlineFilter input');
    const depCheckboxes = document.querySelectorAll('#depFilter input');
    const sortSelect = document.getElementById("sortSelect");

    function formatPrice(val) {
      return "Rs. " + Math.round(val).toLocaleString();
    }

    function filterFlights() {
      const maxPrice = parseFloat(priceRange.value);
      priceLabel.textContent = formatPrice(maxPrice);

      const selectedStops = new Set(Array.from(stopsCheckboxes).filter(cb => cb.checked).map(cb => cb.value));
      const selectedAirlines = new Set(Array.from(airlineCheckboxes).filter(cb => cb.checked).map(cb => cb.value));
      const selectedDeps = new Set(Array.from(depCheckboxes).filter(cb => cb.checked).map(cb => cb.value));

      const cards = Array.from(flightList.querySelectorAll(".flight-card"));
      let visibleCount = 0;

      cards.forEach(card => {
        const price = parseFloat(card.dataset.price);
        const stops = card.dataset.stops;
        const airline = card.dataset.airline;
        const dep = card.dataset.dep;

        const matchesPrice = price <= maxPrice;
        const matchesStops = selectedStops.has(stops) || (stops >= 2 && selectedStops.has("2"));
        const matchesAirline = selectedAirlines.has(airline);
        const matchesDep = selectedDeps.has(dep);

        if (matchesPrice && matchesStops && matchesAirline && matchesDep) {
          card.style.display = "";
          visibleCount++;
        } else {
          card.style.display = "none";
        }
      });

      // Update toolbar count text
      const countEl = document.querySelector("#resultsCount strong");
      if (countEl) {
        countEl.textContent = visibleCount;
      }
    }

    function sortFlights() {
      const cards = Array.from(flightList.querySelectorAll(".flight-card"));
      const sortBy = sortSelect.value;

      cards.sort((a, b) => {
        if (sortBy === "cheapest") {
          return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
        } else if (sortBy === "earliest") {
          return parseInt(a.dataset.time) - parseInt(b.dataset.time);
        }
        return 0;
      });

      cards.forEach(card => flightList.appendChild(card));
    }

    priceRange.addEventListener("input", filterFlights);
    stopsCheckboxes.forEach(cb => cb.addEventListener("change", filterFlights));
    airlineCheckboxes.forEach(cb => cb.addEventListener("change", filterFlights));
    depCheckboxes.forEach(cb => cb.addEventListener("change", filterFlights));
    sortSelect.addEventListener("change", sortFlights);

    // Initial filter and sort
    filterFlights();
    sortFlights();
  }

  // ---- Booking: seat grid mapping and click selection
  const seatGrid = document.getElementById("seatGrid");
  if (seatGrid) {
    const takenData = JSON.parse(seatGrid.dataset.taken || "[]");
    const taken = new Set(takenData);
    let html = "";
    const cols = ["A", "B", "C", "D", "E", "F"];
    for (let r = 1; r <= 12; r++) {
      html += `<div class="seat-row"><span class="row-num">${r}</span>`;
      cols.forEach((c, i) => {
        const code = r + c;
        const t = taken.has(code) ? "taken" : "";
        html += `<div class="seat ${t}" data-code="${code}">${c}</div>`;
        if (i === 2) html += `<span></span>`;
      });
      html += `</div>`;
    }
    seatGrid.innerHTML = html;

    seatGrid.querySelectorAll(".seat:not(.taken)").forEach(s => {
      s.addEventListener("click", () => {
        seatGrid.querySelectorAll(".seat.selected").forEach(x => x.classList.remove("selected"));
        s.classList.add("selected");
        document.getElementById("selectedSeat").textContent = s.dataset.code;
        document.getElementById("selectedSeatInput").value = s.dataset.code;
      });
    });
  }

  // ---- AJAX Booking Checkout Submission
  const bookingForm = document.getElementById("bookingForm");
  if (bookingForm) {
    bookingForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(bookingForm);

      const formData = new FormData(bookingForm);

      fetch(window.location.href, {
        method: "POST",
        body: formData
      })
        .then(response => {
          if (!response.ok) {
            throw new Error("Server returned an error status.");
          }
          return response.json();
        })
        .then(data => {
          if (data.status === "success") {
            window.location.href = data.redirect;
          } else {
            if (data.errors) {
              Object.keys(data.errors).forEach(fieldName => {
                const input = bookingForm.querySelector(`[name="${fieldName}"]`);
                showError(input, data.errors[fieldName]);
              });
            }
            if (data.message) {
              showGeneralError(bookingForm, data.message);
            }
          }
        })
        .catch(error => {
          showGeneralError(bookingForm, "An unexpected network error occurred. Please try again.");
          console.error("Booking Checkout Error:", error);
        });
    });
  }


  document.querySelectorAll(".role-toggle button").forEach(btn => {
    btn.addEventListener("click", () => {
      btn.parentElement.querySelectorAll("button").forEach(b => b.classList.remove("active"));
      btn.classList.add("active");
    });
  });


  document.querySelectorAll(".search-tab").forEach(t => {
    t.addEventListener("click", () => {
      t.parentElement.querySelectorAll(".search-tab").forEach(x => x.classList.remove("active"));
      t.classList.add("active");
    });
  });


  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    registerForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(registerForm);

      const formData = new FormData(registerForm);
      const activeRoleText = document.querySelector(".role-toggle button.active")?.textContent.trim();
      const roleId = activeRoleText === "Agent / Airline" ? 2 : 1;
      formData.append("user_role_user_role_id", roleId);

      fetch("register.php", {
        method: "POST",
        body: formData
      })
        .then(response => {
          if (!response.ok) {
            throw new Error("Server returned an error status.");
          }
          return response.json();
        })
        .then(data => {
          if (data.status === "success") {
            showGeneralSuccess(registerForm, data.message);
            setTimeout(() => {
              window.location.href = "login.php";
            }, 1500);
          } else {
            if (data.errors) {
              Object.keys(data.errors).forEach(fieldName => {
                const input = registerForm.querySelector(`[name="${fieldName}"]`);
                showError(input, data.errors[fieldName]);
              });
            }
            if (data.message) {
              showGeneralError(registerForm, data.message);
            }
          }
        })
        .catch(error => {
          showGeneralError(registerForm, "An unexpected network error occurred. Please try again.");
          console.error("Registration Error:", error);
        });
    });
  }


  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(loginForm);

      const formData = new FormData(loginForm);
      const activeRoleText = document.querySelector(".role-toggle button.active")?.textContent.trim();
      const roleId = activeRoleText === "Agent / Airline" ? 2 : 1;
      formData.append("user_role_user_role_id", roleId);

      fetch("login.php", {
        method: "POST",
        body: formData
      })
        .then(response => {
          if (!response.ok) {
            throw new Error("Server returned an error status.");
          }
          return response.json();
        })
        .then(data => {
          if (data.status === "success") {
            window.location.href = data.redirect;
          } else {
            if (data.errors) {
              Object.keys(data.errors).forEach(fieldName => {
                const input = loginForm.querySelector(`[name="${fieldName}"]`);
                showError(input, data.errors[fieldName]);
              });
            }
            if (data.message) {
              showGeneralError(loginForm, data.message);
            }
          }
        })
        .catch(error => {
          showGeneralError(loginForm, "An unexpected network error occurred. Please try again.");
          console.error("Login Error:", error);
        });
    });
  }


  const addFlightBtn = document.getElementById("addFlightBtn");
  const addFlightModal = document.getElementById("addFlightModal");
  const closeModalBtn = document.getElementById("closeModalBtn");
  const addFlightForm = document.getElementById("addFlightForm");

  if (addFlightBtn && addFlightModal && closeModalBtn) {
    addFlightBtn.addEventListener("click", () => {
      document.getElementById("modalTitle").textContent = "Add new flight";
      document.getElementById("flightIdInput").value = "";
      addFlightModal.style.display = "flex";
      clearErrors(addFlightForm);
      addFlightForm.reset();
    });

    closeModalBtn.addEventListener("click", () => {
      addFlightModal.style.display = "none";
    });

    addFlightModal.addEventListener("click", (e) => {
      if (e.target === addFlightModal) {
        addFlightModal.style.display = "none";
      }
    });
  }


  document.querySelectorAll(".edit-flight-btn").forEach(btn => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      document.getElementById("modalTitle").textContent = "Edit flight";
      document.getElementById("flightIdInput").value = btn.dataset.id;

      document.getElementById("fName").value = btn.dataset.name;
      document.getElementById("fAirline").value = btn.dataset.airline;
      document.getElementById("fDepAirport").value = btn.dataset.depAirport;
      document.getElementById("fArrAirport").value = btn.dataset.arrAirport;
      document.getElementById("fDepTime").value = btn.dataset.depTime;
      document.getElementById("fArrTime").value = btn.dataset.arrTime;
      document.getElementById("fDuration").value = btn.dataset.duration;
      document.getElementById("fPrice").value = btn.dataset.price;
      document.getElementById("fSeats").value = btn.dataset.seats;
      document.getElementById("fAvail").value = btn.dataset.avail;
      document.getElementById("fStops").value = btn.dataset.stops;
      document.getElementById("fBaggage").value = btn.dataset.baggage;

      addFlightModal.style.display = "flex";
      clearErrors(addFlightForm);
    });
  });


  document.querySelectorAll(".delete-flight-btn").forEach(btn => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      const flightId = btn.dataset.id;
      if (confirm("Are you sure you want to delete this flight? This action cannot be undone.")) {
        const formData = new FormData();
        formData.append("action", "delete_flight");
        formData.append("flight_id", flightId);

        fetch("dashboard.php", {
          method: "POST",
          body: formData
        })
          .then(response => response.json())
          .then(data => {
            if (data.status === "success") {
              alert(data.message);
              window.location.reload();
            } else {
              alert(data.message);
            }
          })
          .catch(err => {
            alert("An error occurred while deleting the flight.");
            console.error(err);
          });
      }
    });
  });

  const flightsSearchInput = document.getElementById("flightsSearchInput");
  if (flightsSearchInput) {
    flightsSearchInput.addEventListener("input", () => {
      const q = flightsSearchInput.value.toLowerCase().trim();
      document.querySelectorAll("#flightsTable tbody tr.flight-row").forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(q)) {
          row.style.display = "";
        } else {
          row.style.display = "none";
        }
      });
    });
  }


  const bookingsSearchInput = document.getElementById("bookingsSearchInput");
  if (bookingsSearchInput) {
    bookingsSearchInput.addEventListener("input", () => {
      const q = bookingsSearchInput.value.toLowerCase().trim();
      document.querySelectorAll("#bookingsTable tbody tr.booking-row-data").forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(q)) {
          row.style.display = "";
        } else {
          row.style.display = "none";
        }
      });
    });
  }


  const customersSearchInput = document.getElementById("customersSearchInput");
  if (customersSearchInput) {
    customersSearchInput.addEventListener("input", () => {
      const q = customersSearchInput.value.toLowerCase().trim();
      document.querySelectorAll("#customersTable tbody tr.customer-row").forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(q)) {
          row.style.display = "";
        } else {
          row.style.display = "none";
        }
      });
    });
  }


  document.querySelectorAll(".change-status-select").forEach(select => {
    let prevVal = select.value;
    select.addEventListener("change", () => {
      const bookingId = select.dataset.id;
      const statusId = select.value;

      const formData = new FormData();
      formData.append("action", "update_booking_status");
      formData.append("booking_id", bookingId);
      formData.append("status_id", statusId);

      fetch("dashboard.php", {
        method: "POST",
        body: formData
      })
        .then(response => response.json())
        .then(data => {
          if (data.status === "success") {
            prevVal = statusId;

            const alertBox = document.createElement("div");
            alertBox.textContent = "Status updated successfully!";
            alertBox.style.cssText = "position:fixed; bottom:20px; right:20px; background:var(--success); color:white; padding:12px 24px; border-radius:8px; font-weight:600; box-shadow:var(--shadow-lg); z-index:1000;";
            document.body.appendChild(alertBox);
            setTimeout(() => alertBox.remove(), 2500);
          } else {
            alert(data.message);
            select.value = prevVal;
          }
        })
        .catch(err => {
          alert("Network error: Status update failed.");
          select.value = prevVal;
          console.error(err);
        });
    });
  });


  const bookingDetailsModal = document.getElementById("bookingDetailsModal");
  const closeBookingModalBtn = document.getElementById("closeBookingModalBtn");
  const bookingDetailsContent = document.getElementById("bookingDetailsContent");

  if (bookingDetailsModal && closeBookingModalBtn) {
    document.querySelectorAll(".view-booking-details-btn").forEach(btn => {
      btn.addEventListener("click", () => {
        const bookingId = btn.dataset.id;
        bookingDetailsContent.innerHTML = `<div style="text-align:center;padding:40px;color:var(--muted);">Loading details...</div>`;
        bookingDetailsModal.style.display = "flex";

        fetch(`dashboard.php?get_booking_details=${bookingId}`)
          .then(response => response.json())
          .then(data => {
            if (data.status === "success") {
              const b = data.booking;
              const passengers = data.passengers;
              const pay = data.payment;

              let passengersHtml = "";
              passengers.forEach(p => {
                passengersHtml += `
                <tr>
                  <td><strong>${p.first_name} ${p.last_name}</strong></td>
                  <td>${p.passport_number || 'N/A'}</td>
                  <td>${p.age}</td>
                  <td><span class="status confirmed" style="background:var(--sand-100);color:var(--teal-900);padding:2px 8px;">${p.seat_number}</span></td>
                  <td>${p.gender_name || 'N/A'}</td>
                </tr>
              `;
              });

              bookingDetailsContent.innerHTML = `
              <div class="meta-grid">
                <div class="meta-cell">
                  <small>Booking Reference</small>
                  <span>${b.booking_reference}</span>
                </div>
                <div class="meta-cell">
                  <small>Date Booked</small>
                  <span>${new Date(b.booking_date).toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' })}</span>
                </div>
                <div class="meta-cell">
                  <small>Flight Code</small>
                  <span>${b.flight_name}</span>
                </div>
                <div class="meta-cell">
                  <small>Route</small>
                  <span>${b.departure_code} (${b.departure_city}) → ${b.arrival_code} (${b.arrival_city})</span>
                </div>
              </div>

              <div class="meta-grid">
                <div class="meta-cell">
                  <small>Customer Contact</small>
                  <span>${b.customer_name}</span>
                  <div style="font-size:0.8rem;color:var(--muted);">${b.customer_email} · ${b.customer_phone}</div>
                </div>
                <div class="meta-cell">
                  <small>Total Payment</small>
                  <span style="color:var(--teal-700)">Rs. ${parseFloat(b.total_amount).toLocaleString()}</span>
                  <div style="font-size:0.8rem;color:var(--muted);">${pay ? pay.payment_method + ' (' + pay.payment_status_name + ')' : 'No payment record'}</div>
                </div>
              </div>

              <h3 style="margin:20px 0 10px;font-size:1.1rem;font-family:var(--font-body)">Passengers (${b.total_passengers})</h3>
              <table class="data" style="margin-bottom:10px;">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Passport</th>
                    <th>Age</th>
                    <th>Seat</th>
                    <th>Gender</th>
                  </tr>
                </thead>
                <tbody>
                  ${passengersHtml}
                </tbody>
              </table>
            `;
            } else {
              bookingDetailsContent.innerHTML = `<div style="text-align:center;padding:40px;color:var(--danger);">${data.message}</div>`;
            }
          })
          .catch(err => {
            bookingDetailsContent.innerHTML = `<div style="text-align:center;padding:40px;color:var(--danger);">Error loading booking details.</div>`;
            console.error(err);
          });
      });
    });

    closeBookingModalBtn.addEventListener("click", () => {
      bookingDetailsModal.style.display = "none";
    });

    bookingDetailsModal.addEventListener("click", (e) => {
      if (e.target === bookingDetailsModal) {
        bookingDetailsModal.style.display = "none";
      }
    });
  }


  const profileSettingsForm = document.getElementById("profileSettingsForm");
  if (profileSettingsForm) {
    profileSettingsForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(profileSettingsForm);
      const formData = new FormData(profileSettingsForm);

      fetch("dashboard.php", {
        method: "POST",
        body: formData
      })
        .then(response => response.json())
        .then(data => {
          if (data.status === "success") {
            showGeneralSuccess(profileSettingsForm, data.message);
            setTimeout(() => {
              window.location.reload();
            }, 1000);
          } else {
            showGeneralError(profileSettingsForm, data.message);
          }
        })
        .catch(err => {
          showGeneralError(profileSettingsForm, "Network error updating profile.");
          console.error(err);
        });
    });
  }


  const changePasswordForm = document.getElementById("changePasswordForm");
  if (changePasswordForm) {
    changePasswordForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(changePasswordForm);
      const formData = new FormData(changePasswordForm);

      fetch("dashboard.php", {
        method: "POST",
        body: formData
      })
        .then(response => response.json())
        .then(data => {
          if (data.status === "success") {
            showGeneralSuccess(changePasswordForm, data.message);
            changePasswordForm.reset();
          } else {
            showGeneralError(changePasswordForm, data.message);
          }
        })
        .catch(err => {
          showGeneralError(changePasswordForm, "Network error changing password.");
          console.error(err);
        });
    });
  }

  if (addFlightForm && addFlightModal) {
    const depInput = addFlightForm.querySelector('[name="departure_time"]');
    const arrInput = addFlightForm.querySelector('[name="arrival_time"]');
    const durInput = addFlightForm.querySelector('[name="duration"]');

    function updateDuration() {
      const depVal = depInput.value;
      const arrVal = arrInput.value;
      if (depVal && arrVal) {
        const depDate = new Date(depVal);
        const arrDate = new Date(arrVal);
        const diffMs = arrDate - depDate;
        if (diffMs > 0) {
          const diffMins = Math.floor(diffMs / (1000 * 60));
          const hours = Math.floor(diffMins / 60);
          const mins = diffMins % 60;
          const pad = (num) => String(num).padStart(2, '0');
          durInput.value = `${pad(hours)}h ${pad(mins)}m`;
        } else {
          durInput.value = '';
        }
      }
    }

    if (depInput && arrInput && durInput) {
      depInput.addEventListener("change", updateDuration);
      arrInput.addEventListener("change", updateDuration);
    }

    addFlightForm.addEventListener("submit", (e) => {
      e.preventDefault();
      clearErrors(addFlightForm);

      const formData = new FormData(addFlightForm);

      fetch("dashboard.php", {
        method: "POST",
        body: formData
      })
        .then(response => {
          if (!response.ok) {
            throw new Error("Server returned an error status.");
          }
          return response.json();
        })
        .then(data => {
          if (data.status === "success") {
            showGeneralSuccess(addFlightForm, data.message);
            setTimeout(() => {
              addFlightModal.style.display = "none";
              window.location.reload();
            }, 1000);
          } else {
            if (data.errors) {
              Object.keys(data.errors).forEach(fieldName => {
                const input = addFlightForm.querySelector(`[name="${fieldName}"]`);
                showError(input, data.errors[fieldName]);
              });
            }
            if (data.message) {
              showGeneralError(addFlightForm, data.message);
            }
          }
        })
        .catch(error => {
          showGeneralError(addFlightForm, "An unexpected network error occurred.");
          console.error("Add/Edit Flight Error:", error);
        });
    });
  }
});


function clearErrors(form) {
  form.querySelectorAll(".error-msg").forEach(el => el.remove());
  form.querySelectorAll(".input-error").forEach(el => el.classList.remove("input-error"));
  const generalError = form.querySelector(".general-error");
  if (generalError) generalError.remove();
  const generalSuccess = form.querySelector(".general-success");
  if (generalSuccess) generalSuccess.remove();
}

function showError(input, message) {
  if (!input) return;
  const field = input.closest(".field") || input.parentElement;
  let errorEl = field.querySelector(".error-msg");
  if (!errorEl) {
    errorEl = document.createElement("div");
    errorEl.className = "error-msg";
    errorEl.style.color = "var(--danger)";
    errorEl.style.fontSize = "0.82rem";
    errorEl.style.marginTop = "4px";
    errorEl.style.fontWeight = "500";
    field.appendChild(errorEl);
  }
  errorEl.textContent = message;
  input.classList.add("input-error");
}

function showGeneralError(form, message) {
  let errorEl = form.querySelector(".general-error");
  if (!errorEl) {
    errorEl = document.createElement("div");
    errorEl.className = "general-error";
    errorEl.style.color = "var(--danger)";
    errorEl.style.backgroundColor = "rgba(239, 68, 68, 0.1)";
    errorEl.style.padding = "10px 14px";
    errorEl.style.borderRadius = "6px";
    errorEl.style.marginBottom = "16px";
    errorEl.style.fontSize = "0.9rem";
    errorEl.style.fontWeight = "500";
    form.insertBefore(errorEl, form.firstChild);
  }
  errorEl.textContent = message;
}

function showGeneralSuccess(form, message) {
  let successEl = form.querySelector(".general-success");
  if (!successEl) {
    successEl = document.createElement("div");
    successEl.className = "general-success";
    successEl.style.color = "var(--success)";
    successEl.style.backgroundColor = "rgba(16, 185, 129, 0.1)";
    successEl.style.padding = "10px 14px";
    successEl.style.borderRadius = "6px";
    successEl.style.marginBottom = "16px";
    successEl.style.fontSize = "0.9rem";
    successEl.style.fontWeight = "500";
    form.insertBefore(successEl, form.firstChild);
  }
  successEl.textContent = message;
}

// CityCare Hospital - main script
// Data is saved in MySQL through api.php

// ---------- small helper functions ----------

function getData(key) {
  try {
    var data = JSON.parse(localStorage.getItem(key));
    return Array.isArray(data) ? data : [];
  } catch (e) {
    return [];
  }
}

function saveData(key, list) {
  try {
    localStorage.setItem(key, JSON.stringify(list));
    return true;
  } catch (e) {
    return false;
  }
}

function isLoggedIn() {
  return localStorage.getItem("citycareUser") || sessionStorage.getItem("citycareUser");
}

function api(action, data) {
  return fetch("api.php?action=" + action, data ? { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(data) } : {})
    .then(function (r) {
      return r.json().then(function (j) {
        if (r.status === 401) { logout(); location.href = "index.html"; }
        if (!r.ok) throw new Error(j.error);
        return j;
      });
    });
}

function logout() {
  localStorage.removeItem("citycareUser");
  sessionStorage.removeItem("citycareUser");
}

function showMessage(box, text, type) {
  box.textContent = text;
  box.classList.remove("success", "error");
  if (text !== "") {
    box.classList.add(type);
  }
}

function escapeHtml(text) {
  var div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function pad(n) {
  return n < 10 ? "0" + n : "" + n;
}

// today's date as yyyy-mm-dd (local time)
function getTodayString() {
  var d = new Date();
  return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());
}

// convert yyyy-mm-dd to a Date object (local time)
function parseDate(str) {
  var parts = str.split("-");
  return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
}

function formatDate(str) {
  return parseDate(str).toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" });
}

function startPage() {
  setupNavbar();
  setupLogin();
  setupDoctors();
  setupAppointment();
  setupContact();
  setupFeedback();
}

// ---------- navbar ----------

function setupNavbar() {
  var toggle = document.querySelector(".menu-toggle");
  var nav = document.querySelector(".main-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      nav.classList.toggle("open");
    });
  }

  var navLogin = document.querySelector(".nav-login");
  if (navLogin) {
    if (!isLoggedIn()) {
      navLogin.textContent = "Sign in";
    }
    navLogin.addEventListener("click", function () {
      logout();
      api("logout", {});
    });
  }
}

// ---------- login page ----------

function setupLogin() {
  var form = document.getElementById("loginForm");
  if (!form) return;

  var emailInput = document.getElementById("email");
  var passwordInput = document.getElementById("password");
  var remember = document.getElementById("remember");
  var emailError = document.getElementById("emailError");
  var passwordError = document.getElementById("passwordError");
  var status = document.getElementById("loginStatus");
  var toggleBtn = document.getElementById("togglePassword");
  var forgot = document.getElementById("forgotLink");

  // fill the email if the user chose "remember me" earlier
  var savedEmail = localStorage.getItem("citycareRememberedEmail");
  if (savedEmail) {
    emailInput.value = savedEmail;
    remember.checked = true;
  }

  toggleBtn.addEventListener("click", function () {
    if (passwordInput.type === "password") {
      passwordInput.type = "text";
      toggleBtn.textContent = "Hide";
      toggleBtn.setAttribute("aria-label", "Hide password");
    } else {
      passwordInput.type = "password";
      toggleBtn.textContent = "Show";
      toggleBtn.setAttribute("aria-label", "Show password");
    }
  });

  forgot.addEventListener("click", function (e) {
    e.preventDefault();
    showMessage(status, "Password reset is not available in this demo. Please contact CityCare for help.", "error");
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    emailError.textContent = "";
    passwordError.textContent = "";
    showMessage(status, "", "");

    var email = emailInput.value.trim().toLowerCase();
    var password = passwordInput.value;
    var ok = true;

    if (email === "") {
      emailError.textContent = "Please enter your email address.";
      ok = false;
    } else if (!isValidEmail(email)) {
      emailError.textContent = "Please enter a valid email address.";
      ok = false;
    }

    if (password === "") {
      passwordError.textContent = "Please enter your password.";
      ok = false;
    } else if (password.length < 6) {
      passwordError.textContent = "Password must be at least 6 characters.";
      ok = false;
    }

    if (!ok) return;

    api("login", { email: email, password: password }).then(function () {
      logout();
      if (remember.checked) {
        localStorage.setItem("citycareUser", email);
        localStorage.setItem("citycareRememberedEmail", email);
      } else {
        sessionStorage.setItem("citycareUser", email);
        localStorage.removeItem("citycareRememberedEmail");
      }
      window.location.href = "home.html";
    }).catch(function (err) {
      showMessage(status, err.message || "Could not reach the server.", "error");
    });
  });
}

// ---------- doctors page (search + filter) ----------

function setupDoctors() {
  var grid = document.getElementById("doctorGrid");
  if (!grid) return;
  api("doctors").then(function (all) {
    var names = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
    all.forEach(function (d) {
      var short = d.doctor_name.replace(/^Dr\.?\s*/, "");
      if (grid.querySelector('[data-name="' + CSS.escape(short) + '"]')) return;
      var days = d.days.split(",").map(function (n) { return names[n]; }).join(", ");
      grid.insertAdjacentHTML("beforeend", '<article class="doctor" data-name="' + escapeHtml(short).replace(/"/g, "&quot;") + '" data-department="' + escapeHtml(d.department) + '"><div class="doctor-photo"><i data-lucide="stethoscope"></i></div><div class="doctor-info"><span>' + escapeHtml(d.department) + "</span><h3>" + escapeHtml(d.doctor_name) + "</h3><p>" + escapeHtml(d.qualification || "") + " · " + d.experience_years + " years experience</p><small>" + days + " · " + d.start_time.slice(0, 5) + "–" + d.end_time.slice(0, 5) + '</small><a class="btn btn-small" href="appointment.html?doctor=' + encodeURIComponent(d.doctor_name) + '">Book consultation</a></div></article>');
    });
    if (window.lucide) lucide.createIcons();
    bindDoctorSearch();
  });
}

function bindDoctorSearch() {
  var search = document.getElementById("doctorSearch");
  var filter = document.getElementById("doctorFilter");
  var empty = document.getElementById("doctorEmpty");
  var cards = document.querySelectorAll(".doctor");
  if (!search || !filter) return;

  function filterDoctors() {
    var text = search.value.trim().toLowerCase().replace(/^dr\.?\s*/, "");
    var dept = filter.value;
    var shown = 0;

    for (var i = 0; i < cards.length; i++) {
      var name = cards[i].getAttribute("data-name").toLowerCase();
      var cardDept = cards[i].getAttribute("data-department");
      var matchText = name.indexOf(text) !== -1 || cardDept.toLowerCase().indexOf(text) !== -1;
      var matchDept = dept === "all" || dept === cardDept;

      if (matchText && matchDept) {
        cards[i].classList.remove("hidden");
        shown++;
      } else {
        cards[i].classList.add("hidden");
      }
    }

    if (shown === 0) {
      empty.classList.add("show");
    } else {
      empty.classList.remove("show");
    }
  }

  search.addEventListener("input", filterDoctors);
  filter.addEventListener("change", filterDoctors);
}

// ---------- appointment page ----------

var dayNames = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

function setupAppointment() {
  var form = document.getElementById("appointmentForm");
  if (!form) return;

  var nameInput = document.getElementById("patientName");
  var ageInput = document.getElementById("age");
  var genderInput = document.getElementById("gender");
  var phoneInput = document.getElementById("phone");
  var deptInput = document.getElementById("department");
  var doctorInput = document.getElementById("doctor");
  var dateInput = document.getElementById("date");
  var timeInput = document.getElementById("time");
  var reasonInput = document.getElementById("reason");
  var consent = document.getElementById("consent");
  var status = document.getElementById("appointmentStatus");
  var list = document.getElementById("appointmentList");

  var allDoctors = [];

  dateInput.min = getTodayString();

  // show only the doctors of the chosen department
  function fillDoctors(dept, selected) {
    doctorInput.innerHTML = "";
    var first = document.createElement("option");
    first.value = "";
    first.textContent = "Select doctor";
    doctorInput.appendChild(first);

    for (var i = 0; i < allDoctors.length; i++) {
      if (dept === "" || allDoctors[i].dept === dept) {
        var opt = document.createElement("option");
        opt.value = allDoctors[i].name;
        opt.textContent = allDoctors[i].name;
        doctorInput.appendChild(opt);
      }
    }
    doctorInput.value = selected || "";
  }

  function getDoctorDept(name) {
    for (var i = 0; i < allDoctors.length; i++) {
      if (allDoctors[i].name === name) return allDoctors[i].dept;
    }
    return "";
  }

  function checkDay(doctor, date) {
    var info = allDoctors.filter(function (d) { return d.name === doctor; })[0];
    if (!info || !date) return "";
    var day = parseDate(date).getDay();
    return info.days.indexOf(String(day)) === -1 ? doctor + " is not available on " + dayNames[day] + "s. Please choose another date." : "";
  }

  // free time slots come from the database
  function fillTimes() {
    var doctor = doctorInput.value;
    var date = dateInput.value;
    timeInput.innerHTML = '<option value="">Select time</option>';
    if (!doctor || !date) return;
    api("slots&doctor=" + encodeURIComponent(doctor) + "&date=" + date).then(function (slots) {
      if (doctorInput.value !== doctor || dateInput.value !== date) return;
      timeInput.innerHTML = '<option value="">Select time</option>';
      slots.forEach(function (t) { timeInput.add(new Option(t, t)); });
    });
  }

  function refreshSlots() {
    var problem = checkDay(doctorInput.value, dateInput.value);
    if (problem !== "") {
      showMessage(status, problem, "error");
    } else {
      showMessage(status, "", "");
    }
    fillTimes();
  }

  // read department / doctor from the link (example: appointment.html?department=Cardiology)
  var params = new URLSearchParams(window.location.search);
  var urlDept = params.get("department");
  var urlDoctor = params.get("doctor");

  api("doctors").then(function (all) {
    allDoctors = all.map(function (d) { return { name: d.doctor_name, dept: d.department, days: d.days.split(",") }; });
    if (urlDoctor && getDoctorDept(urlDoctor) !== "") {
      deptInput.value = getDoctorDept(urlDoctor);
      fillDoctors(deptInput.value, urlDoctor);
    } else {
      if (urlDept) deptInput.value = urlDept;
      fillDoctors(deptInput.value, "");
    }
    fillTimes();
  });

  deptInput.addEventListener("change", function () {
    fillDoctors(deptInput.value, doctorInput.value);
    refreshSlots();
  });

  doctorInput.addEventListener("change", function () {
    if (doctorInput.value !== "") {
      var d = getDoctorDept(doctorInput.value);
      if (deptInput.value !== d) {
        deptInput.value = d;
        fillDoctors(d, doctorInput.value);
      }
    }
    refreshSlots();
  });

  dateInput.addEventListener("change", refreshSlots);

  // ----- submit -----
  form.addEventListener("submit", function (e) {
    e.preventDefault();

    var name = nameInput.value.trim();
    var age = Number(ageInput.value);
    var phone = phoneInput.value.trim();
    var date = dateInput.value;
    var doctor = doctorInput.value;
    var time = timeInput.value;
    var error = "";

    if (name.length < 3 || !/^[A-Za-z .'-]+$/.test(name)) {
      error = "Please enter the patient's full name (letters only).";
    } else if (ageInput.value === "" || !Number.isInteger(age) || age < 1 || age > 120) {
      error = "Please enter a valid age between 1 and 120.";
    } else if (genderInput.value === "") {
      error = "Please select the gender.";
    } else if (!/^\d{10}$/.test(phone)) {
      error = "Contact number must be exactly 10 digits.";
    } else if (deptInput.value === "") {
      error = "Please select a department.";
    } else if (doctor === "") {
      error = "Please select a doctor.";
    } else if (getDoctorDept(doctor) !== deptInput.value) {
      error = "The selected doctor does not belong to this department.";
    } else if (date === "") {
      error = "Please select the appointment date.";
    } else if (date < getTodayString()) {
      error = "Appointment date cannot be in the past.";
    } else if (checkDay(doctor, date) !== "") {
      error = checkDay(doctor, date);
    } else if (time === "") {
      error = "Please select an appointment time.";
    } else if (!consent.checked) {
      error = "Please confirm that the information provided is correct.";
    }

    if (error !== "") {
      showMessage(status, error, "error");
      return;
    }

    api("book", { name: name, age: age, gender: genderInput.value, phone: phone, doctor: doctor, date: date, time: time, reason: reasonInput.value.trim() }).then(function (r) {
      form.reset();
      fillDoctors("", "");
      fillTimes();
      showMessage(status, "Appointment confirmed! Your booking reference is " + r.ref + " (" + doctor + ", " + formatDate(date) + " at " + time + ")." + (r.emailed ? " A confirmation email has been sent." : " The confirmation email could not be sent."), "success");
      showAppointments();
    }).catch(function (err) {
      showMessage(status, err.message, "error");
      fillTimes();
    });
  });

  // ----- list of saved appointments -----
  function showAppointments() {
    if (!list) return;
    api("mine").then(render);
  }

  function render(appointments) {

    if (appointments.length === 0) {
      list.innerHTML = '<div class="appt-empty">No appointments booked yet.</div>';
      return;
    }

    var html = "";
    // newest first
    for (var i = 0; i < appointments.length; i++) {
      var a = appointments[i];
      var cancelled = a.status === "Cancelled";
      a.patientName = a.patient_name;
      html += '<div class="appt-card">';
      html += '<span class="appt-ref">' + escapeHtml(a.ref) + "</span>";
      html += "<h3>" + escapeHtml(a.doctor) + "</h3>";
      html += "<p>" + escapeHtml(a.department) + "</p>";
      html += "<p>" + escapeHtml(formatDate(a.date)) + " at " + escapeHtml(a.time) + "</p>";
      html += "<p>Patient: " + escapeHtml(a.patientName) + "</p>";
      html += '<span class="appt-status' + (cancelled ? " cancelled" : "") + '">' + escapeHtml(a.status) + "</span>";
      if (a.status === "Confirmed") {
        html += '<br><button type="button" class="btn-cancel" data-ref="' + escapeHtml(a.ref) + '" data-id="' + escapeHtml(a.id) + '">Cancel appointment</button>';
      }
      html += "</div>";
    }
    list.innerHTML = html;
  }

  if (list) {
    list.addEventListener("click", function (e) {
      var ref = e.target.getAttribute("data-ref");
      if (!ref) return;
      if (!confirm("Do you want to cancel appointment " + ref + "?")) return;

      api("cancel", { id: e.target.getAttribute("data-id") }).then(function () {
        showAppointments();
        fillTimes();
      });
    });
  }

  showAppointments();
}

// ---------- contact page ----------

function setupContact() {
  var form = document.getElementById("contactForm");
  if (!form) return;

  var status = document.getElementById("contactStatus");

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    var name = document.getElementById("contactName").value.trim();
    var email = document.getElementById("contactEmail").value.trim();
    var subject = document.getElementById("contactSubject").value.trim();
    var message = document.getElementById("contactMessage").value.trim();

    if (name.length < 2) {
      showMessage(status, "Please enter your name.", "error");
    } else if (!isValidEmail(email)) {
      showMessage(status, "Please enter a valid email address.", "error");
    } else if (subject === "") {
      showMessage(status, "Please enter a subject.", "error");
    } else if (message.length < 10) {
      showMessage(status, "Your message should be at least 10 characters long.", "error");
    } else {
      api("contact", { name: name, email: email, subject: subject, message: message }).then(function () {
        form.reset();
        showMessage(status, "Thank you, " + name + ". Your message has been sent.", "success");
      }).catch(function (err) {
        showMessage(status, err.message, "error");
      });
    }
  });
}

// ---------- feedback form (contact page) ----------

function setupFeedback() {
  var form = document.getElementById("feedbackForm");
  if (!form) return;

  var status = document.getElementById("feedbackStatus");

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    var name = document.getElementById("fbName").value.trim();
    var rating = document.getElementById("fbRating").value;
    var review = document.getElementById("fbReview").value.trim();
    var suggestion = document.getElementById("fbSuggestion").value.trim();

    if (name.length < 2) {
      showMessage(status, "Please enter your name.", "error");
    } else if (rating === "") {
      showMessage(status, "Please select a rating.", "error");
    } else if (review.length < 5) {
      showMessage(status, "Please write a short review.", "error");
    } else {
      api("feedback", { name: name, rating: rating, review: review, suggestion: suggestion }).then(function () {
        form.reset();
        showMessage(status, "Thank you for your feedback!", "success");
      }).catch(function (err) {
        showMessage(status, err.message, "error");
      });
    }
  });
}

// ---------- login check for pages ----------

var currentPage = location.pathname.split("/").pop() || "index.html";
var onLoginPage = document.body.classList.contains("auth-page");

if (onLoginPage && isLoggedIn()) {
  // already signed in, no need to see the login page
  window.location.href = "home.html";
} else if (!onLoginPage && currentPage !== "contact.html" && !isLoggedIn()) {
  // contact page is open to everyone, other pages need login
  window.location.href = "index.html";
} else {
  startPage();
}

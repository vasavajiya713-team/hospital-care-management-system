<?php
require 'db.php';
header('Content-Type: application/json');
function out($d, $code = 200) { http_response_code($code); echo json_encode($d); exit; }
function fail($m, $code = 400) { out(['error' => $m], $code); }
$in = json_decode(file_get_contents('php://input'), true) ?: $_GET;
$a = $_GET['action'] ?? '';
$v = fn($k) => trim((string)($in[$k] ?? ''));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$post && !in_array($a, ['doctors','slots','mine'])) fail('Use POST.', 405);
function need() { if (($_SESSION['role'] ?? '') !== 'patient') fail('Please sign in again.', 401); return $_SESSION['uid']; }
function slots($doctor, $date) {
  $d = q('SELECT * FROM doctors WHERE doctor_name=?', [$doctor]);
  $t = strtotime($date);
  if (!$d || !$t || $date < date('Y-m-d') || !in_array(date('w', $t), explode(',', $d[0]['days']))) return [];
  $taken = array_column(q("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status<>'Cancelled'", [$d[0]['doctor_id'], $date]), 'appointment_time');
  $list = [];
  for ($s = strtotime("$date {$d[0]['start_time']}"), $end = strtotime("$date {$d[0]['end_time']}"); $s < $end; $s += 3600)
    if ($s > time() && !in_array(date('h:i A', $s), $taken)) $list[] = date('h:i A', $s);
  return $list;
}

if ($a === 'doctors') out(q('SELECT doctor_name,department,qualification,experience_years,days,start_time,end_time FROM doctors ORDER BY doctor_id'));
if ($a === 'slots') out(slots($v('doctor'), $v('date')));

if ($a === 'register' || $a === 'login') {
  $email = strtolower($v('email')); $pass = (string)($in['password'] ?? '');
  if ($a === 'register') {
    if (strlen($v('name')) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) fail('Enter your name, a valid email and a password of 6+ characters.');
    if (q('SELECT 1 FROM users WHERE email=?', [$email])) fail('This email is already registered.');
    q('INSERT INTO users (email,password,name) VALUES (?,?,?)', [$email, password_hash($pass, PASSWORD_DEFAULT), $v('name')]);
  }
  $u = q("SELECT * FROM users WHERE email=? AND role='patient'", [$email]);
  if (!$u || !password_verify($pass, $u[0]['password'])) fail('Incorrect email or password.');
  session_regenerate_id(true);
  $_SESSION['uid'] = $u[0]['user_id']; $_SESSION['role'] = 'patient';
  out(['ok' => true]);
}
if ($a === 'logout') { session_destroy(); out(['ok' => true]); }

if ($a === 'book') {
  $uid = need(); $doc = $v('doctor'); $date = $v('date'); $time = $v('time'); $age = (int)$v('age');
  if (strlen($v('name')) < 3 || $age < 1 || $age > 120 || !preg_match('/^\d{10}$/', $v('phone'))) fail('Please check the patient details.');
  if (!in_array($time, slots($doc, $date))) fail('This time slot is not available. Please choose another one.');
  $d = q('SELECT doctor_id FROM doctors WHERE doctor_name=?', [$doc])[0];
  try {
    q('INSERT INTO appointments (user_id,doctor_id,patient_name,age,gender,phone,appointment_date,appointment_time,reason) VALUES (?,?,?,?,?,?,?,?,?)',
      [$uid, $d['doctor_id'], $v('name'), $age, $v('gender'), $v('phone'), $date, $time, $v('reason')]);
  } catch (mysqli_sql_exception $x) { fail('This time slot was just booked. Please choose another one.'); }
  $ref = 'CC'.str_pad($db->insert_id, 6, '0', STR_PAD_LEFT);
  $email = q('SELECT email FROM users WHERE user_id=?', [$uid])[0]['email'];
  $sent = send_mail($email, "Appointment confirmed ($ref)", "Dear {$v('name')},\n\nYour appointment with $doc is confirmed for $date at $time.\nReference: $ref\n\nCityCare Hospital");
  out(['ref' => $ref, 'emailed' => $sent]);
}
if ($a === 'mine') {
  $uid = need();
  out(q("SELECT a.appointment_id id, CONCAT('CC',LPAD(a.appointment_id,6,'0')) ref, patient_name, doctor_name doctor, department, appointment_date date, appointment_time time, status
    FROM appointments a JOIN doctors d USING(doctor_id) WHERE a.user_id=? ORDER BY a.appointment_id DESC", [$uid]));
}
if ($a === 'cancel') {
  q("UPDATE appointments SET status='Cancelled' WHERE appointment_id=? AND user_id=? AND status='Confirmed'", [$v('id'), need()]);
  out(['ok' => true]);
}
if ($a === 'contact') {
  if (strlen($v('name')) < 2 || !filter_var($v('email'), FILTER_VALIDATE_EMAIL) || $v('message') === '') fail('Please fill all fields correctly.');
  q('INSERT INTO messages (name,email,subject,message) VALUES (?,?,?,?)', [$v('name'), $v('email'), $v('subject'), $v('message')]);
  send_mail($cfg['admin_email'], 'Website message: '.$v('subject'), "From: {$v('name')} <{$v('email')}>\n\n{$v('message')}");
  out(['ok' => true]);
}
if ($a === 'feedback') {
  q('INSERT INTO feedback (name,rating,review,suggestion) VALUES (?,?,?,?)', [$v('name'), (int)$v('rating'), $v('review'), $v('suggestion')]);
  out(['ok' => true]);
}
fail('Unknown request.', 404);

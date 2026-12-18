<?php
require 'db.php';
// first run: create the admin account from config.php
if (!q("SELECT 1 FROM users WHERE role='admin'") && strlen($cfg['admin_setup_password']) >= 8)
  q("INSERT INTO users (email,password,name,role) VALUES (?,?,'Admin','admin')", [$cfg['admin_email'], password_hash($cfg['admin_setup_password'], PASSWORD_DEFAULT)]);
$token = $_SESSION['token'] ??= bin2hex(random_bytes(16));
$msg = '';
$role = $_SESSION['role'] ?? '';

function make_login($email, $pass, $name) {
  global $db;
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) throw new Exception('Enter a valid email and a password of 6+ characters.');
  if (q('SELECT 1 FROM users WHERE email=?', [$email])) throw new Exception('This email is already used.');
  q("INSERT INTO users (email,password,name,role) VALUES (?,?,?,'doctor')", [$email, password_hash($pass, PASSWORD_DEFAULT), $name]);
  return $db->insert_id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($token, $_POST['token'] ?? '')) {
  $p = $_POST; $do = $p['do'] ?? '';
  try {
    if ($do === 'login') {
      $u = q("SELECT * FROM users WHERE email=? AND role IN ('admin','doctor')", [strtolower(trim($p['email']))]);
      if (!$u || !password_verify($p['password'], $u[0]['password'])) throw new Exception('Incorrect email or password.');
      session_regenerate_id(true);
      $_SESSION['uid'] = $u[0]['user_id']; $_SESSION['role'] = $role = $u[0]['role'];
    } elseif ($do === 'logout') {
      session_destroy(); header('Location: panel.php'); exit;
    } elseif ($do === 'add' && $role === 'admin') {
      $name = trim($p['name']); $days = implode(',', array_map('intval', $p['days'] ?? []));
      if ($name === '' || $days === '' || $p['start'] >= $p['end']) throw new Exception('Fill the name, working days and correct timings.');
      if (q('SELECT 1 FROM doctors WHERE doctor_name=?', [$name])) throw new Exception('This doctor already exists.');
      $id = make_login(strtolower(trim($p['email'])), $p['password'], $name);
      q('INSERT INTO doctors (user_id,doctor_name,department,qualification,experience_years,days,start_time,end_time) VALUES (?,?,?,?,?,?,?,?)',
        [$id, $name, $p['department'], trim($p['qualification']), (int)$p['experience'], $days, $p['start'], $p['end']]);
      $msg = 'Doctor added.';
    } elseif ($do === 'setlogin' && $role === 'admin') {
      $d = q('SELECT * FROM doctors WHERE doctor_id=? AND user_id IS NULL', [$p['id']]);
      if ($d) q('UPDATE doctors SET user_id=? WHERE doctor_id=?', [make_login(strtolower(trim($p['email'])), $p['password'], $d[0]['doctor_name']), $p['id']]);
      $msg = 'Login created.';
    } elseif ($do === 'status' && in_array($p['status'], ['Confirmed','Completed','Cancelled']) && ($role === 'admin' || $role === 'doctor')) {
      $sql = 'UPDATE appointments a JOIN doctors d USING(doctor_id) SET a.status=? WHERE a.appointment_id=?';
      $args = [$p['status'], $p['id']];
      if ($role === 'doctor') { $sql .= ' AND d.user_id=?'; $args[] = $_SESSION['uid']; }
      q($sql, $args);
      $msg = 'Status updated.';
    }
  } catch (mysqli_sql_exception $x) { $msg = 'Could not save. That time slot may already be taken.'; }
  catch (Exception $x) { $msg = $x->getMessage(); }
}
function start($do) { global $token; return "<form method='post'><input type='hidden' name='token' value='$token'><input type='hidden' name='do' value='$do'>"; }
function table($head, $rows) {
  echo '<div class="scroll"><table><tr><th>'.implode('</th><th>', $head).'</th></tr>';
  foreach ($rows as $r) echo '<tr><td>'.implode('</td><td>', $r).'</td></tr>';
  if (!$rows) echo '<tr><td colspan="'.count($head).'">Nothing yet.</td></tr>';
  echo '</table></div>';
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>CityCare Hospital | Staff Portal</title><link rel="stylesheet" href="css/style.css">
<style>body{background:#f3f7f8}.wrap{max-width:1100px;margin:auto;padding:24px 16px}.card{background:#fff;border:1px solid #dbe7ea;border-radius:15px;padding:20px;margin-bottom:18px}.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px;border-top:1px solid #edf1f3;font-size:.9rem}input,select{margin:4px 0;padding:9px}.days label{display:inline-block;margin-right:12px}.days input{width:auto}</style></head>
<body><main class="wrap"><h1>CityCare Staff Portal</h1><p><b><?= e($msg) ?></b></p>
<?php if ($role !== 'admin' && $role !== 'doctor'): ?>
<style>
body{min-height:100vh;display:grid;place-items:center}.wrap{width:100%}.wrap>h1,.wrap>p:empty,.wrap>p:has(b:empty){display:none}
.wrap>p{text-align:center;color:#b42318}
.login{max-width:900px;margin:auto;display:grid;grid-template-columns:1fr 1fr;background:#fff;border-radius:24px;overflow:hidden;box-shadow:0 24px 70px rgba(25,67,77,.14)}
.side{padding:48px 40px;background:linear-gradient(145deg,#123f49,#176b70);display:flex;flex-direction:column;justify-content:space-between;gap:40px;color:#d0e6e5}
.side h2{color:#fff;font-size:2rem;line-height:1.2;margin:0 0 12px}.side b{color:#fff;font-size:1.2rem}
.box{padding:52px 40px}.box h2{margin:0 0 6px}.box label{display:block;margin-top:18px;font-weight:700;font-size:.85rem}
.box input{display:block;width:100%;box-sizing:border-box;height:48px;padding:0 14px;border:1px solid #dce6e8;border-radius:10px;font:inherit}
.box button{width:100%;justify-content:center;margin-top:24px}.box a{display:inline-block;margin-top:20px}
@media(max-width:700px){.login{grid-template-columns:1fr}.side,.box{padding:30px}}
</style>
<div class="login"><section class="side"><b>+ CityCare Hospital</b><div><h2>Care starts with better management.</h2><p>For hospital administrators and doctors.</p></div><small>Staff Portal</small></section>
<section class="box"><h2>Welcome back</h2><p>Sign in to open your dashboard.</p><?= start('login') ?>
<label for="em">Email</label><input id="em" name="email" type="email" placeholder="Enter your email" required>
<label for="pw">Password</label><input id="pw" name="password" type="password" placeholder="Enter your password" required>
<button class="btn btn-primary">Sign in</button></form><a href="index.html">&larr; Back to website</a></section></div>
<?php else:
  echo start('logout').'<button class="btn btn-small">Sign out</button></form>';
  $sql = 'SELECT a.*, d.doctor_name, d.department FROM appointments a JOIN doctors d USING(doctor_id)';
  $list = $role === 'admin' ? q("$sql ORDER BY appointment_date DESC") : q("$sql WHERE d.user_id=? ORDER BY appointment_date DESC", [$_SESSION['uid']]);
  if ($role === 'doctor') {
    $me = q('SELECT * FROM doctors WHERE user_id=?', [$_SESSION['uid']])[0];
    echo '<div class="card"><h2>'.e($me['doctor_name']).'</h2><p>'.e($me['department'].' · '.$me['qualification'].' · '.substr($me['start_time'],0,5).' to '.substr($me['end_time'],0,5)).'</p></div>';
  }
  echo '<div class="card"><h2>Appointments</h2>';
  table(['Ref','Patient','Phone','Doctor','Date and time','Reason','Status'], array_map(function ($a) {
    $sel = start('status')."<input type='hidden' name='id' value='{$a['appointment_id']}'><select name='status' onchange='this.form.submit()'>";
    foreach (['Confirmed','Completed','Cancelled'] as $s) $sel .= '<option'.($s === $a['status'] ? ' selected' : '').">$s</option>";
    return ['CC'.str_pad($a['appointment_id'], 6, '0', STR_PAD_LEFT), e("{$a['patient_name']} ({$a['age']}, {$a['gender']})"), e($a['phone']), e($a['doctor_name']),
      e($a['appointment_date'].' '.$a['appointment_time']), e($a['reason']), $sel.'</select></form>'];
  }, $list));
  echo '</div>';
  if ($role === 'admin'): ?>
<div class="card"><h2>Add a doctor</h2><?= start('add') ?>
<input name="name" placeholder="Name (Dr. ...)" required>
<select name="department"><option>Cardiology</option><option>Neurology</option><option>Orthopedics</option><option>Pediatrics</option><option>Dermatology</option><option>General Medicine</option></select>
<input name="qualification" placeholder="Qualification"><input name="experience" type="number" min="0" placeholder="Experience (years)">
<div class="days"><?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $i => $d) echo "<label><input type='checkbox' name='days[]' value='$i'> $d</label>"; ?></div>
From <input name="start" type="time" required> To <input name="end" type="time" required>
<input name="email" type="email" placeholder="Doctor login email" required><input name="password" type="password" placeholder="Doctor password" required>
<button class="btn btn-primary">Add doctor</button></form></div>
<div class="card"><h2>Doctors</h2><?php
  table(['Name','Department','Login'], array_map(fn($d) => [e($d['doctor_name']), e($d['department']), $d['user_id'] ? e($d['email']) :
    start('setlogin')."<input type='hidden' name='id' value='{$d['doctor_id']}'><input name='email' type='email' placeholder='Email' required> <input name='password' type='password' placeholder='Password' required> <button class='btn btn-small'>Create</button></form>"],
    q('SELECT d.*, u.email FROM doctors d LEFT JOIN users u USING(user_id)'))); ?></div>
<div class="card"><h2>Contact messages</h2><?php table(['Name','Email','Subject','Message'], array_map(fn($m) => [e($m['name']), e($m['email']), e($m['subject']), e($m['message'])], q('SELECT * FROM messages ORDER BY id DESC'))); ?></div>
<div class="card"><h2>Feedback</h2><?php table(['Name','Rating','Review','Suggestion'], array_map(fn($f) => [e($f['name']), e($f['rating']), e($f['review']), e($f['suggestion'])], q('SELECT * FROM feedback ORDER BY id DESC'))); ?></div>
<?php endif; endif; ?>
</main></body></html>

<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config.php';

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data);
    exit;
}
function input(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : $_POST;
}
function require_login(): int {
    if (empty($_SESSION['user_id'])) respond(['success'=>false,'message'=>'Please sign in again.'], 401);
    return (int)$_SESSION['user_id'];
}
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    if ($action === 'session' && $method === 'GET') {
        respond(['success'=>true, 'user'=>isset($_SESSION['user_id']) ? ['id'=>$_SESSION['user_id'],'email'=>$_SESSION['email'],'role'=>$_SESSION['role']] : null]);
    }
    if ($action === 'login' && $method === 'POST') {
        $d = input();
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $password = (string)($d['password'] ?? '');
        $stmt = $pdo->prepare('SELECT user_id,email,password,role FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) respond(['success'=>false,'message'=>'Incorrect email or password.'], 401);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        respond(['success'=>true,'user'=>['email'=>$user['email'],'role'=>$user['role']]]);
    }
    if ($action === 'logout' && $method === 'POST') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        respond(['success'=>true]);
    }
    if ($action === 'appointments' && $method === 'GET') {
        $uid = require_login();
        $stmt = $pdo->prepare('SELECT a.appointment_id,a.appointment_date,a.appointment_time,a.reason,a.booking_status AS status,p.patient_name AS patientName,p.age,p.gender,p.phone,d.doctor_name AS doctor,dep.department_name AS department FROM appointments a JOIN patients p ON p.patient_id=a.patient_id JOIN doctors d ON d.doctor_id=a.doctor_id JOIN departments dep ON dep.department_id=a.department_id WHERE p.user_id=? ORDER BY a.appointment_date DESC,a.appointment_id DESC');
        $stmt->execute([$uid]);
        respond(['success'=>true,'appointments'=>$stmt->fetchAll()]);
    }
    if ($action === 'appointments' && $method === 'POST') {
        $uid = require_login(); $d = input();
        $name = trim((string)($d['patientName'] ?? '')); $age = (int)($d['age'] ?? 0);
        $gender = trim((string)($d['gender'] ?? '')); $phone = trim((string)($d['phone'] ?? ''));
        $department = trim((string)($d['department'] ?? '')); $doctor = trim((string)($d['doctor'] ?? ''));
        $date = (string)($d['date'] ?? ''); $time = trim((string)($d['time'] ?? ''));
        if (mb_strlen($name)<3 || $age<1 || $age>120 || !in_array($gender,['Female','Male','Other'],true) || !preg_match('/^\d{10}$/',$phone) || !$department || !$doctor || !$date || !$time) respond(['success'=>false,'message'=>'Please complete all required fields correctly.'],422);
        if ($date < date('Y-m-d')) respond(['success'=>false,'message'=>'Appointment date cannot be in the past.'],422);
        $dep = $pdo->prepare('SELECT department_id FROM departments WHERE department_name=?'); $dep->execute([$department]); $depId=$dep->fetchColumn();
        $doc = $pdo->prepare('SELECT doctor_id FROM doctors WHERE doctor_name=? AND department_id=?'); $doc->execute([$doctor,$depId]); $docId=$doc->fetchColumn();
        if (!$depId || !$docId) respond(['success'=>false,'message'=>'Invalid department or doctor selection.'],422);
        try {
            $pdo->beginTransaction();
            $p = $pdo->prepare('INSERT INTO patients (user_id,patient_name,age,gender,phone,email) VALUES (?,?,?,?,?,?)');
            $p->execute([$uid,$name,$age,$gender,$phone,$_SESSION['email']]); $patientId=(int)$pdo->lastInsertId();
            $a = $pdo->prepare("INSERT INTO appointments (patient_id,doctor_id,department_id,appointment_date,appointment_time,reason,booking_status) VALUES (?,?,?,?,?,?,'Confirmed')");
            $a->execute([$patientId,$docId,$depId,$date,$time,trim((string)($d['reason'] ?? ''))]);
            $id=(int)$pdo->lastInsertId(); $pdo->commit();
            respond(['success'=>true,'reference'=>'CC'.str_pad((string)$id,6,'0',STR_PAD_LEFT)]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode()==='23000') respond(['success'=>false,'message'=>'That doctor’s time slot has already been booked. Please choose another.'],409);
            throw $e;
        }
    }
    if ($action === 'cancel' && $method === 'POST') {
        $uid=require_login(); $d=input(); $id=(int)($d['id'] ?? 0);
        $stmt=$pdo->prepare("UPDATE appointments a JOIN patients p ON p.patient_id=a.patient_id SET a.booking_status='Cancelled' WHERE a.appointment_id=? AND p.user_id=? AND a.booking_status='Confirmed'");
        $stmt->execute([$id,$uid]);
        respond(['success'=>$stmt->rowCount()===1,'message'=>'Appointment cancelled.']);
    }
    if ($action === 'contact' && $method === 'POST') {
        $d=input(); $name=trim((string)($d['name']??'')); $email=trim((string)($d['email']??'')); $subject=trim((string)($d['subject']??'')); $message=trim((string)($d['message']??''));
        if (mb_strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$subject || mb_strlen($message)<10) respond(['success'=>false,'message'=>'Please check the form fields and try again.'],422);
        $s=$pdo->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)'); $s->execute([$name,$email,$subject,$message]);
        respond(['success'=>true,'message'=>'Your message has been sent. Thank you.']);
    }
    if ($action === 'feedback' && $method === 'POST') {
        $d=input(); $name=trim((string)($d['name']??'')); $rating=(int)($d['rating']??0); $review=trim((string)($d['review']??'')); $suggestion=trim((string)($d['suggestion']??''));
        if (mb_strlen($name)<2 || $rating<1 || $rating>5 || mb_strlen($review)<5) respond(['success'=>false,'message'=>'Please complete the feedback form correctly.'],422);
        $s=$pdo->prepare('INSERT INTO feedback (patient_name,rating,review,suggestion) VALUES (?,?,?,?)'); $s->execute([$name,$rating,$review,$suggestion]);
        respond(['success'=>true,'message'=>'Thank you for your feedback!']);
    }
    respond(['success'=>false,'message'=>'Unknown API action.'],404);
} catch (Throwable $e) {
    error_log($e->__toString());
    respond(['success'=>false,'message'=>'A server error occurred. Check the XAMPP Apache and MySQL services and database setup.'],500);
}

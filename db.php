<?php
$cfg = require __DIR__.'/config.php';
date_default_timezone_set('Asia/Kolkata');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name']);
$db->set_charset('utf8mb4');

function q($sql, $p = []) {
  global $db;
  $s = $db->prepare($sql);
  if ($p) $s->bind_param(str_repeat('s', count($p)), ...$p);
  $s->execute();
  $r = $s->get_result();
  return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
function e($t) { return htmlspecialchars((string)$t, ENT_QUOTES); }

// Small Gmail SMTP sender (port 587 + TLS). Returns false if it fails.
function send_mail($to, $subject, $body) {
  global $cfg;
  if (!$cfg['mail_pass'] || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
  $f = @stream_socket_client('tcp://smtp.gmail.com:587', $n, $m, 15);
  if (!$f) return false;
  stream_set_timeout($f, 15);
  $say = function ($cmd, $ok) use ($f) {
    if ($cmd !== null) fwrite($f, $cmd."\r\n");
    do { $line = fgets($f, 515); } while ($line && isset($line[3]) && $line[3] === '-');
    if (!$line || strpos($line, $ok) !== 0) throw new Exception('SMTP');
  };
  try {
    $say(null, '220'); $say('EHLO localhost', '250'); $say('STARTTLS', '220');
    if (!stream_socket_enable_crypto($f, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return false;
    $say('EHLO localhost', '250'); $say('AUTH LOGIN', '334');
    $say(base64_encode($cfg['mail_user']), '334'); $say(base64_encode($cfg['mail_pass']), '235');
    $say("MAIL FROM:<{$cfg['mail_user']}>", '250'); $say("RCPT TO:<$to>", '250'); $say('DATA', '354');
    $head = "From: CityCare Hospital <{$cfg['mail_user']}>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?".base64_encode($subject)
      ."?=\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
    $say($head."\r\n".chunk_split(base64_encode($body)).'.', '250');
    fwrite($f, "QUIT\r\n");
    return true;
  } catch (Exception $x) { return false; }
}

<?php
session_start();
date_default_timezone_set('Asia/Dhaka');
try {
    $db = new PDO('mysql:host=localhost;dbname=database1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->exec("SET time_zone = '+06:00'");
} catch (PDOException $e) { http_response_code(503); exit('Database unavailable. Start MySQL and import database.sql.'); }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function q($sql,$args=[]) { global $db; $s=$db->prepare($sql); $s->execute($args); return $s; }
function go($page='home') { header('Location: index.php?page='.$page); exit; }
function flash($message,$page='home') { $_SESSION['flash']=$message; go($page); }
function token() { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$user = isset($_SESSION['uid']) ? q('SELECT id,name,email,role FROM users WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC) : false;
$admin = $user && $user['role']==='admin';

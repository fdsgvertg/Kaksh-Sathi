<?php
session_start();
require 'db_connect.php';
if(!isset($_SESSION['user_id'], $_POST['post_id'], $_POST['comment'])) exit;

$post_id = (int)$_POST['post_id'];
$user_id = $_SESSION['user_id'];
$comment = trim($_POST['comment']);

if($comment==='') exit;

$stmt = $conn->prepare("INSERT INTO teacher_guidance_comments (post_id,user_id,comment) VALUES (?,?,?)");
$stmt->bind_param("iis",$post_id,$user_id,$comment);
$stmt->execute();

// Return commenter's name
$user = $conn->prepare("SELECT name FROM users WHERE id=?");
$user->bind_param("i",$user_id);
$user->execute();
$name = $user->get_result()->fetch_assoc()['name'];

echo json_encode(['success'=>true,'user_name'=>$name]);

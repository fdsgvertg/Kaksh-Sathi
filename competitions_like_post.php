<?php
session_start();
require 'db_connect.php';
if(!isset($_SESSION['user_id'], $_GET['id'])) exit;

$post_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Toggle like
$stmt = $conn->prepare("SELECT * FROM competitions_likes WHERE post_id=? AND user_id=?");
$stmt->bind_param("ii",$post_id,$user_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows>0){
    $del = $conn->prepare("DELETE FROM competitions_likes WHERE post_id=? AND user_id=?");
    $del->bind_param("ii",$post_id,$user_id);
    $del->execute();
} else {
    $ins = $conn->prepare("INSERT INTO competitions_likes (post_id,user_id) VALUES (?,?)");
    $ins->bind_param("ii",$post_id,$user_id);
    $ins->execute();
}

// Count likes
$countStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM competitions_likes WHERE post_id=?");
$countStmt->bind_param("i",$post_id);
$countStmt->execute();
$count = $countStmt->get_result()->fetch_assoc()['cnt'];

echo json_encode(['success'=>true,'count'=>$count]);

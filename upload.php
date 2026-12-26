<?php
require 'includes/db.php';
header('Content-Type: application/json; charset=utf-8');
function upload_fail($code,$message){http_response_code($code);echo json_encode(['error'=>$message]);exit;}
if (!isset($_SESSION['user_id'])) upload_fail(403,'Sign in required');
if ($_SERVER['REQUEST_METHOD']!=='POST') upload_fail(405,'Method not allowed');
$token=$_POST['csrf']??null;
if (!is_string($token)||empty($_SESSION['post_csrf'])||!hash_equals($_SESSION['post_csrf'],$token))upload_fail(403,'Invalid session token');
$userId=(int)$_SESSION['user_id'];
$file=$_FILES['profile_image']??null;
if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)upload_fail(400,'Please select an image.');
$tmp=$file['tmp_name']??'';
$size=(int)($file['size']??0);
if(!is_string($tmp)||!is_uploaded_file($tmp)||$size<=0||$size>5242880)upload_fail(400,'Image must be under 5 MB.');
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif'];
$dimensions=@getimagesize($tmp);
if(!isset($allowed[$mime])||!$dimensions||$dimensions[0]*$dimensions[1]>25000000)upload_fail(400,'Invalid image.');
$dir=__DIR__.'/uploads/';
$name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
if(!move_uploaded_file($tmp,$dir.$name))upload_fail(500,'Could not save picture.');
$stmt=$conn->prepare('UPDATE users SET profile_image=? WHERE id=?');
$stmt->bind_param('si',$name,$userId);
if(!$stmt->execute()){ @unlink($dir.$name);upload_fail(500,'Could not update profile.');}
echo json_encode(['success'=>true]);

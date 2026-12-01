<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
if(empty($_SESSION['user_id'])){echo json_encode(['logged_in'=>false]);exit;}
foreach(read_json('users.json',[]) as $u){
 if(($u['id']??'')===$_SESSION['user_id']&&($u['status']??'active')==='active'){
  echo json_encode(['logged_in'=>true,'name'=>(string)($u['name']??'Member'),'avatar'=>(string)($u['avatar']??''),'dashboard'=>'/control/user-dashboard.php']);exit;
 }
}
unset($_SESSION['user_id'],$_SESSION['user_email'],$_SESSION['user_name']);
echo json_encode(['logged_in'=>false]);

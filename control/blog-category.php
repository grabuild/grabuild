<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['ok'=>false,'error'=>'Method not allowed']);exit;}
$data=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($data)||!isset($data['csrf'],$_SESSION['csrf'])||!hash_equals((string)$_SESSION['csrf'],(string)$data['csrf'])){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Session expired. Reload the page.']);exit;}
$name=trim((string)($data['name']??''));if($name===''||strlen($name)>60){http_response_code(422);echo json_encode(['ok'=>false,'error'=>'Category name must be 1–60 characters.']);exit;}
$categories=read_json('categories.json',['SEO Guides','Technical SEO','Local SEO','Business']);
foreach($categories as $cat)if(mb_strtolower((string)$cat)===mb_strtolower($name)){echo json_encode(['ok'=>true,'name'=>(string)$cat,'exists'=>true]);exit;}
$categories[]=$name;if(!write_json('categories.json',$categories)){http_response_code(500);echo json_encode(['ok'=>false,'error'=>'Could not save category.']);exit;}
echo json_encode(['ok'=>true,'name'=>$name]);

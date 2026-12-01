<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['ok'=>false,'error'=>'Method not allowed']);exit;}
$data=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($data)||!isset($data['csrf'],$_SESSION['csrf'])||!hash_equals((string)$_SESSION['csrf'],(string)$data['csrf'])){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Session expired. Reload the page.']);exit;}
$title=trim((string)($data['title']??''));$slug=strtolower(trim((string)($data['slug']??'')));$slug=preg_replace('/[^a-z0-9-]+/','-',$slug)??'';$slug=trim(preg_replace('/-+/','-',$slug)??'','-');
$body=(string)($data['body']??'');$key=trim((string)($data['draft_key']??''));
if($key===''||$slug===''||($title===''&&trim(strip_tags($body))==='')){echo json_encode(['ok'=>true,'skipped'=>true]);exit;}
if(strlen($title)>180||strlen($body)>150000){http_response_code(413);echo json_encode(['ok'=>false,'error'=>'Draft is too large.']);exit;}
$drafts=read_json('drafts.json',[]);$existing=null;
foreach($drafts as $p)if(($p['draft_key']??'')===$key){$existing=$p;break;}
foreach($posts as $p)if(($p['slug']??'')===$slug&&($p['draft_key']??'')!==$key){$slug.='-'.substr(hash('sha256',$key),0,5);break;}
$allCats=read_json('categories.json',['SEO Guides','Technical SEO','Local SEO','Business']);
$cats=array_values(array_intersect(array_map('strval',(array)($data['categories']??[])),array_map('strval',$allCats)));
$tags=array_values(array_unique(array_filter(array_map('trim',(array)($data['tags']??[])))));
$record=['slug'=>$slug,'draft_key'=>$key,'original_slug'=>trim((string)($data['original_slug']??'')),'title'=>$title!==''?$title:'Untitled draft','excerpt'=>trim((string)($data['excerpt']??'')),'categories'=>$cats,'category'=>$cats[0]??'','tags'=>$tags,'body'=>$body,'featured_image'=>trim((string)($data['featured_image']??'')),'featured_image_alt'=>trim((string)($data['featured_image_alt']??'')),'seo_title'=>trim((string)($data['seo_title']??'')),'meta_description'=>trim((string)($data['meta_description']??'')),'canonical'=>trim((string)($data['canonical']??'')),'published'=>false,'date'=>$existing['date']??gmdate('Y-m-d'),'updated_at'=>gmdate('c')];
if($existing)$drafts=array_values(array_filter($drafts,fn($p)=>($p['draft_key']??'')!==$key));
array_unshift($drafts,$record);
if(!write_json('drafts.json',$drafts)){http_response_code(500);echo json_encode(['ok'=>false,'error'=>'Could not save draft.']);exit;}
echo json_encode(['ok'=>true,'slug'=>$slug]);

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }
$users=read_json('users.json',[]); $idx=null;
foreach($users as $i=>$u) if(($u['id']??'')===$_SESSION['user_id']){$idx=$i;break;}
if($idx===null || ($users[$idx]['status']??'active')!=='active'){unset($_SESSION['user_id'],$_SESSION['user_email'],$_SESSION['user_name']);header('Location: user-login.php');exit;}
$current=$users[$idx]; $error=''; $notice=isset($_GET['updated'])?'Your profile has been updated.':'';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_valid()) $error='Your session expired. Please reload and try again.';
 else{
  $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $website=trim((string)($_POST['website']??'')); $old=(string)($current['website']??'');
  $cp=(string)($_POST['current_password']??''); $np=(string)($_POST['new_password']??''); $confirm=(string)($_POST['confirm_password']??'');
  if(!password_verify($cp,(string)($current['password_hash']??'')))$error='Your current password is incorrect.';
  elseif($name===''||strlen($name)>100)$error='Enter a valid name.';
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)$error='Enter a valid email address.';
  elseif($website!==''&&(!filter_var($website,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($website,PHP_URL_SCHEME)),['http','https'],true)||strlen($website)>500))$error='Enter a valid website URL starting with https:// or http://.';
  else{
   foreach($users as $j=>$other)if($j!==$idx&&strtolower((string)($other['email']??''))===$email){$error='That email address is already in use.';break;}
   if($error===''&&$np!==''){if(strlen($np)<8||strlen($np)>12)$error='Your new password must be 8–12 characters.';elseif($np!==$confirm)$error='The new passwords do not match.';}
   $avatarPath='';
   if($error===''&&isset($_FILES['avatar'])&&(int)($_FILES['avatar']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
    $f=$_FILES['avatar']; if((int)$f['error']!==UPLOAD_ERR_OK||(int)$f['size']>2097152)$error='Choose an image smaller than 2 MB.';
    else{$info=@getimagesize($f['tmp_name']);$mime=$info['mime']??'';$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
     if(!$info||!isset($ext[$mime]))$error='Only JPG, PNG or WebP images are accepted.';
     else{$dir=__DIR__.'/uploads/avatars';if(!is_dir($dir)&&!@mkdir($dir,0755,true))$error='Profile image folder could not be created.';
      elseif(!is_file($dir.'/.htaccess'))@file_put_contents($dir.'/.htaccess',"Options -Indexes\n<FilesMatch \"\\.(php[0-9]?|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\n");
      if($error===''){$avatarPath='uploads/avatars/'.bin2hex(random_bytes(16)).'.'.$ext[$mime];if(!move_uploaded_file($f['tmp_name'],__DIR__.'/'.$avatarPath)){$avatarPath='';$error='Could not save your profile photo.';}}
     }
    }
   }
   if($error===''){
    $users[$idx]['name']=$name;$users[$idx]['email']=$email;$users[$idx]['website']=$website;
    if($website!==$old)$users[$idx]['website_approved']=false;
    if($avatarPath!=='')$users[$idx]['avatar']=$avatarPath;
    if($np!=='')$users[$idx]['password_hash']=password_hash($np,PASSWORD_DEFAULT);
    if(write_json('users.json',$users)){session_regenerate_id(true);$_SESSION['user_id']=(string)$users[$idx]['id'];$_SESSION['user_name']=$name;$_SESSION['user_email']=$email;header('Location: account.php?updated=1');exit;}
    $error='Could not save your profile. Please try again.';
   }
  }
 }
 $current=$users[$idx];
}
$avatar=(string)($current['avatar']??'');$website=(string)($current['website']??'');$approved=!empty($current['website_approved']);
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>My Profile | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261203">
<style>
.profile-wrap{max-width:760px;margin:25px auto;background:#fff;border:1px solid #eceaf0;border-radius:22px;padding:clamp(18px,3vw,32px);box-shadow:0 12px 35px #302a4a0b}
.profile-wrap label{display:block;margin:16px 0 7px;font-weight:700;font-size:13px;color:#343348}.profile-wrap input{width:100%;min-height:46px;border:1px solid #dedbe5;border-radius:11px;padding:11px 13px;font:inherit}.profile-wrap input:focus{outline:3px solid #f47f9625;border-color:#f47f96}
.profile-photo{width:100px;height:100px;border-radius:50%;overflow:hidden;display:grid;place-items:center;background:linear-gradient(135deg,#f8b1b8,#b9a9e8);color:white;font-size:36px;font-weight:800}.profile-photo img{width:100%;height:100%;object-fit:cover}.profile-hint{font-size:12px;color:#77798b;line-height:1.6}.profile-state{margin-top:12px;padding:13px;border-radius:12px;background:#f7f4fb;color:#625b79;font-size:12px;line-height:1.6}.profile-wrap button{margin-top:20px}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MY ACCOUNT</p><nav><a href="user-dashboard.php">Overview</a><a href="my-audits.php">My Audits</a><a href="member-messages.php">Messages</a><a href="../audit/">Request Free Audit</a><a class="active" href="account.php">My Profile</a></nav><form method="post" action="user-logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">PROFILE SETTINGS</p><h1>My Profile</h1></div><a href="user-dashboard.php">Back to dashboard</a></header><section class="profile-wrap"><h2>Personal profile</h2><p class="muted">Add your photo and website. Your public profile can link back to your website after admin approval.</p>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif;?>
<div class="profile-photo"><?php if($avatar!==''):?><img src="<?=h($avatar)?>" alt="Profile photo"><?php else:?><?=h(strtoupper(substr((string)$current['name'],0,1)))?><?php endif;?></div>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label for="avatar">Profile photo</label><input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"><p class="profile-hint">JPG, PNG or WebP. Maximum 2 MB.</p>
<label for="name">Your name</label><input id="name" name="name" maxlength="100" required value="<?=h((string)$current['name'])?>">
<label for="email">Email address</label><input id="email" type="email" name="email" maxlength="190" required value="<?=h((string)$current['email'])?>">
<label for="website">Your website (optional)</label><input id="website" type="url" name="website" maxlength="500" placeholder="https://example.com" value="<?=h($website)?>">
<div class="profile-state"><?php if($website===''):?>Add a website to request a profile backlink.<?php elseif($approved):?>Your website link is approved and visible on your public profile.<br><a href="profile.php?u=<?=rawurlencode((string)$current['id'])?>" target="_blank" rel="noopener">View your public Grabuild profile</a><?php else:?>Your website is saved and waiting for admin approval.<?php endif;?></div>
<label for="current_password">Current password (required to save)</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password">
<label for="new_password">New password (optional, 8–12 characters)</label><input id="new_password" type="password" name="new_password" minlength="8" maxlength="12" autocomplete="new-password">
<label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" maxlength="12" autocomplete="new-password">
<button type="submit">Save profile</button></form></section></main></div></body></html>
<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) { header('Location: user-dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    else {
        $name = trim((string)($_POST['name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $honeypot = trim((string)($_POST['website'] ?? ''));
        if ($honeypot !== '') $error = 'Unable to process registration.';
        elseif ($name === '' || strlen($name) > 100) $error = 'Enter your name (up to 100 characters).';
        elseif (!preg_match('/^[A-Za-z0-9_-]{3,20}$/', $username)) $error = 'User ID must be 3–20 characters and use only letters, numbers, hyphens or underscores.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid email address.';
        elseif (strlen($password) < 8 || strlen($password) > 12) $error = 'Your password must be 8–12 characters long.';
        elseif ($password !== $confirm) $error = 'The passwords do not match.';
        else {
            $users = read_json('users.json', []);
            $exists = false;
            foreach ($users as $user) {
                if (strtolower((string)($user['email'] ?? '')) === $email) { $exists = true; break; }
                if (strtolower((string)($user['username'] ?? '')) === strtolower($username)) { $error = 'This User ID is already taken. Please choose another.'; break; }
            }
            if ($exists) $error = 'An account with this email already exists. Please sign in.';
            elseif ($error === '') {
                // Cloudflare supplies this code when the site is proxied through its network.
                // Store the country only; do not retain the visitor's full IP address.
                $countryCode = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
                $countryNames = [
                    'AU' => 'Australia', 'BD' => 'Bangladesh', 'CA' => 'Canada',
                    'DE' => 'Germany', 'FR' => 'France', 'IN' => 'India',
                    'IE' => 'Ireland', 'IT' => 'Italy', 'MY' => 'Malaysia',
                    'NP' => 'Nepal', 'NL' => 'Netherlands', 'NZ' => 'New Zealand',
                    'PK' => 'Pakistan', 'SG' => 'Singapore', 'LK' => 'Sri Lanka',
                    'AE' => 'United Arab Emirates', 'GB' => 'United Kingdom',
                    'US' => 'United States'
                ];
                if (!preg_match('/^[A-Z]{2}$/', $countryCode) || $countryCode === 'XX' || $countryCode === 'T1') {
                    $countryCode = '';
                    $countryName = 'Unknown';
                } else {
                    $countryName = $countryNames[$countryCode] ?? $countryCode;
                    if (!isset($countryNames[$countryCode]) && class_exists('Locale')) {
                        $localeName = Locale::getDisplayRegion('en_' . $countryCode, 'en');
                        if (is_string($localeName) && $localeName !== '' && $localeName !== $countryCode) {
                            $countryName = $localeName;
                        }
                    }
                }

                $users[] = [
                    'id' => bin2hex(random_bytes(16)),
                    'username' => $username,
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'user',
                    'status' => 'active',
                    'registration_country' => $countryName,
                    'registration_country_code' => $countryCode,
                    'created_at' => gmdate('c')
                ];
                if (write_json('users.json', $users)) {
                    require_once __DIR__ . '/includes/email.php';
                    grabuild_send_email(
                        $email,
                        'Welcome to Grabuild - Your Account Is Ready',
                        $name,
                        'ACCOUNT REGISTRATION',
                        'Welcome to Grabuild!',
                        'Your account has been created successfully. You can now sign in and manage your profile, SEO audits and dashboard activity.',
                        ['User ID' => $username, 'Registered email' => $email, 'Account status' => 'Active'],
                        'Open your dashboard',
                        'https://grabuild.com/control/user-dashboard.php',
                        'If you did not create this account, please contact support@grabuild.com.'
                    );
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = end($users)['id'];
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = $name;
                    unset($_SESSION['csrf']);
                    header('Location: user-dashboard.php');
                    exit;
                }
                $error = 'Could not create your account. Please try again later.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Create Account | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201">
<style>
.auth-card .field-status{display:block;min-height:20px;margin:5px 0 12px;font-size:13px}
.field-status.match{color:#168545}.field-status.no-match{color:#c43d4b}
.password-match{display:flex;align-items:center;gap:6px}
.password-match .tick{display:none;font-size:17px;font-weight:700}
.password-match.match .tick{display:inline;color:#168545}
.hp-field{position:absolute!important;left:-10000px!important;width:1px!important;height:1px!important;overflow:hidden!important}
</style>
</head>
<body class="auth-page">
<main class="auth-card">
<a class="brand" href="../">GRABUILD<span>.</span></a>
<p class="eyebrow">MEMBER ACCOUNT</p>
<h1>Create your account</h1>
<p class="muted">Register to access your Grabuild dashboard and account tools.</p>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<form method="post" autocomplete="on">
<input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<div class="hp-field" aria-hidden="true"><label>Leave this field empty</label><input name="website" tabindex="-1" autocomplete="off"></div>
<label for="username">User ID</label>
<input id="username" name="username" type="text" minlength="3" maxlength="20" pattern="[A-Za-z0-9_-]{3,20}" title="3–20 characters: letters, numbers, hyphens or underscores" required autocomplete="username" value="<?= h((string)($_POST['username'] ?? '')) ?>">
<label for="name">Your name</label>
<input id="name" name="name" maxlength="100" required autocomplete="name" value="<?= h((string)($_POST['name'] ?? '')) ?>">
<label for="email">Email address</label>
<input id="email" type="email" name="email" maxlength="190" required autocomplete="email" value="<?= h((string)($_POST['email'] ?? '')) ?>">
<label for="password">Password (8–12 characters)</label>
<input id="password" type="password" name="password" minlength="8" maxlength="12" required autocomplete="new-password">
<label for="confirm_password">Confirm password</label>
<input id="confirm_password" type="password" name="confirm_password" minlength="8" maxlength="12" required autocomplete="new-password">
<span id="password-status" class="field-status password-match" aria-live="polite"><span class="tick">✓</span><span class="status-text"></span></span>
<button type="submit">Create account</button>
</form>
<p class="small muted">Already registered? <a class="text-link" href="user-login.php">Sign in</a></p>
</main>
<script>
(function(){
 const password=document.getElementById('password');
 const confirm=document.getElementById('confirm_password');
 const status=document.getElementById('password-status');
 const text=status.querySelector('.status-text');
 function check(){
   status.classList.remove('match','no-match');
   if(!confirm.value){text.textContent='';return;}
   if(password.value===confirm.value){
     status.classList.add('match');
     text.textContent='Passwords match';
   }else{
     status.classList.add('no-match');
     text.textContent='Passwords do not match';
   }
 }
 password.addEventListener('input',check);
 confirm.addEventListener('input',check);
})();
</script>
</body>
</html>

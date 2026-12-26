<?php
require 'includes/db.php';
if(isset($_SESSION['user_id'])){header('Location: index.php');exit;}
if(empty($_SESSION['auth_csrf']))$_SESSION['auth_csrf']=bin2hex(random_bytes(32));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['auth_csrf'],$_POST['csrf']))$error='Session expired. Refresh and try again.';
  else{
    $email=trim((string)($_POST['email']??''));
    $password=(string)($_POST['password']??'');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)>1024)$error='Invalid email or password.';
    else{
      $stmt=$conn->prepare('SELECT id,password FROM users WHERE email=? LIMIT 1');
      $stmt->bind_param('s',$email);$stmt->execute();$user=$stmt->get_result()->fetch_assoc();
      if($user&&password_verify($password,$user['password'])){
        session_regenerate_id(true);
        $_SESSION['user_id']=(int)$user['id'];
        unset($_SESSION['auth_csrf']);
        header('Location: index.php');exit;
      }
      $error='Invalid email or password.';
    }
  }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Log in · Luma</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css"></head>
<body><main class="login-register-container"><div class="login-box">
<div class="social-wordmark" aria-label="Luma">luma<span>.</span></div>
<h1>Welcome back</h1><p style="color:#777">Log in to share your moments.</p>
<?php if($error): ?><p role="alert" style="color:#b42318"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['auth_csrf'],ENT_QUOTES,'UTF-8') ?>">
<label for="email">Email</label><input id="email" type="email" name="email" autocomplete="email" required>
<label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
<button type="submit">Log in</button>
</form><div class="form-divider"></div>
<p>New here? <a href="register.php">Create an account</a></p>
</div></main></body></html>
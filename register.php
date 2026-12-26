<?php
require 'includes/db.php';
if(isset($_SESSION['user_id'])){header('Location: index.php');exit;}
if(empty($_SESSION['auth_csrf']))$_SESSION['auth_csrf']=bin2hex(random_bytes(32));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['auth_csrf'],$_POST['csrf']))$error='Session expired. Refresh and try again.';
  else{
    $username=trim((string)($_POST['username']??''));
    $email=trim((string)($_POST['email']??''));
    $password=(string)($_POST['password']??'');
    if(!preg_match('/^[A-Za-z0-9._]{3,30}$/',$username))$error='Username must be 3–30 letters, numbers, dots or underscores.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)$error='Enter a valid email.';
    elseif(strlen($password)<8||strlen($password)>128)$error='Password must be 8–128 characters.';
    else{
      $hash=password_hash($password,PASSWORD_DEFAULT);
      $stmt=$conn->prepare('INSERT INTO users (username,email,password) VALUES (?,?,?)');
      $stmt->bind_param('sss',$username,$email,$hash);
      try{
        if($stmt->execute()){header('Location: login.php?registered=1');exit;}
        $error='Could not create account. Choose another username or email.';
      }catch(Throwable $e){$error='Could not create account. Choose another username or email.';}
    }
  }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign up · Luma</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/social.css">
<link rel="stylesheet" href="css/premium.css"></head>
<body><main class="login-register-container"><div class="register-box">
<div class="social-wordmark" aria-label="Luma">luma<span>.</span></div>
<h1>Capture your world</h1><p style="color:#777">Create an account to share photos and videos.</p>
<?php if($error): ?><p role="alert" style="color:#b42318"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['auth_csrf'],ENT_QUOTES,'UTF-8') ?>">
<label for="username">Username</label><input id="username" type="text" name="username" autocomplete="username" minlength="3" maxlength="30" pattern="[A-Za-z0-9._]+" required>
<label for="email">Email</label><input id="email" type="email" name="email" autocomplete="email" required>
<label for="password">Password (8+ characters)</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
<button type="submit">Create account</button>
</form><div class="form-divider"></div>
<p>Have an account? <a href="login.php">Log in</a></p>
</div></main></body></html>
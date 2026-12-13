<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */ require_once __DIR__ . '/../core/core.php';$err='';$emailInput=$_POST['email']??'';$email=is_string($emailInput)?strtolower(trim($emailInput)):'';$passwordInput=$_POST['password']??'';$password=is_string($passwordInput)?$passwordInput:'';$needsVerification=false;
if(!empty($_SESSION['auth_notice'])){$notice=$_SESSION['auth_notice'];unset($_SESSION['auth_notice']);}
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT id,name,email,password,role,email_verified,failed_login_attempts,login_locked_until,(login_locked_until>NOW()) AS lock_active,(login_locked_until IS NOT NULL AND login_locked_until<=NOW()) AS lock_expired FROM ck_users WHERE email=? FOR UPDATE');
 $s->execute([$email]);$u=$s->fetch();
 if(!$u){$pdo->commit();password_verify($password,'$2y$10$4lKfmYRYZMyrjNqOZrG5t.Cm5pIJZaPp9FcJ5samsSjEidN6LB8ne');$err='Incorrect email or password.';}
 elseif((int)$u['lock_active']===1){$pdo->commit();$err='Too many failed sign-in attempts. Try again in 30 minutes.';}
 elseif(password_verify($password,$u['password'])){
  if(!(int)$u['email_verified']){$pdo->commit();$needsVerification=true;$err='Verify your email address before signing in.';}
  else{$pdo->prepare('UPDATE ck_users SET failed_login_attempts=0,login_locked_until=NULL WHERE id=?')->execute([$u['id']]);$pdo->commit();session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
   header('Location: '.BASE_URL.($u['role']==='seller'?'/seller.php':($u['role']==='admin'?'/admin.php':'/index.php')));exit;}
 }else{
  $attempts=((int)$u['lock_expired']===1?0:(int)$u['failed_login_attempts'])+1;
  $pdo->prepare('UPDATE ck_users SET failed_login_attempts=?,login_locked_until=IF(? >= 5,DATE_ADD(NOW(),INTERVAL 30 MINUTE),NULL) WHERE id=?')->execute([$attempts,$attempts,$u['id']]);
  $pdo->commit();$err=$attempts>=5?'Too many failed sign-in attempts. Try again in 30 minutes.':'Incorrect email or password.';
 }}
head('Login');if(!empty($notice))echo '<div class="msg" role="status">'.e($notice).'</div>';if($err)echo '<div class="msg" role="alert">'.e($err).'</div>';
if($needsVerification)echo '<p><a href="'.e(BASE_URL.'/verify-email.php?email='.rawurlencode($email)).'">Enter your verification code or request a new one</a></p>';?>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>"><label for="login-email">Email address</label><input id="login-email" type="email" name="email" autocomplete="username" value="<?=e($email)?>" required><label for="login-password">Password</label><input id="login-password" type="password" name="password" autocomplete="current-password" required><p class="form-hint">Five incorrect passwords temporarily block sign-in for 30 minutes.</p><button type="submit">Sign in</button></form>
<?php foot();

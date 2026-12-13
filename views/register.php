<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */ require_once __DIR__ . '/../core/core.php';$err='';$nameInput=$_POST['name']??'';$name=is_string($nameInput)?trim($nameInput):'';$emailInput=$_POST['email']??'';$email=is_string($emailInput)?strtolower(trim($emailInput)):'';$phoneInput=$_POST['phone']??'';$phone=is_string($phoneInput)?trim($phoneInput):'';
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();
 if(!smtp_is_configured())$err='Email verification is not configured on this server yet. Contact support before creating an account.';
 else{
 $passwordInput=$_POST['password']??'';$password=is_string($passwordInput)?$passwordInput:'';$role=($_POST['role']??'')==='seller'?'seller':'buyer';
 if($name===''||strlen($name)>100)$err='Enter a name of 1 to 100 characters.';
 elseif(!valid_gmail_address($email))$err='Enter a valid Gmail address (ending in @gmail.com).';
 elseif(!valid_account_password($password))$err='Use at least 8 characters, including at least one letter and one number.';
 else{
  $code=(string)random_int(100000,999999);
  try{
   $insert=$pdo->prepare('INSERT INTO ck_users(name,email,phone,password,role,email_verified,email_verification_code_hash,email_verification_expires_at,email_verification_sent_at,email_verification_attempts) VALUES(?,?,?,?,?,0,?,DATE_ADD(NOW(),INTERVAL 10 MINUTE),NOW(),0)');
   $insert->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT),$role,password_hash($code,PASSWORD_DEFAULT)]);
   $userId=(int)$pdo->lastInsertId();
  }catch(PDOException $exception){
   if($exception->getCode()!=='23000')throw $exception;
   $_SESSION['verification_notice']='If this account is awaiting verification, check your inbox for a code. If none arrives, request a new code or contact support.';
   header('Location: '.BASE_URL.'/verify-email.php?email='.rawurlencode($email));exit;
  }
  if(!$err){
   $_SESSION['verification_notice']='If this account is awaiting verification, check your inbox for a code. If none arrives, request a new code or contact support.';
   try{send_verification_email($email,$code);}
   catch(RuntimeException $exception){error_log('CampusKart verification email failed for user '.$userId.': '.$exception->getMessage());$pdo->prepare('UPDATE ck_users SET email_verification_sent_at=NULL WHERE id=?')->execute([$userId]);}
   header('Location: '.BASE_URL.'/verify-email.php?email='.rawurlencode($email));exit;
  }
 }}}
head('Create account');if($err)echo '<div class="msg" role="alert">'.e($err).'</div>';elseif(!smtp_is_configured())echo '<div class="msg" role="alert">Email verification is not configured on this server yet. Contact support before creating an account.</div>';?>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>"><label for="register-name">Name</label><input id="register-name" name="name" maxlength="100" autocomplete="name" value="<?=e($name)?>" required><label for="register-email">Gmail address</label><input id="register-email" type="email" name="email" autocomplete="email" value="<?=e($email)?>" placeholder="you@gmail.com" required><label for="register-phone">Phone (optional)</label><input id="register-phone" type="tel" name="phone" autocomplete="tel" value="<?=e($phone)?>"><label for="register-password">Password</label><input id="register-password" type="password" name="password" minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" title="At least 8 characters, with at least one letter and one number." autocomplete="new-password" required><p class="form-hint">Use at least 8 characters, including a letter and a number.</p><label for="register-role">I am a</label><select id="register-role" name="role"><option value="buyer">Buyer</option><option value="seller">Seller (student entrepreneur)</option></select><button type="submit" <?=smtp_is_configured()?'':'disabled'?>>Create account</button></form>
<?php foot();

<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$emailInput=$_GET['email']??$_POST['email']??'';
$email=is_string($emailInput)?strtolower(trim($emailInput)):'';
$error='';$notice='';
if(!empty($_SESSION['verification_notice'])){$notice=$_SESSION['verification_notice'];unset($_SESSION['verification_notice']);}

if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $emailInput=$_POST['email']??'';
 $email=is_string($emailInput)?strtolower(trim($emailInput)):'';
 if(!valid_gmail_address($email))$error='Enter the Gmail address used to create your account.';
 elseif(($_POST['action']??'')==='resend'){
  if(smtp_is_configured()){
   $pdo->beginTransaction();
   $query=$pdo->prepare('SELECT id,email,(email_verification_sent_at IS NOT NULL AND email_verification_sent_at>DATE_SUB(NOW(),INTERVAL 60 SECOND)) AS resend_limited FROM ck_users WHERE email=? AND email_verified=0 FOR UPDATE');
   $query->execute([$email]);$user=$query->fetch();
   if($user&&(int)$user['resend_limited']===0){
    $code=(string)random_int(100000,999999);
    $pdo->prepare('UPDATE ck_users SET email_verification_code_hash=?,email_verification_expires_at=DATE_ADD(NOW(),INTERVAL 10 MINUTE),email_verification_sent_at=NOW(),email_verification_attempts=0 WHERE id=?')->execute([password_hash($code,PASSWORD_DEFAULT),$user['id']]);
    $pdo->commit();
    $notice='If this account is awaiting verification, check your inbox for a code. If none arrives, contact support.';
    try{send_verification_email($email,$code);}
    catch(RuntimeException $exception){error_log('CampusKart verification email failed for user '.$user['id'].': '.$exception->getMessage());$pdo->prepare('UPDATE ck_users SET email_verification_sent_at=NULL WHERE id=?')->execute([$user['id']]);}
   }else{
    $pdo->commit();
    $notice='If this account is awaiting verification, check your inbox for a code. If none arrives, contact support.';
   }
  }
 }else{
  $codeInput=$_POST['code']??'';
  $code=is_string($codeInput)?trim($codeInput):'';
  if(!preg_match('/^\d{6}$/D',$code))$error='Enter the 6-digit code from your email.';
  else{
   $pdo->beginTransaction();
   $query=$pdo->prepare('SELECT id,email_verified,email_verification_code_hash,email_verification_attempts,(email_verification_expires_at IS NOT NULL AND email_verification_expires_at>NOW()) AS code_is_current FROM ck_users WHERE email=? FOR UPDATE');
   $query->execute([$email]);$user=$query->fetch();
   if(!$user||(int)$user['email_verified']===1){$pdo->commit();$error='The address or code is invalid, expired, or already verified.';}
   elseif((int)$user['email_verification_attempts']>=5){$pdo->commit();$error='Too many incorrect codes. Request a new code to try again.';}
   elseif(!(int)$user['code_is_current']||!$user['email_verification_code_hash']){$pdo->commit();$error='That code has expired. Request a new one.';}
   elseif(password_verify($code,$user['email_verification_code_hash'])){
    $pdo->prepare('UPDATE ck_users SET email_verified=1,email_verification_code_hash=NULL,email_verification_expires_at=NULL,email_verification_sent_at=NULL,email_verification_attempts=0 WHERE id=?')->execute([$user['id']]);
    $pdo->commit();$_SESSION['auth_notice']='Email verified. You can now sign in.';header('Location: '.BASE_URL.'/login.php');exit;
   }else{
    $attempts=(int)$user['email_verification_attempts']+1;
    $pdo->prepare('UPDATE ck_users SET email_verification_attempts=? WHERE id=?')->execute([$attempts,$user['id']]);
    $pdo->commit();$error=$attempts>=5?'Too many incorrect codes. Request a new code to try again.':'That code is incorrect. Please check it and try again.';
   }
  }
 }
}

head('Verify your email');
if($notice)echo '<div class="msg" role="status">'.e($notice).'</div>';
if($error)echo '<div class="msg" role="alert">'.e($error).'</div>';
if(!smtp_is_configured())echo '<div class="msg" role="alert">Email delivery is not configured on this server. Contact support to enable verification codes. Existing codes can still be entered below.</div>';
?>
<section class="auth-intro"><p>Enter the 6-digit code sent to your Gmail address. The code is valid for 10 minutes.</p></section>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>"><label for="verify-email-address">Gmail address</label><input id="verify-email-address" type="email" name="email" value="<?=e($email)?>" autocomplete="email" required><label for="verify-code">6-digit verification code</label><input id="verify-code" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" aria-describedby="code-hint" required><p class="form-hint" id="code-hint">Codes expire after 10 minutes. You have up to 5 code attempts.</p><button type="submit" name="action" value="verify">Verify email</button></form>
<form method="post" class="resend-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="email" value="<?=e($email)?>"><button class="button-secondary" type="submit" name="action" value="resend" <?=smtp_is_configured()?'':'disabled'?>>Send a new code</button></form>
<p class="auth-intro">Already verified? <a href="<?=e(BASE_URL.'/login.php')?>">Sign in</a>.</p>
<?php foot();

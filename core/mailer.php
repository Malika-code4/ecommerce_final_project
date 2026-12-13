<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */
function smtp_is_configured(){
 return SMTP_HOST!==''&&SMTP_PORT>0&&in_array(SMTP_ENCRYPTION,['tls','ssl'],true)&&SMTP_USERNAME!==''&&SMTP_PASSWORD!==''&&filter_var(SMTP_FROM_EMAIL,FILTER_VALIDATE_EMAIL)!==false;
}

function smtp_read_response($socket,$expectedCodes){
 $response='';
 while(!feof($socket)){
  $line=fgets($socket,515);
  if($line===false)break;
  $response.=$line;
  if(strlen($line)>=4&&$line[3]===' ')break;
 }
 $status=(int)substr($response,0,3);
 if(!in_array($status,$expectedCodes,true))throw new RuntimeException('SMTP server rejected a mail command: '.trim($response));
}

function smtp_write($socket,$data){
 while($data!==''){
  $written=fwrite($socket,$data);
  if($written===false||$written===0)throw new RuntimeException('The SMTP connection closed while sending data.');
  $data=substr($data,$written);
 }
}

function smtp_command($socket,$command,$expectedCodes){
 smtp_write($socket,$command."\r\n");
 smtp_read_response($socket,$expectedCodes);
}

function send_verification_email($recipient,$code){
 if(!smtp_is_configured())throw new RuntimeException('Set CAMPUSKART_SMTP_USERNAME, CAMPUSKART_SMTP_FROM_EMAIL, and CAMPUSKART_SMTP_PASSWORD in the Apache environment.');
 if(!is_string($recipient)||!filter_var($recipient,FILTER_VALIDATE_EMAIL)||!is_string($code)||preg_match('/^\d{6}$/D',$code)!==1)throw new RuntimeException('The recipient address or verification code is invalid.');
 if(strpbrk(SMTP_USERNAME.SMTP_PASSWORD.SMTP_FROM_EMAIL,"\r\n")!==false)throw new RuntimeException('SMTP settings contain an invalid line break.');

 $scheme=SMTP_ENCRYPTION==='ssl'?'ssl':'tcp';
 $context=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
 $socket=@stream_socket_client($scheme.'://'.SMTP_HOST.':'.SMTP_PORT,$errorNumber,$errorMessage,15,STREAM_CLIENT_CONNECT,$context);
 if($socket===false)throw new RuntimeException('Could not connect to SMTP: '.$errorMessage.' ('.$errorNumber.').');
 stream_set_timeout($socket,15);
 try{
  smtp_read_response($socket,[220]);
  smtp_command($socket,'EHLO campuskart.local',[250]);
  if(SMTP_ENCRYPTION==='tls'){
   smtp_command($socket,'STARTTLS',[220]);
   if(stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)!==true)throw new RuntimeException('Could not establish encrypted SMTP connection.');
   smtp_command($socket,'EHLO campuskart.local',[250]);
  }
  smtp_command($socket,'AUTH LOGIN',[334]);
  smtp_command($socket,base64_encode(SMTP_USERNAME),[334]);
  smtp_command($socket,base64_encode(SMTP_PASSWORD),[235]);
  smtp_command($socket,'MAIL FROM:<'.SMTP_FROM_EMAIL.'>',[250]);
  smtp_command($socket,'RCPT TO:<'.$recipient.'>',[250,251]);
  smtp_command($socket,'DATA',[354]);

  $fromName='=?UTF-8?B?'.base64_encode(SMTP_FROM_NAME).'?=';
  $headers=[
   'Date: '.gmdate(DATE_RFC2822),
   'From: '.$fromName.' <'.SMTP_FROM_EMAIL.'>',
   'To: <'.$recipient.'>',
   'Subject: CampusKart email verification code',
   'MIME-Version: 1.0',
   'Content-Type: text/plain; charset=UTF-8',
   'Content-Transfer-Encoding: 8bit'
  ];
  $body='Your CampusKart verification code is '.$code.'.'."\r\n\r\n".'Enter this code on the verification page within 10 minutes. If you did not create this account, you can ignore this message.';
  $message=implode("\r\n",$headers)."\r\n\r\n".$body;
  $message=preg_replace('/^\./m','..',$message);
  smtp_write($socket,$message."\r\n.\r\n");
  smtp_read_response($socket,[250]);
  smtp_write($socket,"QUIT\r\n");
 }finally{
  if(is_resource($socket))fclose($socket);
 }
}

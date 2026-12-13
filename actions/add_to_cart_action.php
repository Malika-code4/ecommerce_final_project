<?php
/** AI assistance: created a redirect-only cart action; validate through local testing before using it in production. */
require_once __DIR__.'/../core/core.php'; require_once __DIR__.'/../controllers/CartController.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;} csrf_check(); $cart=new CartController($pdo);
if(!$cart->add((int)($_POST['id']??0))) $_SESSION['cart_error']='This item is no longer available.';
header('Location: '.BASE_URL.'/cart.php'); exit;

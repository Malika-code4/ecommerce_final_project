<?php
/** AI assistance: created a redirect-only remove-cart action; validate through local testing. */
require_once __DIR__.'/../core/core.php'; require_once __DIR__.'/../controllers/CartController.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;} csrf_check(); (new CartController($pdo))->remove((int)($_POST['id']??0)); header('Location: '.BASE_URL.'/cart.php'); exit;

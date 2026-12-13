<?php
/** AI assistance: controller coordinates session cart actions and product availability. */
require_once __DIR__.'/../classes/ProductClass.php'; require_once __DIR__.'/../classes/CartClass.php';
class CartController { private CartClass $cart; public function __construct(PDO $db){$this->cart=new CartClass(new ProductClass($db));} public function add(int $id): bool{return $this->cart->add($id);} public function remove(int $id): void{$this->cart->remove($id);} public function contents(): array{return $this->cart->all();} public function clear(): void{$this->cart->clear();} }

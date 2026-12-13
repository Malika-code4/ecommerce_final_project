<?php
/** AI assistance: created a session-cart service; cart contents remain session-based as in the supplied application. */
class CartClass {
    public function __construct(private ProductClass $products) {}
    public function add(int $productId,int $quantity=1): bool { $product=$this->products->findActive($productId); if(!$product) return false; if(!isset($_SESSION['cart'])||!is_array($_SESSION['cart'])) $_SESSION['cart']=[]; $_SESSION['cart'][$productId]=min(99,(int)($_SESSION['cart'][$productId]??0)+max(1,$quantity)); return true; }
    public function remove(int $productId): void { unset($_SESSION['cart'][$productId]); }
    public function all(): array { return is_array($_SESSION['cart']??null)?$_SESSION['cart']:[]; }
    public function clear(): void { $_SESSION['cart']=[]; }
}

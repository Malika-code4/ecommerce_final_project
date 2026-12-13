<?php
/** AI assistance: controller delegates product operations to ProductClass; no SQL or HTML belongs here. */
require_once __DIR__.'/../classes/ProductClass.php';
class ProductController { private ProductClass $products; public function __construct(PDO $db){$this->products=new ProductClass($db);} public function findActive(int $id): ?array{return $this->products->findActive($id);} public function listForShop(int $shopId): array{return $this->products->listForShop($shopId);} public function create(int $shopId,array $data): int{return $this->products->create($shopId,$data);} public function archive(int $id,int $shopId): bool{return $this->products->setActive($id,$shopId,false);} public function restore(int $id,int $shopId): bool{return $this->products->setActive($id,$shopId,true);} }

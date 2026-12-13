<?php
/** AI assistance: created a product data-access class using the existing products/shops schema. */
class ProductClass {
    public function __construct(private PDO $db) {}
    public function findActive(int $id): ?array { $q=$this->db->prepare("SELECT p.* FROM ck_products p JOIN ck_shops s ON s.id=p.shop_id WHERE p.id=? AND p.is_active=1 AND p.stock>0 AND s.verified=1 AND s.offering_type IN ('products','both')"); $q->execute([$id]); return $q->fetch() ?: null; }
    public function listForShop(int $shopId): array { $q=$this->db->prepare('SELECT * FROM ck_products WHERE shop_id=? ORDER BY id DESC'); $q->execute([$shopId]); return $q->fetchAll(); }
    public function create(int $shopId,array $data): int { $q=$this->db->prepare('INSERT INTO ck_products(shop_id,name,description,category,price,stock,image) VALUES(?,?,?,?,?,?,?)'); $q->execute([$shopId,$data['name'],$data['description']??null,$data['category'],$data['price'],$data['stock'],$data['image']??null]); return (int)$this->db->lastInsertId(); }
    public function setActive(int $id,int $shopId,bool $active): bool { $q=$this->db->prepare('UPDATE ck_products SET is_active=? WHERE id=? AND shop_id=?'); return $q->execute([$active?1:0,$id,$shopId]); }
}

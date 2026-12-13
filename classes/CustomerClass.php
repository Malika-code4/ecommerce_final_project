<?php
/** AI assistance: created a PDO repository for CampusKart customer/account data; verify against the deployed schema. */
class CustomerClass {
    public function __construct(private PDO $db) {}
    public function findByEmail(string $email): ?array { $q=$this->db->prepare('SELECT * FROM ck_users WHERE email=? LIMIT 1'); $q->execute([$email]); return $q->fetch() ?: null; }
    public function findById(int $id): ?array { $q=$this->db->prepare('SELECT id,name,email,phone,role,email_verified,created_at FROM ck_users WHERE id=?'); $q->execute([$id]); return $q->fetch() ?: null; }
    public function create(array $data): int { $q=$this->db->prepare('INSERT INTO ck_users(name,email,phone,password,role) VALUES(?,?,?,?,?)'); $q->execute([$data['name'],$data['email'],$data['phone']??null,password_hash($data['password'],PASSWORD_DEFAULT),$data['role']??'buyer']); return (int)$this->db->lastInsertId(); }
    public function updateContact(int $id,string $name,?string $phone): bool { $q=$this->db->prepare('UPDATE ck_users SET name=?,phone=? WHERE id=?'); return $q->execute([$name,$phone,$id]); }
}

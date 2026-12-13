<?php
/** AI assistance: controller delegates account operations to CustomerClass; no HTML is emitted here. */
require_once __DIR__.'/../classes/CustomerClass.php';
class CustomerController { private CustomerClass $customers; public function __construct(PDO $db){$this->customers=new CustomerClass($db);} public function profile(int $id): ?array{return $this->customers->findById($id);} public function register(array $data): int{return $this->customers->create($data);} public function updateProfile(int $id,string $name,?string $phone): bool{return $this->customers->updateContact($id,$name,$phone);} }

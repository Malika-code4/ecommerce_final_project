<?php
/** AI assistance: drafted the PDO connection wrapper; review credentials and database availability on the target host. */
class DatabaseConnection {
    private PDO $connection;
    public function __construct(array $config) {
        $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['name'] . ';charset=utf8mb4';
        $this->connection = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    public function getConnection(): PDO { return $this->connection; }
}

<?php

declare(strict_types=1);

/**
 * Kelas Database
 * Koneksi PDO MySQL untuk KlikMart.
 */
class Database
{
    private string $host = 'localhost';
    private string $dbName = 'db_klikmart';
    private string $username = 'root';
    private string $password = '';
    private ?PDO $conn = null;

    public function __construct(
        string $host = 'localhost',
        string $dbName = 'db_klikmart',
        string $username = 'root',
        string $password = ''
    ) {
        $this->host = $host;
        $this->dbName = $dbName;
        $this->username = $username;
        $this->password = $password;

        $this->connect();
    }

    private function connect(): void
    {
        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            throw new RuntimeException('Koneksi database gagal: ' . $e->getMessage(), 0, $e);
        }
    }

    public function getConnection(): PDO
    {
        if ($this->conn === null) {
            $this->connect();
        }

        return $this->conn;
    }
}

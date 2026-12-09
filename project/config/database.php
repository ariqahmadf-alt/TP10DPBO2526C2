<?php
// Koneksi PDO ke database MySQL esports_hub_db (default Laragon/XAMPP: root tanpa password)
class Database
{
    // Setting default koneksi MySQL lokal (Laragon/XAMPP)
    private string $host = '127.0.0.1';
    private string $port = '3306';
    private string $dbName = 'esports_hub_db';
    private string $username = 'root';
    private string $password = '';
    private ?PDO $conn = null;

    // Bikin atau kembalikan koneksi PDO yang aktif
    public function getConnection(): PDO
    {
        // Pakai koneksi yang sudah ada biar tidak bikin koneksi baru terus-terusan
        if ($this->conn !== null) {
            return $this->conn;
        }

        // Susun DSN pakai utf8mb4 biar karakter khusus aman
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $this->host,
            $this->port,
            $this->dbName
        );

        // Lempar exception kalau query error dan matikan emulate prepares biar lebih aman
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        return $this->conn;
    }
}

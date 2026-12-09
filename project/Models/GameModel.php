<?php
// Model untuk urusan query CRUD dan ringkasan data tabel game

class GameModel
{
    private PDO $db;

    // Terima objek koneksi PDO dari router
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Ambil semua game sekaligus hitung dipakai di berapa turnamen
    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT g.*, COUNT(t.id) AS jumlah_turnamen
                FROM game g
                LEFT JOIN turnamen t ON t.id_game = g.id';
        $params = [];

        // Tambahkan filter kalau user lagi cari sesuatu
        if ($search !== '') {
            $sql .= ' WHERE g.nama_game LIKE :q1 OR g.genre LIKE :q2 OR g.platform LIKE :q3 OR g.publisher LIKE :q4';
            $like = '%' . $search . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
            ];
        }

        $sql .= ' GROUP BY g.id, g.nama_game, g.genre, g.platform, g.publisher ORDER BY g.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Versi ringan khusus buat isi dropdown di form turnamen
    public function getAllSimple(): array
    {
        $stmt = $this->db->query('SELECT id, nama_game, platform FROM game ORDER BY nama_game ASC');
        return $stmt->fetchAll();
    }

    // Ambil satu data game berdasarkan id (balikin null kalau ga ketemu)
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM game WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Cek duplikat nama game (kalau lagi edit, id sendiri dilewati)
    public function existsByNama(string $nama, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM game WHERE LOWER(nama_game) = LOWER(:nama) AND id != :id');
            $stmt->execute([':nama' => $nama, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM game WHERE LOWER(nama_game) = LOWER(:nama)');
            $stmt->execute([':nama' => $nama]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    // Hitung jumlah turnamen yang masih pakai game ini (buat cegah hapus sembarangan)
    public function countTurnamen(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM turnamen WHERE id_game = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    // Tambah data game baru lalu kembalikan id yang baru terbentuk
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO game (nama_game, genre, platform, publisher)
             VALUES (:nama_game, :genre, :platform, :publisher)'
        );
        $stmt->execute([
            ':nama_game' => $data['nama_game'],
            ':genre'     => $data['genre'],
            ':platform'  => $data['platform'],
            ':publisher' => $data['publisher'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    // Update data game yang sudah ada sesuai id
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE game
             SET nama_game = :nama_game,
                 genre = :genre,
                 platform = :platform,
                 publisher = :publisher
             WHERE id = :id'
        );
        return $stmt->execute([
            ':nama_game' => $data['nama_game'],
            ':genre'     => $data['genre'],
            ':platform'  => $data['platform'],
            ':publisher' => $data['publisher'],
            ':id'        => $id,
        ]);
    }

    // Hapus data game berdasarkan id
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM game WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // Data statistik buat kartu ringkasan di atas tabel game
    public function getSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total_game,
                SUM(CASE WHEN platform = 'PC' THEN 1 ELSE 0 END) AS total_pc,
                SUM(CASE WHEN platform = 'Mobile' THEN 1 ELSE 0 END) AS total_mobile,
                COUNT(DISTINCT genre) AS total_genre
             FROM game"
        );
        $row = $stmt->fetch();
        return [
            'total_game'   => (int) ($row['total_game'] ?? 0),
            'total_pc'     => (int) ($row['total_pc'] ?? 0),
            'total_mobile' => (int) ($row['total_mobile'] ?? 0),
            'total_genre'  => (int) ($row['total_genre'] ?? 0),
        ];
    }
}

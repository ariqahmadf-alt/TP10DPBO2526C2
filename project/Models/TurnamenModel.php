<?php
// Model untuk query CRUD tabel turnamen (berelasi ke game dan pendaftaran)

class TurnamenModel
{
    private PDO $db;

    // Terima objek koneksi PDO dari router
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Ambil daftar turnamen + nama game + jumlah tim yang daftar
    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT t.*, g.nama_game, g.platform, COUNT(p.id) AS jumlah_pendaftar
                FROM turnamen t
                INNER JOIN game g ON g.id = t.id_game
                LEFT JOIN pendaftaran p ON p.id_turnamen = t.id';
        $params = [];

        // Filter pencarian berdasarkan nama turnamen, nama game, atau status
        if ($search !== '') {
            $sql .= ' WHERE t.nama_turnamen LIKE :q1 OR g.nama_game LIKE :q2 OR t.status LIKE :q3';
            $like = '%' . $search . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
            ];
        }

        $sql .= ' GROUP BY t.id, t.nama_turnamen, t.id_game, t.hadiah, t.tanggal, t.status, g.nama_game, g.platform ORDER BY t.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // List turnamen sederhana untuk opsi dropdown di form pendaftaran
    public function getAllSimple(): array
    {
        $stmt = $this->db->query(
            'SELECT t.id, t.nama_turnamen, t.status, g.nama_game
             FROM turnamen t
             INNER JOIN game g ON g.id = t.id_game
             ORDER BY t.tanggal DESC, t.nama_turnamen ASC'
        );
        return $stmt->fetchAll();
    }

    // Ambil detail satu turnamen beserta nama game-nya
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, g.nama_game
             FROM turnamen t
             INNER JOIN game g ON g.id = t.id_game
             WHERE t.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Cek berapa pendaftaran yang terhubung ke turnamen ini sebelum dihapus
    public function countPendaftaran(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pendaftaran WHERE id_turnamen = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    // Simpan turnamen baru ke database
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO turnamen (nama_turnamen, id_game, hadiah, tanggal, status)
             VALUES (:nama_turnamen, :id_game, :hadiah, :tanggal, :status)'
        );
        $stmt->execute([
            ':nama_turnamen' => $data['nama_turnamen'],
            ':id_game'       => (int) $data['id_game'],
            ':hadiah'        => (int) $data['hadiah'],
            ':tanggal'       => $data['tanggal'],
            ':status'        => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    // Perbarui data turnamen sesuai id
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE turnamen
             SET nama_turnamen = :nama_turnamen,
                 id_game = :id_game,
                 hadiah = :hadiah,
                 tanggal = :tanggal,
                 status = :status
             WHERE id = :id'
        );
        return $stmt->execute([
            ':nama_turnamen' => $data['nama_turnamen'],
            ':id_game'       => (int) $data['id_game'],
            ':hadiah'        => (int) $data['hadiah'],
            ':tanggal'       => $data['tanggal'],
            ':status'        => $data['status'],
            ':id'            => $id,
        ]);
    }

    // Hapus turnamen (pendaftaran terkait otomatis ikut kehapus karena ON DELETE CASCADE)
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM turnamen WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // Hitung total turnamen, total hadiah, dan status aktif buat kartu statistik
    public function getSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total_turnamen,
                COALESCE(SUM(hadiah), 0) AS total_hadiah,
                SUM(CASE WHEN status = 'Pendaftaran' THEN 1 ELSE 0 END) AS total_pendaftaran,
                SUM(CASE WHEN status = 'Berlangsung' THEN 1 ELSE 0 END) AS total_berlangsung
             FROM turnamen"
        );
        $row = $stmt->fetch();
        return [
            'total_turnamen'    => (int) ($row['total_turnamen'] ?? 0),
            'total_hadiah'      => (int) ($row['total_hadiah'] ?? 0),
            'total_pendaftaran' => (int) ($row['total_pendaftaran'] ?? 0),
            'total_berlangsung' => (int) ($row['total_berlangsung'] ?? 0),
        ];
    }
}

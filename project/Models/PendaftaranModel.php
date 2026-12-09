<?php
// Model untuk query CRUD tabel pendaftaran (tabel relasi antara turnamen dan tim)

class PendaftaranModel
{
    private PDO $db;

    // Terima objek koneksi PDO dari router
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Join ke turnamen, game, dan tim biar informasi di tabel lengkap
    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT p.*,
                       t.nama_turnamen,
                       t.tanggal AS tanggal_turnamen,
                       g.nama_game,
                       tm.nama_tim,
                       tm.tag_tim,
                       tm.kapten
                FROM pendaftaran p
                INNER JOIN turnamen t ON t.id = p.id_turnamen
                INNER JOIN game g ON g.id = t.id_game
                INNER JOIN tim tm ON tm.id = p.id_tim';
        $params = [];

        // Filter pencarian across turnamen, game, tim, tag, atau status bayar
        if ($search !== '') {
            $sql .= ' WHERE t.nama_turnamen LIKE :q1
                         OR g.nama_game LIKE :q2
                         OR tm.nama_tim LIKE :q3
                         OR tm.tag_tim LIKE :q4
                         OR p.status_bayar LIKE :q5';
            $like = '%' . $search . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
                ':q5' => $like,
            ];
        }

        $sql .= ' ORDER BY p.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Ambil satu data pendaftaran berdasarkan id
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pendaftaran WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Pastikan satu tim tidak bisa daftar dua kali ke turnamen yang sama
    public function existsPair(int $idTurnamen, int $idTim, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM pendaftaran
                 WHERE id_turnamen = :id_turnamen AND id_tim = :id_tim AND id != :id'
            );
            $stmt->execute([
                ':id_turnamen' => $idTurnamen,
                ':id_tim'      => $idTim,
                ':id'          => $excludeId,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM pendaftaran
                 WHERE id_turnamen = :id_turnamen AND id_tim = :id_tim'
            );
            $stmt->execute([
                ':id_turnamen' => $idTurnamen,
                ':id_tim'      => $idTim,
            ]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    // Catat pendaftaran tim ke turnamen baru
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pendaftaran (id_turnamen, id_tim, status_bayar, tanggal_daftar)
             VALUES (:id_turnamen, :id_tim, :status_bayar, :tanggal_daftar)'
        );
        $stmt->execute([
            ':id_turnamen'    => (int) $data['id_turnamen'],
            ':id_tim'         => (int) $data['id_tim'],
            ':status_bayar'   => $data['status_bayar'],
            ':tanggal_daftar' => $data['tanggal_daftar'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    // Ubah data pendaftaran (misal update status bayar jadi Lunas)
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE pendaftaran
             SET id_turnamen = :id_turnamen,
                 id_tim = :id_tim,
                 status_bayar = :status_bayar,
                 tanggal_daftar = :tanggal_daftar
             WHERE id = :id'
        );
        return $stmt->execute([
            ':id_turnamen'    => (int) $data['id_turnamen'],
            ':id_tim'         => (int) $data['id_tim'],
            ':status_bayar'   => $data['status_bayar'],
            ':tanggal_daftar' => $data['tanggal_daftar'],
            ':id'             => $id,
        ]);
    }

    // Hapus data pendaftaran berdasarkan id
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pendaftaran WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // Rekap jumlah pendaftaran berdasarkan status pembayaran
    public function getSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total_pendaftaran,
                SUM(CASE WHEN status_bayar = 'Lunas' THEN 1 ELSE 0 END) AS total_lunas,
                SUM(CASE WHEN status_bayar = 'Menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
                SUM(CASE WHEN status_bayar = 'Dibatalkan' THEN 1 ELSE 0 END) AS total_dibatalkan
             FROM pendaftaran"
        );
        $row = $stmt->fetch();
        return [
            'total_pendaftaran' => (int) ($row['total_pendaftaran'] ?? 0),
            'total_lunas'       => (int) ($row['total_lunas'] ?? 0),
            'total_menunggu'    => (int) ($row['total_menunggu'] ?? 0),
            'total_dibatalkan'  => (int) ($row['total_dibatalkan'] ?? 0),
        ];
    }
}

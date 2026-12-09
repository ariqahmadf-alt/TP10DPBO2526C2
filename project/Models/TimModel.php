<?php
// Model untuk query CRUD tabel tim esports

class TimModel
{
    private PDO $db;

    // Terima objek koneksi PDO dari router
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Ambil semua tim sekalian hitung jumlah turnamen yang diikuti
    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT tm.*, COUNT(p.id) AS jumlah_turnamen
                FROM tim tm
                LEFT JOIN pendaftaran p ON p.id_tim = tm.id';
        $params = [];

        // Filter kalau ada kata kunci pencarian
        if ($search !== '') {
            $sql .= ' WHERE tm.nama_tim LIKE :q1 OR tm.tag_tim LIKE :q2 OR tm.kapten LIKE :q3 OR tm.asal_kota LIKE :q4';
            $like = '%' . $search . '%';
            $params = [
                ':q1' => $like,
                ':q2' => $like,
                ':q3' => $like,
                ':q4' => $like,
            ];
        }

        $sql .= ' GROUP BY tm.id, tm.nama_tim, tm.tag_tim, tm.kapten, tm.asal_kota ORDER BY tm.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // List tim ringan untuk dropdown di form pendaftaran
    public function getAllSimple(): array
    {
        $stmt = $this->db->query('SELECT id, nama_tim, tag_tim, asal_kota FROM tim ORDER BY nama_tim ASC');
        return $stmt->fetchAll();
    }

    // Ambil satu data tim berdasarkan id
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tim WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Cek apakah nama tim sudah dipakai tim lain
    public function existsByNama(string $nama, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tim WHERE LOWER(nama_tim) = LOWER(:nama) AND id != :id');
            $stmt->execute([':nama' => $nama, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tim WHERE LOWER(nama_tim) = LOWER(:nama)');
            $stmt->execute([':nama' => $nama]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    // Cek apakah tag tim (misal GVG) sudah dipakai
    public function existsByTag(string $tag, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tim WHERE LOWER(tag_tim) = LOWER(:tag) AND id != :id');
            $stmt->execute([':tag' => $tag, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM tim WHERE LOWER(tag_tim) = LOWER(:tag)');
            $stmt->execute([':tag' => $tag]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    // Hitung pendaftaran terkait supaya bisa kasih info saat tim dihapus
    public function countPendaftaran(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pendaftaran WHERE id_tim = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    // Tambah tim baru (tag otomatis diubah ke huruf kapital)
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tim (nama_tim, tag_tim, kapten, asal_kota)
             VALUES (:nama_tim, :tag_tim, :kapten, :asal_kota)'
        );
        $stmt->execute([
            ':nama_tim'  => $data['nama_tim'],
            ':tag_tim'   => strtoupper($data['tag_tim']),
            ':kapten'    => $data['kapten'],
            ':asal_kota' => $data['asal_kota'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    // Update profil tim berdasarkan id
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tim
             SET nama_tim = :nama_tim,
                 tag_tim = :tag_tim,
                 kapten = :kapten,
                 asal_kota = :asal_kota
             WHERE id = :id'
        );
        return $stmt->execute([
            ':nama_tim'  => $data['nama_tim'],
            ':tag_tim'   => strtoupper($data['tag_tim']),
            ':kapten'    => $data['kapten'],
            ':asal_kota' => $data['asal_kota'],
            ':id'        => $id,
        ]);
    }

    // Hapus tim (pendaftaran milik tim ini ikut kehapus via ON DELETE CASCADE)
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tim WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // Statistik total tim, kota unik, dan tim yang aktif ikut turnamen
    public function getSummary(): array
    {
        $stmt = $this->db->query(
            'SELECT
                COUNT(*) AS total_tim,
                COUNT(DISTINCT asal_kota) AS total_kota
             FROM tim'
        );
        $row = $stmt->fetch();

        $stmtPart = $this->db->query('SELECT COUNT(DISTINCT id_tim) AS tim_aktif FROM pendaftaran');
        $rowPart = $stmtPart->fetch();

        return [
            'total_tim'  => (int) ($row['total_tim'] ?? 0),
            'total_kota' => (int) ($row['total_kota'] ?? 0),
            'tim_aktif'  => (int) ($rowPart['tim_aktif'] ?? 0),
        ];
    }
}

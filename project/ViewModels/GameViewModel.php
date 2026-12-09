<?php
// ViewModel untuk entitas Game: ngatur state list/form, validasi, dan binding ke Views/game_*.html

require_once __DIR__ . '/BaseViewModel.php';

class GameViewModel extends BaseViewModel
{
    // Daftar pilihan platform yang diizinkan sesuai ENUM di database
    private const PLATFORMS = ['PC', 'Mobile', 'Console', 'Cross-Platform'];
    private GameModel $model;

    public function __construct(GameModel $model)
    {
        parent::__construct();
        $this->model = $model;
    }

    // Tampilkan halaman daftar game beserta kartu ringkasan dan fitur pencarian
    public function index(string $search = ''): string
    {
        $search = trim($search);
        $games = $this->model->getAll($search);
        $summary = $this->model->getSummary();

        $rowsHtml = $this->buildTableRows($games, $search);

        $content = $this->bindTemplate('game_list.html', [
            'TOTAL_GAME'        => (string) $summary['total_game'],
            'TOTAL_PC'          => (string) $summary['total_pc'],
            'TOTAL_MOBILE'      => (string) $summary['total_mobile'],
            'TOTAL_GENRE'       => (string) $summary['total_genre'],
            'SEARCH_QUERY'      => $this->escape($search),
            'RESET_SEARCH_LINK' => $this->renderResetSearchLink('game', $search),
            'RESULT_COUNT'      => (string) count($games),
            'TABLE_ROWS'        => $rowsHtml,
        ]);

        return $this->renderPage('Daftar Game — Esports Hub', 'game', $content);
    }

    // Tampilkan form tambah game baru
    public function create(array $old = [], array $errors = []): string
    {
        return $this->renderForm('create', null, $old, $errors);
    }

    // Tampilkan form ubah game dengan data lama terisi otomatis
    public function edit(int $id, array $old = [], array $errors = []): string
    {
        $game = $this->model->getById($id);
        if (!$game) {
            $this->setFlash('error', 'Data game tidak ditemukan.');
            $this->redirect('game');
        }

        // Kalau sebelumnya gagal validasi, pakai inputan terakhir user ($old)
        $data = !empty($old) ? $old : $game;
        return $this->renderForm('edit', $id, $data, $errors);
    }

    // Proses simpan game baru dari POST form
    public function store(array $post): string
    {
        $data = $this->extractInput($post);
        $errors = $this->validate($data);

        // Kalau ada yang salah, balikin ke form sambil nampilin pesan error
        if (!empty($errors)) {
            return $this->create($data, $errors);
        }

        $this->model->create($data);
        $this->setFlash('success', 'Game "' . $data['nama_game'] . '" berhasil ditambahkan.');
        $this->redirect('game');
    }

    // Proses simpan perubahan data game
    public function update(int $id, array $post): string
    {
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->setFlash('error', 'Data game tidak ditemukan.');
            $this->redirect('game');
        }

        $data = $this->extractInput($post);
        $errors = $this->validate($data, $id);

        if (!empty($errors)) {
            return $this->edit($id, $data, $errors);
        }

        $this->model->update($id, $data);
        $this->setFlash('success', 'Game "' . $data['nama_game'] . '" berhasil diperbarui.');
        $this->redirect('game');
    }

    // Proses hapus game
    public function delete(int $id): never
    {
        $game = $this->model->getById($id);
        if (!$game) {
            $this->setFlash('error', 'Data game tidak ditemukan.');
            $this->redirect('game');
        }

        // Cegah hapus kalau game masih dipakai di tabel turnamen (ON DELETE RESTRICT)
        $usedCount = $this->model->countTurnamen($id);
        if ($usedCount > 0) {
            $this->setFlash(
                'warning',
                'Game "' . $game['nama_game'] . '" tidak dapat dihapus karena masih digunakan oleh ' . $usedCount . ' turnamen.'
            );
            $this->redirect('game');
        }

        $this->model->delete($id);
        $this->setFlash('success', 'Game "' . $game['nama_game'] . '" berhasil dihapus.');
        $this->redirect('game');
    }

    // Ambil dan rapikan (trim) inputan dari $_POST
    private function extractInput(array $post): array
    {
        return [
            'nama_game' => trim((string) ($post['nama_game'] ?? '')),
            'genre'     => trim((string) ($post['genre'] ?? '')),
            'platform'  => trim((string) ($post['platform'] ?? 'PC')),
            'publisher' => trim((string) ($post['publisher'] ?? '')),
        ];
    }

    // Validasi input form game di sisi server sebelum masuk database
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if ($data['nama_game'] === '') {
            $errors['nama_game'] = 'Nama game wajib diisi.';
        } elseif ($this->strLength($data['nama_game']) > 100) {
            $errors['nama_game'] = 'Nama game maksimal 100 karakter.';
        } elseif ($this->model->existsByNama($data['nama_game'], $excludeId)) {
            $errors['nama_game'] = 'Nama game sudah terdaftar.';
        }

        if ($data['genre'] === '') {
            $errors['genre'] = 'Genre wajib diisi.';
        } elseif ($this->strLength($data['genre']) > 60) {
            $errors['genre'] = 'Genre maksimal 60 karakter.';
        }

        if (!in_array($data['platform'], self::PLATFORMS, true)) {
            $errors['platform'] = 'Platform tidak valid.';
        }

        if ($data['publisher'] === '') {
            $errors['publisher'] = 'Publisher wajib diisi.';
        } elseif ($this->strLength($data['publisher']) > 100) {
            $errors['publisher'] = 'Publisher maksimal 100 karakter.';
        }

        return $errors;
    }

    // Render form tambah/ubah game sekaligus pasang nilai lama & pesan error kalau validasi gagal
    private function renderForm(string $mode, ?int $id, array $data, array $errors): string
    {
        $isEdit = $mode === 'edit';
        $selectedPlatform = $data['platform'] ?? 'PC';

        $platformOptions = '';
        foreach (self::PLATFORMS as $platform) {
            $selected = $platform === $selectedPlatform ? ' selected' : '';
            $esc = $this->escape($platform);
            $platformOptions .= '<option value="' . $esc . '"' . $selected . '>' . $esc . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=game&action=update&id=' . (int) $id
            : 'index.php?entity=game&action=store';

        $content = $this->bindTemplate('game_form.html', [
            'FORM_TITLE'      => $isEdit ? 'Ubah Data Game' : 'Tambah Game Baru',
            'FORM_SUBTITLE'   => $isEdit
                ? 'Perbarui informasi judul game esports yang terdaftar.'
                : 'Daftarkan judul game baru yang dipertandingkan di Esports Hub.',
            'FORM_ACTION'     => $formAction,
            'SUBMIT_LABEL'    => $isEdit ? 'Simpan Perubahan' : 'Tambah Game',
            'NAMA_GAME'       => $this->escape($data['nama_game'] ?? ''),
            'GENRE'           => $this->escape($data['genre'] ?? ''),
            'PUBLISHER'       => $this->escape($data['publisher'] ?? ''),
            'PLATFORM_OPTIONS'=> $platformOptions,
            'ERR_NAMA_GAME'   => $this->fieldErrorHtml($errors, 'nama_game'),
            'ERR_GENRE'       => $this->fieldErrorHtml($errors, 'genre'),
            'ERR_PLATFORM'    => $this->fieldErrorHtml($errors, 'platform'),
            'ERR_PUBLISHER'   => $this->fieldErrorHtml($errors, 'publisher'),
            'CLS_NAMA_GAME'   => $this->fieldErrorClass($errors, 'nama_game'),
            'CLS_GENRE'       => $this->fieldErrorClass($errors, 'genre'),
            'CLS_PLATFORM'    => $this->fieldErrorClass($errors, 'platform'),
            'CLS_PUBLISHER'   => $this->fieldErrorClass($errors, 'publisher'),
        ]);

        return $this->renderPage(
            ($isEdit ? 'Ubah Game' : 'Tambah Game') . ' — Esports Hub',
            'game',
            $content
        );
    }

    // Rakit baris <tr> untuk dimasukkan ke placeholder {{TABLE_ROWS}}
    private function buildTableRows(array $games, string $search): string
    {
        if (empty($games)) {
            $msg = $search !== ''
                ? 'Tidak ada game yang cocok dengan pencarian "' . $this->escape($search) . '".'
                : 'Belum ada data game. Tambahkan game pertama untuk memulai.';
            return '<tr><td colspan="6" class="empty-state">' . $msg . '</td></tr>';
        }

        $rows = '';
        $no = 1;
        foreach ($games as $game) {
            $id = (int) $game['id'];
            $nama = $this->escape($game['nama_game']);
            $genre = $this->escape($game['genre']);
            $platform = $this->escape($game['platform']);
            $publisher = $this->escape($game['publisher']);
            $jumlahTurnamen = (int) $game['jumlah_turnamen'];
            $platformBadgeClass = $this->platformBadgeClass($game['platform']);

            $confirmAttr = $this->confirmDeleteAttr("Hapus game {$game['nama_game']}?");

            $rows .= '<tr>'
                . '<td class="col-num">' . $no++ . '</td>'
                . '<td><div class="cell-primary">' . $nama . '</div><div class="cell-sub">' . $publisher . '</div></td>'
                . '<td>' . $genre . '</td>'
                . '<td><span class="badge ' . $platformBadgeClass . '">' . $platform . '</span></td>'
                . '<td><span class="count-pill">' . $jumlahTurnamen . ' turnamen</span></td>'
                . '<td class="col-actions">'
                . '<div class="action-group">'
                . '<a href="index.php?entity=game&action=edit&id=' . $id . '" class="btn btn-sm btn-edit">Ubah</a>'
                . '<form method="POST" action="index.php?entity=game&action=delete&id=' . $id . '" class="inline-form" onsubmit="' . $confirmAttr . '">'
                . '<button type="submit" class="btn btn-sm btn-delete">Hapus</button>'
                . '</form>'
                . '</div>'
                . '</td>'
                . '</tr>';
        }

        return $rows;
    }

    // Tentukan warna badge berdasarkan jenis platform game
    private function platformBadgeClass(string $platform): string
    {
        return match ($platform) {
            'PC'             => 'badge-cyan',
            'Mobile'         => 'badge-violet',
            'Console'        => 'badge-amber',
            'Cross-Platform' => 'badge-emerald',
            default          => 'badge-neutral',
        };
    }
}

<?php
// ViewModel untuk entitas Turnamen: kelola daftar, form dropdown game, validasi, dan binding template

require_once __DIR__ . '/BaseViewModel.php';

class TurnamenViewModel extends BaseViewModel
{
    // Pilihan status turnamen sesuai kolom ENUM di database
    private const STATUSES = ['Pendaftaran', 'Berlangsung', 'Selesai'];

    private TurnamenModel $model;
    private GameModel $gameModel;

    public function __construct(TurnamenModel $model, GameModel $gameModel)
    {
        parent::__construct();
        $this->model = $model;
        $this->gameModel = $gameModel;
    }

    // Tampilkan halaman daftar turnamen + ringkasan prize pool & status
    public function index(string $search = ''): string
    {
        $search = trim($search);
        $turnamenList = $this->model->getAll($search);
        $summary = $this->model->getSummary();

        $content = $this->bindTemplate('turnamen_list.html', [
            'TOTAL_TURNAMEN'    => (string) $summary['total_turnamen'],
            'TOTAL_HADIAH'      => $this->formatRupiah($summary['total_hadiah']),
            'TOTAL_PENDAFTARAN' => (string) $summary['total_pendaftaran'],
            'TOTAL_BERLANGSUNG' => (string) $summary['total_berlangsung'],
            'SEARCH_QUERY'      => $this->escape($search),
            'RESET_SEARCH_LINK' => $this->renderResetSearchLink('turnamen', $search),
            'RESULT_COUNT'      => (string) count($turnamenList),
            'TABLE_ROWS'        => $this->buildTableRows($turnamenList, $search),
        ]);

        return $this->renderPage('Daftar Turnamen — Esports Hub', 'turnamen', $content);
    }

    // Tampilkan form buat turnamen baru
    public function create(array $old = [], array $errors = []): string
    {
        return $this->renderForm('create', null, $old, $errors);
    }

    // Tampilkan form edit turnamen berdasarkan id
    public function edit(int $id, array $old = [], array $errors = []): string
    {
        $turnamen = $this->model->getById($id);
        if (!$turnamen) {
            $this->setFlash('error', 'Data turnamen tidak ditemukan.');
            $this->redirect('turnamen');
        }

        // Pertahankan isian user kalau habis gagal validasi
        $data = !empty($old) ? $old : $turnamen;
        return $this->renderForm('edit', $id, $data, $errors);
    }

    // Validasi & simpan turnamen baru
    public function store(array $post): string
    {
        $data = $this->extractInput($post);
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return $this->create($data, $errors);
        }

        $this->model->create($data);
        $this->setFlash('success', 'Turnamen "' . $data['nama_turnamen'] . '" berhasil dibuat.');
        $this->redirect('turnamen');
    }

    // Validasi & update data turnamen
    public function update(int $id, array $post): string
    {
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->setFlash('error', 'Data turnamen tidak ditemukan.');
            $this->redirect('turnamen');
        }

        $data = $this->extractInput($post);
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return $this->edit($id, $data, $errors);
        }

        $this->model->update($id, $data);
        $this->setFlash('success', 'Turnamen "' . $data['nama_turnamen'] . '" berhasil diperbarui.');
        $this->redirect('turnamen');
    }

    // Hapus turnamen sekaligus beri info kalau ada pendaftaran yang ikut terhapus
    public function delete(int $id): never
    {
        $turnamen = $this->model->getById($id);
        if (!$turnamen) {
            $this->setFlash('error', 'Data turnamen tidak ditemukan.');
            $this->redirect('turnamen');
        }

        // Hitung dulu pendaftaran yang bakal ikut kehapus (ON DELETE CASCADE) buat info di notifikasi
        $pendaftarCount = $this->model->countPendaftaran($id);
        $this->model->delete($id);

        if ($pendaftarCount > 0) {
            $this->setFlash(
                'success',
                'Turnamen "' . $turnamen['nama_turnamen'] . '" dihapus beserta ' . $pendaftarCount . ' data pendaftaran terkait.'
            );
        } else {
            $this->setFlash('success', 'Turnamen "' . $turnamen['nama_turnamen'] . '" berhasil dihapus.');
        }

        $this->redirect('turnamen');
    }

    // Ambil dan bersihkan input dari form turnamen
    private function extractInput(array $post): array
    {
        return [
            'nama_turnamen' => trim((string) ($post['nama_turnamen'] ?? '')),
            'id_game'       => trim((string) ($post['id_game'] ?? '')),
            'hadiah'        => trim((string) ($post['hadiah'] ?? '')),
            'tanggal'       => trim((string) ($post['tanggal'] ?? '')),
            'status'        => trim((string) ($post['status'] ?? 'Pendaftaran')),
        ];
    }

    // Validasi semua field turnamen termasuk cek FK id_game di database
    private function validate(array $data): array
    {
        $errors = [];

        if ($data['nama_turnamen'] === '') {
            $errors['nama_turnamen'] = 'Nama turnamen wajib diisi.';
        } elseif ($this->strLength($data['nama_turnamen']) > 120) {
            $errors['nama_turnamen'] = 'Nama turnamen maksimal 120 karakter.';
        }

        if ($data['id_game'] === '' || !ctype_digit($data['id_game'])) {
            $errors['id_game'] = 'Pilih game yang valid.';
        } elseif ($this->gameModel->getById((int) $data['id_game']) === null) {
            $errors['id_game'] = 'Game yang dipilih tidak ditemukan di database.';
        }

        if ($data['hadiah'] === '' || !ctype_digit($data['hadiah'])) {
            $errors['hadiah'] = 'Total hadiah wajib berupa angka bulat non-negatif.';
        } elseif (strlen(ltrim($data['hadiah'], '0')) > 12 || (float) $data['hadiah'] > 100000000000) {
            $errors['hadiah'] = 'Total hadiah harus antara Rp 0 hingga Rp 100.000.000.000.';
        }

        if ($data['tanggal'] === '') {
            $errors['tanggal'] = 'Tanggal pelaksanaan wajib diisi.';
        } elseif (!$this->isValidDate($data['tanggal'])) {
            $errors['tanggal'] = 'Format tanggal tidak valid (YYYY-MM-DD).';
        }

        if (!in_array($data['status'], self::STATUSES, true)) {
            $errors['status'] = 'Status turnamen tidak valid.';
        }

        return $errors;
    }

    // Siapkan opsi dropdown game & status lalu bind ke turnamen_form.html
    private function renderForm(string $mode, ?int $id, array $data, array $errors): string
    {
        $isEdit = $mode === 'edit';
        $games = $this->gameModel->getAllSimple();

        $selectedGame = (string) ($data['id_game'] ?? '');
        $gameOptions = '<option value="">-- Pilih Game --</option>';
        foreach ($games as $game) {
            $gid = (string) $game['id'];
            $selected = $gid === $selectedGame ? ' selected' : '';
            $label = $this->escape($game['nama_game'] . ' (' . $game['platform'] . ')');
            $gameOptions .= '<option value="' . $this->escape($gid) . '"' . $selected . '>' . $label . '</option>';
        }

        $selectedStatus = (string) ($data['status'] ?? 'Pendaftaran');
        $statusOptions = '';
        foreach (self::STATUSES as $status) {
            $selected = $status === $selectedStatus ? ' selected' : '';
            $esc = $this->escape($status);
            $statusOptions .= '<option value="' . $esc . '"' . $selected . '>' . $esc . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=turnamen&action=update&id=' . (int) $id
            : 'index.php?entity=turnamen&action=store';

        $content = $this->bindTemplate('turnamen_form.html', [
            'FORM_TITLE'        => $isEdit ? 'Ubah Turnamen' : 'Buat Turnamen Baru',
            'FORM_SUBTITLE'     => $isEdit
                ? 'Perbarui detail jadwal, hadiah, atau status turnamen.'
                : 'Jadwalkan turnamen esports baru dan hubungkan dengan judul game.',
            'FORM_ACTION'       => $formAction,
            'SUBMIT_LABEL'      => $isEdit ? 'Simpan Perubahan' : 'Buat Turnamen',
            'NAMA_TURNAMEN'     => $this->escape($data['nama_turnamen'] ?? ''),
            'GAME_OPTIONS'      => $gameOptions,
            'HADIAH'            => $this->escape($data['hadiah'] ?? ''),
            'TANGGAL'           => $this->escape($data['tanggal'] ?? date('Y-m-d')),
            'STATUS_OPTIONS'    => $statusOptions,
            'ERR_NAMA_TURNAMEN' => $this->fieldErrorHtml($errors, 'nama_turnamen'),
            'ERR_ID_GAME'       => $this->fieldErrorHtml($errors, 'id_game'),
            'ERR_HADIAH'        => $this->fieldErrorHtml($errors, 'hadiah'),
            'ERR_TANGGAL'       => $this->fieldErrorHtml($errors, 'tanggal'),
            'ERR_STATUS'        => $this->fieldErrorHtml($errors, 'status'),
            'CLS_NAMA_TURNAMEN' => $this->fieldErrorClass($errors, 'nama_turnamen'),
            'CLS_ID_GAME'       => $this->fieldErrorClass($errors, 'id_game'),
            'CLS_HADIAH'        => $this->fieldErrorClass($errors, 'hadiah'),
            'CLS_TANGGAL'       => $this->fieldErrorClass($errors, 'tanggal'),
            'CLS_STATUS'        => $this->fieldErrorClass($errors, 'status'),
        ]);

        return $this->renderPage(
            ($isEdit ? 'Ubah Turnamen' : 'Buat Turnamen') . ' — Esports Hub',
            'turnamen',
            $content
        );
    }

    // Rakit isi tabel turnamen dengan format rupiah, tanggal, dan badge status
    private function buildTableRows(array $turnamenList, string $search): string
    {
        if (empty($turnamenList)) {
            $msg = $search !== ''
                ? 'Tidak ada turnamen yang cocok dengan pencarian "' . $this->escape($search) . '".'
                : 'Belum ada turnamen terjadwal. Buat turnamen pertama sekarang.';
            return '<tr><td colspan="7" class="empty-state">' . $msg . '</td></tr>';
        }

        $rows = '';
        $no = 1;
        foreach ($turnamenList as $item) {
            $id = (int) $item['id'];
            $nama = $this->escape($item['nama_turnamen']);
            $game = $this->escape($item['nama_game']);
            $platform = $this->escape($item['platform']);
            $hadiah = $this->formatRupiah($item['hadiah']);
            $tanggal = $this->formatDate($item['tanggal']);
            $status = $this->escape($item['status']);
            $statusClass = $this->statusBadgeClass($item['status']);
            $jumlahPendaftar = (int) $item['jumlah_pendaftar'];

            $confirmNote = $jumlahPendaftar > 0
                ? "Hapus turnamen {$item['nama_turnamen']}? {$jumlahPendaftar} data pendaftaran terkait juga akan ikut terhapus."
                : "Hapus turnamen {$item['nama_turnamen']}?";
            $confirmAttr = $this->confirmDeleteAttr($confirmNote);

            $rows .= '<tr>'
                . '<td class="col-num">' . $no++ . '</td>'
                . '<td><div class="cell-primary">' . $nama . '</div><div class="cell-sub">' . $tanggal . '</div></td>'
                . '<td><div class="cell-primary">' . $game . '</div><div class="cell-sub">' . $platform . '</div></td>'
                . '<td class="cell-money">' . $hadiah . '</td>'
                . '<td><span class="count-pill">' . $jumlahPendaftar . ' tim</span></td>'
                . '<td><span class="badge ' . $statusClass . '">' . $status . '</span></td>'
                . '<td class="col-actions">'
                . '<div class="action-group">'
                . '<a href="index.php?entity=turnamen&action=edit&id=' . $id . '" class="btn btn-sm btn-edit">Ubah</a>'
                . '<form method="POST" action="index.php?entity=turnamen&action=delete&id=' . $id . '" class="inline-form" onsubmit="' . $confirmAttr . '">'
                . '<button type="submit" class="btn btn-sm btn-delete">Hapus</button>'
                . '</form>'
                . '</div>'
                . '</td>'
                . '</tr>';
        }

        return $rows;
    }

    // Tentukan warna badge untuk masing-masing status turnamen
    private function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'Pendaftaran' => 'badge-cyan',
            'Berlangsung' => 'badge-emerald',
            'Selesai'     => 'badge-neutral',
            default       => 'badge-neutral',
        };
    }
}

<?php
// ViewModel untuk entitas Pendaftaran: menghubungkan tim dengan turnamen dan memantau status bayar

require_once __DIR__ . '/BaseViewModel.php';

class PendaftaranViewModel extends BaseViewModel
{
    // Pilihan status pembayaran sesuai ENUM di database
    private const STATUS_BAYAR = ['Lunas', 'Menunggu', 'Dibatalkan'];

    private PendaftaranModel $model;
    private TurnamenModel $turnamenModel;
    private TimModel $timModel;

    public function __construct(
        PendaftaranModel $model,
        TurnamenModel $turnamenModel,
        TimModel $timModel
    ) {
        parent::__construct();
        $this->model = $model;
        $this->turnamenModel = $turnamenModel;
        $this->timModel = $timModel;
    }

    // Tampilkan daftar pendaftaran lengkap dengan rekap status bayar
    public function index(string $search = ''): string
    {
        $search = trim($search);
        $list = $this->model->getAll($search);
        $summary = $this->model->getSummary();

        $content = $this->bindTemplate('pendaftaran_list.html', [
            'TOTAL_PENDAFTARAN' => (string) $summary['total_pendaftaran'],
            'TOTAL_LUNAS'       => (string) $summary['total_lunas'],
            'TOTAL_MENUNGGU'    => (string) $summary['total_menunggu'],
            'TOTAL_DIBATALKAN'  => (string) $summary['total_dibatalkan'],
            'SEARCH_QUERY'      => $this->escape($search),
            'RESET_SEARCH_LINK' => $this->renderResetSearchLink('pendaftaran', $search),
            'RESULT_COUNT'      => (string) count($list),
            'TABLE_ROWS'        => $this->buildTableRows($list, $search),
        ]);

        return $this->renderPage('Pendaftaran Turnamen — Esports Hub', 'pendaftaran', $content);
    }

    // Tampilkan form pendaftaran tim ke turnamen
    public function create(array $old = [], array $errors = []): string
    {
        return $this->renderForm('create', null, $old, $errors);
    }

    // Tampilkan form edit pendaftaran berdasarkan id
    public function edit(int $id, array $old = [], array $errors = []): string
    {
        $item = $this->model->getById($id);
        if (!$item) {
            $this->setFlash('error', 'Data pendaftaran tidak ditemukan.');
            $this->redirect('pendaftaran');
        }

        // Pakai inputan lama kalau sebelumnya gagal validasi
        $data = !empty($old) ? $old : $item;
        return $this->renderForm('edit', $id, $data, $errors);
    }

    // Validasi & simpan pendaftaran baru
    public function store(array $post): string
    {
        $data = $this->extractInput($post);
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return $this->create($data, $errors);
        }

        $this->model->create($data);
        $this->setFlash('success', 'Pendaftaran tim ke turnamen berhasil dicatat.');
        $this->redirect('pendaftaran');
    }

    // Validasi & update data pendaftaran
    public function update(int $id, array $post): string
    {
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->setFlash('error', 'Data pendaftaran tidak ditemukan.');
            $this->redirect('pendaftaran');
        }

        $data = $this->extractInput($post);
        $errors = $this->validate($data, $id);

        if (!empty($errors)) {
            return $this->edit($id, $data, $errors);
        }

        $this->model->update($id, $data);
        $this->setFlash('success', 'Data pendaftaran berhasil diperbarui.');
        $this->redirect('pendaftaran');
    }

    // Hapus data pendaftaran
    public function delete(int $id): never
    {
        $item = $this->model->getById($id);
        if (!$item) {
            $this->setFlash('error', 'Data pendaftaran tidak ditemukan.');
            $this->redirect('pendaftaran');
        }

        $this->model->delete($id);
        $this->setFlash('success', 'Data pendaftaran berhasil dihapus.');
        $this->redirect('pendaftaran');
    }

    // Ambil dan bersihkan input dari form pendaftaran
    private function extractInput(array $post): array
    {
        return [
            'id_turnamen'    => trim((string) ($post['id_turnamen'] ?? '')),
            'id_tim'         => trim((string) ($post['id_tim'] ?? '')),
            'status_bayar'   => trim((string) ($post['status_bayar'] ?? 'Menunggu')),
            'tanggal_daftar' => trim((string) ($post['tanggal_daftar'] ?? '')),
        ];
    }

    // Validasi pilihan turnamen, tim, duplikasi pasangan, status bayar, dan tanggal
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $validTurnamen = false;
        $validTim = false;

        if ($data['id_turnamen'] === '' || !ctype_digit($data['id_turnamen'])) {
            $errors['id_turnamen'] = 'Pilih turnamen yang valid.';
        } elseif ($this->turnamenModel->getById((int) $data['id_turnamen']) === null) {
            $errors['id_turnamen'] = 'Turnamen yang dipilih tidak ditemukan.';
        } else {
            $validTurnamen = true;
        }

        if ($data['id_tim'] === '' || !ctype_digit($data['id_tim'])) {
            $errors['id_tim'] = 'Pilih tim yang valid.';
        } elseif ($this->timModel->getById((int) $data['id_tim']) === null) {
            $errors['id_tim'] = 'Tim yang dipilih tidak ditemukan.';
        } else {
            $validTim = true;
        }

        // Cek kombinasi turnamen + tim biar satu tim ga bisa daftar ganda di turnamen yang sama
        if ($validTurnamen && $validTim) {
            if ($this->model->existsPair((int) $data['id_turnamen'], (int) $data['id_tim'], $excludeId)) {
                $errors['id_tim'] = 'Tim ini sudah terdaftar pada turnamen tersebut.';
            }
        }

        if (!in_array($data['status_bayar'], self::STATUS_BAYAR, true)) {
            $errors['status_bayar'] = 'Status pembayaran tidak valid.';
        }

        if ($data['tanggal_daftar'] === '') {
            $errors['tanggal_daftar'] = 'Tanggal pendaftaran wajib diisi.';
        } elseif (!$this->isValidDate($data['tanggal_daftar'])) {
            $errors['tanggal_daftar'] = 'Format tanggal pendaftaran tidak valid (YYYY-MM-DD).';
        }

        return $errors;
    }

    // Bangun dropdown turnamen & tim lalu bind ke pendaftaran_form.html
    private function renderForm(string $mode, ?int $id, array $data, array $errors): string
    {
        $isEdit = $mode === 'edit';
        $turnamenList = $this->turnamenModel->getAllSimple();
        $timList = $this->timModel->getAllSimple();

        $selectedTurnamen = (string) ($data['id_turnamen'] ?? '');
        $turnamenOptions = '<option value="">-- Pilih Turnamen --</option>';
        foreach ($turnamenList as $t) {
            $tid = (string) $t['id'];
            $selected = $tid === $selectedTurnamen ? ' selected' : '';
            $label = $this->escape($t['nama_turnamen'] . ' — ' . $t['nama_game'] . ' (' . $t['status'] . ')');
            $turnamenOptions .= '<option value="' . $this->escape($tid) . '"' . $selected . '>' . $label . '</option>';
        }

        $selectedTim = (string) ($data['id_tim'] ?? '');
        $timOptions = '<option value="">-- Pilih Tim --</option>';
        foreach ($timList as $tm) {
            $tmid = (string) $tm['id'];
            $selected = $tmid === $selectedTim ? ' selected' : '';
            $label = $this->escape('[' . $tm['tag_tim'] . '] ' . $tm['nama_tim'] . ' — ' . $tm['asal_kota']);
            $timOptions .= '<option value="' . $this->escape($tmid) . '"' . $selected . '>' . $label . '</option>';
        }

        $selectedStatus = (string) ($data['status_bayar'] ?? 'Menunggu');
        $statusOptions = '';
        foreach (self::STATUS_BAYAR as $status) {
            $selected = $status === $selectedStatus ? ' selected' : '';
            $esc = $this->escape($status);
            $statusOptions .= '<option value="' . $esc . '"' . $selected . '>' . $esc . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=pendaftaran&action=update&id=' . (int) $id
            : 'index.php?entity=pendaftaran&action=store';

        $content = $this->bindTemplate('pendaftaran_form.html', [
            'FORM_TITLE'         => $isEdit ? 'Ubah Pendaftaran' : 'Daftarkan Tim ke Turnamen',
            'FORM_SUBTITLE'      => $isEdit
                ? 'Perbarui status pembayaran, turnamen, atau tim yang terdaftar.'
                : 'Hubungkan tim esports dengan turnamen yang ingin diikuti.',
            'FORM_ACTION'        => $formAction,
            'SUBMIT_LABEL'       => $isEdit ? 'Simpan Perubahan' : 'Simpan Pendaftaran',
            'TURNAMEN_OPTIONS'   => $turnamenOptions,
            'TIM_OPTIONS'        => $timOptions,
            'STATUS_OPTIONS'     => $statusOptions,
            'TANGGAL_DAFTAR'     => $this->escape($data['tanggal_daftar'] ?? date('Y-m-d')),
            'ERR_ID_TURNAMEN'    => $this->fieldErrorHtml($errors, 'id_turnamen'),
            'ERR_ID_TIM'         => $this->fieldErrorHtml($errors, 'id_tim'),
            'ERR_STATUS_BAYAR'   => $this->fieldErrorHtml($errors, 'status_bayar'),
            'ERR_TANGGAL_DAFTAR' => $this->fieldErrorHtml($errors, 'tanggal_daftar'),
            'CLS_ID_TURNAMEN'    => $this->fieldErrorClass($errors, 'id_turnamen'),
            'CLS_ID_TIM'         => $this->fieldErrorClass($errors, 'id_tim'),
            'CLS_STATUS_BAYAR'   => $this->fieldErrorClass($errors, 'status_bayar'),
            'CLS_TANGGAL_DAFTAR' => $this->fieldErrorClass($errors, 'tanggal_daftar'),
        ]);

        return $this->renderPage(
            ($isEdit ? 'Ubah Pendaftaran' : 'Tambah Pendaftaran') . ' — Esports Hub',
            'pendaftaran',
            $content
        );
    }

    // Rakit baris tabel pendaftaran dengan info turnamen, game, tim, dan badge status bayar
    private function buildTableRows(array $list, string $search): string
    {
        if (empty($list)) {
            $msg = $search !== ''
                ? 'Tidak ada pendaftaran yang cocok dengan pencarian "' . $this->escape($search) . '".'
                : 'Belum ada pendaftaran turnamen.';
            return '<tr><td colspan="6" class="empty-state">' . $msg . '</td></tr>';
        }

        $rows = '';
        $no = 1;
        foreach ($list as $item) {
            $id = (int) $item['id'];
            $turnamen = $this->escape($item['nama_turnamen']);
            $game = $this->escape($item['nama_game']);
            $tim = $this->escape($item['nama_tim']);
            $tag = $this->escape($item['tag_tim']);
            $kapten = $this->escape($item['kapten']);
            $tanggalDaftar = $this->formatDate($item['tanggal_daftar']);
            $status = $this->escape($item['status_bayar']);
            $statusClass = $this->statusBadgeClass($item['status_bayar']);

            $confirmAttr = $this->confirmDeleteAttr("Hapus pendaftaran tim [{$item['tag_tim']}] pada {$item['nama_turnamen']}?");

            $rows .= '<tr>'
                . '<td class="col-num">' . $no++ . '</td>'
                . '<td><div class="cell-primary">' . $turnamen . '</div><div class="cell-sub">' . $game . '</div></td>'
                . '<td>'
                . '<div class="team-cell"><span class="team-tag">[' . $tag . ']</span><span class="cell-primary">' . $tim . '</span></div>'
                . '<div class="cell-sub">Kapten: ' . $kapten . '</div>'
                . '</td>'
                . '<td>' . $tanggalDaftar . '</td>'
                . '<td><span class="badge ' . $statusClass . '">' . $status . '</span></td>'
                . '<td class="col-actions">'
                . '<div class="action-group">'
                . '<a href="index.php?entity=pendaftaran&action=edit&id=' . $id . '" class="btn btn-sm btn-edit">Ubah</a>'
                . '<form method="POST" action="index.php?entity=pendaftaran&action=delete&id=' . $id . '" class="inline-form" onsubmit="' . $confirmAttr . '">'
                . '<button type="submit" class="btn btn-sm btn-delete">Hapus</button>'
                . '</form>'
                . '</div>'
                . '</td>'
                . '</tr>';
        }

        return $rows;
    }

    // Tentukan warna badge berdasarkan status pembayaran
    private function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'Lunas'      => 'badge-emerald',
            'Menunggu'   => 'badge-amber',
            'Dibatalkan' => 'badge-rose',
            default      => 'badge-neutral',
        };
    }
}

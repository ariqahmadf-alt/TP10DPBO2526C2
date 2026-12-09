<?php
// ViewModel untuk entitas Tim Esports: kelola CRUD tim, validasi tag unik, dan binding template

require_once __DIR__ . '/BaseViewModel.php';

class TimViewModel extends BaseViewModel
{
    private TimModel $model;

    public function __construct(TimModel $model)
    {
        parent::__construct();
        $this->model = $model;
    }

    // Tampilkan halaman daftar tim beserta statistik total tim & cakupan kota
    public function index(string $search = ''): string
    {
        $search = trim($search);
        $teams = $this->model->getAll($search);
        $summary = $this->model->getSummary();

        $content = $this->bindTemplate('tim_list.html', [
            'TOTAL_TIM'         => (string) $summary['total_tim'],
            'TIM_AKTIF'         => (string) $summary['tim_aktif'],
            'TOTAL_KOTA'        => (string) $summary['total_kota'],
            'SEARCH_QUERY'      => $this->escape($search),
            'RESET_SEARCH_LINK' => $this->renderResetSearchLink('tim', $search),
            'RESULT_COUNT'      => (string) count($teams),
            'TABLE_ROWS'        => $this->buildTableRows($teams, $search),
        ]);

        return $this->renderPage('Daftar Tim — Esports Hub', 'tim', $content);
    }

    // Tampilkan form tambah tim baru
    public function create(array $old = [], array $errors = []): string
    {
        return $this->renderForm('create', null, $old, $errors);
    }

    // Tampilkan form ubah tim dengan data lama terisi
    public function edit(int $id, array $old = [], array $errors = []): string
    {
        $tim = $this->model->getById($id);
        if (!$tim) {
            $this->setFlash('error', 'Data tim tidak ditemukan.');
            $this->redirect('tim');
        }

        // Pakai inputan sebelumnya kalau baru gagal validasi
        $data = !empty($old) ? $old : $tim;
        return $this->renderForm('edit', $id, $data, $errors);
    }

    // Validasi & simpan tim baru
    public function store(array $post): string
    {
        $data = $this->extractInput($post);
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return $this->create($data, $errors);
        }

        $this->model->create($data);
        $this->setFlash('success', 'Tim "' . $data['nama_tim'] . ' [' . strtoupper($data['tag_tim']) . ']" berhasil didaftarkan.');
        $this->redirect('tim');
    }

    // Validasi & update profil tim
    public function update(int $id, array $post): string
    {
        $existing = $this->model->getById($id);
        if (!$existing) {
            $this->setFlash('error', 'Data tim tidak ditemukan.');
            $this->redirect('tim');
        }

        $data = $this->extractInput($post);
        $errors = $this->validate($data, $id);

        if (!empty($errors)) {
            return $this->edit($id, $data, $errors);
        }

        $this->model->update($id, $data);
        $this->setFlash('success', 'Tim "' . $data['nama_tim'] . ' [' . strtoupper($data['tag_tim']) . ']" berhasil diperbarui.');
        $this->redirect('tim');
    }

    // Hapus tim beserta notifikasi kalau ada pendaftaran yang ikut terhapus
    public function delete(int $id): never
    {
        $tim = $this->model->getById($id);
        if (!$tim) {
            $this->setFlash('error', 'Data tim tidak ditemukan.');
            $this->redirect('tim');
        }

        // Cek pendaftaran terkait yang ikut terhapus otomatis lewat ON DELETE CASCADE
        $pendaftaranCount = $this->model->countPendaftaran($id);
        $this->model->delete($id);

        if ($pendaftaranCount > 0) {
            $this->setFlash(
                'success',
                'Tim "' . $tim['nama_tim'] . '" dihapus beserta ' . $pendaftaranCount . ' data pendaftaran terkait.'
            );
        } else {
            $this->setFlash('success', 'Tim "' . $tim['nama_tim'] . '" berhasil dihapus.');
        }

        $this->redirect('tim');
    }

    // Ambil input form tim (tag langsung dijadikan huruf besar)
    private function extractInput(array $post): array
    {
        return [
            'nama_tim'  => trim((string) ($post['nama_tim'] ?? '')),
            'tag_tim'   => strtoupper(trim((string) ($post['tag_tim'] ?? ''))),
            'kapten'    => trim((string) ($post['kapten'] ?? '')),
            'asal_kota' => trim((string) ($post['asal_kota'] ?? '')),
        ];
    }

    // Validasi nama tim, format tag (2-10 alfanumerik), kapten, dan asal kota
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if ($data['nama_tim'] === '') {
            $errors['nama_tim'] = 'Nama tim wajib diisi.';
        } elseif ($this->strLength($data['nama_tim']) > 100) {
            $errors['nama_tim'] = 'Nama tim maksimal 100 karakter.';
        } elseif ($this->model->existsByNama($data['nama_tim'], $excludeId)) {
            $errors['nama_tim'] = 'Nama tim sudah digunakan.';
        }

        if ($data['tag_tim'] === '') {
            $errors['tag_tim'] = 'Tag tim wajib diisi.';
        } elseif (!preg_match('/^[A-Z0-9]{2,10}$/', $data['tag_tim'])) {
            $errors['tag_tim'] = 'Tag tim harus 2–10 karakter huruf/angka tanpa spasi (mis. GVG).';
        } elseif ($this->model->existsByTag($data['tag_tim'], $excludeId)) {
            $errors['tag_tim'] = 'Tag tim sudah digunakan oleh tim lain.';
        }

        if ($data['kapten'] === '') {
            $errors['kapten'] = 'Nama kapten wajib diisi.';
        } elseif ($this->strLength($data['kapten']) > 100) {
            $errors['kapten'] = 'Nama kapten maksimal 100 karakter.';
        }

        if ($data['asal_kota'] === '') {
            $errors['asal_kota'] = 'Asal kota wajib diisi.';
        } elseif ($this->strLength($data['asal_kota']) > 80) {
            $errors['asal_kota'] = 'Asal kota maksimal 80 karakter.';
        }

        return $errors;
    }

    // Bind data form tambah/ubah tim ke tim_form.html
    private function renderForm(string $mode, ?int $id, array $data, array $errors): string
    {
        $isEdit = $mode === 'edit';
        $formAction = $isEdit
            ? 'index.php?entity=tim&action=update&id=' . (int) $id
            : 'index.php?entity=tim&action=store';

        $content = $this->bindTemplate('tim_form.html', [
            'FORM_TITLE'    => $isEdit ? 'Ubah Data Tim' : 'Tambah Tim Esports',
            'FORM_SUBTITLE' => $isEdit
                ? 'Perbarui profil tim, tag, kapten, atau asal kota.'
                : 'Daftarkan tim esports baru agar bisa mengikuti turnamen.',
            'FORM_ACTION'   => $formAction,
            'SUBMIT_LABEL'  => $isEdit ? 'Simpan Perubahan' : 'Tambah Tim',
            'NAMA_TIM'      => $this->escape($data['nama_tim'] ?? ''),
            'TAG_TIM'       => $this->escape($data['tag_tim'] ?? ''),
            'KAPTEN'        => $this->escape($data['kapten'] ?? ''),
            'ASAL_KOTA'     => $this->escape($data['asal_kota'] ?? ''),
            'ERR_NAMA_TIM'  => $this->fieldErrorHtml($errors, 'nama_tim'),
            'ERR_TAG_TIM'   => $this->fieldErrorHtml($errors, 'tag_tim'),
            'ERR_KAPTEN'    => $this->fieldErrorHtml($errors, 'kapten'),
            'ERR_ASAL_KOTA' => $this->fieldErrorHtml($errors, 'asal_kota'),
            'CLS_NAMA_TIM'  => $this->fieldErrorClass($errors, 'nama_tim'),
            'CLS_TAG_TIM'   => $this->fieldErrorClass($errors, 'tag_tim'),
            'CLS_KAPTEN'    => $this->fieldErrorClass($errors, 'kapten'),
            'CLS_ASAL_KOTA' => $this->fieldErrorClass($errors, 'asal_kota'),
        ]);

        return $this->renderPage(
            ($isEdit ? 'Ubah Tim' : 'Tambah Tim') . ' — Esports Hub',
            'tim',
            $content
        );
    }

    // Susun baris tabel tim beserta tag monospace [TAG]
    private function buildTableRows(array $teams, string $search): string
    {
        if (empty($teams)) {
            $msg = $search !== ''
                ? 'Tidak ada tim yang cocok dengan pencarian "' . $this->escape($search) . '".'
                : 'Belum ada tim terdaftar.';
            return '<tr><td colspan="6" class="empty-state">' . $msg . '</td></tr>';
        }

        $rows = '';
        $no = 1;
        foreach ($teams as $tim) {
            $id = (int) $tim['id'];
            $nama = $this->escape($tim['nama_tim']);
            $tag = $this->escape($tim['tag_tim']);
            $kapten = $this->escape($tim['kapten']);
            $kota = $this->escape($tim['asal_kota']);
            $jumlahTurnamen = (int) $tim['jumlah_turnamen'];

            $confirmNote = $jumlahTurnamen > 0
                ? "Hapus tim {$tim['nama_tim']}? {$jumlahTurnamen} data pendaftaran turnamen terkait juga akan terhapus."
                : "Hapus tim {$tim['nama_tim']}?";
            $confirmAttr = $this->confirmDeleteAttr($confirmNote);

            $rows .= '<tr>'
                . '<td class="col-num">' . $no++ . '</td>'
                . '<td>'
                . '<div class="team-cell">'
                . '<span class="team-tag">[' . $tag . ']</span>'
                . '<span class="cell-primary">' . $nama . '</span>'
                . '</div>'
                . '</td>'
                . '<td>' . $kapten . '</td>'
                . '<td>' . $kota . '</td>'
                . '<td><span class="count-pill">' . $jumlahTurnamen . ' turnamen</span></td>'
                . '<td class="col-actions">'
                . '<div class="action-group">'
                . '<a href="index.php?entity=tim&action=edit&id=' . $id . '" class="btn btn-sm btn-edit">Ubah</a>'
                . '<form method="POST" action="index.php?entity=tim&action=delete&id=' . $id . '" class="inline-form" onsubmit="' . $confirmAttr . '">'
                . '<button type="submit" class="btn btn-sm btn-delete">Hapus</button>'
                . '</form>'
                . '</div>'
                . '</td>'
                . '</tr>';
        }

        return $rows;
    }
}

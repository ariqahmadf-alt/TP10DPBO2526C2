<?php
// Base class untuk semua ViewModel: berisi helper data binding template HTML,
// sanitasi XSS, flash notification, dan format tanggal/rupiah.

abstract class BaseViewModel
{
    // Lokasi folder template HTML murni
    protected string $viewsDir;

    public function __construct()
    {
        $this->viewsDir = __DIR__ . '/../Views';
    }

    // Escape karakter HTML biar aman dari XSS, sekalian escape "{{" biar tidak ketimpa str_replace
    protected function escape(mixed $value): string
    {
        $escaped = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return str_replace('{{', '&#123;&#123;', $escaped);
    }

    // Data binding inti: baca file .html murni lalu ganti semua placeholder {{KEY}}
    protected function bindTemplate(string $templateFile, array $data): string
    {
        $path = $this->viewsDir . '/' . $templateFile;
        $template = file_get_contents($path);

        if ($template === false) {
            throw new RuntimeException('Template tidak ditemukan: ' . $templateFile);
        }

        $search = [];
        $replace = [];

        foreach ($data as $key => $value) {
            $search[] = '{{' . $key . '}}';
            $replace[] = (string) $value;
        }

        return str_replace($search, $replace, $template);
    }

    // Bungkus konten halaman ke dalam master layout (layout.html)
    protected function renderPage(string $title, string $activeEntity, string $contentHtml): string
    {
        return $this->bindTemplate('layout.html', [
            'TITLE'           => $this->escape($title),
            'NAV_TURNAMEN'    => $activeEntity === 'turnamen' ? 'active' : '',
            'NAV_GAME'        => $activeEntity === 'game' ? 'active' : '',
            'NAV_TIM'         => $activeEntity === 'tim' ? 'active' : '',
            'NAV_PENDAFTARAN' => $activeEntity === 'pendaftaran' ? 'active' : '',
            'FLASH_MESSAGE'   => $this->consumeFlashHtml(),
            'CONTENT'         => $contentHtml,
            'YEAR'            => date('Y'),
        ]);
    }

    // Simpan pesan notifikasi sekali tampil di session (pola PRG)
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    // Ambil flash message dari session lalu langsung hapus biar tidak muncul lagi saat refresh
    protected function consumeFlashHtml(): string
    {
        if (empty($_SESSION['flash'])) {
            return '';
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        $allowedTypes = ['success', 'error', 'warning', 'info'];
        $type = in_array($flash['type'] ?? '', $allowedTypes, true) ? $flash['type'] : 'info';
        $message = $this->escape($flash['message'] ?? '');

        return '<div class="alert alert-' . $type . '" role="alert">'
            . '<span class="alert-dot"></span>'
            . '<span>' . $message . '</span>'
            . '</div>';
    }

    // Redirect ke halaman entity tujuan setelah proses POST selesai
    protected function redirect(string $entity, string $action = 'index'): never
    {
        $url = 'index.php?entity=' . urlencode($entity);
        if ($action !== 'index') {
            $url .= '&action=' . urlencode($action);
        }
        header('Location: ' . $url);
        exit;
    }

    // Format angka jadi format Rupiah (contoh: Rp 250.000.000)
    protected function formatRupiah(int|string $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    // Format tanggal YYYY-MM-DD jadi lebih enak dibaca (misal: 18 Jan 2027)
    protected function formatDate(string $date): string
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dt) {
            return $this->escape($date);
        }

        $bulan = [
            1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
            5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Agu',
            9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $m = (int) $dt->format('n');
        return $dt->format('d') . ' ' . ($bulan[$m] ?? $dt->format('M')) . ' ' . $dt->format('Y');
    }

    // Cek apakah string tanggal benar-benar valid dengan format YYYY-MM-DD
    protected function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    // Hitung panjang karakter (pakai mb_strlen kalau tersedia biar karakter UTF-8 akurat)
    protected function strLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    // Render teks pesan error merah di bawah kolom input kalau validasi gagal
    protected function fieldErrorHtml(array $errors, string $field): string
    {
        if (empty($errors[$field])) {
            return '';
        }
        return '<p class="field-error">' . $this->escape($errors[$field]) . '</p>';
    }

    // Tambah class "is-invalid" ke input yang bermasalah biar border-nya jadi merah
    protected function fieldErrorClass(array $errors, string $field): string
    {
        return empty($errors[$field]) ? '' : ' is-invalid';
    }

    // Tampilkan tombol Reset cuma saat kotak pencarian lagi terisi
    protected function renderResetSearchLink(string $entity, string $search): string
    {
        if ($search === '') {
            return '';
        }
        return '<a href="index.php?entity=' . $this->escape($entity) . '" class="btn btn-ghost">Reset</a>';
    }

    // Bikin atribut onsubmit confirm() yang aman walau nama data mengandung tanda kutip
    protected function confirmDeleteAttr(string $message): string
    {
        $jsString = json_encode($message, JSON_UNESCAPED_UNICODE);
        return 'return confirm(' . $this->escape($jsString ?: '""') . ');';
    }
}

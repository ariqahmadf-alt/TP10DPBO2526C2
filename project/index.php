<?php
// Entry point & router utama aplikasi Esports Hub (MVVM Pure HTML View)
// Semua request masuk lewat sini berdasarkan parameter entity & action

// Mulai session buat nyimpan notifikasi flash antar halaman
session_start();

// Load koneksi database, seluruh Model, dan seluruh ViewModel
require_once __DIR__ . '/config/database.php';

require_once __DIR__ . '/Models/GameModel.php';
require_once __DIR__ . '/Models/TurnamenModel.php';
require_once __DIR__ . '/Models/TimModel.php';
require_once __DIR__ . '/Models/PendaftaranModel.php';

require_once __DIR__ . '/ViewModels/GameViewModel.php';
require_once __DIR__ . '/ViewModels/TurnamenViewModel.php';
require_once __DIR__ . '/ViewModels/TimViewModel.php';
require_once __DIR__ . '/ViewModels/PendaftaranViewModel.php';

// Ambil parameter dari URL, default-nya buka halaman daftar turnamen
$entity = $_GET['entity'] ?? 'turnamen';
$action = $_GET['action'] ?? 'index';
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$search = (string) ($_GET['q'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Pastikan entity yang diminta valid, kalau ngaco balikin ke turnamen
$allowedEntities = ['turnamen', 'game', 'tim', 'pendaftaran'];
if (!in_array($entity, $allowedEntities, true)) {
    $entity = 'turnamen';
}

try {
    // Siapkan koneksi DB dan semua model yang dibutuhkan
    $database = new Database();
    $pdo = $database->getConnection();

    $gameModel = new GameModel($pdo);
    $turnamenModel = new TurnamenModel($pdo);
    $timModel = new TimModel($pdo);
    $pendaftaranModel = new PendaftaranModel($pdo);

    // Pilih ViewModel sesuai entity yang lagi dibuka
    $viewModel = match ($entity) {
        'game'        => new GameViewModel($gameModel),
        'turnamen'    => new TurnamenViewModel($turnamenModel, $gameModel),
        'tim'         => new TimViewModel($timModel),
        'pendaftaran' => new PendaftaranViewModel($pendaftaranModel, $turnamenModel, $timModel),
    };

    // Arahkan request ke method ViewModel (aksi ubah data wajib pakai POST)
    switch ($action) {
        // Halaman form tambah data baru
        case 'create':
            echo $viewModel->create();
            break;

        // Proses simpan data baru dari form
        case 'store':
            if ($method !== 'POST') {
                header('Location: index.php?entity=' . urlencode($entity));
                exit;
            }
            echo $viewModel->store($_POST);
            break;

        // Halaman form edit berdasarkan id
        case 'edit':
            echo $viewModel->edit($id);
            break;

        // Proses simpan perubahan data
        case 'update':
            if ($method !== 'POST') {
                header('Location: index.php?entity=' . urlencode($entity));
                exit;
            }
            echo $viewModel->update($id, $_POST);
            break;

        // Proses hapus data (harus POST biar aman)
        case 'delete':
            if ($method !== 'POST') {
                header('Location: index.php?entity=' . urlencode($entity));
                exit;
            }
            $viewModel->delete($id);
            break;

        // Default: tampilkan daftar data (mendukung pencarian ?q=...)
        case 'index':
        default:
            echo $viewModel->index($search);
            break;
    }
} catch (PDOException $e) {
    // Tampilkan halaman error yang rapi kalau koneksi/query database bermasalah
    http_response_code(500);
    $safeError = htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
        . '<title>Kesalahan Database — Esports Hub</title>'
        . '<link rel="stylesheet" href="assets/css/style.css"></head><body>'
        . '<main class="container" style="padding-top:4rem;">'
        . '<div class="card" style="max-width:640px;margin:0 auto;">'
        . '<h1 style="margin-bottom:0.75rem;color:#fb7185;">Terjadi Kesalahan Database</h1>'
        . '<p style="color:#94a3b8;margin-bottom:1rem;">Pastikan service MySQL berjalan dan file <code>database/esports_hub.sql</code> sudah diimpor ke database <code>esports_hub_db</code>.</p>'
        . '<pre style="background:#090d16;padding:1rem;border-radius:8px;overflow:auto;color:#fda4af;font-size:0.85rem;">' . $safeError . '</pre>'
        . '</div></main></body></html>';
}

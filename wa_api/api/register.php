<?php
// api/register.php - REGISTRASI + WHATSAPP

error_reporting(0);
ini_set('display_errors', 0);

// ===== HEADER JSON =====
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// ===== FUNGSI RESPONSE =====
function jsonResponse($success, $message, $data = null) {
    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

// ===== CEK METHOD =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Gunakan metode POST');
}

// ===== AMBIL DATA =====
$nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$no_hp = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

// ===== VALIDASI =====
if (empty($nama) || empty($email) || empty($no_hp) || empty($password)) {
    jsonResponse(false, 'Semua field harus diisi!');
}

// ===== KONEKSI DATABASE =====
try {
    $pdo = new PDO("mysql:host=localhost;dbname=wa_api;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    jsonResponse(false, 'Koneksi database gagal: ' . $e->getMessage());
}

// ===== NORMALISASI NOMOR =====
function formatNomor($nomor) {
    $nomor = preg_replace('/[^0-9]/', '', $nomor);
    if (substr($nomor, 0, 1) == '0') {
        $nomor = '62' . substr($nomor, 1);
    }
    return $nomor;
}
$no_hp_clean = formatNomor($no_hp);

// ===== CEK DUPLIKAT =====
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR no_hp = ?");
$stmt->execute([$email, $no_hp_clean]);
$count = $stmt->fetchColumn();

if ($count > 0) {
    jsonResponse(false, 'Email atau nomor WhatsApp sudah terdaftar!');
}

// ===== SIMPAN =====
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password) VALUES (?, ?, ?, ?)");
$saved = $stmt->execute([$nama, $email, $no_hp_clean, $hashedPassword]);

if (!$saved) {
    jsonResponse(false, 'Gagal menyimpan data!');
}

// ===== KIRIM WHATSAPP =====
$waStatus = 'tidak_dikirim';
$waMessage = 'Fonnte belum dikonfigurasi';

$fonnteFile = __DIR__ . '/../functions/fonnte.php';
if (file_exists($fonnteFile)) {
    require_once $fonnteFile;
    if (function_exists('kirimWhatsApp')) {
        try {
            $pesan = "🎉 REGISTRASI BERHASIL\n\n";
            $pesan .= "Halo, $nama! 👋\n\n";
            $pesan .= "Selamat, akun Anda telah berhasil dibuat.\n\n";
            $pesan .= "📧 Email: $email\n";
            $pesan .= "📱 WhatsApp: $no_hp\n\n";
            $pesan .= "Terima kasih telah melakukan registrasi.";
            
            $response = kirimWhatsApp($no_hp_clean, $pesan);
            $data = json_decode($response, true);
            
            if ($data && isset($data['status']) && $data['status']) {
                $waStatus = 'terkirim';
                $waMessage = 'WhatsApp berhasil dikirim!';
            } else {
                $waStatus = 'gagal';
                $waMessage = 'Gagal mengirim WhatsApp';
            }
        } catch (Exception $e) {
            $waStatus = 'gagal';
            $waMessage = $e->getMessage();
        }
    }
}

// ===== RESPONSE =====
jsonResponse(true, 'Registrasi berhasil!', [
    'nama' => $nama,
    'email' => $email,
    'no_hp' => $no_hp_clean,
    'whatsapp' => [
        'status' => $waStatus,
        'message' => $waMessage
    ]
]);
?>
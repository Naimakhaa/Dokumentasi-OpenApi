<?php

// Tampilkan error (untuk debugging, boleh dimatikan kalau sudah selesai)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Header API
header('Content-Type: application/json');

// Koneksi Database (DISESUAIKAN DENGAN CODE 2)
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=pbo_api_student",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error'  => 'Koneksi database gagal',
        'detail' => $e->getMessage()
    ]);
    exit;
}

// Method HTTP
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ------------------------------
// BLOK FALLBACK ROUTING (VERSI DOSEN — DIPERBAIKI)
// ------------------------------

$uri         = $_SERVER['REQUEST_URI']  ?? '/';
$script_name = $_SERVER['SCRIPT_NAME']  ?? '';

$path_only = strtok($uri, '?'); // hapus query string
$base_path = dirname($script_name);
$base_path = rtrim($base_path, '/') . '/api.php/';

if (strpos($path_only, $base_path) === 0) {

    $clean_path = substr($path_only, strlen($base_path));

} else {

    $base_path_clean = rtrim(dirname($script_name), '/') . '/';

    if (strpos($path_only, $base_path_clean) === 0) {
        $clean_path = substr($path_only, strlen($base_path_clean));
    } else {
        $clean_path = $path_only;
    }
}

// Pisah path jadi array: /students/4 -> ["students", "4"]
$path = explode('/', trim($clean_path, '/'));

// ------------------------------
// AMBIL ID VIA PATH ATAU QUERY
// ------------------------------

// PATH: /students/4 -> $path[1] = 4
// QUERY: ?id=4      -> $_GET['id']
$id          = $_GET['id'] ?? ($path[1] ?? null);
$id_from_get = isset($_GET['id']); // TRUE kalau dari ?id=

// Jika bukan endpoint students dan juga bukan ?id=, beri 404
if (($path[0] ?? '') !== 'students' && !$id_from_get) {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
    exit;
}

// ------------------------------
// LOGIKA CRUD (SUDAH DISESUAIKAN DENGAN DB BARU)
// ------------------------------

if ($method === 'GET' && !$id) {

    // GET semua mahasiswa: GET /students
    if (($path[0] ?? '') === 'students') {
        $stmt = $pdo->query("SELECT * FROM students");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint tidak valid untuk GET All']);
    }

} elseif ($method === 'GET' && $id) {

    // GET mahasiswa berdasarkan ID (id PK, BUKAN lagi nim)
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        http_response_code(404);
        echo json_encode(['error' => 'Mahasiswa tidak ditemukan']);
    } else {
        echo json_encode($result);
    }

} elseif ($method === 'POST') {

    // Tambah data mahasiswa: POST /students
    $data = json_decode(file_get_contents('php://input'), true);

    if (($path[0] ?? '') === 'students'
        && isset($data['nim'], $data['name'], $data['major'])) {

        $stmt = $pdo->prepare(
            "INSERT INTO students (nim, name, major) VALUES (?,?,?)"
        );

        try {
            $stmt->execute([$data['nim'], $data['name'], $data['major']]);
            http_response_code(201);
            echo json_encode([
                'message' => 'Mahasiswa berhasil ditambahkan',
                'id'      => $pdo->lastInsertId()  // id AUTO_INCREMENT dari DB
            ]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode([
                'error'  => 'Gagal menambahkan data (mungkin NIM sudah ada)',
                'detail' => $e->getMessage()
            ]);
        }

    } else {
        http_response_code(400);
        echo json_encode([
            'error' => 'Data POST tidak lengkap atau Endpoint salah.'
        ]);
    }

} elseif ($method === 'PUT' && $id) {

    // Update data mahasiswa: PUT /students/ID atau ?id=ID
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['nim'], $data['name'], $data['major'])) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Data PUT tidak lengkap (butuh nim, name, major).'
        ]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE students
         SET nim = ?, name = ?, major = ?
         WHERE id = ?"
    );
    $stmt->execute([$data['nim'], $data['name'], $data['major'], $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'error' => 'Mahasiswa tidak ditemukan atau data sama.'
        ]);
    } else {
        echo json_encode(['message' => 'Mahasiswa berhasil diupdate']);
    }

} elseif ($method === 'DELETE' && $id) {

    // Hapus mahasiswa: DELETE /students/ID atau ?id=ID
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Mahasiswa tidak ditemukan']);
    } else {
        echo json_encode(['message' => 'Mahasiswa berhasil dihapus']);
    }

} else {

    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan untuk endpoint ini.']);

}

?>

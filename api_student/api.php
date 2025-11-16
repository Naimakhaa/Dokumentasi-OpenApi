<?php
// Debug (boleh dimatikan kalau sudah selesai)
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight CORS (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=pbo_api_student", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database gagal', 'detail' => $e->getMessage()]);
    exit;
}

$method   = $_SERVER['REQUEST_METHOD'];
$inputRaw = file_get_contents("php://input");
$input    = json_decode($inputRaw, true);

// Ambil PATH_INFO, contoh: "/students/4"
$pathInfo = $_SERVER['PATH_INFO'] ?? '';          
$segments = array_values(array_filter(explode('/', trim($pathInfo, '/'))));
// $segments[0] = "students", $segments[1] = "4" (kalau ada)

// Pastikan resource-nya "students"
$resource = $segments[0] ?? null;
$pathId   = $segments[1] ?? null;

// fallback: kalau tidak lewat path, coba cek query string ?id=4
$id = $pathId ?? ($_GET['id'] ?? null);

// Kalau resource bukan "students", kirim 404
if ($resource !== 'students') {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint tidak ditemukan']);
    exit;
}

switch ($method) {

    
    // GET /students        -> ambil semua
    // GET /students/{id}   -> ambil satu berdasarkan id
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                http_response_code(404);
                echo json_encode(['error' => 'Data tidak ditemukan']);
            } else {
                echo json_encode($data);
            }
        } else {
            $stmt = $pdo->query("SELECT * FROM students");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        break;

    // POST /students       -> tambah data baru
    case 'POST':
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['error' => 'Body harus berupa JSON']);
            break;
        }

        if (!isset($input['nim'], $input['name'], $input['major'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Data POST tidak lengkap (butuh nim, name, major)']);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO students (nim, name, major) VALUES (?, ?, ?)");

        try {
            $stmt->execute([$input['nim'], $input['name'], $input['major']]);
            http_response_code(201);
            echo json_encode(['message' => 'Data mahasiswa berhasil ditambahkan', 'id' => $pdo->lastInsertId()]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode([
                'error'  => 'Gagal menambahkan data',
                'detail' => $e->getMessage()
            ]);
        }
        break;

    // PUT /students/{id}   -> update data berdasarkan id
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib dikirim di path, misal /students/4']);
            break;
        }

        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['error' => 'Body harus berupa JSON']);
            break;
        }

        if (!isset($input['nim'], $input['name'], $input['major'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Data PUT tidak lengkap (butuh nim, name, major)']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE students SET nim = ?, name = ?, major = ? WHERE id = ?");
        $stmt->execute([$input['nim'], $input['name'], $input['major'], $id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Data tidak ditemukan atau tidak ada perubahan']);
        } else {
            echo json_encode(['message' => 'Data mahasiswa berhasil diubah']);
        }
        break;

    // =====================================================================
    // DELETE /students/{id} -> hapus data berdasarkan id
    // =====================================================================
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID wajib dikirim di path, misal /students/4']);
            break;
        }

        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Data tidak ditemukan']);
        } else {
            echo json_encode(['message' => 'Data mahasiswa berhasil dihapus']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method tidak diizinkan']);
        break;
}
?>

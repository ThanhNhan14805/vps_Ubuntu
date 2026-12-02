<?php
// Thông tin kết nối lấy động từ biến môi trường trong docker-compose.yml (.env)
$host    = getenv('DB_HOST') ?: 'db'; // Tên service của container MySQL trong mạng nội bộ Docker
$db      = getenv('MYSQL_DATABASE') ?: 'DockerUbuntu';
$user    = getenv('MYSQL_USER') ?: 'user_UbuntuVPS';
$pass    = getenv('MYSQL_PASSWORD') ?: 'UserPass@2026';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$pdo = null;
$dbStatus = "";
$isConnected = false;
$items = [];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $isConnected = true;
    $dbStatus = "Kết nối thành công tới MySQL (Container: db) qua Docker Network!";

    // Tự động tạo bảng mẫu 'cong_viec' nếu chưa tồn tại (tiện lợi khi demo)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cong_viec (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tieu_de VARCHAR(255) NOT NULL,
            trang_thai VARCHAR(100) DEFAULT 'Hoàn thành',
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Xử lý thêm dữ liệu mới khi người dùng bấm nút trên giao diện
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['tieu_de'] ?? ''))) {
        $stmt = $pdo->prepare("INSERT INTO cong_viec (tieu_de, trang_thai) VALUES (:tieu_de, :trang_thai)");
        $stmt->execute([
            ':tieu_de'    => trim($_POST['tieu_de']),
            ':trang_thai' => trim($_POST['trang_thai'] ?? 'Đang thực hiện')
        ]);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // Lấy danh sách dữ liệu từ MySQL để hiển thị
    $stmt = $pdo->query("SELECT * FROM cong_viec ORDER BY id DESC");
    $items = $stmt->fetchAll();

} catch (PDOException $e) {
    $dbStatus = "Lỗi kết nối MySQL: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Docker PHP - Nginx - MySQL - phpMyAdmin</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 30px 15px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }
        h1 {
            color: #0f172a;
            font-size: 22px;
            margin-top: 0;
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 12px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin: 20px 0;
        }
        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 16px;
            border-radius: 8px;
        }
        .card small {
            color: #64748b;
            display: block;
            margin-bottom: 4px;
        }
        .card strong {
            color: #0d6efd;
            font-size: 15px;
        }
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        input[type="text"], select {
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
        }
        input[type="text"] {
            flex: 1;
            min-width: 220px;
        }
        button {
            background-color: #0d6efd;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        button:hover {
            background-color: #0b5ed7;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }
        th {
            background-color: #f8fafc;
            color: #334155;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Triển khai Website PHP bằng Docker trên VPS Ubuntu</h1>

        <!-- Hiển thị thông số hệ thống -->
        <div class="info-grid">
            <div class="card">
                <small>Web Server</small>
                <strong><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Nginx'); ?></strong>
            </div>
            <div class="card">
                <small>Phiên bản PHP-FPM</small>
                <strong>PHP <?= phpversion(); ?></strong>
            </div>
            <div class="card">
                <small>Container Hostname</small>
                <strong><?= gethostname(); ?></strong>
            </div>
        </div>

        <!-- Trạng thái kết nối MySQL -->
        <div class="alert <?= $isConnected ? 'alert-success' : 'alert-error'; ?>">
            <?= htmlspecialchars($dbStatus); ?>
        </div>

        <?php if ($isConnected): ?>
            <h3>Kiểm thử tương tác dữ liệu (PHP ↔ MySQL ↔ phpMyAdmin)</h3>
            <form method="POST">
                <input type="text" name="tieu_de" placeholder="Nhập nội dung mới (ví dụ: Hoàn thành cấu hình Nginx)..." required>
                <select name="trang_thai">
                    <option value="Hoàn thành">Hoàn thành</option>
                    <option value="Đang thực hiện">Đang thực hiện</option>
                </select>
                <button type="submit">Thêm vào MySQL</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nội dung công việc</th>
                        <th>Trạng thái</th>
                        <th>Thời gian tạo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #64748b;">
                                Chưa có dữ liệu. Hãy thêm dòng mới ở trên hoặc kiểm tra trong phpMyAdmin (cổng 8080).
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td><?= $row['id']; ?></td>
                                <td><?= htmlspecialchars($row['tieu_de']); ?></td>
                                <td><strong><?= htmlspecialchars($row['trang_thai']); ?></strong></td>
                                <td><?= $row['ngay_tao']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
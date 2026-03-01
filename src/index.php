<?php
function readSecret($secretName) {
    $path = "/run/secrets/" . $secretName;
    return file_exists($path) ? trim(file_get_contents($path)) : null;
}

$host = 'db-server';
$user = 'app_user';
$pass = readSecret('db_user_pass');
$db   = getenv('DB_NAME') ?: 'my_app_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("<div class='alert alert-danger'>❌ Connection failed: " . $conn->connect_error . "</div>");
}
// Ensure `students` table exists and seed sample data when empty
$createTableSql = "CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(15) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100),
    `status` ENUM('Submitted', 'Pending', 'In Progress') DEFAULT 'Pending',
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($createTableSql);

$countRes = $conn->query("SELECT COUNT(*) AS c FROM students");
if ($countRes) {
    $rowC = $countRes->fetch_assoc();
    if (intval($rowC['c']) === 0) {
        $stmt = $conn->prepare("INSERT INTO students (student_id, full_name, username, email, status) VALUES (?, ?, ?, ?, ?)");
        $samples = [
            ['6601000100', 'นายสมชาย ใจดี', 'somchai-dev', 'somchai.j@mail.com', 'Submitted'],
            ['6601000200', 'นางสาวสมหญิง รักเรียน', 'somying-it', 'somying.r@mail.com', 'In Progress'],
            ['1660704097', 'Suradech jakaju', 'suradech', 'suradech.jaka@buail.net', 'Submitted']
        ];
        foreach ($samples as $s) {
            $stmt->bind_param('sssss', $s[0], $s[1], $s[2], $s[3], $s[4]);
            $stmt->execute();
        }
        $stmt->close();
    }
}

$result = $conn->query("SELECT * FROM students ORDER BY id ASC");
if ($result === false) {
    die("<div class='alert alert-danger'>❌ Query error: " . htmlspecialchars($conn->error) . "</div>");
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.9);
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }
        body {
            font-family: 'Sarabun', sans-serif;
            background: #f3f4f6;
            background-image: radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.15) 0, transparent 50%),
                              radial-gradient(at 100% 0%, rgba(168, 85, 247, 0.15) 0, transparent 50%);
            min-height: 100vh;
            padding-bottom: 50px;
        }
        .main-card {
            border: none;
            border-radius: 20px;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .header-section {
            background: var(--primary-gradient);
            padding: 40px 20px;
            color: white;
            text-align: center;
            margin-bottom: -20px;
        }
        .table { --bs-table-bg: transparent; margin-bottom: 0; }
        .table thead th {
            background: #f8fafc;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 15px 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        .table tbody td {
            padding: 18px 20px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        .badge-custom {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .bg-submitted { background: #dcfce7; color: #166534; }
        .bg-inprogress { background: #fef9c3; color: #854d0e; }
        .bg-pending { background: #f1f5f9; color: #475569; }
        .time-display { font-size: 0.85rem; color: #94a3b8; }
        .user-code {
            background: #f1f5f9;
            padding: 4px 8px;
            border-radius: 6px;
            font-family: monospace;
            color: #6366f1;
        }
    </style>
</head>
<body>

<div class="header-section">
    <h2 class="fw-bold">Assignment 07: Infrastructure</h2>
    <p class="opacity-75">Containerized Application with Docker Configs &amp; Secrets</p>
</div>

<div class="container mt-5 pt-3">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="main-card border-0 card">
                <div class="p-4 d-flex justify-content-between align-items-center bg-white border-bottom">
                    <div>
                        <h5 class="mb-0 fw-bold">Student Database</h5>
                        <small class="text-muted small">เรียงลำดับตาม ID (น้อยไปมาก)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="badge bg-dark rounded-pill"><i class="bi bi-shield-lock me-1"></i> Secrets Active</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th># ID</th>
                                <th>รหัสนักศึกษา</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th>Username</th>
                                <th>อีเมล</th>
                                <th>สถานะงาน</th>
                                <th><i class="bi bi-clock me-1"></i> วันที่และเวลาที่บันทึก</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $statusMap = [
                                'Submitted' => 'submitted',
                                'Pending' => 'pending',
                                'In Progress' => 'inprogress'
                            ];
                            while($row = $result->fetch_assoc()):
                                $statusSlug = isset($statusMap[$row['status']]) ? $statusMap[$row['status']] : 'pending';
                                $date = date("d/m/Y H:i:s", strtotime($row['submitted_at']));
                            ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= sprintf("%02d", $row['id']) ?></td>
                                <td><span class="fw-semibold text-dark"><?= htmlspecialchars($row['student_id']) ?></span></td>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                <td><span class="user-code">@<?= htmlspecialchars($row['username']) ?></span></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <span class="badge-custom bg-<?= $statusSlug ?>">
                                        <i class="bi bi-circle-fill" style="font-size: 6px;"></i>
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td class="time-display"><?= $date ?> น.</td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white border-0 p-4 text-center">
                    <small class="text-muted">Database Engine: MariaDB 10.6 | Environment: Docker Compose v2</small>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>

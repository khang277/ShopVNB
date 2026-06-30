<?php
session_start();
require_once __DIR__ . '/includes/connect.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

$userID = $_SESSION['user']['UserID'];

// Lấy thông tin khách hàng
$sqlUser = "SELECT * FROM Users WHERE UserID = ?";
$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param("s", $userID);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

// Lấy tổng kết mua hàng
$sqlStats = "SELECT 
                COUNT(MaHD) AS TongDonHang,
                IFNULL(SUM(TongTien), 0) AS TongChiTieu,
                MAX(NgayLap) AS LanMuaGanNhat,
                MIN(NgayLap) AS LanMuaDauTien
            FROM HoaDon 
            WHERE UserID = ?";
$stmtStats = $conn->prepare($sqlStats);
$stmtStats->bind_param("s", $userID);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();
$stmtStats->close();

// Phân trang
$rowsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $rowsPerPage;

// Lấy danh sách đơn hàng có phân trang
$sqlOrders = "SELECT hd.*, 
                     (SELECT COUNT(*) FROM ChiTietHoaDon WHERE MaHD = hd.MaHD) AS SoLuongSanPham
              FROM HoaDon hd 
              WHERE hd.UserID = ? 
              ORDER BY hd.NgayLap DESC 
              LIMIT ?, ?";
$stmtOrders = $conn->prepare($sqlOrders);
$stmtOrders->bind_param("sii", $userID, $offset, $rowsPerPage);
$stmtOrders->execute();
$orders = $stmtOrders->get_result();

// Lấy tổng số đơn hàng để phân trang
$sqlCount = "SELECT COUNT(*) AS total FROM HoaDon WHERE UserID = ?";
$stmtCount = $conn->prepare($sqlCount);
$stmtCount->bind_param("s", $userID);
$stmtCount->execute();
$totalRows = $stmtCount->get_result()->fetch_assoc()['total'];
$stmtCount->close();
$maxPage = ceil($totalRows / $rowsPerPage);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử mua hàng - ShopVNB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            border-radius: 0 0 20px 20px;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-card i {
            font-size: 40px;
            margin-bottom: 10px;
        }
        .stats-card .number {
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0;
        }
        .stats-card .label {
            color: #666;
            font-size: 14px;
        }
        .table-custom {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .table-custom thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .table-custom th {
            font-weight: 600;
            padding: 15px;
        }
        .table-custom td {
            padding: 12px 15px;
            vertical-align: middle;
        }
        .badge-order {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-completed { background: #28a745; color: white; }
        .badge-pending { background: #ffc107; color: #000; }
        .badge-confirmed { background: #0d6efd; color: white; }
        .badge-cancelled { background: #dc3545; color: white; }
        .btn-detail {
            background: #667eea;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 20px;
            transition: all 0.3s;
        }
        .btn-detail:hover {
            background: #5a67d8;
            transform: scale(1.05);
        }
        .pagination-custom {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 8px;
        }
        .pagination-custom a, .pagination-custom span {
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .pagination-custom a {
            background: white;
            color: #667eea;
            border: 1px solid #dee2e6;
        }
        .pagination-custom a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .pagination-custom .active {
            background: #667eea;
            color: white;
            border: 1px solid #667eea;
        }
        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
        }
        .empty-state i {
            font-size: 80px;
            color: #ccc;
            margin-bottom: 20px;
        }
        .user-info-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <h2><i class="bi bi-clock-history me-2"></i>Lịch sử mua hàng</h2>
        <p class="mb-0 opacity-75">Xem lại tất cả đơn hàng đã mua</p>
    </div>
</div>

<div class="container mb-5">
    <!-- Thông tin khách hàng -->
    <div class="user-info-card">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($user['Ho'] . ' ' . $user['Ten']) ?></h4>
                <p class="mb-1"><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($user['Email']) ?></p>
                <p class="mb-0"><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($user['SDT']) ?></p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="profile.php" class="btn btn-outline-primary">
                    <i class="bi bi-person-gear"></i> Quản lý tài khoản
                </a>
            </div>
        </div>
    </div>

    <!-- Thống kê -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <i class="bi bi-receipt text-primary"></i>
                <div class="number"><?= number_format($stats['TongDonHang'] ?? 0) ?></div>
                <div class="label">Tổng đơn hàng</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <i class="bi bi-cash-stack text-success"></i>
                <div class="number"><?= number_format($stats['TongChiTieu'] ?? 0, 0, ',', '.') ?>đ</div>
                <div class="label">Tổng chi tiêu</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <i class="bi bi-calendar-check text-info"></i>
                <div class="number small"><?= $stats['LanMuaGanNhat'] ? date('d/m/Y', strtotime($stats['LanMuaGanNhat'])) : 'Chưa có' ?></div>
                <div class="label">Mua gần nhất</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card">
                <i class="bi bi-calendar text-warning"></i>
                <div class="number small"><?= $stats['LanMuaDauTien'] ? date('d/m/Y', strtotime($stats['LanMuaDauTien'])) : 'Chưa có' ?></div>
                <div class="label">Mua đầu tiên</div>
            </div>
        </div>
    </div>

    <!-- Danh sách đơn hàng -->
    <?php if ($orders->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>Mã đơn hàng</th>
                        <th>Ngày đặt</th>
                        <th>Số lượng SP</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($order['MaHD']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($order['NgayLap'])) ?></td>
                        <td><?= $order['SoLuongSanPham'] ?> sản phẩm</td>
                        <td class="text-danger fw-bold"><?= number_format($order['TongTien'], 0, ',', '.') ?>₫</td>
                        <td>
                            <?php 
                            $status = $order['TrangThai'] ?? 'pending';
                            if ($status == 'completed' || $status == 'đã giao'): ?>
                                <span class="badge-order badge-completed"><i class="bi bi-check-circle"></i> Đã giao</span>
                            <?php elseif ($status == 'confirmed' || $status == 'đã xác nhận'): ?>
                                <span class="badge-order badge-confirmed"><i class="bi bi-check2-circle"></i> Đã được xác nhận</span>
                            <?php elseif ($status == 'pending' || $status == 'chờ xử lý'): ?>
                                <span class="badge-order badge-pending"><i class="bi bi-clock"></i> Chờ xử lý</span>
                            <?php else: ?>
                                <span class="badge-order badge-cancelled"><i class="bi bi-x-circle"></i> Đã hủy</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="order_detail.php?MaHD=<?= $order['MaHD'] ?>" class="btn btn-detail btn-sm">
                                <i class="bi bi-eye"></i> Chi tiết
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Phân trang -->
        <?php if ($maxPage > 1): ?>
        <div class="pagination-custom">
            <?php if ($page > 1): ?>
                <a href="?page=1">&lt;&lt;</a>
                <a href="?page=<?= $page - 1 ?>">&lt;</a>
            <?php endif; ?>
            
            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($maxPage, $page + 2);
            for ($i = $startPage; $i <= $endPage; $i++):
            ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $maxPage): ?>
                <a href="?page=<?= $page + 1 ?>">&gt;</a>
                <a href="?page=<?= $maxPage ?>">&gt;&gt;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h4>Chưa có đơn hàng nào</h4>
            <p class="text-muted">Bạn chưa mua sản phẩm nào. Hãy ghé shop để mua sắm!</p>
            <a href="index.php" class="btn btn-primary mt-3">
                <i class="bi bi-shop"></i> Tiếp tục mua sắm
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.html'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$conn->close();
?>

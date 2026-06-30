<?php
session_start();
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/checkout_helpers.php';

ensureCheckoutSchema($conn);

// Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    header('Location: /SHOPVNB/page/signin.php');
    exit();
}

$maHD = $_GET['MaHD'] ?? '';
if (empty($maHD)) {
    header('Location: order_history.php');
    exit();
}

$userID = $_SESSION['user']['UserID'];

// Lấy thông tin đơn hàng
$sqlOrder = "SELECT hd.*, u.Ho, u.Ten, u.Email, u.SDT, u.DiaChi 
             FROM HoaDon hd 
             JOIN Users u ON hd.UserID = u.UserID 
             WHERE hd.MaHD = ? AND hd.UserID = ?";

$stmtOrder = $conn->prepare($sqlOrder);
if (!$stmtOrder) {
    die("Lỗi prepare SQL: " . $conn->error);
}
$stmtOrder->bind_param("ss", $maHD, $userID);
$stmtOrder->execute();
$order = $stmtOrder->get_result()->fetch_assoc();
$stmtOrder->close();

if (!$order) {
    echo "<script>alert('Không tìm thấy đơn hàng!'); window.location='order_history.php';</script>";
    exit();
}

$orderStatusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã được xác nhận',
    'shipping' => 'Đang giao',
    'completed' => 'Đã giao hàng',
    'cancelled' => 'Đã hủy',
];
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank' => 'Chuyển khoản ngân hàng',
    'momo' => 'Ví MoMo',
];
$paymentStatusLabels = [
    'cod_pending' => 'Thanh toán khi nhận hàng',
    'unpaid' => 'Chờ thanh toán',
    'paid' => 'Đã thanh toán',
];
$statusKey = $order['TrangThai'] ?? 'pending';
$paymentKey = $order['PhuongThucThanhToan'] ?? 'cod';
$paymentStatusKey = $order['TrangThaiThanhToan'] ?? 'unpaid';

// Lấy chi tiết sản phẩm
$sqlDetails = "SELECT cthd.*, sp.TenSP, sp.HinhAnh, kc.TenSize
               FROM ChiTietHoaDon cthd 
               JOIN SanPham sp ON cthd.MaSP = sp.MaSP 
               LEFT JOIN KichCo kc ON cthd.MaSize = kc.MaSize
               WHERE cthd.MaHD = ?";

$stmtDetails = $conn->prepare($sqlDetails);
if (!$stmtDetails) {
    die("Lỗi prepare SQL detail: " . $conn->error);
}
$stmtDetails->bind_param("s", $maHD);
$stmtDetails->execute();
$details = $stmtDetails->get_result();
$stmtDetails->close();

include __DIR__ . '/includes/header.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết đơn hàng #<?= htmlspecialchars($maHD) ?> - ShopVNB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card-header {
            font-weight: 600;
        }
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #dc3545;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 3px;
            background: #fff;
        }
    </style>
</head>
<body>

<div class="container py-4">
    <!-- Tiêu đề -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">
            <i class="bi bi-receipt"></i> Chi tiết đơn hàng
        </h2>
        <a href="order_history.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Quay lại
        </a>
    </div>

    <!-- Mã đơn hàng -->
    <div class="alert alert-info mb-4">
        <i class="bi bi-upc-scan"></i> Mã đơn hàng: <strong><?= htmlspecialchars($maHD) ?></strong>
        | Ngày đặt: <strong><?= date('d/m/Y H:i', strtotime($order['NgayLap'])) ?></strong>
    </div>

    <div class="row">
        <!-- Thông tin khách hàng -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-person-circle"></i> Thông tin khách hàng
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 120px;">Họ tên:</th>
                            <td><?= htmlspecialchars($order['NguoiNhan'] ?: (($order['Ho'] ?? '') . ' ' . ($order['Ten'] ?? ''))) ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td><?= htmlspecialchars($order['Email'] ?? '') ?></td>
                        </tr>
                        <tr>
                            <th>SĐT:</th>
                            <td><?= htmlspecialchars($order['SDTNhan'] ?: ($order['SDT'] ?? '')) ?></td>
                        </tr>
                        <tr>
                            <th>Địa chỉ:</th>
                            <td><?= htmlspecialchars($order['DiaChiNhan'] ?: ($order['DiaChi'] ?? 'Chưa cập nhật')) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Thông tin đơn hàng -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <i class="bi bi-truck"></i> Thông tin giao hàng
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 120px;">Trạng thái:</th>
                            <td><span class="badge bg-success"><?= htmlspecialchars($orderStatusLabels[$statusKey] ?? $statusKey) ?></span></td>
                        </tr>
                        <tr>
                            <th>Phương thức:</th>
                            <td><?= htmlspecialchars($paymentLabels[$paymentKey] ?? $paymentKey) ?></td>
                        </tr>
                        <tr>
                            <th>Thanh toán:</th>
                            <td><?= htmlspecialchars($paymentStatusLabels[$paymentStatusKey] ?? $paymentStatusKey) ?></td>
                        </tr>
                        <tr>
                            <th>Tổng tiền:</th>
                            <td class="total-amount"><?= number_format($order['TongTien'], 0, ',', '.') ?>₫</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách sản phẩm -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <i class="bi bi-box-seam"></i> Danh sách sản phẩm
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th style="width: 100px;">Hình ảnh</th>
                            <th>Tên sản phẩm</th>
                            <th style="width: 80px;">Size</th>
                            <th style="width: 120px;">Đơn giá</th>
                            <th style="width: 80px;">Số lượng</th>
                            <th style="width: 140px;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stt = 1;
                        $totalAmount = 0;
                        if ($details && $details->num_rows > 0):
                            while ($item = $details->fetch_assoc()): 
                                $thanhTien = $item['SoLuong'] * $item['DonGia'];
                                $totalAmount += $thanhTien;
                                $imagePath = !empty($item['HinhAnh']) ? 'images/products/' . $item['HinhAnh'] : 'images/products/default.jpg';
                        ?>
                            <tr>
                                <td class="text-center"><?= $stt++ ?></td>
                                <td class="text-center">
                                    <img src="<?= $imagePath ?>" 
                                         class="product-img" 
                                         alt="<?= htmlspecialchars($item['TenSP']) ?>"
                                         onerror="this.src='images/products/default.jpg'">
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($item['TenSP']) ?></strong>
                                </td>
                                <td class="text-center"><?= htmlspecialchars($item['TenSize'] ?? 'Free') ?></td>
                                <td class="text-end"><?= number_format($item['DonGia'], 0, ',', '.') ?>₫</td>
                                <td class="text-center"><?= $item['SoLuong'] ?></td>
                                <td class="text-end text-danger fw-bold"><?= number_format($thanhTien, 0, ',', '.') ?>₫</td>
                            </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="bi bi-box" style="font-size: 48px; color: #ccc;"></i>
                                    <p class="mt-2 text-muted">Không có sản phẩm nào trong đơn hàng</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="6" class="text-end fw-bold fs-5">Tổng cộng:</td>
                            <td class="text-end text-danger fw-bold fs-5"><?= number_format($totalAmount > 0 ? $totalAmount : $order['TongTien'], 0, ',', '.') ?>₫</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Nút hành động -->
    <div class="text-center mt-4">
        <a href="order_history.php" class="btn btn-secondary btn-lg me-2">
            <i class="bi bi-clock-history"></i> Lịch sử mua hàng
        </a>
        <a href="product/index.php" class="btn btn-primary btn-lg">
            <i class="bi bi-cart-plus"></i> Mua thêm sản phẩm
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php 
$conn->close();
?>

<?php
session_start();
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/checkout_helpers.php';

ensureCheckoutSchema($conn);

$maHD = $_GET['MaHD'] ?? '';
$message = $_SESSION['order_success'] ?? 'Đơn hàng đã được ghi nhận thành công.';
unset($_SESSION['order_success']);

if ($maHD === '') {
    header('Location: /SHOPVNB/index.php');
    exit;
}

$sql = "SELECT hd.*, u.Ho, u.Ten, u.Email, u.SDT
        FROM HoaDon hd
        JOIN Users u ON hd.UserID = u.UserID
        WHERE hd.MaHD = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $maHD);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die('Không tìm thấy đơn hàng.');
}

$sqlDetail = "SELECT ct.*, sp.TenSP, sp.HinhAnh, kc.TenSize
              FROM ChiTietHoaDon ct
              JOIN SanPham sp ON ct.MaSP = sp.MaSP
              LEFT JOIN KichCo kc ON ct.MaSize = kc.MaSize
              WHERE ct.MaHD = ?";
$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param('s', $maHD);
$stmtDetail->execute();
$details = $stmtDetail->get_result();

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
$orderStatusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã được xác nhận',
    'shipping' => 'Đang giao',
    'completed' => 'Đã giao',
    'cancelled' => 'Đã hủy',
];

$page_title = 'Đặt hàng thành công - VNB Shop';
require __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white text-center">
                    <h3 class="mb-0"><i class="bi bi-check-circle-fill"></i> Đặt hàng thành công</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h5>Thông tin đơn hàng</h5>
                            <ul class="list-unstyled mb-0">
                                <li><strong>Mã đơn hàng:</strong> <?= htmlspecialchars($order['MaHD']) ?></li>
                                <li><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($order['NgayLap'])) ?></li>
                                <li><strong>Tổng tiền:</strong> <span class="text-danger fw-bold"><?= number_format($order['TongTien'], 0, ',', '.') ?> ₫</span></li>
                                <li><strong>Trạng thái:</strong> <?= htmlspecialchars($orderStatusLabels[$order['TrangThai'] ?? 'pending'] ?? ($order['TrangThai'] ?? 'Chờ xác nhận')) ?></li>
                                <li><strong>Thanh toán:</strong> <?= htmlspecialchars($paymentLabels[$order['PhuongThucThanhToan'] ?? 'cod'] ?? ($order['PhuongThucThanhToan'] ?? 'COD')) ?></li>
                                <li><strong>Trạng thái thanh toán:</strong> <?= htmlspecialchars($paymentStatusLabels[$order['TrangThaiThanhToan'] ?? 'unpaid'] ?? ($order['TrangThaiThanhToan'] ?? 'Chờ thanh toán')) ?></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Thông tin nhận hàng</h5>
                            <ul class="list-unstyled mb-0">
                                <li><strong>Họ tên:</strong> <?= htmlspecialchars($order['NguoiNhan'] ?: trim(($order['Ho'] ?? '') . ' ' . ($order['Ten'] ?? ''))) ?></li>
                                <li><strong>Email:</strong> <?= htmlspecialchars($order['Email']) ?></li>
                                <li><strong>Số điện thoại:</strong> <?= htmlspecialchars($order['SDTNhan'] ?: ($order['SDT'] ?? '')) ?></li>
                                <li><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['DiaChiNhan'] ?? '') ?></li>
                                <?php if (!empty($order['GhiChu'])): ?>
                                    <li><strong>Ghi chú:</strong> <?= htmlspecialchars($order['GhiChu']) ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <h5 class="mt-4">Chi tiết sản phẩm</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Size</th>
                                    <th class="text-center">Số lượng</th>
                                    <th class="text-end">Đơn giá</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $details->fetch_assoc()): ?>
                                    <?php $lineTotal = $item['DonGia'] * $item['SoLuong']; ?>
                                    <tr>
                                        <td>
                                            <img src="/SHOPVNB/images/products/<?= htmlspecialchars($item['HinhAnh']) ?>" width="50" class="me-2 rounded" alt="<?= htmlspecialchars($item['TenSP']) ?>">
                                            <?= htmlspecialchars($item['TenSP']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($item['TenSize'] ?? 'Không size') ?></td>
                                        <td class="text-center"><?= (int)$item['SoLuong'] ?></td>
                                        <td class="text-end"><?= number_format($item['DonGia'], 0, ',', '.') ?> ₫</td>
                                        <td class="text-end fw-bold"><?= number_format($lineTotal, 0, ',', '.') ?> ₫</td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-center mt-4">
                        <a href="/SHOPVNB/product/index.php" class="btn btn-primary">Tiếp tục mua sắm</a>
                        <a href="/SHOPVNB/order_history.php" class="btn btn-outline-secondary">Xem lịch sử đơn hàng</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.html'; ?>

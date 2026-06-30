<?php
session_start();
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/checkout_helpers.php';
require_once __DIR__ . '/mail/sendmail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /SHOPVNB/checkout.php');
    exit;
}

if (!isset($_SESSION['user'])) {
    $_SESSION['errorMsg'] = 'Bạn cần đăng nhập trước khi thanh toán.';
    header('Location: /SHOPVNB/page/signin.php');
    exit;
}

if (empty($_SESSION['cart'])) {
    $_SESSION['errorMsg'] = 'Giỏ hàng của bạn đang trống.';
    header('Location: /SHOPVNB/cart.php');
    exit;
}

ensureCheckoutSchema($conn);

$receiverName = trim($_POST['receiver_name'] ?? '');
$receiverPhone = trim($_POST['receiver_phone'] ?? '');
$receiverAddress = trim($_POST['receiver_address'] ?? '');
$note = trim($_POST['note'] ?? '');
$paymentMethod = $_POST['payment_method'] ?? 'cod';
$allowedPayments = ['cod', 'bank', 'momo'];

if ($receiverName === '' || $receiverPhone === '' || $receiverAddress === '') {
    $_SESSION['errorMsg'] = 'Vui lòng nhập đầy đủ thông tin nhận hàng.';
    header('Location: /SHOPVNB/checkout.php');
    exit;
}

if (!preg_match('/^[0-9+\s().-]{8,20}$/', $receiverPhone)) {
    $_SESSION['errorMsg'] = 'Số điện thoại nhận hàng không hợp lệ.';
    header('Location: /SHOPVNB/checkout.php');
    exit;
}

if (!in_array($paymentMethod, $allowedPayments, true)) {
    $paymentMethod = 'cod';
}

$checkout = getCheckoutCart($conn, $_SESSION['cart']);
if (empty($checkout['items'])) {
    $_SESSION['errorMsg'] = 'Không tìm thấy sản phẩm hợp lệ trong giỏ hàng.';
    header('Location: /SHOPVNB/cart.php');
    exit;
}

$user = $_SESSION['user'];
$userID = $user['UserID'];
$email = $user['Email'] ?? '';
$orderStatus = 'pending';
$paymentStatus = $paymentMethod === 'cod' ? 'cod_pending' : 'unpaid';
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank' => 'Chuyển khoản ngân hàng',
    'momo' => 'Ví MoMo',
];

$conn->begin_transaction();

try {
    $maHD = generateOrderCode($conn);
    $ngayLap = date('Y-m-d H:i:s');
    $grandTotal = $checkout['grandTotal'];

    $stmt = $conn->prepare("INSERT INTO HoaDon
        (MaHD, UserID, NgayLap, TongTien, NguoiNhan, SDTNhan, DiaChiNhan, GhiChu, PhuongThucThanhToan, TrangThaiThanhToan, TrangThai)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception('Lỗi chuẩn bị hóa đơn: ' . $conn->error);
    }
    $stmt->bind_param(
        'sssdsssssss',
        $maHD,
        $userID,
        $ngayLap,
        $grandTotal,
        $receiverName,
        $receiverPhone,
        $receiverAddress,
        $note,
        $paymentMethod,
        $paymentStatus,
        $orderStatus
    );
    if (!$stmt->execute()) {
        throw new Exception('Không thể tạo hóa đơn: ' . $stmt->error);
    }
    $stmt->close();

    $stmtDetail = $conn->prepare("INSERT INTO ChiTietHoaDon (MaHD, MaSP, MaSize, SoLuong, DonGia) VALUES (?, ?, ?, ?, ?)");
    if (!$stmtDetail) {
        throw new Exception('Lỗi chuẩn bị chi tiết đơn hàng: ' . $conn->error);
    }

    foreach ($checkout['items'] as $item) {
        reserveCheckoutStock($conn, $item);

        $maSP = $item['MaSP'];
        $maSize = $item['MaSize'];
        $qty = (int)$item['SoLuong'];
        $price = (float)$item['DonGia'];
        $stmtDetail->bind_param('ssiid', $maHD, $maSP, $maSize, $qty, $price);
        if (!$stmtDetail->execute()) {
            throw new Exception('Không thể lưu chi tiết sản phẩm ' . $item['TenSP'] . ': ' . $stmtDetail->error);
        }
    }
    $stmtDetail->close();

    $conn->commit();

    unset($_SESSION['cart']);

    $safeName = htmlspecialchars($receiverName, ENT_QUOTES, 'UTF-8');
    $safeAddress = htmlspecialchars($receiverAddress, ENT_QUOTES, 'UTF-8');
    $safePhone = htmlspecialchars($receiverPhone, ENT_QUOTES, 'UTF-8');
    $safeNote = htmlspecialchars($note, ENT_QUOTES, 'UTF-8');
    $paymentLabel = $paymentLabels[$paymentMethod] ?? $paymentLabels['cod'];

    $rows = '';
    foreach ($checkout['items'] as $item) {
        $rows .= '<tr>'
            . '<td>' . htmlspecialchars($item['TenSP'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars($item['TenSize'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td style="text-align:center">' . (int)$item['SoLuong'] . '</td>'
            . '<td style="text-align:right">' . number_format($item['DonGia'], 0, ',', '.') . ' VNĐ</td>'
            . '<td style="text-align:right">' . number_format($item['ThanhTien'], 0, ',', '.') . ' VNĐ</td>'
            . '</tr>';
    }

    $subject = "VNB Shop đã nhận đơn hàng $maHD";
    $content = "
        <h2>Xin chào $safeName,</h2>
        <p>Cảm ơn bạn đã đặt hàng tại VNB Shop.</p>
        <p><strong>Mã đơn hàng:</strong> $maHD</p>
        <p><strong>Ngày đặt:</strong> " . date('d/m/Y H:i', strtotime($ngayLap)) . "</p>
        <p><strong>Phương thức thanh toán:</strong> " . htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8') . "</p>
        <table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;width:100%'>
            <tr style='background:#f8f9fa'>
                <th>Sản phẩm</th><th>Size</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th>
            </tr>
            $rows
        </table>
        <p><strong>Tạm tính:</strong> " . number_format($checkout['subtotal'], 0, ',', '.') . " VNĐ</p>
        <p><strong>Phí vận chuyển:</strong> " . number_format($checkout['shippingFee'], 0, ',', '.') . " VNĐ</p>
        <p><strong>Tổng thanh toán:</strong> " . number_format($grandTotal, 0, ',', '.') . " VNĐ</p>
        <h3>Thông tin giao hàng</h3>
        <ul>
            <li>Người nhận: $safeName</li>
            <li>Số điện thoại: $safePhone</li>
            <li>Địa chỉ: $safeAddress</li>
            <li>Ghi chú: " . ($safeNote !== '' ? $safeNote : 'Không có') . "</li>
        </ul>
        <p>Shop sẽ liên hệ xác nhận đơn hàng trong thời gian sớm nhất.</p>
    ";

    if ($email !== '') {
        try {
            $mailer = new Mailer();
            $mailer->dathang($subject, $content, $email);
        } catch (Throwable $mailError) {
            // Đơn hàng đã được tạo; lỗi email không làm hủy đơn.
        }
    }

    $_SESSION['order_success'] = "Đơn hàng $maHD đã được ghi nhận thành công.";
    header('Location: /SHOPVNB/order_success.php?MaHD=' . urlencode($maHD));
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['errorMsg'] = 'Xảy ra lỗi khi xử lý đơn hàng: ' . $e->getMessage();
    header('Location: /SHOPVNB/checkout.php');
    exit;
}

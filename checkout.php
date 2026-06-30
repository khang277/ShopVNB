<?php
session_start();
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/checkout_helpers.php';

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
$checkout = getCheckoutCart($conn, $_SESSION['cart']);

if (empty($checkout['items'])) {
    $_SESSION['errorMsg'] = 'Không tìm thấy sản phẩm hợp lệ trong giỏ hàng.';
    header('Location: /SHOPVNB/cart.php');
    exit;
}

$user = $_SESSION['user'];
$fullName = trim(($user['Ho'] ?? '') . ' ' . ($user['Ten'] ?? ''));
$receiverName = $fullName !== '' ? $fullName : ($user['Ten'] ?? '');
$receiverPhone = $user['SDT'] ?? '';
$receiverAddress = $user['DiaChi'] ?? '';

$page_title = 'Thanh toán - VNB Shop';
require __DIR__ . '/includes/header.php';
?>

<style>
    /* Style cho trường bị khóa */
    .form-control[readonly] {
        background-color: #e9ecef !important;
        cursor: not-allowed;
        opacity: 0.8;
    }
    .form-control[readonly]:focus {
        border-color: #ced4da;
        box-shadow: none;
    }
    .readonly-label .badge {
        font-size: 11px;
        margin-left: 8px;
    }
</style>

<div class="container my-5">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h3 class="text-danger fw-bold mb-1">Thanh toán</h3>
            <div class="text-muted">Kiểm tra đơn hàng và nhập thông tin giao nhận.</div>
        </div>
        <a href="/SHOPVNB/cart.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Quay lại giỏ hàng
        </a>
    </div>

    <?php if (!empty($_SESSION['errorMsg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['errorMsg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['errorMsg']); ?>
    <?php endif; ?>

    <form method="POST" action="/SHOPVNB/xulymuahang.php">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-geo-alt text-danger"></i> Thông tin nhận hàng
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">
                                    Người nhận <span class="text-danger"></span>
                                </label>
                                <input type="text" 
                                       name="receiver_name" 
                                       class="form-control" 
                                       readonly
                                       value="<?= htmlspecialchars($receiverName) ?>">
                                <small class="text-muted"><?= htmlspecialchars($user['Email']) ?></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">
                                    Số điện thoại <span class="text-danger"></span>
                                <input type="tel" 
                                       name="receiver_phone" 
                                       class="form-control" 
                                       readonly
                                       value="<?= htmlspecialchars($receiverPhone) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">
                                    Địa chỉ giao hàng <span class="text-danger"></span>
                                </label>
                                <textarea name="receiver_address" 
                                          class="form-control" 
                                          rows="3" 
                                          readonly><?= htmlspecialchars($receiverAddress) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Ghi chú cho shop</label>
                                <textarea name="note" class="form-control" rows="2" maxlength="500" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-credit-card text-danger"></i> Phương thức thanh toán
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <label class="list-group-item d-flex gap-3 align-items-start">
                                <input class="form-check-input mt-1" type="radio" name="payment_method" value="cod" checked>
                                <span>
                                    <span class="fw-semibold d-block">Thanh toán khi nhận hàng (COD)</span>
                                    <span class="text-muted small">Bạn thanh toán tiền mặt cho nhân viên giao hàng.</span>
                                </span>
                            </label>
                        </div>

                        <div class="alert alert-light border mt-3 mb-0 d-none" id="transferGuide">
                            <div class="fw-semibold mb-1">Nội dung chuyển khoản</div>
                            <div class="small text-muted">VNB <?= htmlspecialchars($user['UserID'] ?? '') ?> - số điện thoại nhận hàng</div>
                            <div class="small mt-2">Số tiền: <strong><?= number_format($checkout['grandTotal'], 0, ',', '.') ?> ₫</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm sticky-lg-top" style="top: 1rem;">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-bag-check text-danger"></i> Đơn hàng của bạn
                    </div>
                    <div class="card-body">
                        <?php foreach ($checkout['items'] as $item): ?>
                            <div class="d-flex gap-3 py-3 border-bottom">
                                <img src="/SHOPVNB/images/products/<?= htmlspecialchars($item['HinhAnh']) ?>" alt="<?= htmlspecialchars($item['TenSP']) ?>" class="rounded border bg-white" style="width:72px;height:72px;object-fit:cover;">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold"><?= htmlspecialchars($item['TenSP']) ?></div>
                                    <div class="small text-muted">Size: <?= htmlspecialchars($item['TenSize']) ?> | SL: <?= (int)$item['SoLuong'] ?></div>
                                    <div class="text-danger fw-bold mt-1"><?= number_format($item['ThanhTien'], 0, ',', '.') ?> ₫</div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="pt-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tạm tính</span>
                                <span><?= number_format($checkout['subtotal'], 0, ',', '.') ?> ₫</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Phí vận chuyển</span>
                                <span><?= $checkout['shippingFee'] > 0 ? number_format($checkout['shippingFee'], 0, ',', '.') . ' ₫' : 'Miễn phí' ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold fs-5">Tổng thanh toán</span>
                                <span class="text-danger fw-bold fs-4"><?= number_format($checkout['grandTotal'], 0, ',', '.') ?> ₫</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <button type="submit" class="btn btn-danger btn-lg w-100 fw-bold">
                            <i class="bi bi-check2-circle"></i> Đặt hàng
                        </button>
                        <div class="text-muted small text-center mt-2">Shop sẽ liên hệ xác nhận đơn trước khi giao.</div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.querySelectorAll('input[name="payment_method"]').forEach(function(input) {
    input.addEventListener('change', function() {
        document.getElementById('transferGuide').classList.toggle('d-none', this.value === 'cod');
    });
});
</script>

<?php require __DIR__ . '/includes/footer.html'; ?>
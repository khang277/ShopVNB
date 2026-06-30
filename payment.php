<?php
session_start();
require('includes/connect.php');

// Kiểm tra nếu không có mã đơn hàng thì quay về trang chủ
if (!isset($_GET['MaHD'])) {
    header('Location: index.php');
    exit;
}
$maHD = intval($_GET['MaHD']);
$thongbao = $_SESSION['order_success'] ?? "Đơn hàng HD$maHD đã được ghi nhận thành công! Chúng tôi sẽ xác nhận và liên hệ bạn sớm nhất.";
unset($_SESSION['order_success']);

require('includes/header.php');
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white text-center">
                    <h3 class="mb-0"><i class="bi bi-check-circle-fill"></i> Đặt hàng thành công!</h3>
                </div>
                <div class="card-body text-center">
                    <div class="alert alert-info">
                        <?= htmlspecialchars($thongbao) ?>
                    </div>
                    <p class="text-muted">Cảm ơn bạn đã mua hàng. Đơn hàng của bạn đang được xử lý.</p>
                    <a href="/SHOPVNB/product/index.php" class="btn btn-primary btn-lg">Tiếp tục mua sắm</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require('includes/footer.html'); ?>
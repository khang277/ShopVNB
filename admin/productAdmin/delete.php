<?php
// productAdmin/delete.php

require_once __DIR__ . '/../../includes/connect.php';

// =========================
// KIỂM TRA KẾT NỐI
// =========================
if (!isset($conn)) {
    die("
    <div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>
        Không kết nối được database.
    </div>
    ");
}

// =========================
// KIỂM TRA MaSP
// =========================
if (!isset($_GET['MaSP']) || empty($_GET['MaSP'])) {
    header("Location: ../admin/index.php?page=productAdmin");
    exit;
}

$MaSP = $_GET['MaSP'];

// Lấy thông tin sản phẩm
$stmtInfo = $conn->prepare("SELECT MaSP, TenSP, GiaGoc, GiaGiam, HinhAnh FROM SanPham WHERE MaSP = ?");
$stmtInfo->bind_param("s", $MaSP);
$stmtInfo->execute();
$product = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();

if (!$product) {
    die("<div style='padding:20px;text-align:center;'>Không tìm thấy sản phẩm. <a href='../admin/index.php?page=productAdmin'>Quay lại</a></div>");
}

// XỬ LÝ XÓA KHI CÓ CONFIRM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $conn->begin_transaction();

        // Lấy tên ảnh cũ
        $hinhAnh = $product['HinhAnh'];

        // Xóa chi tiết hóa đơn
        $stmtCTHD = $conn->prepare("DELETE FROM ChiTietHoaDon WHERE MaSP = ?");
        $stmtCTHD->bind_param("s", $MaSP);
        $stmtCTHD->execute();
        $stmtCTHD->close();

        // Xóa bảng SanPham_KichCo
        $stmtKC = $conn->prepare("DELETE FROM SanPham_KichCo WHERE MaSP = ?");
        $stmtKC->bind_param("s", $MaSP);
        $stmtKC->execute();
        $stmtKC->close();

        // Xóa sản phẩm
        $stmtDelete = $conn->prepare("DELETE FROM SanPham WHERE MaSP = ?");
        $stmtDelete->bind_param("s", $MaSP);
        $stmtDelete->execute();
        $affected = $stmtDelete->affected_rows;
        $stmtDelete->close();

        if ($affected === 0) {
            $conn->rollback();
            echo "<script>alert('Không tìm thấy sản phẩm'); window.location.href='../admin/index.php?page=productAdmin';</script>";
            exit;
        }

        $conn->commit();

        // Xóa file ảnh
        if (!empty($hinhAnh)) {
            $imgPath = realpath(__DIR__ . '/../../images/products/' . $hinhAnh);
            if ($imgPath && file_exists($imgPath)) {
                @unlink($imgPath);
            }
        }

        echo "<script>alert('Xóa sản phẩm thành công'); window.location.href='../admin/index.php?page=productAdmin';</script>";
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Lỗi khi xóa sản phẩm'); window.location.href='../admin/index.php?page=productAdmin';</script>";
        exit;
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-danger">
                        <i class="bi bi-trash3"></i> Xóa sản phẩm
                    </h4>
                </div>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> Bạn có chắc chắn muốn xóa sản phẩm này? Hành động này sẽ xóa tất cả dữ liệu liên quan (chi tiết đơn hàng, kích cỡ) và không thể hoàn tác.
                </div>

                <div class="product-info">
                    <ul>
                        <li><strong>Mã SP:</strong> <?= htmlspecialchars($product['MaSP']) ?></li>
                        <li><strong>Tên SP:</strong> <?= htmlspecialchars($product['TenSP']) ?></li>
                        <li><strong>Giá gốc:</strong> <?= number_format($product['GiaGoc'], 0, ',', '.') ?> ₫</li>
                        <li><strong>Giá giảm:</strong> <?= number_format($product['GiaGiam'], 0, ',', '.') ?> ₫</li>
                        <?php if (!empty($product['HinhAnh'])): ?>
                        <li><strong>Hình ảnh:</strong><br>
                            <img src="../images/products/<?= htmlspecialchars($product['HinhAnh']) ?>" class="preview-img mt-1" alt="Product image">
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <form method="post" id="deleteForm">
                    <div class="d-flex justify-content-start gap-2">
                        <button type="submit" name="confirm_delete" class="btn btn-danger px-4">
                            <i class="bi bi-check-lg"></i> Xác nhận xóa
                        </button>
                        <a href="../admin/index.php?page=productAdmin" class="btn btn-secondary px-4">
                            Hủy
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('deleteForm').addEventListener('submit', function(e) {
        if (!confirm('Bạn có chắc chắn muốn xóa sản phẩm này không? Hành động này không thể hoàn tác.')) {
            e.preventDefault();
        }
    });
</script>

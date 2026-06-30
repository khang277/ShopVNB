<?php
// CategoryAdmin/deleteCategory.php

require_once __DIR__ . '/../../includes/connect.php';

// =========================
// KIỂM TRA KẾT NỐI
// =========================
if (!isset($conn) || $conn->connect_error) {
    die("<div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>Không kết nối được database: " . ($conn->connect_error ?? 'Lỗi kết nối') . "</div>");
}

// =========================
// KIỂM TRA MaLSP
// =========================
if (!isset($_GET['MaLSP']) || empty($_GET['MaLSP'])) {
    header("Location: ../admin/index.php?page=CategoryAdmin");
    exit;
}

$MaLSP = $_GET['MaLSP'];

// =========================
// LẤY THÔNG TIN LOẠI SẢN PHẨM (CÓ KIỂM TRA LỖI)
// =========================
$stmtInfo = $conn->prepare("SELECT MaLSP, TenLSP, MoTa FROM LoaiSanPham WHERE MaLSP = ?");
if (!$stmtInfo) {
    die("<div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>Lỗi prepare: " . $conn->error . "</div>");
}
$stmtInfo->bind_param("s", $MaLSP);
$stmtInfo->execute();
$result = $stmtInfo->get_result();
$category = $result->fetch_assoc();
$stmtInfo->close();

if (!$category) {
    die("<div style='padding:20px;text-align:center;'>Không tìm thấy loại sản phẩm. <a href='../admin/index.php?page=CategoryAdmin'>Quay lại</a></div>");
}

// =========================
// KIỂM TRA RÀNG BUỘC KHÓA NGOẠI (SẢN PHẨM THUỘC LOẠI NÀY)
// =========================
$checkStmt = $conn->prepare("SELECT COUNT(*) AS total FROM SanPham WHERE MaLSP = ?");
if (!$checkStmt) {
    die("<div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>Lỗi prepare kiểm tra sản phẩm: " . $conn->error . "</div>");
}
$checkStmt->bind_param("s", $MaLSP);
$checkStmt->execute();
$checkResult = $checkStmt->get_result()->fetch_assoc();
$hasProducts = ($checkResult['total'] > 0);
$checkStmt->close();

// =========================
// XỬ LÝ XÓA KHI NGƯỜI DÙNG CONFIRM
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if ($hasProducts) {
        echo "<script>alert('Không thể xóa: Vẫn còn {$checkResult['total']} sản phẩm thuộc loại này.'); window.location.href='../admin/index.php?page=CategoryAdmin';</script>";
        exit;
    }

    try {
        $conn->begin_transaction();

        // Lấy tên ảnh cũ
        $hinhAnh = $category['HinhAnh'];

        // Xóa loại sản phẩm
        $stmtDelete = $conn->prepare("DELETE FROM LoaiSanPham WHERE MaLSP = ?");
        if (!$stmtDelete) {
            throw new Exception("Lỗi prepare xóa: " . $conn->error);
        }
        $stmtDelete->bind_param("s", $MaLSP);
        $stmtDelete->execute();
        $affected = $stmtDelete->affected_rows;
        $stmtDelete->close();

        if ($affected === 0) {
            throw new Exception("Không tìm thấy loại sản phẩm để xóa");
        }

        $conn->commit();

        // Xóa file ảnh (nếu có)
        if (!empty($hinhAnh)) {
            $imgPath = realpath(__DIR__ . '/../../images/categories/' . $hinhAnh);
            if ($imgPath && file_exists($imgPath)) {
                @unlink($imgPath);
            }
        }

        echo "<script>alert('Xóa loại sản phẩm thành công!'); window.location.href='../admin/index.php?page=CategoryAdmin';</script>";
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Lỗi khi xóa: " . addslashes($e->getMessage()) . "'); window.location.href='../admin/index.php?page=CategoryAdmin';</script>";
        exit;
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <h4 class="mb-3 text-danger"><i class="bi bi-trash3"></i> Xóa loại sản phẩm</h4>

                <?php if ($hasProducts): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-x-circle"></i> <strong>Không thể xóa!</strong> Vẫn còn <strong><?= $checkResult['total'] ?></strong> sản phẩm thuộc loại "<strong><?= htmlspecialchars($category['TenLSP']) ?></strong>".<br>
                        Vui lòng chuyển hoặc xóa các sản phẩm này trước.
                    </div>
                    <a href="../admin/index.php?page=CategoryAdmin" class="btn btn-secondary">Quay lại</a>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Xóa loại sản phẩm sẽ xóa vĩnh viễn và không thể hoàn tác.
                    </div>
                    <div class="category-info">
                        <ul>
                            <li><strong>Mã loại:</strong> <?= htmlspecialchars($category['MaLSP']) ?></li>
                            <li><strong>Tên loại:</strong> <?= htmlspecialchars($category['TenLSP']) ?></li>
                            <?php if (!empty($category['MoTa'])): ?>
                                <li><strong>Mô tả:</strong> <?= nl2br(htmlspecialchars($category['MoTa'])) ?></li>
                            <?php endif; ?>
                            <?php if (!empty($category['HinhAnh'])): ?>
                                <li><strong>Hình ảnh:</strong><br>
                                    <img src="../images/categories/<?= htmlspecialchars($category['HinhAnh']) ?>" class="preview-img mt-1">
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <form method="post">
                        <button type="submit" name="confirm_delete" class="btn btn-danger px-4" onclick="return confirm('Bạn chắc chắn muốn xóa? Hành động này không thể hoàn tác.');">
                            <i class="bi bi-check-lg"></i> Xác nhận xóa
                        </button>
                        <a href="../admin/index.php?page=CategoryAdmin" class="btn btn-secondary px-4">Quay lại</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

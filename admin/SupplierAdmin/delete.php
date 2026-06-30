<?php
// supplierAdmin/delete.php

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
// KIỂM TRA MaNCC
// =========================
if (!isset($_GET['MaNCC']) || empty($_GET['MaNCC'])) {
    header("Location: index.php?page=SupplierAdmin");
    exit;
}

$MaNCC = $_GET['MaNCC'];

// Lấy thông tin nhà cung cấp
$stmtInfo = $conn->prepare("SELECT MaNCC, TenNCC, DiaChi, SDT, Logo FROM NhaCungCap WHERE MaNCC = ?");
if (!$stmtInfo) {
    die("<div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>Lỗi prepare: " . $conn->error . "</div>");
}
$stmtInfo->bind_param("s", $MaNCC);
$stmtInfo->execute();
$supplier = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();

if (!$supplier) {
    die("<div style='padding:20px;text-align:center;'>Không tìm thấy nhà cung cấp. <a href='index.php?page=SupplierAdmin'>Quay lại</a></div>");
}

// Kiểm tra xem có sản phẩm nào thuộc nhà cung cấp này không
$stmtCheck = $conn->prepare("SELECT COUNT(*) AS total FROM SanPham WHERE MaNCC = ?");
if (!$stmtCheck) {
    die("<div style='padding:20px;color:#b02a37;background:#f8d7da;border-radius:6px;'>Lỗi prepare kiểm tra: " . $conn->error . "</div>");
}
$stmtCheck->bind_param("s", $MaNCC);
$stmtCheck->execute();
$checkResult = $stmtCheck->get_result()->fetch_assoc();
$hasProducts = ($checkResult['total'] > 0);
$stmtCheck->close();

// XỬ LÝ XÓA KHI CÓ CONFIRM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    // Nếu có sản phẩm liên quan, không cho xóa
    if ($hasProducts) {
        echo "<script>alert('Không thể xóa nhà cung cấp này vì vẫn còn {$checkResult['total']} sản phẩm thuộc nhà cung cấp.'); window.location.href='index.php?page=SupplierAdmin';</script>";
        exit;
    }

    try {
        $conn->begin_transaction();

        // Lấy tên logo cũ
        $logo = $supplier['Logo'];

        // Xóa nhà cung cấp
        $stmtDelete = $conn->prepare("DELETE FROM NhaCungCap WHERE MaNCC = ?");
        if (!$stmtDelete) {
            throw new Exception("Lỗi prepare xóa: " . $conn->error);
        }
        $stmtDelete->bind_param("s", $MaNCC);
        $stmtDelete->execute();
        $affected = $stmtDelete->affected_rows;
        $stmtDelete->close();

        if ($affected === 0) {
            throw new Exception("Không tìm thấy nhà cung cấp để xóa");
        }

        $conn->commit();

        // Xóa file logo nếu tồn tại
        if (!empty($logo)) {
            $logoPath = realpath(__DIR__ . '/../../images/suppliers/' . $logo);
            if ($logoPath && file_exists($logoPath)) {
                @unlink($logoPath);
            }
        }

        echo "<script>alert('Xóa nhà cung cấp thành công!'); window.location.href='index.php?page=SupplierAdmin';</script>";
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Lỗi khi xóa: " . addslashes($e->getMessage()) . "'); window.location.href='index.php?page=SupplierAdmin';</script>";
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
                        <i class="bi bi-trash3"></i> Xóa nhà cung cấp
                    </h4>
                </div>

                <?php if ($hasProducts): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-x-circle"></i> <strong>Không thể xóa!</strong> Vẫn còn <strong><?= $checkResult['total'] ?></strong> sản phẩm thuộc nhà cung cấp "<strong><?= htmlspecialchars($supplier['TenNCC']) ?></strong>".<br>
                        Vui lòng chuyển hoặc xóa các sản phẩm này trước khi xóa nhà cung cấp.
                    </div>
                    <div class="d-flex justify-content-start">
                        <a href="index.php?page=SupplierAdmin" class="btn btn-secondary px-4">
                            <i class="bi bi-arrow-left"></i> Quay lại danh sách
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Bạn có chắc chắn muốn xóa nhà cung cấp này? Hành động này sẽ xóa vĩnh viễn và không thể hoàn tác.
                    </div>

                    <div class="supplier-info">
                        <ul>
                            <li><strong>Mã NCC:</strong> <?= htmlspecialchars($supplier['MaNCC']) ?></li>
                            <li><strong>Tên NCC:</strong> <?= htmlspecialchars($supplier['TenNCC']) ?></li>
                            <li><strong>Địa chỉ:</strong> <?= htmlspecialchars($supplier['DiaChi']) ?></li>
                            <li><strong>Số điện thoại:</strong> <?= htmlspecialchars($supplier['SDT']) ?></li>
                            <?php if (!empty($supplier['Logo'])): ?>
                                <li><strong>Logo:</strong><br>
                                    <img src="../images/suppliers/<?= htmlspecialchars($supplier['Logo']) ?>" class="preview-img mt-1" alt="Supplier logo">
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <form method="post" id="deleteForm">
                        <form method="post" id="deleteForm">
                            <div class="d-flex justify-content-center gap-2">
                                <button type="submit" name="confirm_delete" class="btn btn-danger px-4">
                                    <i class="bi bi-check-lg"></i> Xác nhận xóa
                                </button>
                                <a href="index.php?page=SupplierAdmin" class="btn btn-secondary px-4">
                                    Hủy
                                </a>
                            </div>
                        </form>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!$hasProducts): ?>
<script>
    document.getElementById('deleteForm').addEventListener('submit', function(e) {
        if (!confirm('Bạn có chắc chắn muốn xóa nhà cung cấp này không? Hành động này không thể hoàn tác.')) {
            e.preventDefault();
        }
    });
</script>
<?php endif; ?>

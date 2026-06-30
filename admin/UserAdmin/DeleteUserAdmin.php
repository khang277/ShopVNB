<?php
require(__DIR__ . '/../../includes/connect.php');

$currentUserID = $_SESSION['user']['UserID'];
$userID = $_GET['UserID'] ?? '';

if (empty($userID)) {
    die("Thiếu mã người dùng!");
}

// Lấy thông tin user
$sqlUser = "SELECT * FROM Users WHERE UserID = ?";
$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param("s", $userID);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();

if (!$user) {
    die("Không tìm thấy người dùng!");
}

// Kiểm tra ràng buộc: user có đơn hàng chưa
$sqlCheck = "SELECT COUNT(*) as count FROM HoaDon WHERE UserID = ?";
$stmtCheck = $conn->prepare($sqlCheck);
$stmtCheck->bind_param("s", $userID);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();
$rowCheck = $resultCheck->fetch_assoc();

if ($rowCheck['count'] > 0) {
    die("<div style='padding:20px;text-align:center;'>Không thể xóa user này vì đã có đơn hàng liên quan. <a href='../admin/index.php?page=UserAdmin'>Quay lại</a></div>");
}

// Xử lý xóa khi có confirm
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $sqlDelete = "DELETE FROM Users WHERE UserID = ?";
    $stmtDelete = $conn->prepare($sqlDelete);
    $stmtDelete->bind_param("s", $userID);

    if ($stmtDelete->execute()) {
        if ($userID === $currentUserID) {
            echo "<script>
                alert('Bạn đã tự xóa user của chính mình! Hệ thống sẽ đăng xuất.');
                window.location.href='../page/logout.php';
            </script>";
        } else {
            echo "<script>alert('Xóa user thành công!'); window.location='../admin/index.php?page=UserAdmin';</script>";
        }
        exit;
    } else {
        echo "<script>alert('Lỗi khi xóa user!'); window.location='../admin/index.php?page=UserAdmin';</script>";
        exit;
    }
}

// Hiển thị giao diện xác nhận
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-danger">
                        <i class="bi bi-trash3"></i> Xóa người dùng
                    </h4>
                </div>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> Bạn có chắc chắn muốn xóa người dùng này? Hành động này không thể hoàn tác.
                </div>

                <div class="user-info">
                    <ul>
                        <li><strong>UserID:</strong> <?= htmlspecialchars($user['UserID']) ?></li>
                        <li><strong>Họ tên:</strong> <?= htmlspecialchars($user['Ho'] . ' ' . $user['Ten']) ?></li>
                        <li><strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?></li>
                        <li><strong>Vai trò:</strong> 
                            <?= $user['Role'] == 1 ? 'Admin' : ($user['Role'] == 2 ? 'Staff (Nhân viên)' : 'Customer (Khách hàng)') ?>
                        </li>
                    </ul>
                </div>

                <form method="post" id="deleteForm">
                    <div class="d-flex justify-content-start gap-2">
                        <button type="submit" name="confirm_delete" class="btn btn-danger px-4">
                            <i class="bi bi-check-lg"></i> Xác nhận xóa
                        </button>
                        <a href="../admin/index.php?page=UserAdmin" class="btn btn-secondary px-4">
                            Hủy
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Thêm confirm trước khi submit form
    document.getElementById('deleteForm').addEventListener('submit', function(e) {
        if (!confirm('Bạn có chắc chắn muốn xóa người dùng này không?')) {
            e.preventDefault();
        }
    });
</script>

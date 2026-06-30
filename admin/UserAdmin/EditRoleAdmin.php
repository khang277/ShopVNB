<?php
require(__DIR__ . '/../../includes/connect.php');

if ($_SESSION['Role'] != 1) {
    die("Bạn không có quyền chỉnh sửa vai trò!");
}

$currentUserID = $_SESSION['user']['UserID'];
$userID = $_GET['UserID'] ?? '';

if (empty($userID)) {
    die("Thiếu UserID!");
}

// Lấy thông tin user cần chỉnh
$sql = "SELECT * FROM Users WHERE UserID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $userID);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Không tìm thấy user!");
}

$canEdit = true; // vì Admin = 1 mới vào được trang này

if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $newRole = intval($_POST['Role']);

    $update = $conn->prepare("UPDATE Users SET Role = ? WHERE UserID = ?");
    $update->bind_param("is", $newRole, $userID);

    if ($update->execute()) {
        // Nếu chỉnh chính account đang login → logout
        if ($userID === $currentUserID) {
            echo "<script>
                alert('Bạn đã thay đổi role của chính bạn. Hãy đăng nhập lại.');
                window.location.href='../page/logout.php';
            </script>";
        } else {
            // Nếu chỉnh account khác → quay về danh sách user
            echo "<script>
                alert('Cập nhật role thành công!');
                window.location.href='../admin/index.php?page=UserAdmin';
            </script>";
        }
        exit;
    } else {
        echo "<script>alert('Lỗi khi cập nhật role!');</script>";
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="mb-0 text-primary">
                     Chi tiết Role người dùng
                    </h4>
                </div>

                <div class="user-info mb-4">
                    <p><strong>UserID:</strong> <?= htmlspecialchars($user['UserID']) ?></p>
                    <p><strong>Họ tên:</strong> <?= htmlspecialchars($user['Ho'] . ' ' . $user['Ten']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?></p>
                </div>

                <form method="post">
                    <div class="mb-3">
                        <label for="role" class="form-label">Vai trò (Role)</label>
                        <select name="Role" id="role" class="form-select">
                            <option value="1" <?= $user['Role'] == 1 ? 'selected' : '' ?>>Admin</option>
                            <option value="2" <?= $user['Role'] == 2 ? 'selected' : '' ?>>Staff (Nhân viên)</option>
                            <option value="3" <?= $user['Role'] == 3 ? 'selected' : '' ?>>Customer (Khách hàng)</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-start gap-2">
                        <button type="submit" class="btn btn-success px-4">
                            Lưu thay đổi
                        </button>
                        <a href="../admin/index.php?page=UserAdmin" class="btn btn-secondary px-4">
                            Quay lại
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

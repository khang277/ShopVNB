<?php
include(__DIR__ . '/../../includes/connect.php');

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['Role'] != 1) {
    $_SESSION['error_message'] = 'Bạn không có quyền truy cập trang này! Chức năng chỉ dành cho Quản trị viên.';
    header('Location: ../login.php');
    exit();
}

// Lấy danh sách loại sản phẩm
$res = $conn->query("SELECT * FROM LoaiSanPham ORDER BY MaLSP ASC");
?>

<div class="container">
    <h2 class="mb-4">Quản lý loại sản phẩm</h2>

    <!-- Nút thêm mới -->
    <form action="../admin/index.php" method="get" class="mb-3">
        <input type="hidden" name="page" value="AddCategory">
        <button type="submit" class="btn btn-add">
            <i class="bi bi-plus-circle"></i> Thêm mới
        </button>
    </form>

    <div class="card p-3 shadow-sm">
        <table class="table table-bordered table-striped align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Mã LSP</th>
                    <th>Tên LSP</th>
                    <th>Mô tả</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['MaLSP']) ?></td>
                    <td><?= htmlspecialchars($row['TenLSP']) ?></td>
                    <td><?= htmlspecialchars($row['MoTa']) ?></td>
                     <td style="text-align: center;">
                            <!-- Nút Sửa -->
                        <form action="../admin/index.php" method="get" style="display:inline;">
                            <input type="hidden" name="page" value="editCategory">
                            <input type="hidden" name="MaLSP" value="<?= $row['MaLSP'] ?>">
                            <button type="submit"><i class="bi bi-pencil-square"></i></button>
                        </form>
                        <form action="../admin/index.php" method="get" style="display:inline;">
                            <input type="hidden" name="page" value="deleteCategory">
                            <input type="hidden" name="MaLSP" value="<?= $row['MaLSP'] ?>">
                            <button type="submit"><i class="bi bi-trash-fill"></i></button>
                        </form>
                        </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

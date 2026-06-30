<?php
// Đảm bảo session được bắt đầu
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require(__DIR__ . '/../../includes/connect.php');

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['Role'] != 1) {
    header('Location: ../login.php');
    exit();
}

$rowsPerPage = 10;
$p = isset($_GET['p']) ? intval($_GET['p']) : 1;
if ($p < 1) $p = 1;
$offset = ($p - 1) * $rowsPerPage;

// Lấy từ khóa tìm kiếm
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = "";
$searchParam = "";

if (!empty($search)) {
    // Tìm kiếm theo Họ, Tên hoặc Email
    $searchCondition = " WHERE Ho LIKE ? OR Ten LIKE ? OR Email LIKE ? ";
    $searchParam = "%$search%";
}

// Lấy danh sách user với tổng tiền đã mua (có tìm kiếm)
if (!empty($search)) {
    $sql = "SELECT u.*,
                (SELECT IFNULL(SUM(TongTien),0) FROM HoaDon WHERE HoaDon.UserID = u.UserID) AS TongTienDaMua
            FROM Users u
            $searchCondition
            ORDER BY u.UserID
            LIMIT ?, ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssii", $searchParam, $searchParam, $searchParam, $offset, $rowsPerPage);
} else {
    $sql = "SELECT u.*,
                (SELECT IFNULL(SUM(TongTien),0) FROM HoaDon WHERE HoaDon.UserID = u.UserID) AS TongTienDaMua
            FROM Users u
            ORDER BY u.UserID
            LIMIT ?, ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $offset, $rowsPerPage);
}
$stmt->execute();
$result = $stmt->get_result();

// Lấy tổng số user để phân trang (có tìm kiếm)
if (!empty($search)) {
    $countSql = "SELECT COUNT(*) AS total FROM Users $searchCondition";
    $countStmt = $conn->prepare($countSql);
    $countStmt->bind_param("sss", $searchParam, $searchParam, $searchParam);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalRows = $countResult->fetch_assoc()['total'];
    $countStmt->close();
} else {
    $countSql = "SELECT COUNT(*) AS total FROM Users";
    $countResult = $conn->query($countSql);
    $totalRows = $countResult->fetch_assoc()['total'];
}
$maxPage = ceil($totalRows / $rowsPerPage);

// Hàm kiểm tra và lấy đường dẫn ảnh đại diện
function getAvatarUrl($avatar) {
    if (!empty($avatar)) {
        $avatarPath = __DIR__ . '/../../images/avatars/' . $avatar;
        if (file_exists($avatarPath)) {
            return '../images/avatars/' . $avatar;
        }
    }
    return '../images/avatars/default.jpg';
}
?>
<h2 class="mb-4 text-uppercase fw-bold text-primary">Danh sách Users</h2>

<!-- Thanh công cụ tìm kiếm -->
<div class="admin-toolbar">
    <form method="get" action="" class="filter-form">
        <input type="hidden" name="page" value="UserAdmin">
        <input type="text" class="form-control" name="search" 
               value="<?= htmlspecialchars($search) ?>" 
               placeholder="Tìm kiếm theo họ, tên hoặc email..." 
               style="max-width: 320px;">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i> Tìm kiếm
        </button>
        <?php if (!empty($search)): ?>
            <a href="?page=UserAdmin" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i> Xóa tìm kiếm
            </a>
        <?php endif; ?>
    </form>
    
    <?php if (!empty($search)): ?>
        <div style="color: #6c757d;">
            <i class="bi bi-info-circle"></i> Tìm thấy <strong><?= $totalRows ?></strong> kết quả cho "<strong><?= htmlspecialchars($search) ?></strong>"
        </div>
    <?php endif; ?>
</div>

<div class="admin-table-card card p-3">
<table class="table table-bordered table-hover align-middle text-center">
    <thead>
        <tr>
            <th>UserID</th>
            <th>Họ</th>
            <th>Tên</th>
            <th>Email</th>
            <th>SDT</th>
            <th>Ảnh</th>
            <th>Role</th>
            <th>Tổng tiền đã mua</th>
            <th>Hành động</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['UserID']) ?></td>
            <td><?= htmlspecialchars($row['Ho']) ?></td>
            <td><?= htmlspecialchars($row['Ten']) ?></td>
            <td><?= htmlspecialchars($row['Email']) ?></td>
            <td><?= htmlspecialchars($row['SDT']) ?></td>
            <td style="text-align:center;">
                <?php 
                // Lấy đường dẫn ảnh (nếu không có hoặc file không tồn tại thì dùng default)
                $avatarUrl = getAvatarUrl($row['Avatar']);
                ?>
                <img src="<?= $avatarUrl ?>" alt="Avatar" style="width:50px; height:50px; object-fit:cover; border-radius:50%;">
            </td>
            <td style="text-align:center;">
                <?php 
                if ($row['Role'] == 1) {
                    echo '<span class="badge bg-danger">Admin</span>';
                } elseif ($row['Role'] == 2) {
                    echo '<span class="badge bg-warning">Staff</span>';
                } else {
                    echo '<span class="badge bg-success">Customer</span>';
                }
                ?>
            </td>
            <td class="text-end"><?= number_format($row['TongTienDaMua'], 0, ',', '.') ?>₫</td>
            <td style="text-align:center;">
                <!-- Sửa Role -->
                <form action="../admin/index.php" method="get" style="display:inline;">
                    <input type="hidden" name="page" value="EditRoleAdmin">
                    <input type="hidden" name="UserID" value="<?= $row['UserID'] ?>">
                    <button type="submit" title="Sửa Role"><i class="bi bi-person-badge"></i></button>
                </form>
                <!-- Xóa user -->
                <form action="../admin/index.php" method="get" style="display:inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa user này?');">
                    <input type="hidden" name="page" value="DeleteUserAdmin">
                    <input type="hidden" name="UserID" value="<?= $row['UserID'] ?>">
                    <button type="submit" title="Xóa user"><i class="bi bi-trash-fill"></i></button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="9" style="text-align: center; padding: 40px;">
                <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                <p style="margin-top: 10px; color: #999;">Không tìm thấy kết quả nào cho "<strong><?= htmlspecialchars($search) ?></strong>"</p>
            </td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<!-- Phân trang -->
<div class="pagination" style="text-align:center; margin-top:15px;">
<?php
// Giữ lại tham số tìm kiếm khi phân trang
$queryParams = !empty($search) ? "&search=" . urlencode($search) : "";

if ($p > 1) {
    echo "<a href='?page=UserAdmin&p=1$queryParams'>&lt;&lt;</a> ";
    echo "<a href='?page=UserAdmin&p=" . ($p - 1) . "$queryParams'>&lt;</a> ";
}

for ($i = 1; $i <= $maxPage; $i++) {
    if ($i == $p)
        echo "<b>$i</b> ";
    else
        echo "<a href='?page=UserAdmin&p=$i$queryParams'>$i</a> ";
}

if ($p < $maxPage) {
    echo "<a href='?page=UserAdmin&p=" . ($p + 1) . "$queryParams'>&gt;</a> ";
    echo "<a href='?page=UserAdmin&p=$maxPage$queryParams'>&gt;&gt;</a>";
}
?>
</div>

<?php
$stmt->close();
$conn->close();
?>
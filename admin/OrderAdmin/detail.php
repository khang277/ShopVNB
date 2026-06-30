<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/ShopVNB/includes/connect.php';
$mahd=isset($_GET['mahd']) ? $_GET['mahd']:'';

if(!$mahd){
    echo "Không có mã hóa đơn!";
    exit;
}
$query="SELECT hd.*, u.Ho, u.Ten, u.SDT, u.DiaChi, u.Email, u.Avatar FROM HoaDon hd
        JOIN Users u ON hd.UserID= u.UserID WHERE hd.MaHD= ?";
$stmt_hd = $conn->prepare($query);
$stmt_hd->bind_param("s", $mahd);
$stmt_hd->execute();
$result_hd = $stmt_hd->get_result();
$hd = $result_hd->fetch_assoc();
if (!$hd) {
    echo "Hóa đơn không tồn tại!";
    exit;
}
$sql_ct = "SELECT ct.*, sp.TenSP, ct.DonGia, kc.TenSize
           FROM ChiTietHoaDon ct
           JOIN SanPham sp ON ct.MaSP = sp.MaSP
           LEFT JOIN KichCo kc ON ct.MaSize = kc.MaSize
           WHERE ct.MaHD = ?";
$stmt_ct = $conn->prepare($sql_ct);
$stmt_ct->bind_param("s", $mahd);
$stmt_ct->execute();
$result_ct = $stmt_ct->get_result();

?>
<div class="container mt-4">
    <h2 class="text-danger">Chi tiết hóa đơn: <?php echo $mahd; ?></h2>
    <table>
        <thead><h4>Thông tin khách hàng</h4></thead>
        <tr>
            <td rowspan="3" style="width:150px; text-align:center;">
                <?php if(!empty($hd['Avatar'])): ?>
                    <img src="/ShopVNB/uploads/avatars/<?php echo $hd['Avatar']; ?>" 
                        alt="Avatar" style="width:120px; height:120px; border-radius:50%; object-fit:cover;">
                <?php else: ?>
                    <img src="/ShopVNB/uploads/avatars/default.png" 
                        alt="Avatar" style="width:120px; height:120px; border-radius:50%; object-fit:cover;">
                <?php endif; ?>
            </td>
            <td>Họ và tên: <?php echo $hd['Ho'] . ' ' . $hd['Ten']; ?></td>
            <td>Địa chỉ: <?php echo $hd['DiaChi']; ?></td>
        </tr>
        <tr>
            <td>SĐT: <?php echo $hd['SDT']; ?></td>
            <td>Email: <?php echo $hd['Email'];?></td>
        </tr>
    </table>
    <h4 class="pt-5 ">Danh sách sản phẩm</h4>
    <table class="table table-bordered">
        <thead class="table-danger">
            <tr>
                <th>STT</th>
                <th>Tên sản phẩm</th>
                <th>Size</th>
                <th>Đơn giá</th>
                <th>Số lượng</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stt = 1;
            $tong = 0;
            while($ct = $result_ct->fetch_assoc()):
                $thanhtien = $ct['DonGia'] * $ct['SoLuong'];
                $tong += $thanhtien;
            ?>
            <tr>
                <td><?php echo $stt++; ?></td>
                <td><?php echo $ct['TenSP']; ?></td>
                <td><?php echo $ct['TenSize'] ?? '-'; ?></td>
                <td><?php echo number_format($ct['DonGia']); ?> ₫</td>
                <td><?php echo $ct['SoLuong']; ?></td>
                <td><?php echo number_format($thanhtien); ?> ₫</td>
            </tr>
            <?php endwhile; ?>
            <tr>
                <td colspan="5" class="text-end"><strong>Tổng tiền:</strong></td>
                <td><strong><?php echo number_format($tong); ?> ₫</strong></td>
            </tr>
        </tbody>
    </table>   
    <a href="javascript:history.back()" style="padding:12px 25px; background:#6c757d; color:white; border:none; border-radius:6px; font-weight:600; text-decoration:none; display:inline-block;">
            Quay lại
    </a>
</div>
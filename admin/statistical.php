<?php
require('../includes/connect.php');

// Lấy năm từ GET hoặc mặc định là năm hiện tại
$nam = isset($_GET['nam']) ? intval($_GET['nam']) : date('Y');

$queryDoanhThu = " SELECT m.thang, COALESCE(SUM(hd.TongTien),0) AS doanhthu
    FROM (
    SELECT 1 AS thang UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL
    SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL
    SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL
    SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) m
LEFT JOIN HoaDon hd ON MONTH(hd.NgayLap) = m.thang AND YEAR(hd.NgayLap) = $nam
GROUP BY m.thang
ORDER BY m.thang;
";

$resultDoanhThu = $conn->query($queryDoanhThu);

$labelsDoanhThu = [];
$dataDoanhThu = [];

while ($row = $resultDoanhThu->fetch_assoc()) {
    $labelsDoanhThu[] = "Tháng " . $row['thang'];
    $dataDoanhThu[] = $row['doanhthu'];
}

$labelsDoanhThu = json_encode($labelsDoanhThu);
$dataDoanhThu = json_encode($dataDoanhThu);

$querySP = "SELECT sp.TenSP, SUM(cthd.SoLuong) AS TongBan FROM ChiTietHoaDon cthd 
            JOIN SanPham sp ON cthd.MaSP = sp.MaSP JOIN HoaDon hd ON cthd.MaHD = hd.MaHD
            WHERE YEAR(hd.NgayLap) = $nam GROUP BY sp.MaSP ORDER BY TongBan DESC LIMIT 5 ";
$resultSP = $conn->query($querySP);

$labelsSP = [];
$dataSP = [];
while ($row = $resultSP->fetch_assoc()) {
    $labelsSP[] = $row['TenSP'];
    $dataSP[] = $row['TongBan'];
}

$labelsSP = json_encode($labelsSP);
$dataSP = json_encode($dataSP);
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="container py-5">
     <h2 class="text-danger">THỐNG KÊ</h2>
<!-- Dropdown chọn năm -->
<form method="GET" style="text-align:center; margin-bottom:20px;">
    <input type="hidden" name="page" value="thongke">
    <label>Chọn năm: </label>
    <select name="nam" onchange="this.form.submit()">
        <?php
        for ($i = 2019; $i <= date('Y'); $i++) {
            $selected = ($i == $nam) ? 'selected' : '';
            echo "<option value='$i' $selected>$i</option>";
        }
        ?>
    </select>
</form>

<div style="display:flex; flex-wrap:wrap; justify-content:space-around; gap:40px;">
    <div style="flex:1; min-width:400px; max-width:600px;">
        <h3 class="text-center text-danger">Doanh thu theo tháng (<?= $nam ?>)</h3>
        <canvas id="doanhThuChart"></canvas>
    </div>

    <div style="flex:1; min-width:400px; max-width:600px;">
        <h3 class="text-center text-danger">Top 5 sản phẩm bán chạy(<?= $nam ?>)</h3>
        <canvas id="topSanPhamChart"></canvas>
    </div>
</div>

<script>
// Biểu đồ doanh thu
const ctxDoanhThu = document.getElementById('doanhThuChart').getContext('2d');
new Chart(ctxDoanhThu, {
    type: 'bar',
    data: {
        labels: <?= $labelsDoanhThu ?>,
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: <?= $dataDoanhThu ?>,
            backgroundColor: 'rgba(255, 20, 20, 0.5)',
            borderColor: 'rgba(255, 0, 0, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: true, position: 'top' },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.raw.toLocaleString('vi-VN') + ' đ';
                    }
                }
            }
        },
        scales: {
            x: {
                barPercentage: 0.5,      
                categoryPercentage: 0.6  
            },
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value.toLocaleString('vi-VN') + ' đ';
                    }
                }
            }
        }
    }
});

// Biểu đồ top sản phẩm
const ctxSP = document.getElementById('topSanPhamChart').getContext('2d');
new Chart(ctxSP, {
    type: 'bar',
    data: {
        labels: <?= $labelsSP ?>,
        datasets: [{
            label: 'Số lượng bán',
            data: <?= $dataSP ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

</div>
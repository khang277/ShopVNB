<?php

require('../includes/connect.php');
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

?>
<style>

.dashboard-card {
    transition: 0.3s;
    border-radius: 15px;
}

.dashboard-card:hover {
    transform: translateY(-5px);
}

.dashboard-card .card-body {
    min-height: 220px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.dashboard-card i {
    font-size: 50px;
}

.dashboard-card .display-6 {
    font-weight: bold;
}

</style>

<div class="container-fluid py-4">

    <div class="row g-4">

        <!-- SẢN PHẨM -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-bag-fill text-danger"></i>

                    <h5 class="mt-3">Sản phẩm</h5>

                    <p class="display-6 text-primary">
                        <?php
                        $result = $conn->query("SELECT COUNT(*) AS total FROM SanPham");
                        echo $result->fetch_assoc()['total'];
                        ?>
                    </p>

                    <a href="index.php?page=productAdmin"
                       class="btn btn-outline-primary btn-sm">
                        Xem chi tiết
                    </a>

                </div>
            </div>
        </div>

        <!-- KHÁCH HÀNG -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-people-fill text-success"></i>

                    <h5 class="mt-3">Khách hàng</h5>

                    <p class="display-6 text-success">
                        <?php
                        $result = $conn->query("SELECT COUNT(*) AS total FROM Users");
                        echo $result->fetch_assoc()['total'];
                        ?>
                    </p>

                    <a href="index.php?page=UserAdmin"
                       class="btn btn-outline-success btn-sm">
                        Xem chi tiết
                    </a>

                </div>
            </div>
        </div>

        <!-- ĐƠN HÀNG -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-receipt-cutoff text-warning"></i>

                    <h5 class="mt-3">Đơn hàng</h5>

                    <p class="display-6 text-warning">
                        <?php
                        $result = $conn->query("SELECT COUNT(*) AS total FROM HoaDon");
                        echo $result->fetch_assoc()['total'];
                        ?>
                    </p>

                    <a href="index.php?page=donhang"
                       class="btn btn-outline-warning btn-sm">
                        Xem chi tiết
                    </a>

                </div>
            </div>
        </div>

        <!-- NHÀ CUNG CẤP -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-truck text-danger"></i>

                    <h5 class="mt-3">Nhà cung cấp</h5>

                    <p class="display-6 text-danger">
                        <?php
                        $result = $conn->query("SELECT COUNT(*) AS total FROM NhaCungCap");
                        echo $result->fetch_assoc()['total'];
                        ?>
                    </p>

                    <a href="index.php?page=SupplierAdmin"
                       class="btn btn-outline-danger btn-sm">
                        Xem chi tiết
                    </a>

                </div>
            </div>
        </div>

        <!-- LOẠI SẢN PHẨM -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-tags-fill text-info"></i>

                    <h5 class="mt-3">Loại sản phẩm</h5>

                    <p class="display-6 text-info">
                        <?php
                        $result = $conn->query("SELECT COUNT(*) AS total FROM LoaiSanPham");
                        echo $result->fetch_assoc()['total'];
                        ?>
                    </p>

                    <a href="index.php?page=CategoryAdmin"
                       class="btn btn-outline-info btn-sm">
                        Xem chi tiết
                    </a>

                </div>
            </div>
        </div>

        <!-- DOANH THU -->
        <div class="col-lg-4 col-md-6">
            <div class="card dashboard-card shadow-sm border-0 h-100">
                <div class="card-body text-center">

                    <i class="bi bi-cash-coin text-success"></i>

                    <h5 class="mt-3">Tổng doanh thu</h5>

                    <p class="display-6 text-success">
                        <?php
                        $result = $conn->query("SELECT SUM(TongTien) AS total FROM HoaDon");
                        $row = $result->fetch_assoc();

                        echo number_format($row['total'] ?? 0, 0, ',', '.') . ' đ';
                        ?>
                    </p>

                    <a href="index.php?page=thongke"
                       class="btn btn-outline-success btn-sm">
                        Xem chi tiết
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>
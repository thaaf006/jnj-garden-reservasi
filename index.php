<?php 
error_reporting(0); 
ini_set('display_errors', 0); 
 
include 'db.php'; // koneksi ke PostgreSQL 

// Statistik ringkas (memakai pg_query & pg_fetch_assoc sesuai gaya manual)
$q_total_res = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM reservation"));
$q_confirmed = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM reservation WHERE reservation_status = 'Confirmed'"));
$q_total_cus = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM customer"));
$q_total_dep = pg_fetch_assoc(pg_query($conn, "SELECT COALESCE(SUM(deposit_amount), 0) AS total FROM deposit WHERE deposit_status = 'Paid'"));

// 5 Reservasi terbaru (JOIN untuk mengambil nama pelanggan, manager, dan staff)
$recent_query = "SELECT r.reservationid, r.event, r.reservation_date, r.start_time, r.end_time,
                        r.guest_count, r.reservation_status,
                        c.name AS customer_name,
                        wm.name AS manager_name,
                        ws.name AS staff_name,
                        rt.type_name, rp.place_name,
                        d.deposit_status, d.deposit_amount
                 FROM reservation r
                 LEFT JOIN customer c ON r.customerid = c.customerid
                 LEFT JOIN manager m ON r.managerid = m.managerid
                 LEFT JOIN workforce wm ON m.workforceid = wm.workforceid
                 LEFT JOIN workforce ws ON r.workforceid = ws.workforceid
                 LEFT JOIN reservation_type rt ON r.reservationid = rt.reservationid
                 LEFT JOIN reservation_place rp ON r.reservationid = rp.reservationid
                 LEFT JOIN deposit d ON r.reservationid = d.reservationid
                 ORDER BY r.reservation_date DESC, r.start_time DESC
                 LIMIT 5";
$recent_result = pg_query($conn, $recent_query);
?> 

<!DOCTYPE html> 
<html lang="id"> 
<head> 
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — JNJ Garden Resto &amp; Cafe</title> 
  <link rel="icon" type="image/jpeg" href="logo-jnj.jpg">
  <link rel="stylesheet" href="style.css">
</head> 
<body> 

<header class="navbar">
  <div class="container nav-inner">
    <a href="index.php" class="brand">
      <img src="logo-jnj.jpg" alt="Logo JNJ Garden Resto &amp; Cafe" class="brand-logo">
      <div>
        <div class="brand-title">JNJ Garden Resto &amp; Cafe</div>
        <div class="brand-sub">Sistem Manajemen Reservasi</div>
      </div>
    </a>
    <nav class="nav-links">
      <a href="index.php" class="active">Dashboard</a>
      <a href="reservasi.php">Data Reservasi</a>
      <a href="customer.php">Data Pelanggan</a>
      <a href="staff.php">Data Tenaga Kerja</a>
    </nav>
  </div>
</header>

<main class="container main-content">

  <div class="page-header">
    <div>
      <h1>Dashboard Reservasi</h1>
      <p>Ringkasan operasional dan pengecekan ketersediaan tempat JNJ Garden Resto &amp; Cafe</p>
    </div>
    <div>
      <a href="reservasi.php#tambah" class="btn btn-primary">+ Tambah Reservasi</a>
      <a href="customer.php#tambah" class="btn btn-secondary">+ Tambah Pelanggan</a>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">Total Reservasi</div>
      <div class="stat-value"><?= $q_total_res['total'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Reservasi Confirmed</div>
      <div class="stat-value"><?= $q_confirmed['total'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Pelanggan</div>
      <div class="stat-value"><?= $q_total_cus['total'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Deposit (Paid)</div>
      <div class="stat-value" style="font-size:22px;">Rp <?= number_format((int)$q_total_dep['total'], 0, ',', '.') ?></div>
    </div>
  </div>

  <div class="card">
    <h2>Cek Ketersediaan Tempat</h2>
    <form method="POST" action="">
      <select name="cek_tempat" required>
        <option value="">-- Pilih Tempat --</option>
        <option value="Indoor">Indoor</option>
        <option value="Outdoor">Outdoor</option>
        <option value="VIP Room">VIP Room</option>
      </select>
      <input type="date" name="cek_tanggal" required>
      <input type="time" name="cek_mulai" required>
      <input type="time" name="cek_selesai" required>
      <button type="submit" name="cek_ketersediaan">Cek Ketersediaan</button>
    </form>

    <?php
    if (isset($_POST['cek_ketersediaan'])) {
        $cek_tempat  = $_POST['cek_tempat'];
        $cek_tanggal = $_POST['cek_tanggal'];
        $cek_mulai   = $_POST['cek_mulai'];
        $cek_selesai = $_POST['cek_selesai'];

        if ($cek_selesai <= $cek_mulai) {
            echo "<p style='color:red;'>Jam selesai harus lebih besar daripada jam mulai.</p>";
        } else {
            $cek_query = "SELECT r.reservationid, r.start_time, r.end_time, c.name
                          FROM reservation r
                          JOIN reservation_place rp ON r.reservationid = rp.reservationid
                          JOIN customer c ON r.customerid = c.customerid
                          WHERE rp.place_name ILIKE $1
                            AND r.reservation_date = $2
                            AND r.reservation_status <> 'Cancelled'
                            AND r.start_time < $3
                            AND r.end_time > $4
                          LIMIT 1";
            $cek_res = @pg_query_params($conn, $cek_query, array($cek_tempat, $cek_tanggal, $cek_selesai, $cek_mulai));
            $bentrok = $cek_res ? pg_fetch_assoc($cek_res) : false;
            if ($bentrok) {
                $b_mulai   = substr($bentrok['start_time'], 0, 5);
                $b_selesai = substr($bentrok['end_time'], 0, 5);
                $b_nama    = explode(' ', trim($bentrok['name'] ?? '-'))[0];
                echo "<p style='color:red;'>Tempat {$cek_tempat} pada {$cek_tanggal} ({$cek_mulai} - {$cek_selesai}) TIDAK TERSEDIA. Bentrok dengan reservasi {$bentrok['reservationid']} atas nama {$b_nama} ({$b_mulai} - {$b_selesai}).</p>";
            } else {
                echo "<p style='color:green;'>Tempat {$cek_tempat} pada {$cek_tanggal} ({$cek_mulai} - {$cek_selesai}) TERSEDIA dan dapat dipesan.</p>";
            }
        }
    }
    ?>
  </div>

  <div class="card">
    <div class="card-title">
      <span>Jadwal Reservasi Terbaru</span>
      <a href="reservasi.php" class="btn btn-secondary btn-sm">Lihat Semua &rarr;</a>
    </div>
    <div class="table-wrap">
      <?php
      echo "<table><tr><th>ID</th><th>Pelanggan</th><th>Acara / Jenis</th><th>Tempat</th><th>Tanggal &amp; Jam</th><th>Tamu</th><th>Status</th><th>Deposit</th><th>Manager</th><th>Staff</th></tr>";
      while ($row = pg_fetch_assoc($recent_result)) {
          $st_class  = strtolower($row['reservation_status'] ?? 'pending');
          $dep_class = strtolower($row['deposit_status'] ?? 'unpaid');
          $dep_rp    = "Rp " . number_format((int)($row['deposit_amount'] ?? 0), 0, ',', '.');
          $event_txt = $row['event'] ?: 'Booking Meja';
          $stime     = substr($row['start_time'], 0, 5);
          $etime     = substr($row['end_time'], 0, 5);
          $cus_first = explode(' ', trim($row['customer_name'] ?? '-'))[0];
          $mgr_first = explode(' ', trim($row['manager_name'] ?? '-'))[0];
          $stf_first = explode(' ', trim($row['staff_name'] ?? '-'))[0];
          echo "<tr>
                  <td><strong>{$row['reservationid']}</strong></td>
                  <td>{$cus_first}</td>
                  <td>{$event_txt}<br><small style='color:var(--muted);'>{$row['type_name']}</small></td>
                  <td><span class='badge badge-place'>{$row['place_name']}</span></td>
                  <td>{$row['reservation_date']}<br><small style='color:var(--muted);'>{$stime} – {$etime}</small></td>
                  <td>{$row['guest_count']}</td>
                  <td><span class='badge badge-{$st_class}'>{$row['reservation_status']}</span></td>
                  <td><span class='badge badge-{$dep_class}'>{$row['deposit_status']}</span><br><small>{$dep_rp}</small></td>
                  <td>{$mgr_first}</td>
                  <td>{$stf_first}</td>
                </tr>";
      }
      echo "</table>";
      ?>
    </div>
  </div>

</main>

<footer class="footer">
  <div class="container footer-inner">
    <div><strong>Sistem Database Reservasi JNJ Garden Resto &amp; Cafe</strong></div>
  </div>
</footer>

</body>
</html>

<?php 
error_reporting(0); 
ini_set('display_errors', 0); 
 
include 'db.php'; // koneksi ke PostgreSQL 

// Query gabungan RESERVATION + CUSTOMER + MANAGER + WORKFORCE + TYPE + PLACE + DEPOSIT
$base_select = "SELECT r.*,
                       c.name AS customer_name,
                       wm.name AS manager_name,
                       ws.name AS staff_name,
                       rt.type_name,
                       rp.place_name,
                       d.deposit_status,
                       d.deposit_amount
                FROM reservation r
                LEFT JOIN customer c ON r.customerid = c.customerid
                LEFT JOIN manager m ON r.managerid = m.managerid
                LEFT JOIN workforce wm ON m.workforceid = wm.workforceid
                LEFT JOIN workforce ws ON r.workforceid = ws.workforceid
                LEFT JOIN reservation_type rt ON r.reservationid = rt.reservationid
                LEFT JOIN reservation_place rp ON r.reservationid = rp.reservationid
                LEFT JOIN deposit d ON r.reservationid = d.reservationid";
?> 

<!DOCTYPE html> 
<html lang="id"> 
<head> 
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Reservasi — JNJ Garden Resto &amp; Cafe</title> 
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
      <a href="index.php">Dashboard</a>
      <a href="reservasi.php" class="active">Data Reservasi</a>
      <a href="customer.php">Data Pelanggan</a>
      <a href="staff.php">Data Tenaga Kerja</a>
    </nav>
  </div>
</header>

<main class="container main-content">

  <div class="page-header">
    <div>
      <h1>Data Reservasi</h1>
      <p>Pengelolaan reservasi tempat, jenis acara, status konfirmasi, dan deposit</p>
    </div>
    <div>
      <a href="#tambah" class="btn btn-primary">+ Tambah Reservasi</a>
    </div>
  </div>

  <?php
  // ========================================================
  // PROSES CRUD RESERVASI (struktur kode manual Anda)
  // ========================================================
  $search_data = null;
  if (isset($_POST['search'])) { 
      $id = trim($_POST['ids']); 
      $name = trim($_POST['names']); 
      $date = trim($_POST['resdates']); 
      $stime = trim($_POST['stimes']);
      $etime = trim($_POST['etimes']);
      $count = trim($_POST['counts']);
      $status = trim($_POST['statuss']);
      $jenis = trim($_POST['jeniss']);
      $tempat = trim($_POST['tempats']);
      $deposit = trim($_POST['deposits']);
      $customer = trim($_POST['customers']);
      $manager = trim($_POST['managers']);
      $staff = trim($_POST['staffs']);

      // Validasi: jika jumlah orang diisi tapi tidak > 0, beri peringatan dan jangan tampilkan data
      if ($count !== '' && (!is_numeric($count) || (int)$count <= 0)) {
          echo "<p style='color:red;'>Peringatan: Jumlah orang pada pencarian harus lebih dari 0.</p>";
      } elseif (
          $id === '' && $name === '' && $date === '' && $stime === '' && $etime === '' &&
          $count === '' && $status === '' && $jenis === '' && $tempat === '' &&
          $deposit === '' && $customer === '' && $manager === '' && $staff === ''
      ) {
          echo "<p style='color:red;'>Peringatan: Masukkan minimal satu kriteria pencarian.</p>";
      } else {
          $query = $base_select;
          if ($id !== '') $query = "$base_select WHERE r.reservationid ILIKE '" . $id . "'"; 
          elseif ($name !== '') $query = "$base_select WHERE COALESCE(r.event, 'Booking Meja') ILIKE '%" . $name . "%'";
          elseif ($date !== '') $query = "$base_select WHERE r.reservation_date = '" . $date . "'";
          elseif ($stime !== '') $query = "$base_select WHERE r.start_time = '" . $stime . "'";
          elseif ($etime !== '') $query = "$base_select WHERE r.end_time = '" . $etime . "'";
          elseif ($count !== '') $query = "$base_select WHERE r.guest_count = " . (int)$count;
          elseif ($status !== '') $query = "$base_select WHERE r.reservation_status ILIKE '" . $status . "'";
          elseif ($jenis !== '') $query = "$base_select WHERE rt.type_name ILIKE '" . $jenis . "'";
          elseif ($tempat !== '') $query = "$base_select WHERE rp.place_name ILIKE '" . $tempat . "'";
          elseif ($deposit !== '') $query = "$base_select WHERE d.deposit_status ILIKE '" . $deposit . "'";
          elseif ($customer !== '') $query = "$base_select WHERE r.customerid ILIKE '" . $customer . "'";
          elseif ($manager !== '') $query = "$base_select WHERE r.managerid ILIKE '" . $manager . "'";
          elseif ($staff !== '') $query = "$base_select WHERE r.workforceid ILIKE '" . $staff . "'";
          $search_data = @pg_query($conn, $query);
          if ($search_data) { 
              if (pg_num_rows($search_data) > 0) {
                  echo "<p style='color:green;'>Pencarian reservasi berhasil!</p>"; 
              } else {
                  $search_data = null;
                  echo "<p style='color:red;'>Data reservasi tidak ditemukan.</p>";
              }
          } else { 
              echo "<p style='color:red;'>Gagal mencari data. Pastikan format input sudah benar.</p>"; 
          } 
      }
  }

  // Proses input data reservasi (semua ID otomatis menyesuaikan database)
  if (isset($_POST['submit'])) { 
      $id = next_id($conn, 'reservation', 'reservationid', 'R', 9);
      $name = trim($_POST['name'] ?? ''); 
      $date = trim($_POST['resdate']); 
      $stime = trim($_POST['stime']);
      $etime = trim($_POST['etime']);
      $count = trim($_POST['count']);
      $status = trim($_POST['status']);
      $jenis = trim($_POST['jenis']);
      $tempat = trim($_POST['tempat']);
      $use_deposit = isset($_POST['use_deposit']);
      $deposit_status = $use_deposit ? trim($_POST['deposit_status'] ?? 'Unpaid') : 'Unpaid';
      $deposit_amount = $use_deposit ? trim($_POST['deposit_amount'] ?? '0') : '0';
      $new_customer = isset($_POST['new_customer']);
      $customer = trim($_POST['customer'] ?? '');
      $new_customer_name = trim($_POST['new_customer_name'] ?? '');
      $new_customer_number = trim($_POST['new_customer_number'] ?? '');
      $manager = trim($_POST['manager']);
      $staff = trim($_POST['staff']);

      if (!$name || !$date || !$stime || !$etime || !is_numeric($count) || (int)$count <= 0 || !$manager || !$staff) {
          echo "<p style='color:red;'>Input tidak valid. Pastikan nama reservasi, tanggal, jam, jumlah orang (&gt; 0), manajer, dan staff terisi.</p>";
      } elseif ($etime <= $stime) {
          echo "<p style='color:red;'>Waktu selesai harus lebih besar dari waktu mulai.</p>";
      } elseif ($use_deposit && (!is_numeric($deposit_amount) || (int)$deposit_amount < 0)) {
          echo "<p style='color:red;'>Nominal deposit tidak boleh kurang dari 0.</p>";
      } else {
          $lanjut_simpan = true;

          // Logika checkbox Pelanggan Baru (auto-ID) vs Pelanggan Terdaftar (dropdown)
          if ($new_customer) {
              if (!$new_customer_name || !$new_customer_number) {
                  echo "<p style='color:red;'>Nama pelanggan baru dan nomor pelanggan wajib diisi jika Pelanggan Baru dicentang.</p>";
                  $lanjut_simpan = false;
              } else {
                  $customer = next_id($conn, 'customer', 'customerid', 'C', 4);
                  $res_cus = pg_query($conn, "INSERT INTO customer (customerid, name, customer_number) VALUES ('$customer', '$new_customer_name', '$new_customer_number')");
                  if (!$res_cus) {
                      echo "<p style='color:red;'>Gagal menambahkan pelanggan baru: " . pg_last_error($conn) . "</p>";
                      $lanjut_simpan = false;
                  }
              }
          } else {
              if (!$customer) {
                  echo "<p style='color:red;'>Silakan pilih pelanggan atau centang 'Pelanggan Baru'.</p>";
                  $lanjut_simpan = false;
              } else {
                  $cek_cus = pg_query_params($conn, "SELECT customerid FROM customer WHERE customerid = $1", array($customer));
                  if (!pg_fetch_assoc($cek_cus)) {
                      echo "<p style='color:red;'>ID Pelanggan '$customer' belum terdaftar. Centang 'Pelanggan Baru' untuk menambahkannya.</p>";
                      $lanjut_simpan = false;
                  }
              }
          }

          if ($lanjut_simpan) {
              $cek_bentrok = pg_query_params(
                  $conn,
                  "SELECT r.reservationid FROM reservation r
                   JOIN reservation_place rp ON r.reservationid = rp.reservationid
                   WHERE rp.place_name ILIKE $1 AND r.reservation_date = $2
                     AND r.reservation_status <> 'Cancelled'
                     AND r.start_time < $3 AND r.end_time > $4 LIMIT 1",
                  array($tempat, $date, $etime, $stime)
              );
              if ($status != 'Cancelled' && pg_fetch_assoc($cek_bentrok)) {
                  echo "<p style='color:red;'>Gagal menambahkan data: Jadwal bentrok pada tempat {$tempat} tanggal {$date} ({$stime} - {$etime}).</p>";
              } else {
                  $dep_val = (int)$deposit_amount;
                  $event_val = ($name !== '') ? $name : null;
                  $query = "INSERT INTO reservation (reservationid, event, reservation_date, start_time, end_time, guest_count, reservation_status, customerid, managerid, workforceid)
                            VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10)";
                  $result = pg_query_params($conn, $query, array($id, $event_val, $date, $stime, $etime, (int)$count, $status, $customer, $manager, $staff));
                  if ($result) { 
                      $tid = next_id($conn, 'reservation_type', 'reservationtypeid', 'T', 4);
                      $pid = next_id($conn, 'reservation_place', 'reservationplaceid', 'P', 4);
                      $did = next_id($conn, 'deposit', 'depositid', 'D', 4);
                      pg_query($conn, "INSERT INTO reservation_type (reservationtypeid, type_name, reservationid) VALUES ('$tid', '$jenis', '$id')");
                      pg_query($conn, "INSERT INTO reservation_place (reservationplaceid, place_name, reservationid) VALUES ('$pid', '$tempat', '$id')");
                      pg_query($conn, "INSERT INTO deposit (depositid, deposit_status, deposit_amount, reservationid, customerid, workforceid) VALUES ('$did', '$deposit_status', '$dep_val', '$id', '$customer', '$staff')");
                      echo "<p style='color:green;'>Data reservasi $id berhasil ditambahkan!</p>"; 
                  } else { 
                      echo "<p style='color:red;'>Gagal menambahkan data: " . pg_last_error($conn) . "</p>"; 
                  } 
              }
          }
      } 
  }

  // Proses update data reservasi jika form edit disubmit 
  if (isset($_POST['update'])) { 
      $id = trim($_POST['id']); 
      $name = trim($_POST['name'] ?? ''); 
      $date = trim($_POST['resdate']); 
      $stime = trim($_POST['stime']);
      $etime = trim($_POST['etime']);
      $count = trim($_POST['count']);
      $status = trim($_POST['status']);
      $jenis = trim($_POST['jenis']);
      $tempat = trim($_POST['tempat']);
      $deposit_status = trim($_POST['deposit_status']);
      $deposit_amount = trim($_POST['deposit_amount']);
      $customer = trim($_POST['customer']);
      $manager = trim($_POST['manager']);
      $staff = trim($_POST['staff']);
 
      if (!$date || !$stime || !$etime || !is_numeric($count) || (int)$count <= 0 || !$customer || !$manager || !$staff) {
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi dan jumlah orang lebih dari 0.</p>";
      } elseif (!is_numeric($deposit_amount) || (int)$deposit_amount < 0) {
          echo "<p style='color:red;'>Nominal deposit tidak boleh kurang dari 0.</p>";
      } else {
          $event_val = ($name !== '') ? $name : null;
          $query = "UPDATE reservation SET event = $1, reservation_date = $2, start_time = $3, end_time = $4, guest_count = $5, reservation_status = $6, customerid = $7, managerid = $8, workforceid = $9 WHERE reservationid = $10"; 
          $result = pg_query_params($conn, $query, array($event_val, $date, $stime, $etime, (int)$count, $status, $customer, $manager, $staff, $id)); 
          if ($result) { 
              pg_query_params($conn, "UPDATE reservation_type SET type_name = $1 WHERE reservationid = $2", array($jenis, $id));
              pg_query_params($conn, "UPDATE reservation_place SET place_name = $1 WHERE reservationid = $2", array($tempat, $id));
              pg_query_params($conn, "UPDATE deposit SET deposit_status = $1, deposit_amount = $2, customerid = $3, workforceid = $4 WHERE reservationid = $5", array($deposit_status, (int)$deposit_amount, $customer, $staff, $id));
              echo "<p style='color:green;'>Data reservasi berhasil diperbarui!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal memperbarui data: " . pg_last_error($conn) . "</p>"; 
          } 
      }
  } 
 
  $edit_data = null; 
  if (isset($_GET['edit'])) { 
      $sku_edit = $_GET['edit']; 
      $result = pg_query_params($conn, "$base_select WHERE r.reservationid = $1", array($sku_edit)); 
      $edit_data = pg_fetch_assoc($result); 
  }

  if (isset($_GET['delete'])) { 
      $sku_delete = $_GET['delete']; 
      $query = "DELETE FROM reservation WHERE reservationid = $1"; 
      $result = pg_query_params($conn, $query, array($sku_delete)); 
      if ($result) { 
          echo "<p style='color:green;'>Data reservasi $sku_delete berhasil dihapus (beserta jenis, tempat, dan deposit terkait).</p>"; 
      } else { 
          echo "<p style='color:red;'>Gagal menghapus data: " . pg_last_error($conn) . "</p>"; 
      } 
  }

  // Ambil data referensi dari database untuk dropdown (Pelanggan, Manajer, Staff/Workforce, Reservasi)
  $all_customers = array();
  $q_c = pg_query($conn, "SELECT customerid, name FROM customer ORDER BY customerid ASC");
  while ($r = pg_fetch_assoc($q_c)) $all_customers[] = $r;

  $all_managers = array();
  $q_m = pg_query($conn, "SELECT m.managerid, w.name FROM manager m JOIN workforce w ON m.workforceid = w.workforceid ORDER BY m.managerid ASC");
  while ($r = pg_fetch_assoc($q_m)) $all_managers[] = $r;

  $all_staffs = array();
  $q_s = pg_query($conn, "SELECT w.workforceid, w.name FROM workforce w ORDER BY w.workforceid ASC");
  while ($r = pg_fetch_assoc($q_s)) $all_staffs[] = $r;

  $all_res_ids = array();
  $q_res_ids = pg_query($conn, "SELECT reservationid FROM reservation ORDER BY reservationid ASC");
  while ($rid_row = pg_fetch_assoc($q_res_ids)) $all_res_ids[] = $rid_row['reservationid'];
  ?>

  <div class="card">
    <h2>Cari Reservasi</h2> 
    <form method="POST" action="reservasi.php"> 
      <select name="ids">
        <option value="">-- ID Reservasi --</option>
        <?php foreach ($all_res_ids as $rid): ?>
          <option value="<?= $rid ?>"><?= $rid ?></option>
        <?php endforeach; ?>
      </select> 
      <input type="text" name="names" placeholder="Nama reservasi"> 
      <input type="date" name="resdates" placeholder="Tanggal reservasi">
      <input type="time" name="stimes" placeholder="Waktu mulai">
      <input type="time" name="etimes" placeholder="Waktu selesai">
      <input type="text" name="counts" placeholder="Jumlah orang">
      <select name="statuss">
        <option value="">-- Status Reservasi --</option>
        <option value="Pending">Pending</option>
        <option value="Confirmed">Confirmed</option>
        <option value="Cancelled">Cancelled</option>
      </select>
      <select name="jeniss">
        <option value="">-- Jenis Reservasi --</option>
        <option value="Dine-in">Dine-in</option>
        <option value="Event">Event</option>
        <option value="Meeting">Meeting</option>
      </select>
      <select name="tempats">
        <option value="">-- Tempat Reservasi --</option>
        <option value="Indoor">Indoor</option>
        <option value="Outdoor">Outdoor</option>
        <option value="VIP Room">VIP Room</option>
      </select>
      <select name="deposits">
        <option value="">-- Status Deposit --</option>
        <option value="Unpaid">Unpaid</option>
        <option value="Paid">Paid</option>
        <option value="Refunded">Refunded</option>
      </select>
      <select name="customers">
        <option value="">-- Pelanggan --</option>
        <?php foreach ($all_customers as $c): ?>
          <option value="<?= $c['customerid'] ?>"><?= $c['customerid'] ?> - <?= $c['name'] ?></option>
        <?php endforeach; ?>
      </select>
      <select name="managers">
        <option value="">-- Manager --</option>
        <?php foreach ($all_managers as $m): ?>
          <option value="<?= $m['managerid'] ?>"><?= $m['managerid'] ?> - <?= $m['name'] ?></option>
        <?php endforeach; ?>
      </select>
      <select name="staffs">
        <option value="">-- Staff --</option>
        <?php foreach ($all_staffs as $s): ?>
          <option value="<?= $s['workforceid'] ?>"><?= $s['workforceid'] ?> - <?= $s['name'] ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="search">Cari</button> 
    </form>
  </div>

  <?php if ($search_data): ?> 
  <div class="card">
    <h2>Hasil Pencarian Reservasi</h2> 
    <div class="table-wrap">
    <?php
    echo "<table><tr><th>ID</th><th>Nama Reservasi</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th>Tamu</th><th>Status</th><th>Jenis</th><th>Tempat</th><th>Deposit</th><th>Pelanggan</th><th>Manager</th><th>Staff</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($search_data)) { 
        $st_class  = strtolower($row['reservation_status'] ?? 'pending');
        $dep_class = strtolower($row['deposit_status'] ?? 'unpaid');
        $dep_rp    = "Rp " . number_format((int)($row['deposit_amount'] ?? 0), 0, ',', '.');
        $stime     = substr($row['start_time'], 0, 5);
        $etime     = substr($row['end_time'], 0, 5);
        $cus_first = explode(' ', trim($row['customer_name'] ?? '-'))[0];
        $mgr_first = explode(' ', trim($row['manager_name'] ?? '-'))[0];
        $stf_first = explode(' ', trim($row['staff_name'] ?? '-'))[0];
        echo "<tr> 
              <td><strong>{$row['reservationid']}</strong></td>
              <td>" . ($row['event'] ?: 'Booking Meja') . "</td>
              <td>{$row['reservation_date']}</td>
              <td>{$stime}</td>
              <td>{$etime}</td>
              <td>{$row['guest_count']}</td>
              <td><span class='badge badge-{$st_class}'>{$row['reservation_status']}</span></td>
              <td>{$row['type_name']}</td>
              <td><span class='badge badge-place'>{$row['place_name']}</span></td>
              <td><span class='badge badge-{$dep_class}'>{$row['deposit_status']}</span><br><small>{$dep_rp}</small></td>
              <td>{$cus_first}</td>
              <td>{$mgr_first}</td>
              <td>{$stf_first}</td>
              <td><a href='reservasi.php?edit=" . urlencode($row['reservationid']) . "'>Edit</a> 
                  <a href='reservasi.php?delete=" . urlencode($row['reservationid']) . "' onclick=\"return confirm('Yakin ingin menghapus data reservasi " . htmlspecialchars($row['reservationid']) . "?');\">Hapus</a></td>
        </tr>"; 
    }
    echo "</table>"; 
    ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($edit_data): ?> 
  <div class="card" id="edit-reservasi">
    <h2>Edit Reservasi — <?= htmlspecialchars($edit_data['reservationid']) ?></h2> 
    <form method="POST" action="reservasi.php"> 
      <input type="text" name="id" value="<?= $edit_data['reservationid'] ?>" readonly> 
      <input type="text" name="name" value="<?= $edit_data['event'] ?>" placeholder="Nama reservasi"> 
      <input type="date" name="resdate" value="<?= $edit_data['reservation_date'] ?>" required> 
      <input type="time" name="stime" value="<?= substr($edit_data['start_time'], 0, 5) ?>" required> 
      <input type="time" name="etime" value="<?= substr($edit_data['end_time'], 0, 5) ?>" required> 
      <input type="text" name="count" value="<?= $edit_data['guest_count'] ?>" required> 
      <select name="status" required>
        <option value="Pending" <?= $edit_data['reservation_status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
        <option value="Confirmed" <?= $edit_data['reservation_status'] == 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
        <option value="Cancelled" <?= $edit_data['reservation_status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
      </select>
      <select name="jenis" required>
        <option value="Dine-in" <?= ($edit_data['type_name'] ?? '') == 'Dine-in' ? 'selected' : '' ?>>Dine-in</option>
        <option value="Event" <?= ($edit_data['type_name'] ?? '') == 'Event' ? 'selected' : '' ?>>Event</option>
        <option value="Meeting" <?= ($edit_data['type_name'] ?? '') == 'Meeting' ? 'selected' : '' ?>>Meeting</option>
      </select>
      <select name="tempat" required>
        <option value="Indoor" <?= ($edit_data['place_name'] ?? '') == 'Indoor' ? 'selected' : '' ?>>Indoor</option>
        <option value="Outdoor" <?= ($edit_data['place_name'] ?? '') == 'Outdoor' ? 'selected' : '' ?>>Outdoor</option>
        <option value="VIP Room" <?= ($edit_data['place_name'] ?? '') == 'VIP Room' ? 'selected' : '' ?>>VIP Room</option>
      </select>
      <select name="deposit_status" required>
        <option value="Unpaid" <?= ($edit_data['deposit_status'] ?? '') == 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
        <option value="Paid" <?= ($edit_data['deposit_status'] ?? '') == 'Paid' ? 'selected' : '' ?>>Paid</option>
        <option value="Refunded" <?= ($edit_data['deposit_status'] ?? '') == 'Refunded' ? 'selected' : '' ?>>Refunded</option>
      </select>
      <input type="text" name="deposit_amount" value="<?= $edit_data['deposit_amount'] ?? 0 ?>" required>
      <select name="customer" required>
        <?php foreach ($all_customers as $c): ?>
          <option value="<?= $c['customerid'] ?>" <?= $edit_data['customerid'] == $c['customerid'] ? 'selected' : '' ?>>
            <?= $c['customerid'] ?> - <?= $c['name'] ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="manager" required>
        <?php foreach ($all_managers as $m): ?>
          <option value="<?= $m['managerid'] ?>" <?= $edit_data['managerid'] == $m['managerid'] ? 'selected' : '' ?>>
            <?= $m['managerid'] ?> - <?= $m['name'] ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="staff" required>
        <?php foreach ($all_staffs as $s): ?>
          <option value="<?= $s['workforceid'] ?>" <?= $edit_data['workforceid'] == $s['workforceid'] ? 'selected' : '' ?>>
            <?= $s['workforceid'] ?> - <?= $s['name'] ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="update">Update</button> 
      <a href="reservasi.php" class="btn btn-secondary">Batal</a>
    </form> 
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>Daftar Seluruh Reservasi</h2> 
    <div class="table-wrap">
    <?php
    $stock_result = pg_query($conn, "$base_select ORDER BY r.reservation_date DESC, r.start_time DESC"); 
    echo "<table><tr><th>ID</th><th>Nama Reservasi</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th>Tamu</th><th>Status</th><th>Jenis</th><th>Tempat</th><th>Deposit</th><th>Pelanggan</th><th>Manager</th><th>Staff</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($stock_result)) { 
        $st_class  = strtolower($row['reservation_status'] ?? 'pending');
        $dep_class = strtolower($row['deposit_status'] ?? 'unpaid');
        $dep_rp    = "Rp " . number_format((int)($row['deposit_amount'] ?? 0), 0, ',', '.');
        $stime     = substr($row['start_time'], 0, 5);
        $etime     = substr($row['end_time'], 0, 5);
        $cus_first = explode(' ', trim($row['customer_name'] ?? '-'))[0];
        $mgr_first = explode(' ', trim($row['manager_name'] ?? '-'))[0];
        $stf_first = explode(' ', trim($row['staff_name'] ?? '-'))[0];
        echo "<tr> 
            <td><strong>{$row['reservationid']}</strong></td>
            <td>" . ($row['event'] ?: 'Booking Meja') . "</td>
            <td>{$row['reservation_date']}</td>
            <td>{$stime}</td>
            <td>{$etime}</td>
            <td>{$row['guest_count']}</td>
            <td><span class='badge badge-{$st_class}'>{$row['reservation_status']}</span></td>
            <td>{$row['type_name']}</td>
            <td><span class='badge badge-place'>{$row['place_name']}</span></td>
            <td><span class='badge badge-{$dep_class}'>{$row['deposit_status']}</span><br><small>{$dep_rp}</small></td>
            <td>{$cus_first}</td>
            <td>{$mgr_first}</td>
            <td>{$stf_first}</td>
            <td><a href='reservasi.php?edit=" . urlencode($row['reservationid']) . "'>Edit</a> 
                <a href='reservasi.php?delete=" . urlencode($row['reservationid']) . "' onclick=\"return confirm('Yakin ingin menghapus data reservasi " . htmlspecialchars($row['reservationid']) . "?');\">Hapus</a></td>
        </tr>"; 
    } 
    echo "</table>"; 
    ?>
    </div>
  </div>

  <div class="card" id="tambah">
    <h2>Tambahkan Reservasi Baru</h2> 
    <form method="POST" action="reservasi.php"> 
      <input type="text" name="name" placeholder="Nama reservasi" required> 
      <input type="date" name="resdate" placeholder="Tanggal reservasi" required>
      <input type="time" name="stime" placeholder="Waktu mulai" required>
      <input type="time" name="etime" placeholder="Waktu selesai" required>
      <input type="text" name="count" placeholder="Jumlah orang" required>
      <select name="status" required>
        <option value="">-- Pilih Status --</option>
        <option value="Pending">Pending</option>
        <option value="Confirmed">Confirmed</option>
        <option value="Cancelled">Cancelled</option>
      </select>
      <select name="jenis" required>
        <option value="">-- Pilih Jenis --</option>
        <option value="Dine-in">Dine-in</option>
        <option value="Event">Event</option>
        <option value="Meeting">Meeting</option>
      </select>
      <select name="tempat" required>
        <option value="">-- Pilih Tempat --</option>
        <option value="Indoor">Indoor</option>
        <option value="Outdoor">Outdoor</option>
        <option value="VIP Room">VIP Room</option>
      </select>

      <label class="check-label">
        <input type="checkbox" id="use_deposit" name="use_deposit" value="1">
        Pakai Deposit
      </label>
      <select name="deposit_status" id="deposit_status" disabled>
        <option value="Unpaid">Unpaid</option>
        <option value="Paid">Paid</option>
        <option value="Refunded">Refunded</option>
      </select>
      <input type="text" name="deposit_amount" id="deposit_amount" placeholder="Nominal Deposit" value="0" disabled>

      <label class="check-label">
        <input type="checkbox" id="new_customer" name="new_customer" value="1">
        Pelanggan Baru
      </label>
      <select name="customer" id="customer_select" required>
        <option value="">-- Pilih Pelanggan --</option>
        <?php foreach ($all_customers as $c): ?>
          <option value="<?= $c['customerid'] ?>"><?= $c['customerid'] ?> - <?= $c['name'] ?></option>
        <?php endforeach; ?>
      </select>
      <select name="manager" required>
        <option value="">-- Pilih Manager --</option>
        <?php foreach ($all_managers as $m): ?>
          <option value="<?= $m['managerid'] ?>"><?= $m['managerid'] ?> - <?= $m['name'] ?></option>
        <?php endforeach; ?>
      </select>
      <select name="staff" required>
        <option value="">-- Pilih Staff --</option>
        <?php foreach ($all_staffs as $s): ?>
          <option value="<?= $s['workforceid'] ?>"><?= $s['workforceid'] ?> - <?= $s['name'] ?></option>
        <?php endforeach; ?>
      </select>

      <div id="new_customer_fields" class="new-customer-fields">
        <input type="text" name="new_customer_name" id="new_customer_name" placeholder="Nama pelanggan baru">
        <input type="text" name="new_customer_number" id="new_customer_number" placeholder="Nomor pelanggan baru">
      </div>

      <button type="submit" name="submit">Simpan</button> 
    </form>
  </div>

</main>

<footer class="footer">
  <div class="container footer-inner">
    <div><strong>Sistem Database Reservasi JNJ Garden Resto &amp; Cafe</strong></div>
  </div>
</footer>

<script>
  const cbDeposit = document.getElementById('use_deposit');
  const depStatus = document.getElementById('deposit_status');
  const depAmount = document.getElementById('deposit_amount');

  cbDeposit.addEventListener('change', function () {
    const aktif = this.checked;
    depStatus.disabled = !aktif;
    depAmount.disabled = !aktif;
    if (!aktif) {
      depStatus.value = 'Unpaid';
      depAmount.value = '0';
    }
  });

  const cbNewCus = document.getElementById('new_customer');
  const cusSelect = document.getElementById('customer_select');
  const newCusBox = document.getElementById('new_customer_fields');
  const newCusName = document.getElementById('new_customer_name');
  const newCusNum = document.getElementById('new_customer_number');

  cbNewCus.addEventListener('change', function () {
    const aktif = this.checked;
    cusSelect.disabled = aktif;
    cusSelect.required = !aktif;
    if (aktif) cusSelect.value = '';
    newCusBox.classList.toggle('show', aktif);
    newCusName.required = aktif;
    newCusNum.required = aktif;
  });
</script>

</body>
</html>

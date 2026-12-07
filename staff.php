<?php 
error_reporting(0); 
ini_set('display_errors', 0); 
 
include 'db.php'; // koneksi ke PostgreSQL 

// Query gabungan STAFF + WORKFORCE
$base_select_staff = "SELECT s.staffid, s.workforceid, w.name, w.id_number
                      FROM staff s
                      JOIN workforce w ON s.workforceid = w.workforceid";

// Query gabungan MANAGER + WORKFORCE
$base_select_manager = "SELECT m.managerid, m.workforceid, w.name, w.id_number
                        FROM manager m
                        JOIN workforce w ON m.workforceid = w.workforceid";
?> 

<!DOCTYPE html> 
<html lang="id"> 
<head> 
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Tenaga Kerja — JNJ Garden Resto &amp; Cafe</title> 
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
      <a href="reservasi.php">Data Reservasi</a>
      <a href="customer.php">Data Pelanggan</a>
      <a href="staff.php" class="active">Data Tenaga Kerja</a>
    </nav>
  </div>
</header>

<main class="container main-content">

  <div class="page-header">
    <div>
      <h1>Data Tenaga Kerja</h1>
      <p>Kelola data staff dan manajer JNJ Garden Resto &amp; Cafe</p>
    </div>
    <div>
      <a href="#tambah-staff" class="btn btn-primary">+ Tambah Staff</a>
      <a href="#tambah-manajer" class="btn btn-secondary">+ Tambah Manajer</a>
    </div>
  </div>

  <?php
  // ========================================================
  // BAGIAN 1: PROSES CRUD STAFF
  // ========================================================
  $search_data = null;
  if (isset($_POST['search_s'])) { 
      $id     = trim($_POST['id']); 
      $wfid   = trim($_POST['wfid']);
      $name   = trim($_POST['name']); 
      $number = trim($_POST['number']); 

      if ($id === '' && $wfid === '' && $name === '' && $number === '') {
          echo "<p style='color:red;'>Masukkan minimal satu kata kunci pencarian staff.</p>";
      } else {
          if ($id) $query = "$base_select_staff WHERE s.staffid ILIKE '" . $id . "'"; 
          elseif ($wfid) $query = "$base_select_staff WHERE s.workforceid ILIKE '" . $wfid . "'";
          elseif ($name) $query = "$base_select_staff WHERE w.name ILIKE '%" . $name . "%'";
          elseif ($number) $query = "$base_select_staff WHERE w.id_number ILIKE '%" . $number . "%'";

          $search_data = pg_query($conn, $query);
          if ($search_data) { 
              echo "<p style='color:green;'>Pencarian data staff berhasil!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal mencari data staff: " . pg_last_error($conn) . "</p>"; 
          } 
      }
  }

  // Tambah Staff (ID Staff & WorkforceID otomatis mengikuti database)
  if (isset($_POST['submit_s'])) { 
      $id          = next_id($conn, 'staff', 'staffid', 'S', 4);
      $workforceid = next_id($conn, 'workforce', 'workforceid', 'W', 4);
      $name        = trim($_POST['name']); 
      $number      = trim($_POST['number']); 

      if ($name && $number) { 
          $q_wf = "INSERT INTO workforce (workforceid, name, id_number) VALUES ('$workforceid', '$name', '$number')"; 
          $res_wf = pg_query($conn, $q_wf); 
          if ($res_wf) { 
              $q_st = "INSERT INTO staff (staffid, workforceid, managerid) VALUES ('$id', '$workforceid', 'M0001')";
              $res_st = pg_query($conn, $q_st);
              if ($res_st) {
                  echo "<p style='color:green;'>Data staff berhasil ditambahkan ($id / $workforceid)!</p>"; 
              } else {
                  pg_query($conn, "DELETE FROM workforce WHERE workforceid = '$workforceid'");
                  echo "<p style='color:red;'>Gagal menambahkan data staff: " . pg_last_error($conn) . "</p>"; 
              }
          } else { 
              echo "<p style='color:red;'>Gagal menambahkan data staff: " . pg_last_error($conn) . "</p>"; 
          } 
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  }

  if (isset($_POST['update_s'])) { 
      $id     = trim($_POST['id']); 
      $name   = trim($_POST['name']); 
      $number = trim($_POST['number']); 
 
      if ($id && $name && $number) { 
          $cek = pg_fetch_assoc(pg_query_params($conn, "SELECT workforceid FROM staff WHERE staffid = $1", array($id)));
          if ($cek) {
              $q_wf = "UPDATE workforce SET name = $1, id_number = $2 WHERE workforceid = $3"; 
              $res_wf = pg_query_params($conn, $q_wf, array($name, $number, $cek['workforceid'])); 
              if ($res_wf) { 
                  echo "<p style='color:green;'>Data staff berhasil diperbarui!</p>"; 
              } else { 
                  echo "<p style='color:red;'>Gagal memperbarui data staff: " . pg_last_error($conn) . "</p>"; 
              } 
          }
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  } 
 
  $edit_data = null; 
  if (isset($_GET['edit'])) { 
      $sku_edit = $_GET['edit']; 
      $result = pg_query_params($conn, "$base_select_staff WHERE s.staffid = $1", array($sku_edit)); 
      $edit_data = pg_fetch_assoc($result); 
  }

  if (isset($_GET['delete'])) { 
      $sku_delete = $_GET['delete']; 
      $cek = pg_query_params($conn, "SELECT workforceid FROM staff WHERE staffid = $1", array($sku_delete));
      $row_del = pg_fetch_assoc($cek);

      $res_st = pg_query_params($conn, "DELETE FROM staff WHERE staffid = $1", array($sku_delete)); 
      if ($res_st && $row_del) { 
          pg_query_params($conn, "DELETE FROM workforce WHERE workforceid = $1", array($row_del['workforceid']));
          echo "<p style='color:green;'>Data staff $sku_delete berhasil dihapus.</p>"; 
      } else { 
          echo "<p style='color:red;'>Gagal menghapus data staff (pastikan tidak sedang menjadi PIC reservasi/deposit): " . pg_last_error($conn) . "</p>"; 
      } 
  }

  // ========================================================
  // BAGIAN 2: PROSES CRUD MANAJER
  // ========================================================
  $search_data_m = null;
  if (isset($_POST['search_m'])) { 
      $id_m     = trim($_POST['id_m']); 
      $wfid_m   = trim($_POST['wfid_m']);
      $name_m   = trim($_POST['name_m']); 
      $number_m = trim($_POST['number_m']); 

      if ($id_m === '' && $wfid_m === '' && $name_m === '' && $number_m === '') {
          echo "<p style='color:red;'>Masukkan minimal satu kata kunci pencarian manajer.</p>";
      } else {
          if ($id_m) $query = "$base_select_manager WHERE m.managerid ILIKE '" . $id_m . "'"; 
          elseif ($wfid_m) $query = "$base_select_manager WHERE m.workforceid ILIKE '" . $wfid_m . "'";
          elseif ($name_m) $query = "$base_select_manager WHERE w.name ILIKE '%" . $name_m . "%'";
          elseif ($number_m) $query = "$base_select_manager WHERE w.id_number ILIKE '%" . $number_m . "%'";

          $search_data_m = pg_query($conn, $query);
          if ($search_data_m) { 
              echo "<p style='color:green;'>Pencarian data manajer berhasil!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal mencari data manajer: " . pg_last_error($conn) . "</p>"; 
          } 
      }
  }

  // Tambah Manajer (ID Manajer & WorkforceID otomatis mengikuti database)
  if (isset($_POST['submit_m'])) { 
      $id_m        = next_id($conn, 'manager', 'managerid', 'M', 4);
      $workforceid = next_id($conn, 'workforce', 'workforceid', 'W', 4);
      $name_m      = trim($_POST['name_m']); 
      $number_m    = trim($_POST['number_m']); 

      if ($name_m && $number_m) { 
          $q_wf = "INSERT INTO workforce (workforceid, name, id_number) VALUES ('$workforceid', '$name_m', '$number_m')"; 
          $res_wf = pg_query($conn, $q_wf); 
          if ($res_wf) { 
              $q_mg = "INSERT INTO manager (managerid, workforceid) VALUES ('$id_m', '$workforceid')";
              $res_mg = pg_query($conn, $q_mg);
              if ($res_mg) {
                  echo "<p style='color:green;'>Data manajer berhasil ditambahkan ($id_m / $workforceid)!</p>"; 
              } else {
                  pg_query($conn, "DELETE FROM workforce WHERE workforceid = '$workforceid'");
                  echo "<p style='color:red;'>Gagal menambahkan data manajer: " . pg_last_error($conn) . "</p>"; 
              }
          } else { 
              echo "<p style='color:red;'>Gagal menambahkan data manajer: " . pg_last_error($conn) . "</p>"; 
          } 
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  }

  if (isset($_POST['update_m'])) { 
      $id_m     = trim($_POST['id_m']); 
      $name_m   = trim($_POST['name_m']); 
      $number_m = trim($_POST['number_m']); 
 
      if ($id_m && $name_m && $number_m) { 
          $cek = pg_fetch_assoc(pg_query_params($conn, "SELECT workforceid FROM manager WHERE managerid = $1", array($id_m)));
          if ($cek) {
              $q_wf = "UPDATE workforce SET name = $1, id_number = $2 WHERE workforceid = $3"; 
              $res_wf = pg_query_params($conn, $q_wf, array($name_m, $number_m, $cek['workforceid'])); 
              if ($res_wf) { 
                  echo "<p style='color:green;'>Data manajer berhasil diperbarui!</p>"; 
              } else { 
                  echo "<p style='color:red;'>Gagal memperbarui data manajer: " . pg_last_error($conn) . "</p>"; 
              } 
          }
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  }

  $edit_data_m = null;
  if (isset($_GET['edit_m'])) {
      $mgr_edit = $_GET['edit_m'];
      $result = pg_query_params($conn, "$base_select_manager WHERE m.managerid = $1", array($mgr_edit));
      $edit_data_m = pg_fetch_assoc($result);
  }

  if (isset($_GET['delete_m'])) {
      $mgr_delete = $_GET['delete_m'];
      $cek = pg_query_params($conn, "SELECT workforceid FROM manager WHERE managerid = $1", array($mgr_delete));
      $row_del = pg_fetch_assoc($cek);

      $res_mg = pg_query_params($conn, "DELETE FROM manager WHERE managerid = $1", array($mgr_delete));
      if ($res_mg && $row_del) {
          pg_query_params($conn, "DELETE FROM workforce WHERE workforceid = $1", array($row_del['workforceid']));
          echo "<p style='color:green;'>Data manajer $mgr_delete berhasil dihapus.</p>";
      } else {
          echo "<p style='color:red;'>Gagal menghapus data manajer (pastikan tidak sedang membawahi staff atau reservasi aktif): " . pg_last_error($conn) . "</p>";
      }
  }
  ?>

  <!-- ==================== BAGIAN STAFF ==================== -->

  <div class="card">
    <h2>Cari Staff</h2> 
    <form method="POST" action="staff.php"> 
      <input type="text" name="id" placeholder="ID Staff"> 
      <input type="text" name="wfid" placeholder="ID Workforce"> 
      <input type="text" name="name" placeholder="Nama staff"> 
      <input type="text" name="number" placeholder="Nomor staff">
      <button type="submit" name="search_s">Cari</button> 
    </form>
  </div>

  <?php if ($search_data): ?> 
  <div class="card">
    <h2>Hasil Pencarian Staff</h2> 
    <div class="table-wrap">
    <?php
    echo "<table><tr><th>ID Staff</th><th>ID Workforce</th><th>Nama Staff</th><th>Nomor Staff</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($search_data)) { 
        echo "<tr> 
            <td><strong>{$row['staffid']}</strong></td>
            <td><span class='badge badge-place'>{$row['workforceid']}</span></td>
            <td>{$row['name']}</td>
            <td>{$row['id_number']}</td>
            <td><a href='staff.php?edit=" . urlencode($row['staffid']) . "'>Edit</a> 
                <a href='staff.php?delete=" . urlencode($row['staffid']) . "' onclick=\"return confirm('Yakin ingin menghapus data staff " . htmlspecialchars($row['staffid']) . "?');\">Hapus</a></td>
        </tr>"; 
    }
    echo "</table>"; 
    ?>
    </div>
  </div>
  <?php endif; ?>
 
  <?php if ($edit_data): ?> 
  <div class="card" id="edit-staff">
    <h2>Edit Data Staff — <?= htmlspecialchars($edit_data['staffid']) ?> (<?= htmlspecialchars($edit_data['workforceid']) ?>)</h2> 
    <form method="POST" action="staff.php"> 
      <input type="text" name="id" value="<?= $edit_data['staffid'] ?>" readonly> 
      <input type="text" name="name" value="<?= $edit_data['name'] ?>" required> 
      <input type="text" name="number" value="<?= $edit_data['id_number'] ?>" required> 
      <button type="submit" name="update_s">Update</button> 
      <a href="staff.php" class="btn btn-secondary">Batal</a>
    </form> 
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>Daftar Seluruh Staff</h2> 
    <div class="table-wrap">
    <?php
    $stock_result = pg_query($conn, "$base_select_staff ORDER BY s.staffid ASC"); 
    echo "<table><tr><th>ID Staff</th><th>ID Workforce</th><th>Nama Staff</th><th>Nomor Staff</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($stock_result)) { 
        echo "<tr> 
            <td><strong>{$row['staffid']}</strong></td>
            <td><span class='badge badge-place'>{$row['workforceid']}</span></td>
            <td>{$row['name']}</td>
            <td>{$row['id_number']}</td>
            <td><a href='staff.php?edit=" . urlencode($row['staffid']) . "'>Edit</a> 
                <a href='staff.php?delete=" . urlencode($row['staffid']) . "' onclick=\"return confirm('Yakin ingin menghapus data staff " . htmlspecialchars($row['staffid']) . "?');\">Hapus</a></td>
        </tr>"; 
    } 
    echo "</table>"; 
    ?>
    </div>
  </div>

  <div class="card" id="tambah-staff">
    <h2>Tambahkan Staff Baru</h2> 
    <form method="POST" action="staff.php"> 
      <input type="text" name="name" placeholder="Nama staff" required> 
      <input type="text" name="number" placeholder="Nomor staff" required>
      <button type="submit" name="submit_s">Simpan</button> 
    </form>
  </div>

  <!-- ==================== BAGIAN MANAJER ==================== -->

  <div class="card" id="manajer">
    <h2>Cari Manajer</h2> 
    <form method="POST" action="staff.php#manajer"> 
      <input type="text" name="id_m" placeholder="ID Manajer"> 
      <input type="text" name="wfid_m" placeholder="ID Workforce"> 
      <input type="text" name="name_m" placeholder="Nama manajer"> 
      <input type="text" name="number_m" placeholder="Nomor manajer">
      <button type="submit" name="search_m">Cari</button> 
    </form>
  </div>

  <?php if ($search_data_m): ?> 
  <div class="card">
    <h2>Hasil Pencarian Manajer</h2> 
    <div class="table-wrap">
    <?php
    echo "<table><tr><th>ID Manajer</th><th>ID Workforce</th><th>Nama Manajer</th><th>Nomor Manajer</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($search_data_m)) { 
        echo "<tr> 
            <td><strong>{$row['managerid']}</strong></td>
            <td><span class='badge badge-place'>{$row['workforceid']}</span></td>
            <td>{$row['name']}</td>
            <td>{$row['id_number']}</td>
            <td><a href='staff.php?edit_m=" . urlencode($row['managerid']) . "#manajer'>Edit</a> 
                <a href='staff.php?delete_m=" . urlencode($row['managerid']) . "#manajer' onclick=\"return confirm('Yakin ingin menghapus data manajer " . htmlspecialchars($row['managerid']) . "?');\">Hapus</a></td>
        </tr>"; 
    }
    echo "</table>"; 
    ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($edit_data_m): ?> 
  <div class="card" id="edit-manajer">
    <h2>Edit Data Manajer — <?= htmlspecialchars($edit_data_m['managerid']) ?> (<?= htmlspecialchars($edit_data_m['workforceid']) ?>)</h2> 
    <form method="POST" action="staff.php#manajer"> 
      <input type="text" name="id_m" value="<?= $edit_data_m['managerid'] ?>" readonly> 
      <input type="text" name="name_m" value="<?= $edit_data_m['name'] ?>" required> 
      <input type="text" name="number_m" value="<?= $edit_data_m['id_number'] ?>" required> 
      <button type="submit" name="update_m">Update</button> 
      <a href="staff.php#manajer" class="btn btn-secondary">Batal</a>
    </form> 
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>Daftar Seluruh Manajer</h2> 
    <div class="table-wrap">
    <?php
    $manager_result = pg_query($conn, "$base_select_manager ORDER BY m.managerid ASC"); 
    echo "<table><tr><th>ID Manajer</th><th>ID Workforce</th><th>Nama Manajer</th><th>Nomor Manajer</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($manager_result)) { 
        echo "<tr> 
            <td><strong>{$row['managerid']}</strong></td>
            <td><span class='badge badge-place'>{$row['workforceid']}</span></td>
            <td>{$row['name']}</td>
            <td>{$row['id_number']}</td>
            <td><a href='staff.php?edit_m=" . urlencode($row['managerid']) . "#manajer'>Edit</a> 
                <a href='staff.php?delete_m=" . urlencode($row['managerid']) . "#manajer' onclick=\"return confirm('Yakin ingin menghapus data manajer " . htmlspecialchars($row['managerid']) . "?');\">Hapus</a></td>
        </tr>"; 
    } 
    echo "</table>"; 
    ?>
    </div>
  </div>

  <div class="card" id="tambah-manajer">
    <h2>Tambahkan Manajer Baru</h2> 
    <form method="POST" action="staff.php#manajer"> 
      <input type="text" name="name_m" placeholder="Nama manajer" required> 
      <input type="text" name="number_m" placeholder="Nomor manajer" required>
      <button type="submit" name="submit_m">Simpan</button> 
    </form>
  </div>

</main>

<footer class="footer">
  <div class="container footer-inner">
    <div><strong>Sistem Database Reservasi JNJ Garden Resto &amp; Cafe</strong></div>
  </div>
</footer>

</body>
</html>

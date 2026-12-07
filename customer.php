<?php 
error_reporting(0); 
ini_set('display_errors', 0); 
 
include 'db.php'; // koneksi ke PostgreSQL 
?> 

<!DOCTYPE html> 
<html lang="id"> 
<head> 
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Pelanggan — JNJ Garden Resto &amp; Cafe</title> 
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
      <a href="customer.php" class="active">Data Pelanggan</a>
      <a href="staff.php">Data Tenaga Kerja</a>
    </nav>
  </div>
</header>

<main class="container main-content">

  <div class="page-header">
    <div>
      <h1>Data Pelanggan</h1>
      <p>Kelola data pelanggan JNJ Garden Resto &amp; Cafe</p>
    </div>
    <a href="#tambah" class="btn btn-primary">+ Tambah Pelanggan</a>
  </div>

  <?php
  // Proses pencarian pelanggan (case-insensitive dengan ILIKE)
  $search_data = null;
  if (isset($_POST['search_c'])) { 
      $id = trim($_POST['id']); 
      $name = trim($_POST['name']); 
      $number = trim($_POST['number']); 

      if ($id === '' && $name === '' && $number === '') {
          echo "<p style='color:red;'>Masukkan minimal satu kata kunci pencarian.</p>";
      } else {
          if ($id) $query = "SELECT * FROM customer WHERE customerid ILIKE '" . $id . "'"; 
          elseif ($name) $query = "SELECT * FROM customer WHERE name ILIKE '%" . $name . "%'";
          elseif ($number) $query = "SELECT * FROM customer WHERE customer_number ILIKE '%" . $number . "%'";
          $search_data = pg_query($conn, $query);
          if ($search_data) { 
              echo "<p style='color:green;'>Pencarian pelanggan berhasil!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal mencari data: " . pg_last_error($conn) . "</p>"; 
          } 
      }
  }

  // Proses input pelanggan (ID otomatis mengikuti database)
  if (isset($_POST['submit_c'])) { 
      $id = next_id($conn, 'customer', 'customerid', 'C', 4);
      $name = trim($_POST['name']); 
      $number = trim($_POST['number']); 
      if ($name && $number) { 
          $query = "INSERT INTO customer (customerid, name, customer_number) VALUES ('$id', '$name', '$number')"; 
          $result = pg_query($conn, $query); 
          if ($result) { 
              echo "<p style='color:green;'>Data pelanggan berhasil ditambahkan dengan ID $id!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal menambahkan data: " . pg_last_error($conn) . "</p>"; 
          } 
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  }

  // Proses update pelanggan jika form edit disubmit 
  if (isset($_POST['update_c'])) { 
      $id = trim($_POST['id']); 
      $name = trim($_POST['name']); 
      $number = trim($_POST['number']); 
 
      if ($id && $name && $number) { 
          $query = "UPDATE customer SET name = $1, customer_number = $2 WHERE customerid = $3"; 
          $result = pg_query_params($conn, $query, array($name, $number, $id)); 
          if ($result) { 
              echo "<p style='color:green;'>Data pelanggan berhasil diperbarui!</p>"; 
          } else { 
              echo "<p style='color:red;'>Gagal memperbarui data: " . pg_last_error($conn) . "</p>"; 
          } 
      } else { 
          echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>"; 
      } 
  } 
 
  $edit_data = null; 
  if (isset($_GET['edit'])) { 
      $sku_edit = $_GET['edit']; 
      $result = pg_query_params($conn, "SELECT * FROM customer WHERE customerid = $1", array($sku_edit)); 
      $edit_data = pg_fetch_assoc($result); 
  }

  if (isset($_GET['delete'])) { 
      $sku_delete = $_GET['delete']; 
      $query = "DELETE FROM customer WHERE customerid = $1"; 
      $result = pg_query_params($conn, $query, array($sku_delete)); 
      if ($result) { 
          echo "<p style='color:green;'>Data pelanggan $sku_delete berhasil dihapus.</p>"; 
      } else { 
          echo "<p style='color:red;'>Gagal menghapus data (pastikan pelanggan tidak sedang memiliki reservasi aktif): " . pg_last_error($conn) . "</p>"; 
      } 
  }
  ?>

  <div class="card">
    <h2>Cari Pelanggan</h2> 
    <form method="POST" action="customer.php"> 
      <input type="text" name="id" placeholder="ID pelanggan"> 
      <input type="text" name="name" placeholder="Nama pelanggan"> 
      <input type="text" name="number" placeholder="Nomor pelanggan">
      <button type="submit" name="search_c">Cari</button> 
    </form>
  </div>

  <?php if ($search_data): ?> 
  <div class="card">
    <h2>Hasil Pencarian Pelanggan</h2> 
    <div class="table-wrap">
    <?php
    echo "<table><tr><th>ID Pelanggan</th><th>Nama Pelanggan</th><th>Nomor Pelanggan</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($search_data)) { 
        echo "<tr> 
            <td><strong>{$row['customerid']}</strong></td>
            <td>{$row['name']}</td>
            <td>{$row['customer_number']}</td>
            <td><a href='customer.php?edit=" . urlencode($row['customerid']) . "'>Edit</a> 
                <a href='customer.php?delete=" . urlencode($row['customerid']) . "' onclick=\"return confirm('Yakin ingin menghapus data pelanggan " . htmlspecialchars($row['customerid']) . "?');\">Hapus</a></td>
        </tr>"; 
    }
    echo "</table>"; 
    ?>
    </div>
  </div>
  <?php endif; ?>
 
  <?php if ($edit_data): ?> 
  <div class="card" id="edit-pelanggan">
    <h2>Edit Data Pelanggan — <?= htmlspecialchars($edit_data['customerid']) ?></h2> 
    <form method="POST" action="customer.php"> 
      <input type="text" name="id" value="<?= $edit_data['customerid'] ?>" readonly> 
      <input type="text" name="name" value="<?= $edit_data['name'] ?>" required> 
      <input type="text" name="number" value="<?= $edit_data['customer_number'] ?>" required> 
      <button type="submit" name="update_c">Update</button> 
      <a href="customer.php" class="btn btn-secondary">Batal</a>
    </form> 
  </div>
  <?php endif; ?>

  <div class="card">
    <h2>Daftar Seluruh Pelanggan</h2> 
    <div class="table-wrap">
    <?php
    $stock_result = pg_query($conn, "SELECT * FROM customer ORDER BY customerid ASC"); 
    echo "<table><tr><th>ID Pelanggan</th><th>Nama Pelanggan</th><th>Nomor Pelanggan</th><th>Aksi</th></tr>"; 
    while ($row = pg_fetch_assoc($stock_result)) { 
        echo "<tr> 
            <td><strong>{$row['customerid']}</strong></td>
            <td>{$row['name']}</td>
            <td>{$row['customer_number']}</td>
            <td><a href='customer.php?edit=" . urlencode($row['customerid']) . "'>Edit</a> 
                <a href='customer.php?delete=" . urlencode($row['customerid']) . "' onclick=\"return confirm('Yakin ingin menghapus data pelanggan " . htmlspecialchars($row['customerid']) . "?');\">Hapus</a></td>
        </tr>"; 
    } 
    echo "</table>"; 
    ?>
    </div>
  </div>

  <div class="card" id="tambah">
    <h2>Tambahkan Pelanggan Baru</h2> 
    <form method="POST" action="customer.php"> 
      <input type="text" name="name" placeholder="Nama pelanggan" required> 
      <input type="text" name="number" placeholder="Nomor pelanggan" required>
      <button type="submit" name="submit_c">Simpan</button> 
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

<?php 
$host = 'localhost'; 
$dbname = 'jnj_garden_reservasi'; 
$user = 'postgres'; 
$password = 'postgres'; //ganti "postgres" dengan password yang diisi saat instalasi PostgresSQL
$conn = pg_connect("host=$host dbname=$dbname user=$user password=$password"); 
if (!$conn) { 
die("Koneksi gagal: " . pg_last_error()); 
} 
// Set search_path ke public
pg_query($conn, "SET search_path TO public"); 

// Helper generate ID otomatis menyesuaikan data terakhir di database
function next_id($conn, $table, $column, $prefix, $pad) {
    $res = pg_query($conn, "SELECT MAX($column) AS max_id FROM $table");
    $row = pg_fetch_assoc($res);
    $next = 1;
    if (!empty($row['max_id'])) {
        $next = (int) preg_replace('/\D/', '', $row['max_id']) + 1;
    }
    return $prefix . str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
}
?>

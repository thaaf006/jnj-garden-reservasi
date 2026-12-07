# jnj-garden-reservasi

Cara menjalankan aplikasi (setup database & config) 
1. Buka folder ‘xampp’ pada local drive, kemudian buka folder ‘htdocs’ dan ekstrak file zip pada folder tersebut (path: C:\xampp\htdocs\)
2. Jalankan software DBeaver dan buat koneksi PostgreSQL. Setelah berhasil terhubung, import script ‘database.sql’ ke dalam koneksi kemudian eksekusi tiap baris perintah
3. Pada folder ‘jnj-garden-reservasi’, buka file db.php, kemudian isi username dan password sesuai kredensial yang diisi saat instalasi PostgreSQL
4. Jalankan software XAMPP Control Panel dan inisiasi modul ‘Apache’ dengan menekan tombol ‘Start’
5. Buka tautan localhost/jnj-garden-reservasi/ pada browser (browser yang digunakan sesuai preferensi)
6. Website telah dapat dijalankan. Untuk menghentikan operasi, kembali ke XAMPP Conrol Panel dan tekan tombol ‘Stop’ pada modul ‘Apache’

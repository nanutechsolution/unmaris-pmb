<?php
// Simple database verification using direct PDO connection
$host = 'localhost';
$db   = 'pmb_unmaris_testing';
$user = 'dbuser';
$pass = 'dbuser';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    echo "=== PMB UNMARIS TESTING DATABASE VERIFICATION ===" . PHP_EOL . PHP_EOL;
    
    // 1. JUMLAH GELOMBANG
    echo "1. GELOMBANG TABLE" . PHP_EOL;
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM gelombangs");
    $row = $stmt->fetch();
    echo "   Total gelombang: " . $row['total'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS null_ta FROM gelombangs WHERE tahun_akademik IS NULL");
    $row = $stmt->fetch();
    echo "   Gelombang dengan tahun_akademik NULL: " . $row['null_ta'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS with_ta FROM gelombangs WHERE tahun_akademik IS NOT NULL");
    $row = $stmt->fetch();
    echo "   Gelombang dengan tahun_akademik terisi: " . $row['with_ta'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS active FROM gelombangs WHERE is_active = 1");
    $row = $stmt->fetch();
    echo "   Gelombang aktif: " . $row['active'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS inactive FROM gelombangs WHERE is_active = 0");
    $row = $stmt->fetch();
    echo "   Gelombang tidak aktif: " . $row['inactive'] . PHP_EOL;
    
    // 2. JUMLAH PENDAFTAR
    echo PHP_EOL . "2. PENDAFTAR TABLE" . PHP_EOL;
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM pendaftars");
    $row = $stmt->fetch();
    echo "   Total pendaftar: " . $row['total'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS null_gb FROM pendaftars WHERE gelombang_id IS NULL");
    $row = $stmt->fetch();
    echo "   Pendaftar dengan gelombang_id NULL: " . $row['null_gb'] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS with_gb FROM pendaftars WHERE gelombang_id IS NOT NULL");
    $row = $stmt->fetch();
    echo "   Pendaftar dengan gelombang_id terisi: " . $row['with_gb'] . PHP_EOL;
    
    // 3. STATUS PENDAFTAR
    echo PHP_EOL . "3. STATUS PENDAFTAR" . PHP_EOL;
    $stmt = $pdo->query("SELECT status_pendaftaran, COUNT(*) AS cnt FROM pendaftars GROUP BY status_pendaftaran");
    while ($row = $stmt->fetch()) {
        echo "   {$row['status_pendaftaran']}: {$row['cnt']}" . PHP_EOL;
    }
    
    // 4. ORPHAN RECORDS
    echo PHP_EOL . "4. ORPHAN RECORDS" . PHP_EOL;
    $stmt = $pdo->query("
        SELECT COUNT(*) AS orphan 
        FROM pendaftars p 
        LEFT JOIN gelombangs g ON p.gelombang_id = g.id 
        WHERE p.gelombang_id IS NOT NULL 
        AND g.id IS NULL
    ");
    $row = $stmt->fetch();
    echo "   Orphan records: " . $row['orphan'] . PHP_EOL;
    
    // 5. VERIFIKASI STRUKTUR
    echo PHP_EOL . "5. VERIFIKASI STRUKTUR" . PHP_EOL;
    $stmt = $pdo->query("DESCRIBE gelombangs");
    echo "   Struktur gelombangs:" . PHP_EOL;
    while ($row = $stmt->fetch()) {
        echo "   - {$row['Field']} ({$row['Type']}, {$row['Null']}, {$row['Key']})" . PHP_EOL;
    }
    
    $stmt = $pdo->query("DESCRIBE pendaftars");
    echo "   Struktur pendaftars:" . PHP_EOL;
    while ($row = $stmt->fetch()) {
        echo "   - {$row['Field']} ({$row['Type']}, {$row['Null']}, {$row['Key']})" . PHP_EOL;
    }
    
    // 6. CEK FK CONSTRAINT via SHOW CREATE TABLE
    echo PHP_EOL . "6. FOREIGN KEY INFO" . PHP_EOL;
    $stmt = $pdo->query("SHOW CREATE TABLE pendaftars");
    $row = $stmt->fetch();
    $create_sql = $row['Create Table'];
    echo "   CREATE TABLE pen:" . PHP_EOL;
    // Cek FK di dalam create table
    if (preg_match('/FOREIGN KEY.*?REFERENCES/is', $create_sql)) {
        echo "   FOREIGN KEY ditemukan di tabel pendaftars" . PHP_EOL;
        preg_match('/FOREIGN KEY.*?ON DELETE ([A-Za-z]+)/i', $create_sql, $matches);
        if (!empty($matches)) {
            echo "   ON DELETE: $matches[1]" . PHP_EOL;
        }
    } else {
        echo   "   FOREIGN KEY tidak ditemukan di definisi CREATE TABLE (terus mungkin dalam migration)" . PHP_EOL;
    }
    
    // 7. RINGKASAN
    echo PHP_EOL . "=== RINGKASAN ===" . PHP_EOL;
    echo "   Total gelombang: {$row['total'] from query 1}" . PHP_EOL;  // This won't work, need to re-quer
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
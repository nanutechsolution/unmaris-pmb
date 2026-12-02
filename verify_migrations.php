<?php
// Migration and FK verification for PMB UNMARIS
$host = "localhost";
$db = "pmb_unmaris_testing";
$user = "dbuser";
$pass = "dbuser";
$charset = "utf8mb4";
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    echo "=== PMB UNMARIS - MIGRATION & FK VERIFICATION ===" . PHP_EOL . PHP_EOL;
    
    // 1. Check migration columns existence
    echo "1. MIGRATION VERIFICATION" . PHP_EOL . PHP_EOL;
    
    // Check tahun_akademik column in gelombangs
    $stmt = $pdo->query("SHOW COLUMNS FROM gelombangs WHERE Field = 'tahun_akademik'");
    $row = $stmt->fetch();
    $migration1_status = $row ? "SUDAH TERAPLIKASI - Kolom tahun_akademik ada di gelombangs (Type: " . $row["Type"] . ", Null: " . $row["Null"] . ")" : "BELUM TERAPLIKASI";
    echo "   Migrasi 000001 (tahun_akademik di gelombangs): " . $migration1_status . PHP_EOL;
    
    // Check gelombang_id column in pendaftars
    $stmt = $pdo->query("SHOW COLUMNS FROM pendaftars WHERE Field = 'gelombang_id'");
    $row = $stmt->fetch();
    $migration2_status = $row ? "SUDAH TERAPLIKASI - Kolom gelombang_id ada di pendaftars (Type: " . $row["Type"] . ", Null: " . $row["Null"] . ", Key: " . $row["Key"] . ")" : "BELUM TERAPLIKASI";
    echo "   Migrasi 000002 (gelombang_id di pendaftars): " . $migration2_status . PHP_EOL;
    
    // 2. Foreign Key verification
    echo PHP_EOL . "3. FOREIGN KEY VERIFICATION" . PHP_EOL . PHP_EOL;
    
    $stmt = $pdo->query("SHOW CREATE TABLE pendaftars");
    $row = $stmt->fetch();
    $create_sql = $row["Create Table"];
    
    echo "   SHOW CREATE TABLE pendaftars:" . PHP_EOL;
    // Print relevant portion
    $lines = explode("\n", $create_sql);
    foreach ($lines as $line) {
        if (strpos($line, "FOREIGN KEY") !== false || strpos($line, "KEY ") !== false || strpos($line, "PRIMARY") !== false) {
            echo "   $line" . PHP_EOL;
        }
    }
    echo PHP_EOL;
    
    // Extract ON DELETE
    if (preg_match("/FOREIGN KEY.*?ON DELETE ([A-Za-z]+)/i", $create_sql, $matches)) {
        echo "   ON DELETE klausula: " . $matches[1] . PHP_EOL;
    }
    
    // Check constraint name
    if (preg_match("/CONSTRAINT (.*?) FOREIGN/i", $create_sql, $matches)) {
        echo "   CONSTRAINT NAME: " . $matches[1] . PHP_EOL;
    }
    
    // 4. Data verification
    echo PHP_EOL . "4. DATA VERIFICATION" . PHP_EOL . PHP_EOL;
    
    // Gelombang count and TA status
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM gelombangs");
    $row = $stmt->fetch();
    echo "   Total gelombang: " . $row["total"] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS null_ta FROM gelombangs WHERE tahun_akademik IS NULL");
    $row = $stmt->fetch();
    echo "   Gelombang dengan tahun_akademik NULL: " . $row["null_ta"] . " (" . number_format($row["null_ta"] / $row["total"] * 100, 1) . "%)" . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS with_ta FROM gelombangs WHERE tahun_akademik IS NOT NULL");
    $row = $stmt->fetch();
    echo "   Gelombang dengan tahun_akademik terisi: " . $row["with_ta"] . " (" . number_format($row["with_ta"] / $row["total"] * 100, 1) . "%)" . PHP_EOL;
    
    // Pendaftar count
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM pendaftars");
    $row = $stmt->fetch();
    echo "   Total pendaftar: " . $row["total"] . PHP_EOL;
    
    $stmt = $pdo->query("SELECT COUNT(*) AS null_gb FROM pendaftars WHERE gelombang_id IS NULL");
    $row = $stmt->fetch();
    echo "   Pendaftar dengan gelombang_id NULL: " . $row["null_gb"] . " (" . number_format($row["null_gb"] / $row["total"] * 100, 1) . "%)" . PHP_EOL . PHP_EOL;
    
    // 5. Rollback scripts
    echo "5. ROLLBACK SCRIPTS (Theoretical - NOT Executed)" . PHP_EOL . PHP_EOL;
    echo "   Rollback Migrasi 000001:" . PHP_EOL;
    echo "   ALTER TABLE gelombangs DROP COLUMN tahun_akademik;" . PHP_EOL . PHP_EOL;
    
    echo "   Rollback Migrasi 000002:" . PHP_EOL;
    echo "   ALTER TABLE pendaftars DROP FOREIGN KEY pendaftars_gelombang_id_foreign;" . PHP_EOL;
    echo "   ALTER TABLE pendaftars DROP COLUMN gelombang_id;" . PHP_EOL . PHP_EOL;
    
    echo PHP_EOL . "=== VERIFICATION SUMMARY ===" . PHP_EOL . PHP_EOL;
    echo "   Migrasi 000001: " . ($migration1_status === "SUDAH TERAPLIKASI" ? "✅ VERIFIED" : "❌ NOT FOUND") . PHP_EOL;
    echo "   Migrasi 000002: " . ($migration2_status === "SUDAH TERAPLIKASI" ? "✅ VERIFIED" : "❌ NOT FOUND") . PHP_EOL;
    echo "   Foreign Key: " . (preg_match("/FOREIGN KEY.*?ON DELETE ([A-Za-z]+)/i", $create_sql, $m) ? "✅ Ada ON DELETE: " . $m[1] : "❌ Tidak ditemukan") . PHP_EOL;
    echo "   Data gelombang: " . $row["total"] . " total, " . $row["null_ta"] . " dengan NULL TA" . PHP_EOL;
    echo "   Data pendaftar: " . $row["total"] . " total, " . $row["null_gb"] . " dengan NULL gelombang_id" . PHP_EOL;
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
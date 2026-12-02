<?php
// Database verification for PMB UNMARIS testing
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
    
    $results = [];
    
    // 1. JUMLAH GELOMBANG
    $results["gelombang_total"] = $pdo->query("SELECT COUNT(*) AS total FROM gelombangs")->fetch()["total"];
    $results["gelombang_null_ta"] = $pdo->query("SELECT COUNT(*) AS null_ta FROM gelombangs WHERE tahun_akademik IS NULL")->fetch()["null_ta"];
    $results["gelombang_with_ta"] = $pdo->query("SELECT COUNT(*) AS with_ta FROM gelombangs WHERE tahun_akademik IS NOT NULL")->fetch()["with_ta"];
    $results["gelombang_active"] = $pdo->query("SELECT COUNT(*) AS active FROM gelombangs WHERE is_active = 1")->fetch()["active"];
    $results["gelombang_inactive"] = $pdo->query("SELECT COUNT(*) AS inactive FROM gelombangs WHERE is_active = 0")->fetch()["inactive"];
    
    // 2. JUMLAH PENDAFTAR
    $results["pendaftar_total"] = $pdo->query("SELECT COUNT(*) AS total FROM pendaftars")->fetch()["total"];
    $results["pendaftar_null_gb"] = $pdo->query("SELECT COUNT(*) AS null_gb FROM pendaftars WHERE gelombang_id IS NULL")->fetch()["null_gb"];
    $results["pendaftar_with_gb"] = $pdo->query("SELECT COUNT(*) AS with_gb FROM pendaftars WHERE gelombang_id IS NOT NULL")->fetch()["with_gb"];
    
    // 3. STATUS PENDAFTAR
    $results["pendaftar_status"] = [];
    $stmt = $pdo->query("SELECT status_pendaftaran, COUNT(*) AS cnt FROM pendaftars GROUP BY status_pendaftaran");
    while ($row = $stmt->fetch()) {
        $results["pendaftar_status"][$row["status_pendaftaran"]] = $row["cnt"];
    }
    
    // 4. ORPHAN RECORDS
    $results["orphan_count"] = $pdo->query("
        SELECT COUNT(*) AS orphan 
        FROM pendaftars p 
        LEFT JOIN gelombangs g ON p.gelombang_id = g.id 
        WHERE p.gelombang_id IS NOT NULL 
        AND g.id IS NULL
    ")->fetch()["orphan"];
    
    // 5. VERIFIKASI STRUKTUR
    $results["gelombangs_desc"] = [];
    $stmt = $pdo->query("DESCRIBE gelombangs");
    while ($row = $stmt->fetch()) {
        $results["gelombangs_desc"][] = "{$row["Field"]} ({$row["Type"]}, {$row["Null"]}, {$row["Key"]})";
    }
    
    $results["pendaftars_desc"] = [];
    $stmt = $pdo->query("DESCRIBE pendaftars");
    while ($row = $stmt->fetch()) {
        $results["pendaftars_desc"][] = "{$row["Field"]} ({$row["Type"]}, {$row["Null"]}, {$row["Key"]})";
    }
    
    // 6. FOREIGN KEY INFO
    $results["fk_info"] = [];
    $stmt = $pdo->query("SHOW CREATE TABLE pendaftars");
    $row = $stmt->fetch();
    $create_sql = $row["Create Table"];
    if (preg_match("/FOREIGN KEY.*?REFERENCES/i", $create_sql)) {
        $results["fk_info"]["found"] = true;
        preg_match("/FOREIGN KEY.*?ON DELETE ([A-Za-z]+)/i", $create_sql, $matches);
        $results["fk_info"]["on_delete"] = $matches[1] ?? "unknown";
    } else {
        $results["fk_info"]["found"] = false;
    }
    
    // 7. RINGKASAN
    $pct_null_ta = $results["gelombang_total"] > 0 ? number_format($results["gelombang_null_ta"]/$results["gelombang_total"]*100,1) : "N/A";
    $pct_null_gb = $results["pendaftar_total"] > 0 ? number_format($results["pendaftar_null_gb"]/$results["pendaftar_total"]*100,1) : "N/A";
    $results["summary"] = "Total gelombang: {$results["gelombang_total"]}" . PHP_EOL;
    $results["summary"] .= "Gelombaang NULL TA: {$results["gelombang_null_ta"]} ($pct_null_ta%)" . PHP_EOL;
    $results["summary"] .= "Gelombaang terisi TA: {$results["gelombang_with_ta"]} (".number_format($results["gelombang_with_ta"]/$results["gelombang_total"]*100,1)."%)" . PHP_EOL . PHP_EOL;
    $results["summary"] .= "Total pendaftar: {$results["pendaftar_total"]}" . PHP_EOL;
    $results["summary"] .= "Pendaftar NULL gelombang_id: {$results["pendaftar_null_gb"]} ($pct_null_gb%)" . PHP_EOL;
    $results["summary"] .= "Orphan records: {$results["orphan_count"]}" . PHP_EOL;
    
    // Output
    echo "=== PMB UNMARIS TESTING DATABASE VERIFICATION ===" . PHP_EOL . PHP_EOL;
    echo $results["summary"] . PHP_EOL;
    echo PHP_EOL . "STRUKTUR GELOMBANG:" . PHP_EOL;
    foreach ($results["gelombangs_desc"] as $desc) {
        echo "   - $desc" . PHP_EOL;
    }
    echo PHP_EOL . "STRUKTUR PENDAFTAR:" . PHP_EOL;
    foreach ($results["pendaftars_desc"] as $desc) {
        echo "   - $desc" . PHP_EOL;
    }
    echo PHP_EOL . "FOREIGN KEY INFO:" . PHP_EOL;
    if ($results["fk_info"]["found"]) {
        echo "   FOREIGN KEY ditemukan" . PHP_EOL;
        echo "   ON DELETE: {$results["fk_info"]["on_delete"]}" . PHP_EOL;
    } else {
        echo   "   FOREIGN KEY tidak ditemukan di definisi CREATE TABLE" . PHP_EOL;
    }
    echo PHP_EOL . "STATUS PENDAFTAR:" . PHP_EOL;
    foreach ($results["pendaftar_status"] as $status => $count) {
        echo "   $status: $count" . PHP_EOL;
    }
    echo PHP_EOL . "ORPHAN RECORDS: {$results["orphan_count"]}" . PHP_EOL;
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
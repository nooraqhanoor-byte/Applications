<?php
session_start();
require_once 'auth_check.php';
require_once 'config.php';

// Check if user is admin
if (!isset($_SESSION['admin_id'])) {
    die("دسترسی غیر مجاز");
}

try {
    // Get all tables
    $tables = [];
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }

    // Create backup content
    $backup = "-- Database Backup\n";
    $backup .= "-- Generated: " . date("Y-m-d H:i:s") . "\n";
    $backup .= "-- Database: rent_block\n\n";

    foreach ($tables as $table) {
        // Drop table if exists
        $backup .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Get create table statement
        $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
        $createTable = $stmt->fetch(PDO::FETCH_NUM);
        $backup .= $createTable[1] . ";\n\n";
        
        // Get table data
        $stmt = $pdo->query("SELECT * FROM `$table`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($rows) > 0) {
            $columns = array_keys($rows[0]);
            
            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = "NULL";
                    } else {
                        $values[] = "'" . addslashes($value) . "'";
                    }
                }
                $backup .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
            }
            $backup .= "\n";
        }
    }

    // Set filename and save to server first
    $filename = "backup_rent_block_" . date("Y-m-d_H-i-s") . ".sql";
    $filepath = __DIR__ . '/backups/' . $filename;
    
    // Create backups directory if it doesn't exist
    if (!is_dir(__DIR__ . '/backups')) {
        mkdir(__DIR__ . '/backups', 0755, true);
    }
    
    // Save backup to file
    file_put_contents($filepath, $backup);
    
    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output file content
    readfile($filepath);
    
    // Delete file after download (optional)
    unlink($filepath);
    exit;

} catch (PDOException $e) {
    die("خطا در ایجاد پشتیبان: " . $e->getMessage());
}
?>
<?php
// backup.php - Script to backup database and important files

// Database credentials
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'hospital_management_system';

// Backup directory
$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// Timestamp for backup files
$timestamp = date('Ymd_His');

// Database backup file
$dbBackupFile = "$backupDir/db_backup_$timestamp.sql";

// Command to dump database
$dumpCommand = "mysqldump -h $dbHost -u $dbUser";
if ($dbPass !== '') {
    $dumpCommand .= " -p$dbPass";
}
$dumpCommand .= " $dbName > $dbBackupFile";

// Execute database dump
exec($dumpCommand, $output, $returnVar);
if ($returnVar !== 0) {
    die("Database backup failed.");
}

// Files backup zip
$filesBackupFile = "$backupDir/files_backup_$timestamp.zip";

// Files to include in backup
$filesToBackup = [
    'add_appointment.php',
    'add_billing.php',
    'add_doctor.php',
    'add_inventory.php',
    'add_medical_record.php',
    'add_patient.php',
    'add_reports.php',
    'add_staff_schedule.php',
    'add_users.php',
    'auth.php',
    'composer.json',
    'composer.lock',
    'db_connect.php',
    'delete_appointment.php',
    'delete_doctor.php',
    'delete_patient.php',
    'index.php',
    'login.php',
    'reports.php',
    'style.css',
    'view_appointments.php',
    'view_doctors.php',
    'view_patients.php',
    'assets',
];

// Create zip archive
$zip = new ZipArchive();
if ($zip->open($filesBackupFile, ZipArchive::CREATE) !== TRUE) {
    die("Could not create zip archive.");
}

foreach ($filesToBackup as $file) {
    $filePath = __DIR__ . '/' . $file;
    if (is_dir($filePath)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($filePath));
        foreach ($files as $name => $fileInfo) {
            if (!$fileInfo->isDir()) {
                $fileRealPath = $fileInfo->getRealPath();
                $relativePath = substr($fileRealPath, strlen(__DIR__) + 1);
                $zip->addFile($fileRealPath, $relativePath);
            }
        }
    } elseif (file_exists($filePath)) {
        $zip->addFile($filePath, $file);
    }
}

$zip->close();

echo "Backup completed successfully.\n";
?>

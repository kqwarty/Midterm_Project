<?php
declare(strict_types=1);

require __DIR__ . '/config/config.php';
require __DIR__ . '/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_SQL_UPLOAD_BYTES = 40 * 1024 * 1024;

function sqlBackupRespond(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

function sqlBackupRequireAdmin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        sqlBackupRespond(['error' => 'Log in with an administrator account.'], 401);
    }
}

function sqlBackupDirectory(): string
{
    $configured = getenv('PATEALAWA_BACKUP_DIR');
    $directory = $configured !== false && trim($configured) !== ''
        ? trim($configured)
        : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';

    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The configured backup directory could not be created.');
    }
    $realDirectory = realpath($directory);
    if ($realDirectory === false || !is_writable($realDirectory)) {
        throw new RuntimeException('The configured backup directory is not writable.');
    }

    return $realDirectory;
}

function sqlBackupClientPath(string $binary, string $environmentVariable): string
{
    $candidates = [];
    $binaryNames = PHP_OS_FAMILY === 'Windows' ? [$binary . '.exe', $binary] : [$binary];
    $configured = getenv($environmentVariable);
    if ($configured !== false && trim($configured) !== '') {
        $candidates[] = trim($configured);
    }

    $binaryDirectory = getenv('PATEALAWA_MYSQL_BIN_DIR');
    if ($binaryDirectory !== false && trim($binaryDirectory) !== '') {
        foreach ($binaryNames as $binaryName) {
            $candidates[] = rtrim(trim($binaryDirectory), '\\/') . DIRECTORY_SEPARATOR . $binaryName;
        }
    }
    if (PHP_OS_FAMILY === 'Windows') {
        $candidates[] = 'C:\\xampp\\mysql\\bin\\' . $binary . '.exe';
    }

    $pathEntries = explode(PATH_SEPARATOR, (string)getenv('PATH'));
    foreach ($pathEntries as $entry) {
        if ($entry !== '') {
            foreach ($binaryNames as $binaryName) {
                $candidates[] = rtrim($entry, '\\/') . DIRECTORY_SEPARATOR . $binaryName;
            }
        }
    }

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $realPath = realpath($candidate);
            if ($realPath !== false) {
                return $realPath;
            }
        }
    }

    throw new RuntimeException('The MySQL command-line tool was not found. Configure its path for this server.');
}

function sqlBackupOptionValue(string $value): string
{
    return '"' . str_replace(
        ["\\", '"', "\n", "\r", "\t"],
        ["\\\\", '\\"', '\\n', '\\r', '\\t'],
        $value
    ) . '"';
}

function sqlBackupDefaultsFile(string $host, string $user, string $password): string
{
    $path = tempnam(sys_get_temp_dir(), 'patealawa-mysql-');
    if ($path === false) {
        throw new RuntimeException('A temporary MySQL credentials file could not be created.');
    }

    $contents = "[client]\n" .
        'host=' . sqlBackupOptionValue($host) . "\n" .
        'user=' . sqlBackupOptionValue($user) . "\n" .
        'password=' . sqlBackupOptionValue($password) . "\n";
    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        @unlink($path);
        throw new RuntimeException('Temporary MySQL credentials could not be written.');
    }
    @chmod($path, 0600);

    return $path;
}

function sqlBackupNextFilename(string $directory): string
{
    $base = 'PaTealawa_Backup_' . date('Y-m-d_H-i-s');
    $filename = $base . '.sql';
    $suffix = 1;
    while (file_exists($directory . DIRECTORY_SEPARATOR . $filename)) {
        $filename = $base . '_' . $suffix . '.sql';
        $suffix++;
    }

    return $filename;
}

function createSqlBackupFile(
    string $databaseHost,
    string $databaseName,
    string $databaseUser,
    string $databasePassword
): array {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $databaseName)) {
        throw new RuntimeException('The configured database name contains unsupported characters.');
    }

    $directory = sqlBackupDirectory();
    $filename = sqlBackupNextFilename($directory);
    $finalPath = $directory . DIRECTORY_SEPARATOR . $filename;
    $partialPath = tempnam($directory, '.patealawa-backup-');
    if ($partialPath === false) {
        throw new RuntimeException('A temporary backup file could not be created.');
    }

    $defaultsPath = null;
    $errorPath = null;
    $process = null;
    $pipes = [];
    $output = null;

    try {
        $defaultsPath = sqlBackupDefaultsFile($databaseHost, $databaseUser, $databasePassword);
        $errorPath = tempnam(sys_get_temp_dir(), 'patealawa-mysql-error-');
        if ($errorPath === false) {
            throw new RuntimeException('A temporary MySQL error file could not be created.');
        }

        $command = [
            sqlBackupClientPath('mysqldump', 'PATEALAWA_MYSQLDUMP_PATH'),
            '--defaults-extra-file=' . str_replace('\\', '/', $defaultsPath),
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--routines',
            '--events',
            '--triggers',
            '--hex-blob',
            '--no-tablespaces',
            '--databases',
            $databaseName,
        ];
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $errorPath, 'wb'],
        ], $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('The MySQL dump process could not be started.');
        }
        fclose($pipes[0]);
        unset($pipes[0]);

        $output = fopen($partialPath, 'wb');
        if ($output === false) {
            throw new RuntimeException('The temporary backup file could not be opened.');
        }
        $header = '-- PaTealawa SQL backup format: 1' . "\n" .
            '-- PaTealawa database: ' . $databaseName . "\n";
        if (fwrite($output, $header) !== strlen($header)) {
            throw new RuntimeException('The PaTealawa backup header could not be written.');
        }

        while (!feof($pipes[1])) {
            $chunk = fread($pipes[1], 65536);
            if ($chunk === false) {
                throw new RuntimeException('The MySQL dump output could not be read.');
            }
            if ($chunk !== '' && fwrite($output, $chunk) !== strlen($chunk)) {
                throw new RuntimeException('The SQL backup could not be written to disk.');
            }
        }
        fclose($pipes[1]);
        unset($pipes[1]);
        fclose($output);
        $output = null;
        $exitCode = proc_close($process);
        $process = null;

        if ($exitCode !== 0) {
            $details = trim((string)@file_get_contents($errorPath));
            throw new RuntimeException($details !== '' ? $details : 'mysqldump returned an error.');
        }
        $fileSize = filesize($partialPath);
        if ($fileSize === false || $fileSize <= strlen($header)) {
            throw new RuntimeException('mysqldump produced an empty SQL file.');
        }
        if (!rename($partialPath, $finalPath)) {
            throw new RuntimeException('The completed SQL backup could not be saved in the backup directory.');
        }
        @chmod($finalPath, 0600);

        return [
            'filename' => $filename,
            'path' => $finalPath,
            'size' => (int)$fileSize,
            'createdAt' => date(DATE_ATOM),
        ];
    } finally {
        if (is_resource($output)) {
            fclose($output);
        }
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }
        if ($defaultsPath !== null) {
            @unlink($defaultsPath);
        }
        if ($errorPath !== null) {
            @unlink($errorPath);
        }
        if (is_file($partialPath)) {
            @unlink($partialPath);
        }
    }
}

function validateSqlBackupFile(string $path, string $databaseName): bool
{
    if (!is_file($path) || !is_readable($path)) {
        return false;
    }
    $size = filesize($path);
    if ($size === false || $size < 100) {
        return false;
    }

    $file = fopen($path, 'rb');
    if ($file === false) {
        return false;
    }
    $format = rtrim((string)fgets($file), "\r\n");
    $database = rtrim((string)fgets($file), "\r\n");
    $sample = fread($file, 65536);
    fclose($file);

    return $format === '-- PaTealawa SQL backup format: 1' &&
        $database === '-- PaTealawa database: ' . $databaseName &&
        is_string($sample) &&
        stripos($sample, 'dump') !== false &&
        preg_match('/CREATE\s+(TABLE|VIEW|PROCEDURE|FUNCTION|EVENT|TRIGGER)/i', $sample) === 1;
}

function sqlBackupHistory(string $directory, string $databaseName): array
{
    $records = [];
    foreach (glob($directory . DIRECTORY_SEPARATOR . 'PaTealawa_Backup_*.sql') ?: [] as $path) {
        $filename = basename($path);
        if (!preg_match('/^PaTealawa_Backup_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})(?:_\d+)?\.sql$/', $filename, $match)) {
            continue;
        }
        $createdAt = DateTimeImmutable::createFromFormat('Y-m-d_H-i-s', $match[1]);
        $records[] = [
            'filename' => $filename,
            'createdAt' => $createdAt ? $createdAt->format(DATE_ATOM) : '',
            'size' => (int)(filesize($path) ?: 0),
            'status' => validateSqlBackupFile($path, $databaseName) ? 'Available' : 'Invalid',
            'location' => $directory,
        ];
    }
    usort($records, static fn(array $left, array $right): int => strcmp($right['filename'], $left['filename']));

    return $records;
}

function sqlBackupSafePath(string $filename, string $directory): ?string
{
    if (!preg_match('/^PaTealawa_Backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}(?:_\d+)?\.sql$/', $filename)) {
        return null;
    }
    $path = realpath($directory . DIRECTORY_SEPARATOR . $filename);
    if ($path === false || dirname($path) !== realpath($directory) || !is_file($path)) {
        return null;
    }

    return $path;
}

function restoreSqlBackupFile(
    string $path,
    string $databaseHost,
    string $databaseName,
    string $databaseUser,
    string $databasePassword
): void {
    $defaultsPath = sqlBackupDefaultsFile($databaseHost, $databaseUser, $databasePassword);
    $stdoutPath = tempnam(sys_get_temp_dir(), 'patealawa-mysql-output-');
    $errorPath = tempnam(sys_get_temp_dir(), 'patealawa-mysql-error-');
    if ($stdoutPath === false || $errorPath === false) {
        @unlink($defaultsPath);
        if ($stdoutPath !== false) {
            @unlink($stdoutPath);
        }
        if ($errorPath !== false) {
            @unlink($errorPath);
        }
        throw new RuntimeException('Temporary MySQL restore files could not be created.');
    }

    $process = null;
    try {
        $command = [
            sqlBackupClientPath('mysql', 'PATEALAWA_MYSQL_PATH'),
            '--defaults-extra-file=' . str_replace('\\', '/', $defaultsPath),
            '--default-character-set=utf8mb4',
        ];
        $process = proc_open($command, [
            0 => ['file', $path, 'r'],
            1 => ['file', $stdoutPath, 'wb'],
            2 => ['file', $errorPath, 'wb'],
        ], $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('The MySQL restore process could not be started.');
        }
        $exitCode = proc_close($process);
        $process = null;
        if ($exitCode !== 0) {
            $details = trim((string)@file_get_contents($errorPath));
            throw new RuntimeException($details !== '' ? $details : 'mysql returned an error.');
        }
    } finally {
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }
        @unlink($defaultsPath);
        @unlink($stdoutPath);
        @unlink($errorPath);
    }
}

sqlBackupRequireAdmin();

$action = (string)($_GET['action'] ?? '');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$databaseHost = (string)$databaseHost;
$databaseName = (string)$databaseName;
$databaseUser = (string)$databaseUser;
$databasePassword = (string)$databasePassword;

try {
    if ($action === 'history' && $method === 'GET') {
        $directory = sqlBackupDirectory();
        sqlBackupRespond([
            'backups' => sqlBackupHistory($directory, $databaseName),
            'directory' => $directory,
        ]);
    }

    if ($action === 'create' && $method === 'POST') {
        $backup = createSqlBackupFile($databaseHost, $databaseName, $databaseUser, $databasePassword);
        sqlBackupRespond(['backup' => $backup]);
    }

    if ($action === 'download' && $method === 'GET') {
        $directory = sqlBackupDirectory();
        $filename = basename((string)($_GET['filename'] ?? ''));
        $path = sqlBackupSafePath($filename, $directory);
        if ($path === null || !validateSqlBackupFile($path, $databaseName)) {
            sqlBackupRespond(['error' => 'The requested PaTealawa SQL backup was not found or is invalid.'], 404);
        }
        header_remove('Content-Type');
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Length: ' . (string)filesize($path));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    if ($action === 'restore' && $method === 'POST') {
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_SQL_UPLOAD_BYTES) {
            sqlBackupRespond(['error' => 'The uploaded SQL backup exceeds the current 40 MB PHP request limit. Increase upload_max_filesize and post_max_size for larger files.'], 413);
        }
        if ((string)($_POST['confirmed'] ?? '') !== '1') {
            sqlBackupRespond(['error' => 'Explicit confirmation is required before restoring a database backup.'], 422);
        }

        $directory = sqlBackupDirectory();
        $uploadedFile = $_FILES['backupFile'] ?? null;
        if (is_array($uploadedFile) && (int)($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadError = (int)($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string)($uploadedFile['tmp_name'] ?? ''))) {
                $message = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'The SQL file exceeds the PHP upload limit. Increase upload_max_filesize and post_max_size to restore larger files.'
                    : 'The SQL backup file could not be uploaded.';
                sqlBackupRespond(['error' => $message], 413);
            }
            $filename = basename((string)($uploadedFile['name'] ?? ''));
            if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'sql') {
                sqlBackupRespond(['error' => 'Select a PaTealawa .sql backup file.'], 422);
            }
            if ((int)($uploadedFile['size'] ?? 0) > MAX_SQL_UPLOAD_BYTES) {
                sqlBackupRespond(['error' => 'Uploaded SQL backups are limited to 40 MB by this endpoint.'], 413);
            }
            $path = (string)$uploadedFile['tmp_name'];
        } else {
            $filename = basename((string)($_POST['filename'] ?? ''));
            $path = sqlBackupSafePath($filename, $directory) ?? '';
            if ($path === '') {
                sqlBackupRespond(['error' => 'Select an available PaTealawa SQL backup.'], 404);
            }
        }

        if (!validateSqlBackupFile($path, $databaseName)) {
            sqlBackupRespond(['error' => 'This file is not a valid PaTealawa SQL backup for the configured database.'], 422);
        }

        $safetyBackup = ['filename' => '', 'path' => ''];
        try {
            $safetyBackup = createSqlBackupFile($databaseHost, $databaseName, $databaseUser, $databasePassword);
        } catch (Throwable $exception) {
            error_log('PaTealawa pre-restore safety backup failed: ' . $exception->getMessage());
            sqlBackupRespond(['error' => 'The safety backup could not be created, so the restore was not started.'], 503);
            exit;
        }

        try {
            restoreSqlBackupFile($path, $databaseHost, $databaseName, $databaseUser, $databasePassword);
        } catch (Throwable $restoreException) {
            error_log('PaTealawa SQL restore failed: ' . $restoreException->getMessage());
            try {
                restoreSqlBackupFile($safetyBackup['path'], $databaseHost, $databaseName, $databaseUser, $databasePassword);
                sqlBackupRespond([
                    'error' => 'The selected backup could not be restored. The previous database was restored from the safety backup ' . $safetyBackup['filename'] . '.',
                    'safetyBackup' => $safetyBackup['filename'],
                ], 422);
            } catch (Throwable $recoveryException) {
                error_log('PaTealawa automatic database recovery failed: ' . $recoveryException->getMessage());
                sqlBackupRespond([
                    'error' => 'Restore failed and automatic recovery did not complete. The safety backup remains at ' . $safetyBackup['path'] . '.',
                    'safetyBackup' => $safetyBackup['filename'],
                ], 500);
            }
        }

        sqlBackupRespond([
            'restored' => true,
            'filename' => $filename,
            'safetyBackup' => $safetyBackup['filename'],
        ]);
    }

    header('Allow: GET, POST');
    sqlBackupRespond(['error' => 'Unsupported backup operation.'], 405);
} catch (Throwable $exception) {
    error_log('PaTealawa SQL backup operation failed: ' . $exception->getMessage());
    sqlBackupRespond(['error' => 'The SQL backup operation failed. Check the server error log and MySQL client configuration.'], 500);
}
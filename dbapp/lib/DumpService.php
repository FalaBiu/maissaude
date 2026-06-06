<?php

class DumpService
{
    private DatabaseManager $dbManager;
    private array $config;
    private $progressCallback = null;

    public function __construct(DatabaseManager $dbManager, array $config)
    {
        $this->dbManager = $dbManager;
        $this->config = $config;
    }

    public function getLastDumpInfo(): ?array
    {
        $pdo = $this->getDevAdminConnection();
        $this->ensureLogTable($pdo);

        $sql = "SELECT ID, STARTED_AT, FINISHED_AT, STATUS, BACKUP_FILE, SOURCE_DUMP_FILE, MESSAGE
                FROM DBAPP_DUMP_LOG
                ORDER BY ID DESC
                LIMIT 1";
        $row = $pdo->query($sql)->fetch();
        return $row ?: null;
    }

    public function executePrdToDevDump(bool $confirmWithoutBackup = false, ?callable $progressCallback = null): array
    {
        $this->progressCallback = $progressCallback;
        $startedAt = date('Y-m-d H:i:s');
        $steps = [];

        $devCfg = $this->getDevAdminConfig($this->dbManager->getDbConfig('dev'));
        $prdCfg = $this->dbManager->getDbConfig('prd');
        $this->assertDumpSafety($devCfg, $prdCfg);

        $backupDir = $this->config['backup_dir'] ?? 'D:\\backup\\dbapp';
        if (!is_dir($backupDir) && !mkdir($backupDir, 0777, true) && !is_dir($backupDir)) {
            throw new RuntimeException('Nao foi possivel criar diretorio de backup: ' . $backupDir);
        }

        $timestamp = date('Ymd_His');
        $devBackupFile = $backupDir . DIRECTORY_SEPARATOR . 'dev_full_before_dump_' . $timestamp . '.sql';
        $prdDumpFile = $backupDir . DIRECTORY_SEPARATOR . 'prd_to_dev_source_' . $timestamp . '.sql';

        $mysqldumpDev = $this->findMysqlBinary('mysqldump.exe', 'mysql');
        $mysqldumpPrd = $this->findMysqlBinary('mysqldump.exe', 'mysql');
        $mysqlImportDev = $this->findMysqlBinary('mysql.exe', 'mysql');
        $prdDumpExtraArgs = $this->buildDumpExtraArgsForBinary($mysqldumpPrd);

        $prdStep = $this->runStep(
            'dump_prd_source',
            function () use ($mysqldumpPrd, $prdCfg, $prdDumpFile, $prdDumpExtraArgs): string {
                $cmd = $this->buildDumpCommand($mysqldumpPrd, $prdCfg, $prdDumpFile, $prdDumpExtraArgs);
                $result = $this->runShellCommand($cmd);
                if ($result['exit_code'] !== 0) {
                    throw new RuntimeException('Falha no dump da PRD: ' . $result['output']);
                }

                if (!is_file($prdDumpFile) || filesize($prdDumpFile) <= 0) {
                    throw new RuntimeException('Dump da PRD gerado com arquivo vazio ou inexistente: ' . $prdDumpFile);
                }

                return 'Dump PRD criado em: ' . $prdDumpFile;
            }
        );
        $steps[] = $prdStep;

        if (!$prdStep['ok']) {
            $result = $this->buildEarlyErrorResult(
                $startedAt,
                $devBackupFile,
                $prdDumpFile,
                $steps,
                'Dump da PRD falhou. Operacao encerrada antes do backup DEV.'
            );
            $this->reportProgress(['type' => 'completed', 'result' => $result]);
            $this->progressCallback = null;
            return $result;
        }

        $backupStep = $this->runStep(
            'backup_dev_full',
            function () use ($mysqldumpDev, $devCfg, $devBackupFile): string {
                $cmd = $this->buildDumpCommand($mysqldumpDev, $devCfg, $devBackupFile);
                $result = $this->runShellCommand($cmd);
                if ($result['exit_code'] !== 0) {
                    throw new RuntimeException('Falha no backup do DEV: ' . $result['output']);
                }
                return 'Backup DEV criado em: ' . $devBackupFile;
            }
        );
        $steps[] = $backupStep;

        if (!$backupStep['ok'] && !$confirmWithoutBackup) {
            $result = [
                'ok' => false,
                'needs_confirmation' => true,
                'status' => 'WAIT_CONFIRMATION',
                'started_at' => $startedAt,
                'finished_at' => date('Y-m-d H:i:s'),
                'backup_file' => $devBackupFile,
                'source_dump_file' => $prdDumpFile,
                'steps' => $steps,
                'message' => 'Backup do DEV falhou. Confirme se deseja prosseguir com o dump mesmo sem backup valido.',
            ];
            $this->reportProgress(['type' => 'wait_confirmation', 'result' => $result]);
            $this->progressCallback = null;
            return $result;
        }

        if (!$backupStep['ok'] && $confirmWithoutBackup) {
            $steps[] = [
                'name' => 'confirm_without_backup',
                'ok' => true,
                'message' => 'Usuario confirmou prosseguir sem backup valido do DEV.',
            ];
        }

        $steps[] = $this->runStep(
            'import_prd_into_dev',
            function () use ($mysqlImportDev, $devCfg, $prdDumpFile): string {
                $cmd = $this->buildImportCommand($mysqlImportDev, $devCfg, $prdDumpFile);
                $result = $this->runShellCommand($cmd);
                if ($result['exit_code'] !== 0) {
                    throw new RuntimeException('Falha ao importar PRD no DEV: ' . $result['output']);
                }
                return 'Importacao PRD -> DEV concluida.';
            }
        );

        $importStep = $steps[count($steps) - 1] ?? null;
        if (!($importStep['ok'] ?? false)) {
            $result = $this->buildEarlyErrorResult(
                $startedAt,
                $devBackupFile,
                $prdDumpFile,
                $steps,
                'Importacao PRD -> DEV falhou. Etapas posteriores (prefixo de unidade) foram canceladas.'
            );
            $this->reportProgress(['type' => 'completed', 'result' => $result]);
            $this->progressCallback = null;
            return $result;
        }

        $steps[] = $this->runStep(
            'prefix_unidade_dev',
            function (): string {
                $pdo = $this->getDevAdminConnection();
                $col = $this->detectUnidadeNameColumn($pdo);
                if ($col === null) {
                    throw new RuntimeException('Tabela UNIDADE sem coluna de nome/descritivo (NOME ou DESCRICAO).');
                }

                $sql = sprintf(
                    "UPDATE UNIDADE SET %s = CONCAT('DEV - ', %s) WHERE %s NOT LIKE 'DEV - %%'",
                    $col,
                    $col,
                    $col
                );
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
                return 'Prefixo DEV aplicado na tabela UNIDADE. Linhas afetadas: ' . $stmt->rowCount();
            }
        );

        $finishedAt = date('Y-m-d H:i:s');
        $status = $this->allStepsOk($steps) ? 'OK' : 'ERROR';
        if ($status === 'ERROR' && $confirmWithoutBackup) {
            $nonBackupFailures = array_filter($steps, static function ($step) {
                return ($step['name'] ?? '') !== 'backup_dev_full' && !($step['ok'] ?? false);
            });
            if (count($nonBackupFailures) === 0) {
                $status = 'OK_WITH_WARNING';
            }
        }

        $pdoDev = $this->getDevAdminConnection();
        $this->ensureLogTable($pdoDev);
        $message = $status === 'OK'
            ? 'Dump PRD para DEV concluido com sucesso.'
            : ($status === 'OK_WITH_WARNING'
                ? 'Dump concluido com aviso: backup DEV falhou, mas usuario confirmou continuidade.'
                : 'Dump finalizado com erro em uma ou mais etapas.');

        $stmtLog = $pdoDev->prepare(
            'INSERT INTO DBAPP_DUMP_LOG (STARTED_AT, FINISHED_AT, STATUS, BACKUP_FILE, SOURCE_DUMP_FILE, MESSAGE)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmtLog->execute([$startedAt, $finishedAt, $status, $devBackupFile, $prdDumpFile, $message]);

        $result = [
            'ok' => ($status === 'OK' || $status === 'OK_WITH_WARNING'),
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'status' => $status,
            'backup_file' => $devBackupFile,
            'source_dump_file' => $prdDumpFile,
            'steps' => $steps,
            'message' => $message,
        ];

        $this->reportProgress(['type' => 'completed', 'result' => $result]);
        $this->progressCallback = null;
        return $result;
    }

    private function ensureLogTable(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS DBAPP_DUMP_LOG (
            ID INT NOT NULL AUTO_INCREMENT,
            STARTED_AT DATETIME NOT NULL,
            FINISHED_AT DATETIME NULL,
            STATUS VARCHAR(20) NOT NULL,
            BACKUP_FILE VARCHAR(512) NULL,
            SOURCE_DUMP_FILE VARCHAR(512) NULL,
            MESSAGE TEXT NULL,
            CREATED_AT TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $pdo->exec($sql);
    }

    private function buildEarlyErrorResult(
        string $startedAt,
        string $devBackupFile,
        string $prdDumpFile,
        array $steps,
        string $message
    ): array {
        return [
            'ok' => false,
            'started_at' => $startedAt,
            'finished_at' => date('Y-m-d H:i:s'),
            'status' => 'ERROR',
            'backup_file' => $devBackupFile,
            'source_dump_file' => $prdDumpFile,
            'steps' => $steps,
            'message' => $message,
        ];
    }

    private function assertDumpSafety(array $devCfg, array $prdCfg): void
    {
        $devHost = strtolower((string)($devCfg['host'] ?? ''));
        $prdHost = strtolower((string)($prdCfg['host'] ?? ''));

        $allowedDevHosts = ['localhost', '127.0.0.1', '::1'];
        if (!in_array($devHost, $allowedDevHosts, true)) {
            throw new RuntimeException('Seguranca: ambiente DEV deve apontar para host local. Host atual: ' . $devHost);
        }

        if (in_array($prdHost, $allowedDevHosts, true)) {
            throw new RuntimeException('Seguranca: ambiente PRD nao pode apontar para host local. Host atual: ' . $prdHost);
        }

        $devFingerprint = sprintf(
            '%s:%d/%s',
            $devHost,
            (int)($devCfg['port'] ?? 0),
            strtolower((string)($devCfg['dbname'] ?? ''))
        );
        $prdFingerprint = sprintf(
            '%s:%d/%s',
            $prdHost,
            (int)($prdCfg['port'] ?? 0),
            strtolower((string)($prdCfg['dbname'] ?? ''))
        );

        if ($devFingerprint === $prdFingerprint) {
            throw new RuntimeException('Seguranca: DEV e PRD apontam para o mesmo destino (' . $devFingerprint . '). Operacao bloqueada.');
        }
    }

    private function detectUnidadeNameColumn(PDO $pdo): ?string
    {
        $sql = "SELECT COLUMN_NAME
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'UNIDADE'
                  AND COLUMN_NAME IN ('NOME', 'DESCRICAO')
                ORDER BY FIELD(COLUMN_NAME, 'DESCRICAO', 'NOME')";
        $rows = $pdo->query($sql)->fetchAll();
        if (empty($rows)) {
            return null;
        }
        return $rows[0]['COLUMN_NAME'];
    }

    private function allStepsOk(array $steps): bool
    {
        foreach ($steps as $step) {
            if (!($step['ok'] ?? false)) {
                return false;
            }
        }
        return true;
    }

    private function runStep(string $name, callable $callable): array
    {
        $this->reportProgress([
            'type' => 'step_started',
            'name' => $name,
            'at' => date('Y-m-d H:i:s'),
        ]);

        try {
            $message = $callable();
            $result = [
                'name' => $name,
                'ok' => true,
                'message' => $message,
            ];
            $this->reportProgress([
                'type' => 'step_finished',
                'step' => $result,
                'at' => date('Y-m-d H:i:s'),
            ]);
            return $result;
        } catch (Throwable $e) {
            $result = [
                'name' => $name,
                'ok' => false,
                'message' => $e->getMessage(),
            ];
            $this->reportProgress([
                'type' => 'step_finished',
                'step' => $result,
                'at' => date('Y-m-d H:i:s'),
            ]);
            return $result;
        }
    }

    private function reportProgress(array $payload): void
    {
        if ($this->progressCallback !== null) {
            call_user_func($this->progressCallback, $payload);
        }
    }

    private function buildDumpCommand(string $mysqldump, array $cfg, string $outputFile, array $extraArgs = []): string
    {
        $extra = empty($extraArgs) ? '' : (' ' . implode(' ', $extraArgs));

        return sprintf(
            'cmd /C ""%s" --host=%s --port=%d --user=%s --password=%s --routines --triggers --single-transaction --no-tablespaces --default-character-set=utf8mb4%s %s > "%s""',
            $mysqldump,
            $this->escapeArgValue($cfg['host']),
            (int)$cfg['port'],
            $this->escapeArgValue($cfg['username']),
            $this->escapeArgValue($cfg['password']),
            $extra,
            $this->escapeArgValue($cfg['dbname']),
            $outputFile
        );
    }

    private function buildDumpExtraArgsForBinary(string $binaryPath): array
    {
        $normalized = str_replace('\\', '/', $binaryPath);
        $baseDir = dirname(dirname($normalized));
        $pluginDir = $baseDir . '/lib/plugin';

        if (is_dir($pluginDir) && is_file($pluginDir . '/mysql_native_password.dll')) {
            return ['--plugin-dir=' . $this->escapeArgValue($pluginDir)];
        }

        return [];
    }

    private function getDevAdminConfig(array $devBaseConfig): array
    {
        $admin = $this->config['dev_admin'] ?? [];

        return [
            'host' => $devBaseConfig['host'],
            'port' => (int)$devBaseConfig['port'],
            'dbname' => $devBaseConfig['dbname'],
            'username' => $admin['username'] ?? 'root',
            'password' => $admin['password'] ?? 'mnnk33dd0',
        ];
    }

    private function getDevAdminConnection(): PDO
    {
        $cfg = $this->getDevAdminConfig($this->dbManager->getDbConfig('dev'));
        return $this->createConnectionFromConfig($cfg);
    }

    private function createConnectionFromConfig(array $cfg): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            (int)$cfg['port'],
            $cfg['dbname']
        );

        $pdo = new PDO($dsn, $cfg['username'], $cfg['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    private function buildImportCommand(string $mysql, array $cfg, string $inputFile): string
    {
        return sprintf(
            'cmd /C ""%s" --host=%s --port=%d --user=%s --password=%s --default-character-set=utf8mb4 %s < "%s""',
            $mysql,
            $this->escapeArgValue($cfg['host']),
            (int)$cfg['port'],
            $this->escapeArgValue($cfg['username']),
            $this->escapeArgValue($cfg['password']),
            $this->escapeArgValue($cfg['dbname']),
            $inputFile
        );
    }

    private function runShellCommand(string $command): array
    {
        $output = [];
        $exitCode = 0;
        exec($command . ' 2>&1', $output, $exitCode);

        return [
            'exit_code' => $exitCode,
            'output' => trim(implode("\n", $output)),
        ];
    }

    private function findMysqlBinary(string $binaryName, ?string $enginePreference = null): string
    {
        $whereCmd = 'where ' . escapeshellarg($binaryName) . ' 2>NUL';
        $paths = [];
        exec($whereCmd, $paths, $whereCode);
        if ($whereCode === 0 && !empty($paths)) {
            $validPaths = [];
            foreach ($paths as $path) {
                if (is_file($path)) {
                    $validPaths[] = $path;
                }
            }

            if (!empty($validPaths)) {
                $preferred = $this->selectPreferredBinary($validPaths, $enginePreference);
                if ($preferred !== null) {
                    return $preferred;
                }
                return $validPaths[0];
            }
        }

        $patterns = [
            'C:/wamp64/bin/mariadb/*/bin/' . $binaryName,
            'C:/wamp64/bin/mysql/*/bin/' . $binaryName,
            'C:/xampp/mysql/bin/' . $binaryName,
            'C:/Program Files/MySQL/*/bin/' . $binaryName,
        ];

        $candidates = [];
        foreach ($patterns as $pattern) {
            $found = glob($pattern);
            if (!empty($found)) {
                foreach ($found as $file) {
                    if (is_file($file)) {
                        $candidates[] = $file;
                    }
                }
            }
        }

        if (empty($candidates)) {
            throw new RuntimeException('Executavel nao encontrado: ' . $binaryName);
        }

        $preferred = $this->selectPreferredBinary($candidates, $enginePreference);
        if ($preferred !== null) {
            return $preferred;
        }

        usort($candidates, static function ($a, $b) {
            return strcmp($b, $a);
        });

        return $candidates[0];
    }

    private function selectPreferredBinary(array $paths, ?string $enginePreference = null): ?string
    {
        if ($enginePreference === 'mysql') {
            foreach ($paths as $path) {
                $normalized = str_replace('\\', '/', strtolower($path));
                if (strpos($normalized, '/wamp64/bin/mysql/') !== false) {
                    return $path;
                }
            }
        }

        if ($enginePreference === 'mariadb') {
            foreach ($paths as $path) {
                $normalized = str_replace('\\', '/', strtolower($path));
                if (strpos($normalized, '/wamp64/bin/mariadb/') !== false) {
                    return $path;
                }
            }
        }

        foreach ($paths as $path) {
            $normalized = str_replace('\\', '/', strtolower($path));
            if (strpos($normalized, '/wamp64/bin/mariadb/') !== false) {
                return $path;
            }
        }

        return null;
    }

    private function escapeArgValue(string $value): string
    {
        return str_replace(['"', "'", ' '], ['', '', ''], $value);
    }
}

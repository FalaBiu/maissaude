<?php

class MetricsService
{
    public function collect(PDO $pdo, string $targetLabel): array
    {
        $now = date('Y-m-d H:i:s');

        $schema = (string)$this->fetchValue($pdo, 'SELECT DATABASE()');
        $serverVersion = (string)$this->fetchValue($pdo, "SHOW VARIABLES LIKE 'version'", true);
        $serverComment = (string)$this->fetchValue($pdo, "SHOW VARIABLES LIKE 'version_comment'", true);

        $status = $this->fetchStatusMap($pdo);
        $variables = $this->fetchVariableMap($pdo);

        $uptime = (int)($status['Uptime'] ?? 0);
        $questions = (int)($status['Questions'] ?? 0);
        $queries = (int)($status['Queries'] ?? 0);

        $qps = $uptime > 0 ? round($questions / $uptime, 2) : 0.0;
        $queryRate = $uptime > 0 ? round($queries / $uptime, 2) : 0.0;

        $dbSize = $this->fetchDbSize($pdo, $schema);
        $topTables = $this->fetchTopTables($pdo, $schema);
        $processes = $this->fetchProcessSummary($pdo);
        $memory = $this->buildMemoryView($variables, $status);
        $innodb = $this->buildInnoDbView($status);
        $loggedUsers = $this->estimateLoggedUsers($pdo, $schema);

        return [
            'ok' => true,
            'target' => $targetLabel,
            'captured_at' => $now,
            'server' => [
                'schema' => $schema,
                'version' => trim($serverVersion . ' ' . $serverComment),
                'uptime_seconds' => $uptime,
                'uptime_human' => $this->humanDuration($uptime),
            ],
            'workload' => [
                'threads_connected' => (int)($status['Threads_connected'] ?? 0),
                'threads_running' => (int)($status['Threads_running'] ?? 0),
                'max_used_connections' => (int)($status['Max_used_connections'] ?? 0),
                'max_connections' => (int)($variables['max_connections'] ?? 0),
                'questions' => $questions,
                'queries' => $queries,
                'qps' => $qps,
                'query_rate' => $queryRate,
                'slow_queries' => (int)($status['Slow_queries'] ?? 0),
                'aborted_connects' => (int)($status['Aborted_connects'] ?? 0),
                'aborted_clients' => (int)($status['Aborted_clients'] ?? 0),
                'bytes_received' => (int)($status['Bytes_received'] ?? 0),
                'bytes_sent' => (int)($status['Bytes_sent'] ?? 0),
            ],
            'database_size' => $dbSize,
            'top_tables' => $topTables,
            'processlist' => $processes,
            'memory' => $memory,
            'innodb' => $innodb,
            'app_users_online' => $loggedUsers,
        ];
    }

    private function fetchStatusMap(PDO $pdo): array
    {
        $rows = $pdo->query('SHOW GLOBAL STATUS')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['Variable_name']] = $row['Value'];
        }
        return $map;
    }

    private function fetchVariableMap(PDO $pdo): array
    {
        $rows = $pdo->query('SHOW GLOBAL VARIABLES')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['Variable_name']] = $row['Value'];
        }
        return $map;
    }

    private function fetchDbSize(PDO $pdo, string $schema): array
    {
        $stmt = $pdo->prepare("SELECT
            COUNT(*) AS table_count,
            IFNULL(SUM(TABLE_ROWS), 0) AS estimated_rows,
            IFNULL(SUM(DATA_LENGTH), 0) AS data_bytes,
            IFNULL(SUM(INDEX_LENGTH), 0) AS index_bytes,
            IFNULL(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS total_bytes
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?");
        $stmt->execute([$schema]);
        $row = $stmt->fetch();

        return [
            'table_count' => (int)($row['table_count'] ?? 0),
            'estimated_rows' => (int)($row['estimated_rows'] ?? 0),
            'data_bytes' => (int)($row['data_bytes'] ?? 0),
            'index_bytes' => (int)($row['index_bytes'] ?? 0),
            'total_bytes' => (int)($row['total_bytes'] ?? 0),
        ];
    }

    private function fetchTopTables(PDO $pdo, string $schema): array
    {
        $stmt = $pdo->prepare("SELECT TABLE_NAME,
            IFNULL(TABLE_ROWS, 0) AS TABLE_ROWS,
            IFNULL(DATA_LENGTH + INDEX_LENGTH, 0) AS TOTAL_BYTES
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
            ORDER BY TOTAL_BYTES DESC
            LIMIT 10");
        $stmt->execute([$schema]);
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'table' => $row['TABLE_NAME'],
                'rows' => (int)$row['TABLE_ROWS'],
                'total_bytes' => (int)$row['TOTAL_BYTES'],
            ];
        }
        return $out;
    }

    private function fetchProcessSummary(PDO $pdo): array
    {
        try {
            $rows = $pdo->query('SHOW FULL PROCESSLIST')->fetchAll();
        } catch (Throwable $e) {
            return [
                'available' => false,
                'error' => $e->getMessage(),
                'total' => 0,
                'running' => 0,
                'sleeping' => 0,
                'long_running' => [],
            ];
        }

        $total = count($rows);
        $running = 0;
        $sleeping = 0;
        $long = [];

        foreach ($rows as $row) {
            $command = strtoupper((string)($row['Command'] ?? ''));
            $time = (int)($row['Time'] ?? 0);
            if ($command === 'SLEEP') {
                $sleeping++;
            } else {
                $running++;
            }

            if ($time >= 30) {
                $long[] = [
                    'id' => (int)($row['Id'] ?? 0),
                    'user' => $row['User'] ?? '',
                    'db' => $row['db'] ?? '',
                    'command' => $row['Command'] ?? '',
                    'time' => $time,
                    'state' => $row['State'] ?? '',
                    'info' => mb_substr((string)($row['Info'] ?? ''), 0, 180),
                ];
            }
        }

        usort($long, static function ($a, $b) {
            return $b['time'] <=> $a['time'];
        });

        return [
            'available' => true,
            'total' => $total,
            'running' => $running,
            'sleeping' => $sleeping,
            'long_running' => array_slice($long, 0, 10),
        ];
    }

    private function buildMemoryView(array $variables, array $status): array
    {
        $innodbPool = (int)($variables['innodb_buffer_pool_size'] ?? 0);
        $keyBuffer = (int)($variables['key_buffer_size'] ?? 0);
        $tmpTable = (int)($variables['tmp_table_size'] ?? 0);
        $maxHeap = (int)($variables['max_heap_table_size'] ?? 0);
        $sortBuffer = (int)($variables['sort_buffer_size'] ?? 0);
        $joinBuffer = (int)($variables['join_buffer_size'] ?? 0);
        $readBuffer = (int)($variables['read_buffer_size'] ?? 0);
        $readRndBuffer = (int)($variables['read_rnd_buffer_size'] ?? 0);
        $threadStack = (int)($variables['thread_stack'] ?? 0);

        $configuredTotal = $innodbPool + $keyBuffer + $tmpTable + $maxHeap + $sortBuffer + $joinBuffer + $readBuffer + $readRndBuffer + $threadStack;

        return [
            'configured_memory_bytes' => $configuredTotal,
            'innodb_buffer_pool_size' => $innodbPool,
            'key_buffer_size' => $keyBuffer,
            'tmp_table_size' => $tmpTable,
            'max_heap_table_size' => $maxHeap,
            'thread_cache_size' => (int)($variables['thread_cache_size'] ?? 0),
            'created_tmp_disk_tables' => (int)($status['Created_tmp_disk_tables'] ?? 0),
            'created_tmp_tables' => (int)($status['Created_tmp_tables'] ?? 0),
        ];
    }

    private function buildInnoDbView(array $status): array
    {
        $reads = (float)($status['Innodb_buffer_pool_read_requests'] ?? 0);
        $diskReads = (float)($status['Innodb_buffer_pool_reads'] ?? 0);
        $hitRatio = $reads > 0 ? (1 - ($diskReads / $reads)) * 100 : 0;

        return [
            'buffer_pool_read_requests' => (int)$reads,
            'buffer_pool_reads' => (int)$diskReads,
            'buffer_pool_hit_ratio' => round($hitRatio, 2),
            'rows_inserted' => (int)($status['Innodb_rows_inserted'] ?? 0),
            'rows_updated' => (int)($status['Innodb_rows_updated'] ?? 0),
            'rows_deleted' => (int)($status['Innodb_rows_deleted'] ?? 0),
            'rows_read' => (int)($status['Innodb_rows_read'] ?? 0),
        ];
    }

    private function estimateLoggedUsers(PDO $pdo, string $schema): array
    {
        $tables = [
            ['table' => 'USUARIO', 'column' => 'DT_ULTIMO_ACESSO', 'user_col' => 'CD_USUARIO'],
            ['table' => 'USUARIO', 'column' => 'ULTIMO_ACESSO', 'user_col' => 'CD_USUARIO'],
            ['table' => 'USUARIO', 'column' => 'DT_LOGIN', 'user_col' => 'CD_USUARIO'],
            ['table' => 'USUARIO', 'column' => 'ONLINE', 'user_col' => 'CD_USUARIO'],
            ['table' => 'USUARIO', 'column' => 'ATIVO', 'user_col' => 'CD_USUARIO'],
        ];

        foreach ($tables as $candidate) {
            if (!$this->columnExists($pdo, $schema, $candidate['table'], $candidate['column'])) {
                continue;
            }

            if (in_array($candidate['column'], ['ONLINE', 'ATIVO'], true)) {
                $sql = sprintf(
                    "SELECT COUNT(*) FROM %s WHERE %s IN ('S','1','Y','T')",
                    $candidate['table'],
                    $candidate['column']
                );
                $count = (int)$this->fetchValue($pdo, $sql);
                return [
                    'available' => true,
                    'count' => $count,
                    'method' => $candidate['table'] . '.' . $candidate['column'],
                    'note' => 'Estimado por flag de status do usuario.',
                ];
            }

            $sql = sprintf(
                "SELECT COUNT(DISTINCT %s) FROM %s WHERE %s >= (NOW() - INTERVAL 30 MINUTE)",
                $candidate['user_col'],
                $candidate['table'],
                $candidate['column']
            );
            $count = (int)$this->fetchValue($pdo, $sql);
            return [
                'available' => true,
                'count' => $count,
                'method' => $candidate['table'] . '.' . $candidate['column'],
                'note' => 'Estimado por atividade nos ultimos 30 minutos.',
            ];
        }

        return [
            'available' => false,
            'count' => null,
            'method' => null,
            'note' => 'Nao foi encontrada tabela/coluna padrao para usuarios online.',
        ];
    }

    private function columnExists(PDO $pdo, string $schema, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$schema, $table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function fetchValue(PDO $pdo, string $sql, bool $isShowLike = false)
    {
        if ($isShowLike) {
            $row = $pdo->query($sql)->fetch();
            return $row['Value'] ?? null;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    private function humanDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0s';
        }

        $days = intdiv($seconds, 86400);
        $seconds %= 86400;
        $hours = intdiv($seconds, 3600);
        $seconds %= 3600;
        $minutes = intdiv($seconds, 60);
        $seconds %= 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . 'd';
        }
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . 'm';
        }
        if ($seconds > 0 && count($parts) < 3) {
            $parts[] = $seconds . 's';
        }

        return implode(' ', $parts);
    }
}

<?php

class DatabaseManager
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getConnection(string $target, bool $readOnly = false): PDO
    {
        if (!isset($this->config['databases'][$target])) {
            throw new InvalidArgumentException('Ambiente invalido: ' . $target);
        }

        $db = $this->config['databases'][$target];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $db['host'],
            (int)$db['port'],
            $db['dbname']
        );

        $pdo = new PDO($dsn, $db['username'], $db['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        if ($readOnly) {
            try {
                $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            } catch (Throwable $e) {
                throw new RuntimeException('Nao foi possivel abrir conexao somente leitura: ' . $e->getMessage());
            }
        }

        return $pdo;
    }

    public function getDbConfig(string $target): array
    {
        if (!isset($this->config['databases'][$target])) {
            throw new InvalidArgumentException('Ambiente invalido: ' . $target);
        }
        return $this->config['databases'][$target];
    }

    public function getLabel(string $target): string
    {
        return $this->config['databases'][$target]['label'] ?? strtoupper($target);
    }
}

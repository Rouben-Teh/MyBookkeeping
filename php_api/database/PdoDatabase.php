<?php

require_once __DIR__ . '/DatabaseConnection.php';

final class PdoDatabase implements DatabaseConnection
{
    private PDO $pdo;
    private string $driverName;

    public function __construct(PDO $pdo, string $driverName)
    {
        $this->pdo = $pdo;
        $this->driverName = $driverName;
    }

    public function prepare(string $sql): PDOStatement|false
    {
        return $this->pdo->prepare($sql);
    }

    public function query(string $sql): PDOStatement|false
    {
        return $this->pdo->query($sql);
    }

    public function exec(string $sql): int|false
    {
        return $this->pdo->exec($sql);
    }

    public function insertReturningId(string $sql, array $parameters): string
    {
        if ($this->driverName === 'pgsql') {
            $statement = $this->pdo->prepare(rtrim($sql, " \t\n\r\0\x0B;") . ' RETURNING id');
            $statement->execute($parameters);
            $id = $statement->fetchColumn();

            if ($id === false) {
                throw new RuntimeException('Insert completed without returning an id.');
            }

            return (string)$id;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (string)$this->pdo->lastInsertId();
    }

    public function dateExpression(string $column): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column)) {
            throw new InvalidArgumentException('Invalid SQL column name.');
        }

        return $this->driverName === 'pgsql'
            ? 'CAST(' . $column . ' AS DATE)'
            : 'DATE(' . $column . ')';
    }

    public function driver(): string
    {
        return $this->driverName;
    }
}

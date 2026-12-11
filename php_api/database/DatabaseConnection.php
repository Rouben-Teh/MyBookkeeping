<?php

interface DatabaseConnection
{
    public function prepare(string $sql): PDOStatement|false;

    public function query(string $sql): PDOStatement|false;

    public function exec(string $sql): int|false;

    public function insertReturningId(string $sql, array $parameters): string;

    public function dateExpression(string $column): string;

    public function driver(): string;
}

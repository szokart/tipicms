<?php

declare(strict_types=1);

// Zaślepki klas legacy dla testów newslettera. Ładowane tylko w osobnym procesie.

class Db
{
    /** @var array<string, mixed>|false */
    public static array|false $row = false;

    /** @var list<array{0: string, 1: string}> */
    public static array $writes = [];

    /** @param array<mixed> $params */
    public static function query(string $sql, array $params = []): bool
    {
        if (preg_match('/^\s*(INSERT|UPDATE|DELETE)/i', $sql, $match) === 1) {
            self::$writes[] = [strtolower($match[1]), $sql];
        }
        return true;
    }

    public static function select(string $table, mixed ...$args): string
    {
        return $table;
    }

    /** @return array<string, mixed>|false */
    public static function fetch(mixed $result): array|false
    {
        return $result === 'newsletter_subscribers' ? self::$row : false;
    }

    /** @return list<array<string, mixed>> */
    public static function fetchAll(mixed $result): array
    {
        return [];
    }

    /** @param array<string, mixed> $data */
    public static function insert(string $table, array $data): bool
    {
        self::$writes[] = ['insert', $table];
        return true;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     */
    public static function update(string $table, array $data, array $where): bool
    {
        self::$writes[] = ['update', $table];
        return true;
    }

    public static function lastInsertId(): string
    {
        return '1';
    }
}

class Tipi
{
    public const MSG_ERROR = 0;
    public const MSG_SUCCESS = 2;

    /** @var list<array{0: string, 1: int}> */
    public static array $messages = [];

    public static function setMsg(string $message, int $type = self::MSG_SUCCESS): void
    {
        self::$messages[] = [$message, $type];
    }
}

class Wind
{
    public static function getInfo(string $name): ?string
    {
        return null;
    }

    /** @param array<string, mixed> $mail */
    public static function sendMail(array $mail): bool
    {
        return true;
    }
}

class logger
{
    public static function addEvent(int $level, string $file, int $line, string $message): void
    {
    }
}

class Keyform
{
    /** @param array<string, mixed>|null $post */
    public static function validateKey(?array $post = null): bool
    {
        return ($post['keyform'] ?? '') === 'ok';
    }
}

class Text
{
}

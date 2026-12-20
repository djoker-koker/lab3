<?php
declare(strict_types=1);

/** Хранит данные PHP-сессии в MySQL, а не в файлах контейнера. */
final class DatabaseSessionHandler implements SessionHandlerInterface
{
    private int $lifetime;

    public function __construct(int $lifetime = 2592000)
    {
        $this->lifetime = $lifetime;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $stmt = db()->prepare('SELECT session_data FROM php_sessions WHERE session_id = ? AND expires_at > UNIX_TIMESTAMP() LIMIT 1');
        $stmt->execute([$id]);
        $data = $stmt->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    public function write(string $id, string $data): bool
    {
        $stmt = db()->prepare(
            'INSERT INTO php_sessions (session_id, session_data, expires_at, last_activity)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE session_data = VALUES(session_data), expires_at = VALUES(expires_at), last_activity = NOW()'
        );
        return $stmt->execute([$id, $data, time() + $this->lifetime]);
    }

    public function destroy(string $id): bool
    {
        $stmt = db()->prepare('DELETE FROM php_sessions WHERE session_id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = db()->prepare('DELETE FROM php_sessions WHERE expires_at < ?');
        $stmt->execute([time()]);
        return $stmt->rowCount();
    }
}

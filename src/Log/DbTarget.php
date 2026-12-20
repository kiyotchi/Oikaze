<?php

declare(strict_types=1);

namespace Oikaze\Log;

/**
 * Database target: appends log entries to a `log` table (M28). The table is
 * created lazily by ensureTable(); on any DB failure the entry degrades to
 * error_log() so logging itself never breaks the request.
 */
final class DbTarget implements TargetInterface
{
    public ?\Oikaze\Db\Connection $connection = null;

    public string $table = 'log';

    /** @var list<string>|null null = every level */
    public ?array $levels = null;

    /** @var list<string> categories to skip */
    public array $except = [];

    /**
     * @param array<string, mixed> $config property overrides (levels/except/connection/table)
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $name => $value) {
            if (is_string($name) && property_exists($this, $name)) {
                $property = new \ReflectionProperty($this, $name);
                if (!$property->isReadOnly()) {
                    $property->setValue($this, $value);
                }
            }
        }
    }

    /**
     * Level whitelist + category blacklist filter.
     */
    public function accepts(string $level, string $category): bool
    {
        if ($this->levels !== null
            && !in_array(strtolower($level), array_map('strtolower', $this->levels), true)) {
            return false;
        }
        if (in_array($category, $this->except, true)) {
            return false;
        }

        return true;
    }

    public function collect(string $level, string $category, string $message, array $context): void
    {
        if (!$this->accepts($level, $category)) {
            return;
        }

        $connection = $this->connection;
        if ($connection === null) {
            \error_log("[log] no connection for DbTarget: $message");

            return;
        }

        try {
            $connection->createCommand()
                ->setSql('INSERT INTO ' . $connection->quoteTableName($this->table)
                    . ' (level, category, message, context, created_at)'
                    . ' VALUES (:level, :category, :message, :context, :createdAt)')
                ->bindValues([
                    'level' => $level,
                    'category' => $category,
                    'message' => $message,
                    'context' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'createdAt' => time(),
                ])
                ->execute();
        } catch (\Throwable $e) {
            \error_log('[log] DbTarget insert failed: ' . $e->getMessage() . ' — ' . $message);
        }
    }

    /** Creates the log table when it does not exist (run once at boot). */
    public function ensureTable(): void
    {
        $connection = $this->connection ?? throw new \Oikaze\Base\InvalidConfigException(
            'DbTarget requires a connection; pass it to the constructor.',
        );

        if (in_array($this->table, $connection->getSchema()->getTableNames(), true)) {
            return;
        }

        (new \Oikaze\Db\SchemaBuilder($connection))->createTable($this->table, [
            'level' => new \Oikaze\Db\Column('string', length: 20, notNull: true),
            'category' => new \Oikaze\Db\Column('string', length: 100, notNull: true),
            'message' => new \Oikaze\Db\Column('text'),
            'context' => new \Oikaze\Db\Column('text'),
            'created_at' => new \Oikaze\Db\Column('integer'),
        ]);
        (new \Oikaze\Db\SchemaBuilder($connection))->createIndex('idx_log_category', $this->table, ['category']);
    }
}

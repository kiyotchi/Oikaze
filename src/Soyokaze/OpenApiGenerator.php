<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\TemplateLoader;

/**
 * Produces an OpenAPI 3.1 YAML description for a generated REST API.
 */
final class OpenApiGenerator
{
    public function __construct(
        private readonly Connection $connection,
        /** URL prefix under which the API controller is mounted, e.g. "/api/v1" */
        public string $apiPrefix = '/api/v1',
        ?TemplateLoader $loader = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    private TemplateLoader $loader;

    /**
     * @param class-string $modelClass
     */
    public function generate(string $modelClass): string
    {
        $table = $modelClass::tableName();
        $schema = $this->connection->getSchema()->getTableSchema($table)
            ?? throw new \Oikaze\Base\NotFoundException("Table \"$table\" does not exist.");

        $singular = Inflector::modelClass($table);
        $plural = Inflector::camel2id(Inflector::pluralize($singular));
        $pk = (string) ($schema->primaryKey[0] ?? 'id');

        $properties = [];
        $required = [];
        foreach ($schema->columns as $column) {
            $type = match ($column->phpType) {
                'integer' => 'integer',
                'float' => 'number',
                'boolean' => 'boolean',
                default => 'string',
            };
            $properties[] = "            {$column->name}:\n                type: {$type}";
            if (!$column->isNullable && $column->defaultValue === null && !$column->isPrimaryKey) {
                $required[] = $column->name;
            }
        }
        $props = implode("\n", $properties);
        $reqList = implode(', ', array_map(static fn (string $r): string => "'{$r}'", $required));

        $yaml = $this->loader->render('api', 'openapi', [
            '%SINGULAR%' => $singular,
            '%PLURAL%' => $plural,
            '%BASE%' => rtrim($this->apiPrefix, '/'),
            '%PROPS%' => implode("\n", $properties),
            '%REQUIRED%' => $reqList,
        ]);

        return $yaml . "\n";
    }
}

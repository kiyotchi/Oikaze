<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

use Oikaze\Base\Inflector;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\Connection;
use Oikaze\Soyokaze\GeneratedCode;
use Oikaze\Soyokaze\TemplateLoader;
use Oikaze\Web\RestController;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Generates a REST API stack for an existing ActiveRecord model:
 * controller (JSON + REST verbs), output resource whitelist, and
 * OpenAPI 3.1 spec + docs endpoint.
 */
final class ApiGenerator
{
    use GeneratedCode;

    private TemplateLoader $loader;

    public function __construct(
        private readonly Connection $connection,
        public string $controllersDir = 'app/controllers/api',
        public string $documentDir = 'app/docs',
        public string $controllerNamespace = 'app\\controllers\\api',
        public string $apiPrefix = '/api/v1',
        /** expose security-sensitive columns in the generated FIELDS whitelist */
        public bool $allFields = false,
        /** emit the generated API WITHOUT the fail-closed auth guard (--no-auth) */
        public bool $noAuth = false,
        ?TemplateLoader $loader = null,
    ) {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * @param class-string<ActiveRecord> $modelClass
     * @return list<GeneratedFile>
     */
    public function generate(string $modelClass): array
    {
        if (!class_exists($modelClass) || !is_subclass_of($modelClass, ActiveRecord::class)) {
            throw new \Oikaze\Base\InvalidConfigException("Model \"$modelClass\" is not a loadable ActiveRecord subclass.");
        }

        $reflection = new \ReflectionClass($modelClass);
        $file = $reflection->getFileName();
        \assert(is_string($file));
        $modelDir = dirname($file);
        $modelNs = $reflection->getNamespaceName();

        $table = $modelClass::tableName();
        $schema = $this->connection->getSchema()->getTableSchema($table)
            ?? throw new \Oikaze\Base\NotFoundException("Table \"$table\" does not exist.");

        $singular = Inflector::modelClass($table);
        $controllerClass = Inflector::id2Pascal(Inflector::pluralize($singular));
        $plural = Inflector::camel2id(Inflector::pluralize($singular));
        $pk = (string) ($schema->primaryKey[0] ?? 'id');
        $resourceClass = self::resourceClassName($modelClass);
        $visible = array_keys($schema->columns);
        // never ship password hashes / token secrets unless explicitly requested
        if (!$this->allFields) {
            $visible = array_values(array_filter(
                $visible,
                static fn (string $name): bool => !in_array(strtolower($name), ModelGenerator::SENSITIVE_COLUMNS, true),
            ));
        }
        $docDir = rtrim($this->documentDir, '/');

        $controller = $this->loader->render('api', 'controller', [
            '%API_NS%' => $this->controllerNamespace,
            '%CONTROLLER_CLASS%' => $controllerClass,
            '%SINGULAR%' => $singular,
            '%PLURAL%' => $plural,
            '%PREFIX%' => rtrim($this->apiPrefix, '/'),
            '%MODEL%' => $modelClass,
            '%RES%' => $resourceClass,
            '%PK%' => $pk,
            '%AUTH_REQUIRED%' => $this->noAuth ? 'false' : 'true',
        ]);

        $docsController = $this->loader->render('api', 'docs', [
            '%API_NS%' => $this->controllerNamespace,
            '%PREFIX%' => rtrim($this->apiPrefix, '/'),
            '%SPEC_PATH%' => $docDir . '/openapi.yaml',
        ]);

        $yaml = (new OpenApiGenerator($this->connection, $this->apiPrefix))->generate($modelClass);

        $resource = self::header()
            . "declare(strict_types=1);\n\n"
            . "namespace {$this->controllerNamespace};\n\n"
            . "use \\{$modelClass};\n\n"
            . "/** Output whitelisting for {$modelClass} REST responses. */\n"
            . "final class {$resourceClass}\n"
            . "{\n"
            . "    /** @var list<string> whitelisted attributes */\n"
            . "    public const FIELDS = " . var_export($visible, true) . ";\n\n"
            . "    /** @return array<string, mixed> */\n"
            . "    public static function toArray(\Oikaze\Db\ActiveRecord \$item): array\n"
            . "    {\n"
            . "        \$data = [];\n"
            . "        foreach (self::FIELDS as \$field) {\n"
            . "            \$data[\$field] = \$item->getAttributeValue(\$field);\n"
            . "        }\n\n"
            . "        return \$data;\n"
            . "    }\n"
            . "}\n";

        return [
            new GeneratedFile($this->controllersDir . '/' . $controllerClass . 'Controller.php', $controller),
            new GeneratedFile($this->controllersDir . '/DocsController.php', $docsController),
            new GeneratedFile($this->controllersDir . '/' . $resourceClass . '.php', $resource),
            new GeneratedFile($docDir . '/openapi.yaml', $yaml),
        ];
    }

    private static function resourceClassName(string $modelClass): string
    {
        return Inflector::modelClass($modelClass::tableName()) . 'Resource';
    }
}

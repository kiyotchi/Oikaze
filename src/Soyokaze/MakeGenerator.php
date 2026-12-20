<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

/**
 * `soyokaze seed|job|middleware|command`: small class skeletons (M40, DB-less).
 *
 *   $out = (new MakeGenerator())->generate('job', ['name' => 'welcome', 'out' => 'app']);
 *
 * Types:
 *   seed       → {out}/seeds/{Name}Seeder.php               (Oikaze\Db\Seeder)
 *   job        → {out}/jobs/{Name}Job.php                   (JobInterface, --queue)
 *   middleware → {out}/middleware/{Name}Middleware.php      (PSR-15)
 *   command    → {out}/commands/{Name}Command.php           (Console\Command)
 */
final class MakeGenerator
{
    private TemplateLoader $loader;

    private const TYPES = ['seed', 'job', 'middleware', 'command'];

    public function __construct(?TemplateLoader $loader = null)
    {
        $this->loader = $loader ?? TemplateLoader::default();
    }

    /**
     * @param array<string, mixed> $options name / namespace / out / queue
     * @return list<GeneratedFile>
     */
    public function generate(string $type, array $options = []): array
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \Oikaze\Base\InvalidConfigException(
                "Unknown make type \"$type\" (use seed, job, middleware or command).",
            );
        }

        $name = trim((string) ($options['name'] ?? ''));
        // demo-widgets / 'Demo Widgets' / demoWidgets → DemoWidgets
        $pascal = str_replace(' ', '', ucwords(
            strtolower(preg_replace('/[^A-Za-z0-9]+/', ' ', $name) ?? $name),
        ));
        if ($pascal === '' || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $pascal)) {
            throw new \Oikaze\Base\InvalidConfigException("soyokaze $type requires a --name= made of letters/digits/dashes.");
        }
        $sanitized = lcfirst($pascal);

        $out = rtrim((string) ($options['out'] ?? 'app'), '/');
        $namespace = (string) ($options['namespace'] ?? 'App');

        return match ($type) {
            'seed' => array_values(array_filter([
                is_file($out . '/seeds/DatabaseSeeder.php')
                    ? null
                    : new GeneratedFile($out . '/seeds/DatabaseSeeder.php', $this->loader->render('seed', 'database-seeder', [
                        '%NS%' => $namespace . '\\seeds',
                        '%CLASS%' => 'DatabaseSeeder',
                    ])),
                new GeneratedFile($out . '/seeds/' . $pascal . 'Seeder.php', $this->loader->render('seed', 'seeder', [
                    '%NS%' => $namespace . '\\seeds',
                    '%CLASS%' => $pascal . 'Seeder',
                    '%NAME%' => $pascal,
                    '%NAME_LOWER%' => strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $pascal) ?? $pascal),
                ])),
            ])),
            'job' => [new GeneratedFile($out . '/jobs/' . $pascal . 'Job.php', $this->loader->render('job', 'job', [
                '%NS%' => $namespace . '\\jobs',
                '%CLASS%' => $pascal . 'Job',
                '%QUEUE%' => (string) ($options['queue'] ?? 'default'),
            ]))],
            'middleware' => [new GeneratedFile($out . '/middleware/' . $pascal . 'Middleware.php', $this->loader->render('middleware', 'middleware', [
                '%NS%' => $namespace . '\\middleware',
                '%CLASS%' => $pascal . 'Middleware',
            ]))],
            default => [new GeneratedFile($out . '/commands/' . $pascal . 'Command.php', $this->loader->render('command', 'command', [
                '%NS%' => $namespace . '\\commands',
                '%CLASS%' => $pascal . 'Command',
                '%NAME%' => strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $sanitized) ?? $sanitized),
            ]))],
        };
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\I18N;
use Oikaze\Console\Application as ConsoleApplication;
use Oikaze\Db\ColumnSchema;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Db\TableSchema;
use Oikaze\Soyokaze\CrudGenerator;
use Oikaze\Soyokaze\GeneratorHub;
use Oikaze\Soyokaze\ModelGenerator;
use Oikaze\Tests\Support\Models\CustomBaseModel;
use PHPUnit\Framework\TestCase;

/**
 * M14: generator option toggles — --i18n / --base-class / --labels-from-comments /
 * --no-relations / --no-date-filter, plus the lightweight t() runtime.
 */
final class GeneratorOptionsTest extends TestCase
{
    private Connection $db;

    private string $tmpDir;

    private string $namespace;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m14-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->db = new Connection(['dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
        \Oikaze\Db\ActiveRecord::setDb($this->db);

        $hash = 'opt' . bin2hex(random_bytes(4));
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-opts-' . $hash;
        $this->namespace = "Oikaze\\Tests\\Generated\\{$hash}";
    }

    protected function tearDown(): void
    {
        I18N::reset();
        \Oikaze\Support\Env::reset();

        if (is_dir($this->tmpDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tmpDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            ) as $item) {
                $item->isDir() ? @rmdir((string) $item) : @unlink((string) $item);
            }
            @rmdir($this->tmpDir);
        }
    }

    // ---- runtime t() --------------------------------------------------------

    public function testTranslationFunctionReturnsMessageAndSubstitutesParams(): void
    {
        self::assertSame('name', \Oikaze\Base\t('app', 'name'));
        self::assertSame('Hello Oikaze', \Oikaze\Base\t('app', 'Hello {name}', ['name' => 'Oikaze']));
    }

    public function testTranslationUsesAppCatalogAndFallsBackToEnglishThenKey(): void
    {
        $dir = $this->tmpDir . '/messages';
        mkdir($dir, 0777, true);
        file_put_contents($dir . '/ja.php', "<?php return ['app' => ['name' => '名前', 'only_ja' => '日本語のみ']];");
        file_put_contents($dir . '/en.php', "<?php return ['app' => ['name' => 'Name', 'only_en' => 'English only']];");
        I18N::reset();
        I18N::$appMessagesDir = $dir;

        self::assertSame('名前', \Oikaze\Base\t('app', 'name', [], 'ja'));
        self::assertSame('Name', \Oikaze\Base\t('app', 'name', [], 'en'));
        // ja 未翻訳 → en フォールバック
        self::assertSame('English only', \Oikaze\Base\t('app', 'only_en', [], 'ja'));
        // どこにも無い → キーをそのまま返す
        self::assertSame('missing.key', \Oikaze\Base\t('app', 'missing.key', [], 'ja'));
        // パラメータ置換
        self::assertSame('ようこそ 太郎', I18N::translate('app', 'ようこそ {who}', ['who' => '太郎'], 'ja'));
    }

    // ---- --i18n / --base-class / --labels-from-comments --------------------

    public function testModelGeneratorWithI18nEmitsTFunctionCalls(): void
    {
        $generator = new ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
            i18n: true,
        );

        $file = $generator->generate('users');
        self::assertStringContainsString("\\Oikaze\\Base\\t('app', 'name')", $file->content);
        self::assertStringContainsString("\\Oikaze\\Base\\t('app', 'email')", $file->content);
        self::assertTrue($file->write());

        require_once $file->path;
        $class = $this->namespace . '\\models\\User';
        $labels = (new $class())->attributeLabels();
        self::assertSame('name', $labels['name']);
    }

    public function testModelGeneratorBaseClassOption(): void
    {
        $generator = new ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
            baseClass: '\\' . CustomBaseModel::class,
        );
        $file = $generator->generate('messages');
        self::assertStringContainsString('use ' . CustomBaseModel::class . ';', $file->content);
        self::assertStringContainsString('class Message extends CustomBaseModel', $file->content);

        $file->write();
        require_once $file->path;
        $class = $this->namespace . '\\models\\Message';
        self::assertTrue(is_subclass_of($class, CustomBaseModel::class));
        $instance = new $class();
        self::assertSame('custom-base', $instance->marker());
    }

    public function testModelGeneratorShortBaseClassResolvesToModelNamespace(): void
    {
        $generator = new ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
            baseClass: 'BaseModel',
        );
        $file = $generator->generate('messages');

        self::assertStringContainsString('use ' . $this->namespace . '\\models\\BaseModel;', $file->content);
        self::assertStringContainsString('class Message extends BaseModel', $file->content);
    }

    public function testModelGeneratorRejectsInvalidBaseClass(): void
    {
        $generator = new ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models', baseClass: 'Bad Class;');

        $this->expectException(\InvalidArgumentException::class);
        $generator->generate('messages');
    }

    public function testLabelsFromCommentsToggleAndI18nCombinations(): void
    {
        $schema = new TableSchema('items', [
            'id' => new ColumnSchema('id', 'INTEGER', 'integer', isPrimaryKey: true, isNullable: false),
            'name' => new ColumnSchema('name', 'VARCHAR(100)', 'string', comment: '名称'),
        ], ['id']);

        $default = new ModelGenerator($this->db, 'app\\models', $this->tmpDir);
        $labels = $default->labelsCode($schema);
        self::assertStringContainsString("'name' => '名称'", $labels);

        $noComments = new ModelGenerator($this->db, 'app\\models', $this->tmpDir, labelsFromComments: false);
        $labelsNoComments = $noComments->labelsCode($schema);
        self::assertStringContainsString("'name' => 'name'", $labelsNoComments);
        self::assertStringNotContainsString('名称', $labelsNoComments);

        $i18n = new ModelGenerator($this->db, 'app\\models', $this->tmpDir, i18n: true);
        $labelsI18n = $i18n->labelsCode($schema);
        self::assertStringContainsString("'name' => \\Oikaze\\Base\\t('app', '名称')", $labelsI18n);

        $i18nNoComments = new ModelGenerator($this->db, 'app\\models', $this->tmpDir, i18n: true, labelsFromComments: false);
        $labelsI18nNoComments = $i18nNoComments->labelsCode($schema);
        self::assertStringContainsString("'name' => \\Oikaze\\Base\\t('app', 'name')", $labelsI18nNoComments);
    }

    // ---- --no-relations / --no-date-filter ---------------------------------

    public function testModelGeneratorNoRelationsSkipsRelationMethods(): void
    {
        $base = new ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models');
        $base->generate('comments')->write(true);
        $withRelations = $base->generate('users');
        self::assertStringContainsString('hasMany(', $withRelations->content);

        $withoutRelations = new ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
            withRelations: false,
        );
        $content = $withoutRelations->generate('users')->content;
        self::assertStringNotContainsString('hasMany(', $content);
        self::assertStringNotContainsString('belongsTo(', $content);
        self::assertStringNotContainsString('relation skipped', $content);
    }

    public function testCrudGeneratorNoDateFilterAndNoRelations(): void
    {
        // events has user_id (FK → users) and created_at DATETIME
        // (SQLite の Migration::dateTime() は TEXT になるため直接 DATETIME で作る)
        $this->db->getPdo()->exec(
            'CREATE TABLE events (id INTEGER PRIMARY KEY AUTOINCREMENT, ' .
            'user_id INTEGER NOT NULL REFERENCES users(id), ' .
            'title VARCHAR(100) NOT NULL, created_at DATETIME)',
        );

        $userFile = (new ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models'))
            ->generate('users');
        $userFile->write(true);
        require_once $userFile->path;

        $eventFile = (new ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models'))
            ->generate('events');
        $eventFile->write(true);
        require_once $eventFile->path;
        $eventClass = $this->namespace . '\\models\\Event';
        self::assertTrue(class_exists($eventClass));

        $default = new CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
        );
        $defaultFiles = [];
        foreach ($default->generate($eventClass) as $file) {
            $defaultFiles[$file->path] = $file->content;
        }
        $controller = self::fileContent($defaultFiles, '/controllers/EventsController.php');
        self::assertStringContainsString("'filter' => 'date-range'", $controller);
        // M71: リレーション列はドットパス('user.name')の value 文字列で出力される
        self::assertStringContainsString("'value' => 'user.name'", $controller);
        $search = self::fileContent($defaultFiles, '/EventSearch.php');
        self::assertStringContainsString('created_at_from', $search);
        $detailView = self::fileContent($defaultFiles, '/views/events/view.php');
        self::assertStringContainsString('<?php $related = $item?->user', $detailView);
        self::assertStringNotContainsString('\\$related', $detailView);

        $minimal = new CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers2',
            $this->tmpDir . '/views2',
            $this->namespace . '\\controllers',
            withRelations: false,
            dateFilter: false,
        );
        $minimalFiles = [];
        foreach ($minimal->generate($eventClass) as $file) {
            $minimalFiles[$file->path] = $file->content;
        }
        $controller2 = self::fileContent($minimalFiles, '/controllers2/EventsController.php');
        self::assertStringNotContainsString("'filter' => 'date-range'", $controller2);
        self::assertStringNotContainsString("'value' => 'user.name'", $controller2);
        self::assertStringContainsString("'format' => 'datetime'", $controller2);
        $search2 = self::fileContent($minimalFiles, '/EventSearch.php');
        self::assertStringNotContainsString('created_at_from', $search2);
    }

    /**
     * @param array<string, string> $files path => content
     */
    private static function fileContent(array $files, string $suffix): string
    {
        foreach ($files as $path => $content) {
            if (str_ends_with($path, $suffix)) {
                return $content;
            }
        }

        return '';
    }

    // ---- CLI / GeneratorHub wiring -----------------------------------------

    public function testCliSoyokazeModelPassesM14Options(): void
    {
        @mkdir($this->tmpDir, 0777, true);
        $config = $this->tmpDir . '/db.php';
        file_put_contents($config, '<?php return ' . var_export(['dsn' => $this->db->dsn], true) . ";\n");

        // 別プロセス不要: 設定ファイル経由で CLI コマンドを起動する
        $out = $this->tmpDir . '/cli';
        $console = new ConsoleApplication(
            ['soyokaze' => \Oikaze\Console\SoyokazeCommand::class],
            envPath: null,
        );
        ob_start();
        $exit = $console->run([
            'oikaze', 'soyokaze', 'model',
            '--table=users',
            '--out=' . $out,
            '--config=' . $config,
            '--i18n',
            '--base-class=Oikaze\\Tests\\Support\\Models\\CustomBaseModel',
            '--labels-from-comments=false',
            '--no-relations',
        ]);
        ob_end_clean();

        self::assertSame(0, $exit);
        $generated = (string) file_get_contents($out . '/models/User.php');
        self::assertStringContainsString('use Oikaze\\Tests\\Support\\Models\\CustomBaseModel;', $generated);
        self::assertStringContainsString('class User extends CustomBaseModel', $generated);
        self::assertStringContainsString("\\Oikaze\\Base\\t('app', 'name')", $generated);
        self::assertStringNotContainsString('hasMany(', $generated);
    }

    public function testGeneratorHubPassesM14Options(): void
    {
        $hub = new GeneratorHub($this->db);

        $files = $hub->dryRun('model', [
            'table' => 'users',
            'out' => $this->tmpDir . '/hub',
            'namespace' => 'App',
            'i18n' => 'true',
            'no-relations' => true,
        ]);

        self::assertCount(1, $files);
        self::assertStringContainsString("\\Oikaze\\Base\\t('app', 'name')", $files[0]->content);
        self::assertStringNotContainsString('hasMany(', $files[0]->content);
    }

    /** 監査修正: ジェネレータ入力(out/namespace)によるパストラバーサル・コード注入を拒否 */
    public function testGeneratorHubRejectsTraversalAndNamespaceInjection(): void
    {
        $hub = new GeneratorHub($this->db);

        // view 生成の controllerId に '..' を渡す → 拒否
        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        $hub->dryRun('view', ['controller' => '../..', 'action' => 'poc', 'out' => 'app']);
    }

    public function testGeneratorHubRejectsNamespaceInjection(): void
    {
        $hub = new GeneratorHub($this->db);

        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        $hub->dryRun('controller', ['name' => 'hello', 'out' => 'app', 'controller-namespace' => "App; // pwn"]);
    }

    public function testGeneratorHubRejectsOutTraversal(): void
    {
        $hub = new GeneratorHub($this->db);

        $this->expectException(\Oikaze\Base\InvalidConfigException::class);
        $hub->dryRun('view', ['controller' => 'site', 'action' => 'about', 'out' => '../evil']);
    }

    public function testCrudGeneratorI18nEmitsTranslationCallsAndRendersEnglish(): void
    {
        $modelFile = (new ModelGenerator($this->db, $this->namespace . '\\models', $this->tmpDir . '/models'))
            ->generate('messages');
        $modelFile->write(true);
        require_once $modelFile->path;
        $modelClass = $this->namespace . '\\models\\Message';

        $crud = new CrudGenerator(
            $this->db,
            $this->tmpDir . '/controllers',
            $this->tmpDir . '/views',
            $this->namespace . '\\controllers',
            i18n: true,
        );
        foreach ($crud->generate($modelClass) as $file) {
            $file->write(true);
            if (str_ends_with($file->path, 'Search.php') || str_ends_with($file->path, 'MessagesController.php')) {
                require_once $file->path;
            }
        }

        $controller = (string) file_get_contents($this->tmpDir . '/controllers/MessagesController.php');
        self::assertStringContainsString("\\Oikaze\\Base\\I18N::translate('app', 'crud.notFound')", $controller);

        $indexView = (string) file_get_contents($this->tmpDir . '/views/messages/index.php');
        self::assertStringContainsString("\\Oikaze\\Base\\I18N::translate('app', 'crud.index')", $indexView);

        $createView = (string) file_get_contents($this->tmpDir . '/views/messages/create.php');
        self::assertStringContainsString("\\Oikaze\\Base\\I18N::translate('app', 'crud.create')", $createView);
        self::assertStringContainsString("\\Oikaze\\Base\\I18N::translate('app', 'crud.save')", $createView);

        $editView = (string) file_get_contents($this->tmpDir . '/views/messages/edit.php');
        self::assertStringContainsString("\\Oikaze\\Base\\I18N::translate('app', 'crud.save')", $editView);

        $app = new \Oikaze\Web\Application(
            controllerNamespace: $this->namespace . '\\controllers',
            config: [
                'viewPath' => $this->tmpDir . '/views',
                'components' => [\Oikaze\Db\Connection::class => $this->db],
            ],
        );

        \Oikaze\Base\I18N::setLocale('en');
        $response = $app->handle(\Oikaze\Web\RequestFactory::create('GET', '/messages', ['Accept' => 'text/html']));
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $body = (string) $response->getBody();
        self::assertStringContainsString('List', $body);
        self::assertStringContainsString('Create', $body);
    }
}

<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * M10: FK → relation 生成の E2E（belongsTo/hasMany 往復・衝突保護・skip コメント）。
 */
final class RelationsGeneratorTest extends TestCase
{
    private Connection $db;

    private string $tmpDir;

    private string $namespace;

    protected function setUp(): void
    {
        $dsn = 'sqlite:' . sys_get_temp_dir() . '/oikaze-m10-' . bin2hex(random_bytes(6)) . '.sqlite3';
        $this->db = new Connection([ 'dsn' => $dsn]);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();

        $hash = 'rel' . bin2hex(random_bytes(4));
        $this->tmpDir = sys_get_temp_dir() . '/oikaze-rel-' . $hash;
        $this->namespace = "Oikaze\\Tests\\Generated\\{$hash}";
    }

    protected function tearDown(): void
    {
        // echo '[keep] ', $this->tmpDir, '\n';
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

    /** @return list<string> 書き込み済みクラスの FQN */
    private function generate(array $tables): array
    {
        $generator = new \Oikaze\Soyokaze\ModelGenerator(
            $this->db,
            $this->namespace . '\\models',
            $this->tmpDir . '/models',
        );

        $paths = [];
        foreach ($tables as $table) {
            $file = $generator->generate($table);
            $file->write(true); // 再生成は上書き（regen 後の相互参照を成立させる）
            $paths[] = $file->path;
        }

        // 全部書き終わってからロード（require_once のクラス再読込は効かない）
        $classes = [];
        foreach ($paths as $path) {
            require_once $path;
            $classes[] = $this->namespace . '\\models\\' . basename($path, '.php');
        }

        return $classes;
    }

    public function testRelationsGeneratedAndWorkBothWays(): void
    {
        \Oikaze\Db\ActiveRecord::setDb($this->db);
        // 生成順序の影響を踏まえ、comments（子）→ users（親）→ 再生成で相互参照を確立
        $this->generate(['comments', 'users', 'comments', 'users']);
        $userFile = $this->tmpDir . '/models/User.php';
        $commentFile = $this->tmpDir . '/models/Comment.php';
        require_once $commentFile;
        require_once $userFile;
        $userClass = $this->namespace . '\\models\\User';
        $commentClass = $this->namespace . '\\models\\Comment';

        // hasMany on users; belongsTo on comments
        $userFile = $this->tmpDir . '/models/User.php';
        $userCode = (string) file_get_contents($userFile);
        self::assertStringContainsString('function getComments(): \\Oikaze\\Db\\ActiveQuery', $userCode);
        self::assertStringContainsString('hasMany(\\' . $commentClass . '::class', $userCode);

        $commentFile = $this->tmpDir . '/models/Comment.php';
        $commentCode = (string) file_get_contents($commentFile);
        self::assertStringContainsString('function getUser(): \\Oikaze\\Db\\ActiveQuery', $commentCode);
        self::assertStringContainsString('hasOne(\\' . $userClass . "::class, ['id' => 'user_id']", $commentCode);

        // 往復: comment → user → comments
        $user = new $userClass();
        $user->load(['name' => 'ほし田', 'email' => 'rel@oikaze.dev', 'status' => 1]);
        self::assertTrue($user->save());

        $comment = new $commentClass();
        $comment->load(['user_id' => $user->id, 'body' => 'こんにちは']);
        self::assertTrue($comment->save());

        $parent = $comment->user;
        self::assertNotNull($parent);
        self::assertSame('ほし田', $parent?->name);

        $childrenComments = $user->comments;
        self::assertCount(1, $childrenComments);
        self::assertSame('こんにちは', $childrenComments[0]?->body);

        // dropdown + labelAttribute（GridView FK 列用）
        $dropdown = $userClass::dropdown();
        self::assertArrayHasKey('1', $dropdown);
        self::assertSame('ほし田', $dropdown['1']);
        self::assertSame('name', $userClass::labelAttribute());
    }

    public function testExistingHandwrittenRelationIsProtected(): void
    {
        // 先に手書き getComments を含む User.php を書いておく
        $userPath = $this->tmpDir . '/models/User.php';
        $this->generate(['users']);
        $code = (string) file_get_contents($userPath);
        $pos = strrpos($code, '}');
        $handwritten = "    public function getComments(): \\Oikaze\\Db\\ActiveQuery\n    {\n        return \$this->hasMany(\\Oikaze\\Tests\\Support\\Models\\Post::class, ['user_id' => 'id']);\n    }\n}";
        file_put_contents($userPath, substr($code, 0, $pos) . $handwritten . substr($code, $pos));

        // comments モデル生成 → users 再生成でも手書き getComments を壊さない
        $this->generate(['comments']);
        $userCode = (string) file_get_contents($userPath);

        self::assertSame(1, substr_count($userCode, 'function getComments('));
    }

    public function testSkippedCommentWhenNoRelatedModel(): void
    {
        // posts は本 fixture にモデル生成をしない → skip コメントが出る
        $this->generate(['users']);
        $userPath = $this->tmpDir . '/models/User.php';
        $userCode = (string) file_get_contents($userPath);

        self::assertStringContainsString('// relation skipped', $userCode);
        self::assertStringContainsString('(no model yet)', $userCode);
    }
}

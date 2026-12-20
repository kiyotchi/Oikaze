<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Nyholm\Psr7\UploadedFile as PsrUploadedFile;
use Oikaze\Base\FormModel;
use Oikaze\Base\I18N;
use Oikaze\Db\Connection;
use Oikaze\Db\Migrator;
use Oikaze\Tests\Support\Models\User;
use Oikaze\Validators\InValidator;
use Oikaze\Validators\ValidatorFactory;
use Oikaze\View\ActiveForm;
use Oikaze\Web\Captcha;
use Oikaze\Web\UploadedFile;
use PHPUnit\Framework\TestCase;

/**
 * M26: additional validators (url/ip/date/datetime/time/file/image/exist/
 * filter/in/captcha), the `when` conditional rule and clientAttributes().
 */
final class ValidatorExtensionsTest extends TestCase
{
    private ?Connection $db = null;

    protected function setUp(): void
    {
        I18N::setLocale('en');
    }

    protected function tearDown(): void
    {
        $this->db = null;
        I18N::reset();
    }

    // ---- url ---------------------------------------------------------------

    public function testUrlValidator(): void
    {
        $model = $this->make();
        $model->load(['website' => 'https://example.com/path?q=1']);
        self::assertTrue($model->validate(['website']));

        $model->load(['website' => 'not a url']);
        self::assertFalse($model->validate(['website']));
        self::assertSame(['website is not a valid URL.'], $model->getErrors()['website'] ?? []);
    }

    public function testUrlValidatorDefaultScheme(): void
    {
        $model = new class () extends FormModel {
            public string $website = '';

            public function rules(): array
            {
                return [['website', 'url', 'defaultScheme' => 'https']];
            }
        };
        $model->load(['website' => 'example.com/a']);
        self::assertTrue($model->validate(['website']));
    }

    public function testUrlValidatorSchemeWhitelist(): void
    {
        $model = new class () extends FormModel {
            public string $website = '';

            public function rules(): array
            {
                return [['website', 'url']];
            }
        };
        $model->load(['website' => 'ftp://example.com']);
        self::assertFalse($model->validate(['website']));
        $model->load(['website' => 'javascript:alert(1)']);
        self::assertFalse($model->validate(['website']));
    }

    // ---- ip ----------------------------------------------------------------

    public function testIpValidator(): void
    {
        $model = new class () extends FormModel {
            public string $host_ip = '';

            public function rules(): array
            {
                return [['host_ip', 'ip']];
            }
        };
        $model->load(['host_ip' => '192.168.1.10']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => '2001:db8::1']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => '999.1.2.3']);
        self::assertFalse($model->validate(['host_ip']));
        $model->load(['host_ip' => 'no-ip']);
        self::assertFalse($model->validate(['host_ip']));

        $ipv4Only = new class () extends FormModel {
            public string $host_ip = '';

            public function rules(): array
            {
                return [['host_ip', 'ip', 'IPv6' => false]];
            }
        };
        $ipv4Only->load(['host_ip' => '2001:db8::1']);
        self::assertFalse($ipv4Only->validate(['host_ip']));
    }

    public function testIpValidatorRanges(): void
    {
        $model = new class () extends FormModel {
            public string $host_ip = '';

            public function rules(): array
            {
                return [
                    ['host_ip', 'ip', 'ranges' => ['10.0.0.0/8', '2000::/3'], 'notRanges' => ['10.99.0.0/16']],
                ];
            }
        };
        $model->load(['host_ip' => '10.1.2.3']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => '2001:db8::1']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => '10.99.5.5']);
        self::assertFalse($model->validate(['host_ip']));
        $model->load(['host_ip' => '192.168.0.1']);
        self::assertFalse($model->validate(['host_ip']));
    }

    public function testIpValidatorNetworkAddresses(): void
    {
        $model = new class () extends FormModel {
            public string $host_ip = '';

            public function rules(): array
            {
                return [['host_ip', 'ip', 'network' => true]];
            }
        };
        $model->load(['host_ip' => '192.168.1.0/24']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => 'fe80::/10']);
        self::assertTrue($model->validate(['host_ip']));
        $model->load(['host_ip' => '192.168.1.0/33']);
        self::assertFalse($model->validate(['host_ip']));

        $strict = new class () extends FormModel {
            public string $host_ip = '';

            public function rules(): array
            {
                return [['host_ip', 'ip']];
            }
        };
        $strict->load(['host_ip' => '192.168.1.0/24']);
        self::assertFalse($strict->validate(['host_ip']));
    }

    // ---- date / datetime / time ---------------------------------------------

    public function testDateValidator(): void
    {
        $model = new class () extends FormModel {
            public string $published_on = '';

            public function rules(): array
            {
                return [['published_on', 'date', 'min' => '2020-01-01', 'max' => '2030-12-31']];
            }
        };
        $model->load(['published_on' => '2024-05-01']);
        self::assertTrue($model->validate(['published_on']));
        $model->load(['published_on' => '2024-1-1']);
        self::assertFalse($model->validate(['published_on']));
        $model->load(['published_on' => '2019-12-31']);
        self::assertFalse($model->validate(['published_on']));
        $model->load(['published_on' => '2031-01-01']);
        self::assertFalse($model->validate(['published_on']));
    }

    public function testDateValidatorCustomFormat(): void
    {
        $model = new class () extends FormModel {
            public string $published_on = '';

            public function rules(): array
            {
                return [['published_on', 'date', 'format' => 'Y/m/d']];
            }
        };
        $model->load(['published_on' => '2024/05/01']);
        self::assertTrue($model->validate(['published_on']));
        $model->load(['published_on' => '2024-05-01']);
        self::assertFalse($model->validate(['published_on']));
    }

    public function testDatetimeAndTimeValidators(): void
    {
        $model = new class () extends FormModel {
            public string $starts_at = '';

            public string $ends_at = '';

            public function rules(): array
            {
                return [
                    ['starts_at', 'datetime'],
                    ['ends_at', 'time'],
                ];
            }
        };
        $model->load(['starts_at' => '2024-05-01 10:30:00', 'ends_at' => '23:59']);
        self::assertTrue($model->validate(['starts_at', 'ends_at']));
        $model->load(['starts_at' => '2024-05-01', 'ends_at' => '25:00']);
        self::assertFalse($model->validate(['starts_at', 'ends_at']));
    }

    // ---- exist ---------------------------------------------------------------

    public function testExistValidator(): void
    {
        $this->db = new Connection(['dsn' => 'sqlite:' . sys_get_temp_dir()
            . '/oikaze-m26-exist-' . bin2hex(random_bytes(6)) . '.sqlite']);
        (new Migrator($this->db, __DIR__ . '/../migrations/'))->up();
        User::setDb($this->db);

        $user = new User();
        $user->name = 'Taro';
        $user->email = 'taro@example.com';
        $user->password_hash = 'x';
        $user->status = 1;
        $user->save();

        $model = new class () extends FormModel {
            public string $email = '';

            public function rules(): array
            {
                return [['email', 'exist', 'targetClass' => User::class, 'targetAttribute' => 'email']];
            }
        };
        $model->load(['email' => 'taro@example.com']);
        self::assertTrue($model->validate(['email']));
        $model->load(['email' => 'nobody@example.com']);
        self::assertFalse($model->validate(['email']));
    }

    // ---- filter ---------------------------------------------------------------

    public function testFilterValidatorBuiltins(): void
    {
        $model = $this->make();

        $model->load(['nickname' => '  Taro  ', 'note' => '<b>jiro</b> blog']);
        self::assertTrue($model->validate(['nickname', 'note']));
        self::assertSame('Taro', $model->getAttributeValue('nickname'));
        self::assertSame('jiro blog', $model->getAttributeValue('note'));
    }

    public function testFilterValidatorCallable(): void
    {
        $model = new class () extends FormModel {
            public string $nickname = '';

            public function rules(): array
            {
                return [
                    ['nickname', 'filter', 'filter' => static fn (mixed $v): mixed => mb_strtolower(str_replace(' ', '-', (string) $v))],
                ];
            }
        };
        $model->load(['nickname' => 'Taro Yamada']);
        self::assertTrue($model->validate(['nickname']));
        self::assertSame('taro-yamada', $model->getAttributeValue('nickname'));
    }

    // ---- in (range alias) ------------------------------------------------------

    public function testInValidatorIsRangeAlias(): void
    {
        $built = ValidatorFactory::create(
            new class () extends FormModel {
                public int $status = 0;

                public function rules(): array
                {
                    return [['status', 'in', 'range' => [1, 2]]];
                }
            },
            ['status', 'in', 'range' => [1, 2]],
        );
        self::assertInstanceOf(InValidator::class, $built);
        self::assertSame('in', $built->name);

        $model = new class () extends FormModel {
            public int $status = 0;

            public function rules(): array
            {
                return [['status', 'in', 'range' => [1, 2]]];
            }
        };
        $model->load(['status' => 1]);
        self::assertTrue($model->validate(['status']));
        $model->load(['status' => 5]);
        self::assertFalse($model->validate(['status']));
    }

    // ---- when ------------------------------------------------------------------

    public function testWhenSkipsValidation(): void
    {
        $model = new class () extends FormModel {
            public string $nickname = '';

            public bool $skipChecks = false;

            public function rules(): array
            {
                return [
                    ['nickname', 'string', 'min' => 5, 'when' => static fn (object $m): bool => !$m->skipChecks],
                ];
            }
        };
        $model->load(['nickname' => 'ab']);
        $model->skipChecks = true;
        self::assertTrue($model->validate(['nickname']));  // when = false → skipped

        $model2 = new class () extends FormModel {
            public string $nickname = '';

            public function rules(): array
            {
                return [['nickname', 'string', 'min' => 5, 'when' => static fn (object $m): bool => true]];
            }
        };
        $model2->load(['nickname' => 'ab']);
        self::assertFalse($model2->validate(['nickname']));
    }

    // ---- file / image ------------------------------------------------------------

    public function testFileValidatorWithUploadedFile(): void
    {
        $model = new class () extends FormModel {
            public mixed $avatar = null;

            public function rules(): array
            {
                return [['avatar', 'file', 'extensions' => ['jpg', 'png'], 'maxSize' => 1000]];
            }
        };

        $model->avatar = new UploadedFile($this->psrUpload('jpegdata', 'photo.JPG', 'image/jpeg'));
        self::assertTrue($model->validate(['avatar']));

        $model->avatar = new UploadedFile($this->psrUpload('gifdata', 'pic.gif', 'image/gif'));
        self::assertFalse($model->validate(['avatar']));
        self::assertArrayHasKey('avatar', $model->getErrors());

        $model->clearErrors();
        $model->avatar = new UploadedFile($this->psrUpload(str_repeat('x', 1001), 'photo.jpg', 'image/jpeg'));
        self::assertFalse($model->validate(['avatar']));
    }

    public function testFileValidatorUploadErrorAndMaxFiles(): void
    {
        $model = new class () extends FormModel {
            public mixed $avatar = null;

            public mixed $docs = [];

            public function rules(): array
            {
                return [
                    ['docs', 'file', 'maxFiles' => 3],
                ];
            }
        };

        $model->docs = [
            new UploadedFile($this->psrUpload('a', 'a.txt', 'text/plain')),
            new UploadedFile($this->psrUpload('b', 'b.txt', 'text/plain')),
            new UploadedFile($this->psrUpload('c', 'c.txt', 'text/plain')),
            new UploadedFile($this->psrUpload('d', 'd.txt', 'text/plain')),
        ];
        self::assertFalse($model->validate(['docs']));
        self::assertSame('docs accepts at most 3 files.', $model->getFirstErrors()['docs'] ?? '');

        $failed = new class () extends FormModel {
            public mixed $avatar = null;

            public function rules(): array
            {
                return [['avatar', 'file']];
            }
        };
        $failed->avatar = new UploadedFile(
            new PsrUploadedFile(fopen('php://memory', 'r+') ?: throw new \RuntimeException(), 0, \UPLOAD_ERR_PARTIAL),
        );
        self::assertFalse($failed->validate(['avatar']));
        self::assertSame('avatar could not be uploaded.', $failed->getFirstErrors()['avatar'] ?? '');
    }

    public function testFileValidatorWithPath(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'oikaze-m26');
        rename($path, $path . '.txt');
        $path .= '.txt';
        file_put_contents($path, 'plain');

        try {
            $withPath = new class () extends FormModel {
                public string $avatar = '';

                public function rules(): array
                {
                    return [['avatar', 'file', 'extensions' => ['txt'], 'maxSize' => 10]];
                }
            };
            $withPath->load(['avatar' => $path]);
            self::assertTrue($withPath->validate(['avatar']));

            $strict = new class () extends FormModel {
                public string $avatar = '';

                public function rules(): array
                {
                    return [['avatar', 'file', 'extensions' => ['pdf']]];
                }
            };
            $strict->load(['avatar' => $path]);
            self::assertFalse($strict->validate(['avatar']));
        } finally {
            @unlink($path);
        }
    }

    public function testImageValidator(): void
    {
        $model = new class () extends FormModel {
            public mixed $photo = null;

            public function rules(): array
            {
                return [['photo', 'image', 'minWidth' => 2, 'minHeight' => 2]];
            }
        };

        $model->photo = new UploadedFile($this->psrImage(1, 1));
        self::assertFalse($model->validate(['photo']));   // 1 px wide → too narrow
        self::assertStringContainsString('width', $model->getFirstErrors()['photo'] ?? '');

        $model->clearErrors();
        $model->photo = new UploadedFile($this->psrImage(3, 1));
        self::assertFalse($model->validate(['photo']));   // 1 px high → too short
        self::assertStringContainsString('height', $model->getFirstErrors()['photo'] ?? '');

        $model->clearErrors();
        $model->photo = new UploadedFile($this->psrImage(3, 3));
        self::assertTrue($model->validate(['photo']));
    }

    public function testImageValidatorRejectsNonImage(): void
    {
        $model = new class () extends FormModel {
            public mixed $photo = null;

            public function rules(): array
            {
                return [['photo', 'image']];
            }
        };

        $model->photo = new UploadedFile($this->psrUpload('definitely not an image', 'file.png', 'image/png'));
        self::assertFalse($model->validate(['photo']));
        self::assertArrayHasKey('photo', $model->getErrors());
    }

    // ---- captcha ---------------------------------------------------------------

    public function testCaptchaSvgAndValidation(): void
    {
        $svg = Captcha::svg();
        self::assertStringStartsWith('<svg', $svg);
        self::assertStringContainsString('</svg>', $svg);

        $code = Captcha::code();
        self::assertIsString($code);
        self::assertSame(5, strlen($code));

        // 監査修正: 回答が DOM のテキストノード(`<text>…</text>`)に出ない
        foreach (str_split($code) as $char) {
            self::assertStringNotContainsString('>' . $char . '<', $svg, 'the captcha answer must not be readable from the DOM');
        }

        $model = new class () extends FormModel {
            public string $captcha = '';

            public function rules(): array
            {
                return [['captcha', 'captcha']];
            }
        };
        $model->load(['captcha' => mb_strtoupper($code)]);
        self::assertTrue($model->validate(['captcha']));  // case-insensitive by default

        // the code is consumed after a successful check (single use)
        $model2 = new class () extends FormModel {
            public string $captcha = '';

            public function rules(): array
            {
                return [['captcha', 'captcha', 'caseSensitive' => false]];
            }
        };
        $model2->load(['captcha' => 'zzzzz']);
        self::assertFalse($model2->validate(['captcha']));
        self::assertSame('The verification code is incorrect.', $model2->getFirstErrors()['captcha'] ?? '');
    }

    // ---- clientAttributes ---------------------------------------------------------

    public function testClientAttributesFromRules(): void
    {
        $model = $this->make();

        self::assertSame(['required' => true], $model->clientAttributes('website'));
        self::assertSame(['maxlength' => 20], $model->clientAttributes('nickname'));
        self::assertSame(['min' => 1, 'max' => 5], $model->clientAttributes('status'));
        self::assertSame([], $model->clientAttributes('unknown_attribute'));
    }

    public function testClientAttributesExcludesWhenRules(): void
    {
        $model = new class () extends FormModel {
            public string $nickname = '';

            public function rules(): array
            {
                return [['nickname', 'string', 'min' => 2, 'when' => static fn (object $m): bool => true]];
            }
        };
        self::assertSame([], $model->clientAttributes('nickname'));
    }

    public function testActiveFieldMergesClientAttributes(): void
    {
        $model = $this->make();

        ob_start();
        $form = ActiveForm::begin('/test', ['ajax' => false, 'csrf' => '']);
        $html = (string) $form->field($model, 'website')->textInput();
        ActiveForm::end();
        ob_end_clean();

        self::assertStringContainsString(' required', $html);
        self::assertStringContainsString('id="website"', $html);

        ob_start();
        $form2 = ActiveForm::begin('/test', ['ajax' => false, 'csrf' => '']);
        $html2 = (string) $form2->field($model, 'nickname')->textInput(['maxlength' => 3]);  // developer option wins
        ActiveForm::end();
        ob_end_clean();

        self::assertSame(1, substr_count($html2, 'maxlength'));
        self::assertStringContainsString('maxlength="3"', $html2);
    }

    // ---- helpers ---------------------------------------------------------------

    private function make(): object
    {
        return new class () extends FormModel {
            public string $website = '';

            public string $nickname = '';

            public string $note = '';

            public int $status = 0;

            public function rules(): array
            {
                return [
                    ['website', 'required'],
                    ['website', 'url'],
                    ['nickname', 'filter', 'filter' => 'trim'],
                    ['nickname', 'string', 'max' => 20],
                    ['note', 'filter', 'filter' => 'striptags'],
                    ['status', 'integer', 'min' => 1, 'max' => 5],
                ];
            }
        };
    }

    private function psrUpload(string $data, string $filename, string $mime): PsrUploadedFile
    {
        $stream = fopen('php://memory', 'w+b') ?: throw new \RuntimeException();
        fwrite($stream, $data);
        rewind($stream);

        return new PsrUploadedFile($stream, strlen($data), \UPLOAD_ERR_OK, $filename, $mime);
    }

    private function psrImage(int $width, int $height): PsrUploadedFile
    {
        $png = $this->pngBytes($width, $height);
        $stream = fopen('php://memory', 'w+b') ?: throw new \RuntimeException();
        fwrite($stream, $png);
        rewind($stream);

        return new PsrUploadedFile($stream, strlen($png), \UPLOAD_ERR_OK, 'test.png', 'image/png');
    }

    private function pngBytes(int $w, int $h): string
    {
        $raw = '';
        for ($y = 0; $y < $h; $y++) {
            $raw .= "\x00" . str_repeat("\x22\x44\x66\xff", $w);
        }
        $chunk = static function (string $type, string $data): string {
            $combined = $type . $data;

            return pack('N', strlen($data)) . $combined . pack('N', crc32($combined));
        };

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 6, 0, 0, 0))
            . $chunk('IDAT', (string) gzcompress($raw))
            . $chunk('IEND', '');
    }
}

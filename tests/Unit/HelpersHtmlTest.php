<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Helpers\Html;
use PHPUnit\Framework\TestCase;

/**
 * M66: Html helper test.
 */
final class HelpersHtmlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Html::setTagClasses([]);
    }

    public function testEncodeDecode(): void
    {
        self::assertSame('a&lt;b&gt;&amp;&#039;c&#039;', Html::encode('a<b>&\'c\''));
        self::assertSame('a&lt;a&gt;', Html::encode('a&lt;a&gt;', false));
        self::assertSame('a<b>&\'c\'', Html::decode(Html::encode('a<b>&\'c\'')));
    }

    public function testTagAndVoidElements(): void
    {
        self::assertSame('<span class="x">hello</span>', Html::tag('span', 'hello', ['class' => 'x']));
        self::assertSame('<br>', Html::tag('br'));
        self::assertSame('<input type="text">', Html::tag('input', '', ['type' => 'text']));
    }

    public function testRenderTagAttributes(): void
    {
        self::assertSame('class="a" data-x="1" disabled hidden="hidden"', trim(Html::renderTagAttributes([
            'class' => false === null ? null : 'a',
            'data-x' => 1,
            'disabled' => true,
            'hidden' => 'hidden',
            'nope' => false,
            'nada' => null,
        ])));
        self::assertSame('data-list="a b"', trim(Html::renderTagAttributes(['data-list' => ['a', 'b']])));
    }

    public function testBeginEndTagAndForm(): void
    {
        self::assertSame('<form action="/save" method="post">', Html::beginForm('/save'));
        self::assertSame('<form action="/save" method="get">x', Html::beginForm('/save', 'get') . 'x');
        self::assertSame('</form>', Html::endForm());
        $csrf = Html::beginForm('/save', 'post', ['csrfToken' => 'tok-1']);

        self::assertStringContainsString('name="_csrf" value="tok-1"', $csrf);
    }

    public function testAddAndRemoveClass(): void
    {
        $options = ['class' => 'a b'];
        Html::addClass($options, 'c');

        self::assertSame('a b c', $options['class']);

        Html::removeClass($options, 'b');

        self::assertSame('a c', $options['class']);

        $empty = [];
        Html::addClass($empty, 'x');

        self::assertSame('x', $empty['class']);
        Html::addClass($empty, ['y', 'z']);

        self::assertSame('x y z', $empty['class']);
    }

    public function testSafeUrl(): void
    {
        self::assertSame('#', Html::safeUrl('javascript:alert(1)'));
        self::assertSame('#', Html::safeUrl('data:text/html,x'));
        self::assertSame('/ok', Html::safeUrl('/ok'));
        self::assertSame('https://example.com', Html::safeUrl('https://example.com'));
        self::assertSame('#', Html::safeUrl('vbscript:x'));
    }

    public function testLinkAndImg(): void
    {
        self::assertSame('<a href="https://example.com">text</a>', Html::a('text', 'https://example.com'));
        self::assertSame('<a href="#">&lt;script&gt;</a>', Html::a('<script>', 'javascript:x'));
        self::assertSame('<img src="/a.png" alt="a">', Html::img('/a.png', ['alt' => 'a']));
    }

    public function testLinkWithArrayUrl(): void
    {
        // Fallback when Url helper has no Application wiring: route + params.
        $html = Html::a('go', 'post/view');

        self::assertSame('<a href="post/view">go</a>', $html);
        $html = Html::a('go', ['post/view', 'id' => 1]);

        self::assertSame('<a href="/post/view?id=1">go</a>', $html);
    }

    public function testButtonsAndInputs(): void
    {
        self::assertSame('<button>Go</button>', Html::button('Go')); // 既定は submit(HTML 標準)
        self::assertSame('<button type="button">Cancel</button>', Html::button('Cancel', ['type' => 'button']));
        self::assertSame('<button type="submit">Submit</button>', Html::submitButton());
        self::assertSame('<button type="reset">Reset</button>', Html::resetButton());
        self::assertSame('<input type="text" name="q" value="a">', Html::textInput('q', 'a'));
        self::assertSame('<input type="hidden" name="id" value="3">', Html::hiddenInput('id', '3'));
        self::assertSame('<textarea name="body" rows="3">x</textarea>', Html::textarea('body', 'x'));
    }

    public function testCheckboxWithLabelAndUncheck(): void
    {
        $html = Html::checkbox('is_public', true, ['label' => 'Yes']);

        self::assertStringStartsWith('<input type="hidden" name="is_public" value="0"><label>', $html);
        self::assertStringContainsString('type="checkbox" name="is_public" value="1" checked', $html);
        self::assertStringEndsWith('Yes</label>', $html);

        $noHidden = Html::checkbox('x', false, ['uncheck' => false, 'label' => 'X']);

        self::assertStringStartsWith('<label>', $noHidden);
    }

    public function testRadio(): void
    {
        self::assertSame('<input type="radio" name="c" value="1">', Html::radio('c', false));
        self::assertStringContainsString('checked', Html::radio('c', true));
    }

    public function testDropDownList(): void
    {
        $html = Html::dropDownList('role', '2', ['1' => 'Admin', '2' => 'Member'], ['prompt' => '--']);

        self::assertStringStartsWith('<select name="role">', $html);
        self::assertStringContainsString('<option value="">--</option>', $html);
        self::assertStringContainsString('<option value="2" selected>Member</option>', $html);
        self::assertStringNotContainsString('<option value="1" selected', $html);
    }

    public function testCheckboxListAndRadioList(): void
    {
        $html = Html::checkboxList('tags', ['a'], ['a' => 'A', 'b' => 'B']);

        self::assertStringContainsString('type="checkbox" name="tags[]" value="a" checked', $html);
        self::assertStringContainsString('type="checkbox" name="tags[]" value="b"', $html);

        $html = Html::radioList('pick', '2', ['1' => 'One', '2' => 'Two']);

        self::assertStringContainsString('type="radio" name="pick" value="2" checked', $html);
    }

    public function testCheckboxListItemCallable(): void
    {
        $html = Html::checkboxList('t', [], ['a' => 'A'], [
            'item' => fn (string $index, string $label, string $name, bool $checked, string $value): string
                => "<data index=\"$index\" value=\"$value\">$label</data>",
        ]);

        self::assertSame('<div><data index="0" value="a">A</data></div>', $html);
    }

    public function testUlAndOl(): void
    {
        self::assertSame('<ul><li>a</li><li>b</li></ul>', Html::ul(['a', 'b']));
        self::assertSame('<ol class="x"><li><a href="/1">Home</a></li></ol>', Html::ol(['Home' => '/1'], ['class' => 'x']));
    }

    public function testTailwindPresetAppliedWhenNoClass(): void
    {
        Html::setTagClasses([
            'input' => 'w-full border',
            'button' => 'rounded',
        ]);

        self::assertSame('<input type="text" name="q" class="w-full border">', Html::textInput('q'));
        self::assertSame('<button class="rounded">Go</button>', Html::button('Go'));
        // caller class wins over preset
        self::assertSame('<input type="text" name="q" class="custom">', Html::textInput('q', null, ['class' => 'custom']));
    }

    public function testErrorAndErrorSummary(): void
    {
        $model = new class () implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                return [];
            }

            public function getFirstErrors(): array
            {
                return ['name' => 'name is empty'];
            }
        };

        $error = Html::error($model, 'name');

        self::assertSame('<p data-error="name">name is empty</p>', $error);

        Html::setTagClasses(['error' => 'text-red-600 text-xs mt-1']);
        self::assertStringContainsString('class="text-red-600 text-xs mt-1"', Html::error($model, 'name'));

        $summary = Html::errorSummary($model, ['header' => 'Fix errors']);

        self::assertStringContainsString('<p>Fix errors</p>', $summary);
        self::assertStringContainsString('<li>name is empty</li>', $summary);
        self::assertStringNotContainsString('display:none', $summary);
    }

    public function testErrorSummaryEmptyStillRendersNode(): void
    {
        $model = new class () {
            public function getFirstErrors(): array
            {
                return [];
            }
        };

        self::assertStringContainsString('display:none', Html::errorSummary($model));
    }

    public function testActiveLabelAndInputs(): void
    {
        $model = new class () {
            public string $title = 'hello';

            public function getAttributeValue(string $attribute): string
            {
                return $this->{$attribute};
            }

            public function getAttributeLabel(string $attribute): string
            {
                return $attribute === 'title' ? 'タイトル' : $attribute;
            }

            public function formName(): string
            {
                return 'Post';
            }
        };

        self::assertSame('<label for="title">タイトル</label>', Html::activeLabel($model, 'title'));
        self::assertSame('<input type="text" name="Post[title]" value="hello" id="title">', Html::activeTextInput($model, 'title'));
        self::assertSame('<textarea name="Post[title]" rows="3" id="title">hello</textarea>', Html::activeTextarea($model, 'title'));
    }

    public function testActiveWithoutFormName(): void
    {
        $model = new class () {
            public string $name = 'Ada';

            public function getAttributeValue(string $attribute): string
            {
                return $this->{$attribute};
            }
        };

        self::assertSame('<input type="text" name="name" value="Ada" id="name">', Html::activeTextInput($model, 'name'));
        self::assertSame('<input type="hidden" name="name" value="Ada" id="name">', Html::activeHiddenInput($model, 'name'));
    }

    public function testActiveDropDownListAndCheckbox(): void
    {
        $model = new class () {
            public function getAttributeValue(string $attribute): string|int
            {
                return $attribute === 'role' ? '2' : 1;
            }
        };

        $select = Html::activeDropDownList($model, 'role', ['1' => 'Admin', '2' => 'Member']);

        self::assertStringContainsString('<option value="2" selected>Member</option>', $select);

        $checkbox = Html::activeCheckbox($model, 'is_public');

        self::assertStringContainsString('checked', $checkbox);
    }

    public function testActiveCheckboxListAndRadioList(): void
    {
        $model = new class () {
            public function getAttributeValue(string $attribute): array|int|string
            {
                return $attribute === 'tags' ? ['a', 'b'] : '2';
            }
        };

        $checkboxList = Html::activeCheckboxList($model, 'tags', ['a' => 'A', 'b' => 'B', 'c' => 'C']);

        self::assertStringContainsString('value="a" checked', $checkboxList);
        self::assertStringContainsString('value="b" checked', $checkboxList);
        self::assertStringNotContainsString('value="c" checked', $checkboxList);

        $radioList = Html::activeRadioList($model, 'pick', ['1' => 'One', '2' => 'Two']);

        self::assertStringContainsString('value="2" checked', $radioList);
    }
}

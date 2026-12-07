<?php

namespace Concrete\Tests\Attribute;

use Concrete\Core\Http\Request;
use Concrete\Core\Support\Facade\Facade;
use Concrete\Tests\TestCase;

/**
 * Covers concrete/attributes/date_time/form.php redisplaying submitted values (issue #13323).
 */
class DateTimeFormTemplateTest extends TestCase
{
    const FIELD = 'akID[12][value]';

    public function tearDown(): void
    {
        // helper/form is a singleton: don't leak our fake request into other tests
        Facade::getFacadeApplication()->make('helper/form')->setRequest(Request::getInstance());
        parent::tearDown();
    }

    public function testDateModeKeepsSubmittedValue()
    {
        $html = $this->render('date', null, ['akID' => ['12' => ['value' => '2026-12-24']]]);
        $this->assertStringContainsString('type="date"', $html);
        $this->assertStringContainsString('value="2026-12-24"', $html);
    }

    public function testDateTimeModeKeepsSubmittedValue()
    {
        $html = $this->render('date_time', null, ['akID' => ['12' => ['value' => '2026-12-24T13:45']]]);
        $this->assertStringContainsString('type="datetime-local"', $html);
        $this->assertStringContainsString('value="2026-12-24T13:45"', $html);
    }

    public function testSubmittedValueTakesPrecedenceOverSavedValue()
    {
        $saved = new \DateTime('2020-01-15 12:00:00');
        $html = $this->render('date', $saved, ['akID' => ['12' => ['value' => '2026-12-24']]]);
        $this->assertStringContainsString('value="2026-12-24"', $html);
        $this->assertStringNotContainsString('2020-01-15', $html);
    }

    public function testClearedSubmittedValueStaysEmpty()
    {
        $saved = new \DateTime('2020-01-15 12:00:00');
        $html = $this->render('date', $saved, ['akID' => ['12' => ['value' => '']]]);
        $this->assertStringContainsString('value=""', $html);
    }

    public function testDateModeFallsBackToSavedValueWithoutPost()
    {
        $saved = new \DateTime('2020-01-15 12:00:00');
        $html = $this->render('date', $saved, []);
        $this->assertStringContainsString('value="2020-01-15"', $html);
    }

    public function testDateModeEmptyWithoutPostAndWithoutValue()
    {
        $html = $this->render('date_time', null, []);
        $this->assertStringContainsString('type="datetime-local"', $html);
        $this->assertMatchesRegularExpression('/value="[^"]*"/', $html);
    }

    public function testSubmittedValueIsEscaped()
    {
        $html = $this->render('date', null, ['akID' => ['12' => ['value' => '"><script>alert(1)</script>']]]);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('&amp;quot;', $html);
    }

    private function render(string $displayMode, $value, array $post): string
    {
        $app = Facade::getFacadeApplication();
        $app->make('helper/form')->setRequest(new Request([], $post));

        $vars = [
            'displayMode' => $displayMode,
            'value' => $value,
            'textCustomFormat' => '',
            'timeResolution' => 60,
            'date' => $app->make('helper/date'),
            'view' => new class(self::FIELD) {
                private $name;

                public function __construct($name)
                {
                    $this->name = $name;
                }

                public function field($field)
                {
                    return $this->name;
                }
            },
        ];

        return (static function (array $__vars) {
            extract($__vars);
            ob_start();
            include __DIR__ . '/../../../concrete/attributes/date_time/form.php';

            return ob_get_clean();
        })($vars);
    }
}
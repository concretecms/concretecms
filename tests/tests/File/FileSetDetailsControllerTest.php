<?php

declare(strict_types=1);

namespace Concrete\Tests\File;

use Concrete\Controller\SinglePage\Dashboard\Files\Sets;
use Concrete\Core\Error\UserMessageHttpException;
use Concrete\Core\Http\Request;
use Concrete\Core\Page\Page;
use Concrete\TestHelpers\Database\ConcreteDatabaseTestCase;

defined('C5_EXECUTE') or die('Access Denied.');

class FileSetDetailsControllerTest extends ConcreteDatabaseTestCase
{
    protected $tables = ['FileSets'];

    public function testViewDetailKeepsRequiredIdForExistingOverrides(): void
    {
        $method = new \ReflectionMethod(Sets::class, 'view_detail');
        static::assertSame(1, $method->getNumberOfRequiredParameters());
    }

    /**
     * @dataProvider requestPaths
     */
    public function testRequestValidation(string $path, bool $valid): void
    {
        $page = $this->createMock(Page::class);
        $page->method('getCollectionPath')->willReturn('/dashboard/files/sets');
        $page->method('getBlocks')->willReturn([]);
        $page->method('getGlobalBlocks')->willReturn([]);
        $controller = $this->getMockBuilder(Sets::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock()
        ;
        $controller->c = $page;
        $controller->setCustomRequestPath('/dashboard/files/sets/' . $path);
        $controller->setupRequestActionAndParameters(Request::create('/'));

        static::assertSame($valid, $controller->validateRequest());
    }

    public static function requestPaths(): array
    {
        return [
            'missing ID' => ['view_detail', false],
            'missing ID with uppercase action' => ['VIEW_DETAIL', false],
            'negative ID' => ['view_detail/-1', false],
            'text ID' => ['view_detail/not-an-id', false],
            'numeric prefix' => ['view_detail/42abc', false],
            'scientific notation' => ['view_detail/42e0', false],
            'fractional ID' => ['view_detail/42.5', false],
            'padded ID' => ['view_detail/0042', true],
            'file set selected' => ['view_detail/42', true],
            'updated file set' => ['view_detail/42/file_set_updated', true],
            'list' => ['view', true],
        ];
    }

    public function testMissingSetStopsBeforeListingFiles(): void
    {
        $controller = $this->getMockBuilder(Sets::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['view'])
            ->getMock()
        ;
        $controller->expects(static::never())->method('view');

        try {
            $controller->view_detail(42);
            static::fail('A missing file set must stop the action.');
        } catch (UserMessageHttpException $error) {
            static::assertSame(404, $error->getStatusCode());
            static::assertSame('Invalid file set.', $error->getMessage());
        }
    }
}

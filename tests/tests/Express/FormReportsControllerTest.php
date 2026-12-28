<?php

declare(strict_types=1);

namespace Concrete\Tests\Express;

use Concrete\Block\ExpressForm\Controller as ExpressForm;
use Concrete\Controller\SinglePage\Dashboard\Reports\Forms;
use Concrete\Core\Cache\Level\RequestCache;
use Concrete\Core\Error\UserMessageHttpException;
use Concrete\Core\Filesystem\Element;
use Concrete\Core\Navigation\Breadcrumb\BreadcrumbInterface;
use Concrete\Core\Navigation\Breadcrumb\Dashboard\DashboardExpressBreadcrumbFactory;
use Concrete\Core\Page\Page;
use Concrete\Core\Tree\Node\Node;
use Concrete\Core\Tree\Node\Type\Category;
use Concrete\Core\Tree\Node\Type\ExpressEntryCategory;
use Concrete\Core\Tree\Node\Type\ExpressEntryResults;
use Concrete\TestHelpers\Database\ConcreteDatabaseTestCase;

defined('C5_EXECUTE') or die('Access Denied.');

class FormReportsControllerTest extends ConcreteDatabaseTestCase
{
    private const REQUEST_CACHE = 'cache/request';

    protected $tables = ['TreeNodeTypes', 'TreeNodes'];

    private $previousRequestCache;

    private $requestCache;

    public function setUp(): void
    {
        parent::setUp();
        $this->truncateTables();
        $this->connection()->insert('TreeNodeTypes', ['treeNodeTypeID' => 1, 'treeNodeTypeHandle' => 'express_entry_category']);
        $this->previousRequestCache = app()->make(self::REQUEST_CACHE);
        $this->requestCache = new RequestCache();
        app()->instance(self::REQUEST_CACHE, $this->requestCache);
    }

    public function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            app()->instance(self::REQUEST_CACHE, $this->previousRequestCache);
        }
    }

    /**
     * @dataProvider invalidFolders
     */
    public function testInvalidFolderReturnsNotFound($id, bool $warmCache = false): void
    {
        $this->connection()->insert('TreeNodeTypes', ['treeNodeTypeID' => 2, 'treeNodeTypeHandle' => 'category']);
        $this->connection()->insert('TreeNodes', ['treeNodeID' => 7, 'treeNodeTypeID' => 2, 'treeNodeName' => 'Other']);
        if ($warmCache) {
            static::assertInstanceOf(Category::class, Node::getByID($id));
        }
        $controller = $this->createController();
        $controller->expects(static::never())->method('render');

        try {
            $controller->view($id);
            static::fail('An invalid folder must stop the action.');
        } catch (UserMessageHttpException $error) {
            static::assertSame(404, $error->getStatusCode());
            static::assertSame('Invalid form entry node.', $error->getMessage());
        }
    }

    public static function invalidFolders(): array
    {
        return [
            'negative ID' => [-1],
            'text' => ['not-an-id'],
            'unknown ID' => [2147483647],
            'wrong node type' => ['7'],
            'cached wrong node type' => ['7', true],
        ];
    }

    /**
     * @dataProvider validNodeClasses
     */
    public function testValidFolderRendersChildren($nodeClass): void
    {
        $node = $this->createMock($nodeClass);
        $node->expects(static::once())->method('populateDirectChildrenOnly');
        $node->method('getChildNodes')->willReturn([]);
        $this->cacheNode(7, $node);
        $controller = $this->createController();
        $factory = $this->createMock(DashboardExpressBreadcrumbFactory::class);
        $breadcrumb = $this->createMock(BreadcrumbInterface::class);
        $factory->method('getBreadcrumb')->willReturn($breadcrumb);
        $controller->method('createBreadcrumbFactory')->willReturn($factory);
        $controller->method('getPageObject')->willReturn($this->createMock(Page::class));
        $controller->expects(static::once())->method('setBreadcrumb')->with($breadcrumb);
        $this->expectRendering($controller);

        static::assertNull($controller->view(7));
        static::assertSame([], $controller->get('nodes'));
    }

    public static function validNodeClasses(): array
    {
        return [[ExpressEntryCategory::class], [ExpressEntryResults::class]];
    }

    public function testDefaultCategoryRendersChildren(): void
    {
        $this->connection()->insert('TreeNodes', ['treeNodeID' => 7, 'treeNodeTypeID' => 1, 'treeNodeName' => ExpressForm::FORM_RESULTS_CATEGORY_NAME]);
        $node = $this->createMock(ExpressEntryCategory::class);
        $node->expects(static::once())->method('populateDirectChildrenOnly');
        $node->method('getChildNodes')->willReturn([]);
        $this->cacheNode(7, $node);
        $controller = $this->createController();
        $header = $this->createMock(Element::class);
        self::setNonPublicPropertyValue($controller, 'headerMenu', $header);
        $this->expectRendering($controller);

        static::assertNull($controller->view());
        static::assertSame($header, $controller->get('headerMenu'));
    }

    public function testMissingDefaultCategoryRemainsConfigurationError(): void
    {
        $controller = $this->createController();
        $controller->expects(static::never())->method('render');

        try {
            $controller->view();
            static::fail('A missing default category must stop the action.');
        } catch (\Exception $error) {
            static::assertSame(\Exception::class, get_class($error));
            static::assertSame('Valid form entry category cannot be found. If you have removed or renamed this element you must reinstate it.', $error->getMessage());
        }
    }

    private function cacheNode($id, $node): void
    {
        $this->requestCache->save($this->requestCache->getItem('tree/node/' . (int) $id)->set($node));
    }

    private function createController(): Forms
    {
        $controller = $this->getMockBuilder(Forms::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['render', 'setThemeViewTemplate', 'createBreadcrumbFactory', 'getPageObject', 'setBreadcrumb'])
            ->getMock()
        ;
        $controller->setApplication(app());

        return $controller;
    }

    private function expectRendering(Forms $controller): void
    {
        $controller->expects(static::once())->method('setThemeViewTemplate')->with('full.php');
        $controller->expects(static::once())->method('render')->with('/dashboard/express/entries/folder', false);
    }
}

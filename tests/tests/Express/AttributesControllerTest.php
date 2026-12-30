<?php

declare(strict_types=1);

namespace Concrete\Tests\Express;

use Concrete\Controller\SinglePage\Dashboard\System\Express\Entities\Attributes;
use Concrete\Core\Application\Application;
use Concrete\Core\Attribute\Category\ExpressCategory;
use Concrete\Core\Attribute\TypeFactory;
use Concrete\Core\Entity\Attribute\Key\ExpressKey;
use Concrete\Core\Entity\Attribute\Key\Key;
use Concrete\Core\Entity\Attribute\Type;
use Concrete\Core\Entity\Express\Entity;
use Concrete\Tests\TestCase;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;

defined('C5_EXECUTE') or die('Access Denied.');

class AttributesControllerTest extends TestCase
{
    private const ENTITY_LIST = '/dashboard/system/express/entities';

    private const ACTIONS = [
        'view' => ['renderList'],
        'edit' => ['renderEdit'],
        'update' => ['renderEdit', 'executeUpdate'],
        'select_type' => ['renderAdd'],
        'add' => ['renderAdd', 'executeAdd'],
        'delete' => ['executeDelete'],
    ];

    /**
     * @dataProvider missingEntities
     */
    public function testMissingEntityRedirectsToEntityList(string $action, ?string $id, array $overrides = []): void
    {
        $controller = $this->createController($overrides);
        $controller->expects($id ? static::once() : static::never())->method('getEntity')->with($id)->willReturn(null);
        foreach (self::ACTIONS[$action] as $method) {
            $controller->expects(static::never())->method($method);
        }
        $controller->expects(static::once())->method('flash')->with('error', 'Invalid express entity.');
        $response = new RedirectResponse(self::ENTITY_LIST);
        $controller->expects(static::once())->method('buildRedirect')->with(self::ENTITY_LIST)->willReturn($response);

        static::assertSame($response, $controller->{$action}($id));
    }

    public static function missingEntities(): iterable
    {
        foreach (array_keys(self::ACTIONS) as $action) {
            yield "{$action} without ID" => [$action, null];
            yield "{$action} with empty ID" => [$action, ''];
            yield "{$action} with unknown ID" => [$action, '00000000-0000-0000-0000-000000000000'];
        }
        yield 'update with custom edit' => ['update', null, ['edit']];
        yield 'add with custom type selection' => ['add', null, ['select_type']];
    }

    public static function existingEntities(): iterable
    {
        foreach (self::ACTIONS as $action => $methods) {
            yield $action => [$action, $methods];
        }
        yield 'update with custom edit' => ['update', ['executeUpdate'], ['edit']];
        yield 'add with custom type selection' => ['add', ['executeAdd'], ['select_type']];
    }

    /**
     * @dataProvider existingEntities
     */
    public function testExistingEntityContinuesAction(string $action, array $methods, array $overrides = []): void
    {
        $entity = new Entity();
        $key = new ExpressKey();
        $keys = $this->createMock(EntityRepository::class);
        $keys->method('findOneBy')->with(['akID' => 7])->willReturn($key);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getRepository')->with('\\' . Key::class)->willReturn($keys);
        $types = $this->createMock(TypeFactory::class);
        $types->method('getList')->willReturn([]);
        $types->method('getByID')->with(7)->willReturn(new Type());
        $category = $this->createMock(ExpressCategory::class);
        $category->method('getAttributeKeyByID')->with(7)->willReturn($key);
        $app = $this->createMock(Application::class);
        $app->method('make')->willReturnMap([
            [TypeFactory::class, [], $types],
            [ExpressCategory::class, ['entity' => $entity], $category],
        ]);
        $controller = $this->createController($overrides);
        $controller->setApplication($app);
        self::setNonPublicPropertyValue($controller, 'entityManager', $manager);
        $controller->expects(static::once())->method('getEntity')->with('existing')->willReturn($entity);
        $controller->expects(static::never())->method('flash');
        $controller->expects(static::never())->method('buildRedirect');
        foreach ($methods as $method) {
            $controller->expects(static::once())->method($method);
        }

        $args = $action === 'view' ? ['existing'] : ['existing', 7];
        static::assertNull($controller->{$action}(...$args));
        static::assertSame($entity, $controller->get('entity'));
    }

    private function createController(array $overrides): Attributes
    {
        $methods = array_merge(['getEntity', 'flash', 'buildRedirect'], $overrides, ...array_values(self::ACTIONS));
        $controller = $this->getMockBuilder(Attributes::class)
            ->disableOriginalConstructor()
            ->onlyMethods(array_unique($methods))
            ->getMock()
        ;
        foreach ($overrides as $method) {
            $controller->expects(static::once())->method($method);
        }

        return $controller;
    }
}

<?php

namespace Concrete\Tests\Authentication;

use Concrete\Authentication\Concrete\Controller;
use Concrete\Core\Config\Repository\Repository;
use Concrete\Core\Database\Connection\Connection;
use Concrete\Core\Encryption\PasswordHasher;
use Concrete\Core\User\PersistentAuthentication\CookieService;
use Concrete\Core\User\PersistentAuthentication\CookieValue;
use Concrete\Core\User\User;
use Concrete\Tests\TestCase;
use Illuminate\Container\Container;
use Mockery as M;
use ReflectionClass;

class ConcreteDeauthenticateTest extends TestCase
{
    public function tearDown(): void
    {
        M::close();
        parent::tearDown();
    }

    public function testLogoutDeletesMatchingRow()
    {
        $deletes = $this->runDeauthenticate('12@secrettoken', 'secrettoken');
        $this->assertSame([['authTypeConcreteCookieMap', ['uID' => 5, 'ID' => 12]]], $deletes);
    }

    public function testWrongTokenDeletesNothing()
    {
        $deletes = $this->runDeauthenticate('12@wrongtoken', 'secrettoken');
        $this->assertSame([], $deletes);
    }

    public function testMalformedCookieDeletesNothing()
    {
        $deletes = $this->runDeauthenticate('secrettoken', 'secrettoken');
        $this->assertSame([], $deletes);
    }

    private function runDeauthenticate(string $cookieToken, string $realToken): array
    {
        $config = M::mock(Repository::class);
        $config->shouldReceive('get')->andReturnUsing(function ($key, $default = null) {
            return $default;
        });
        $hasher = new PasswordHasher($config);
        $storedHash = $hasher->hashPassword($realToken);

        $deletes = [];
        $db = M::mock(Connection::class);
        $db->shouldReceive('fetchOne')->andReturn($storedHash);
        $db->shouldReceive('delete')->andReturnUsing(function ($table, $criteria) use (&$deletes) {
            $deletes[] = [$table, $criteria];

            return 1;
        });

        $cookieService = M::mock(CookieService::class);
        $cookieService->shouldReceive('getCookie')->andReturn(new CookieValue(5, 'concrete', $cookieToken));

        $container = new Container();
        $container->instance(PasswordHasher::class, $hasher);
        $container->instance(Connection::class, $db);
        $container->instance(CookieService::class, $cookieService);

        $reflection = new ReflectionClass(Controller::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $appProperty = $reflection->getProperty('app');
        $appProperty->setAccessible(true);
        $appProperty->setValue($controller, $container);

        $controller->deauthenticate(M::mock(User::class));

        return $deletes;
    }
}
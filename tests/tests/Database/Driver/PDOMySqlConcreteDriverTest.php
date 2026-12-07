<?php

namespace Concrete\Tests\Database\Driver;

use Concrete\Core\Database\Connection\PDOConnection;
use Concrete\Core\Database\Connection\SanitizedPDOException;
use Concrete\Core\Database\Driver\PDOMySqlConcrete\Driver;
use Concrete\Tests\TestCase;
use Doctrine\DBAL\Driver\DriverException;

/**
 * @see https://github.com/concretecms/concretecms/issues/13307
 */
class PDOMySqlConcreteDriverTest extends TestCase
{
    private const PASSWORD = 'Sup3r-S3cret-P4ssw0rd-13307';

    /**
     * @var string|false
     */
    private $previousIgnoreArgs;

    public function setUp(): void
    {
        parent::setUp();
        // Make sure the stack traces include arguments (that's the configuration that leaks the password)
        $this->previousIgnoreArgs = ini_set('zend.exception_ignore_args', '0');
    }

    public function tearDown(): void
    {
        if ($this->previousIgnoreArgs !== false) {
            ini_set('zend.exception_ignore_args', $this->previousIgnoreArgs);
        }
        parent::tearDown();
    }

    public function testPasswordParametersAreMarkedAsSensitive()
    {
        if (PHP_VERSION_ID < 80200) {
            $this->markTestSkipped('#[\SensitiveParameter] requires PHP 8.2+');
        }
        $parameters = [
            [Driver::class, 'connect', 'password'],
            [PDOConnection::class, '__construct', 'password'],
        ];
        foreach ($parameters as [$class, $method, $name]) {
            $found = false;
            foreach ((new \ReflectionMethod($class, $method))->getParameters() as $parameter) {
                if ($parameter->getName() === $name) {
                    $found = true;
                    $this->assertNotEmpty($parameter->getAttributes(\SensitiveParameter::class), "{$class}::{$method}() \${$name} should be marked as #[\\SensitiveParameter]");
                }
            }
            $this->assertTrue($found, "{$class}::{$method}() should have a \${$name} parameter");
        }
    }

    public function testFailedConnectionDoesNotLeakPassword()
    {
        if (!extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('The pdo_mysql extension is required');
        }
        $driver = new Driver();
        $caught = null;
        try {
            // Port 1 on localhost should refuse connections immediately
            $driver->connect(
                ['host' => '127.0.0.1', 'port' => 1, 'database' => 'concrete_13307'],
                'concrete_13307_user',
                self::PASSWORD,
                [\PDO::ATTR_TIMEOUT => 2]
            );
        } catch (\Throwable $x) {
            $caught = $x;
        }
        $this->assertNotNull($caught, 'Connecting to a closed port should fail');
        $this->assertInstanceOf(SanitizedPDOException::class, $caught);
        // Backward compatibility: callers catching these types keep working
        $this->assertInstanceOf(\PDOException::class, $caught);
        $this->assertInstanceOf(DriverException::class, $caught);
        $this->assertInstanceOf(\Doctrine\DBAL\Driver\PDOException::class, $caught);
        $this->assertNotSame('', $caught->getMessage());
        $this->assertNull($caught->getPrevious(), 'The original exception (whose trace contains the password) must not be chained');

        for ($current = $caught; $current !== null; $current = $current->getPrevious()) {
            $this->assertStringNotContainsString(self::PASSWORD, $current->getMessage());
            $this->assertStringNotContainsString(self::PASSWORD, $current->getTraceAsString());
            $this->assertFalse($this->containsPassword($current->getTrace()), 'The stack trace must not contain the password');
        }
        $this->assertStringNotContainsString(self::PASSWORD, (string) $caught);
    }

    /**
     * @param mixed $value
     * @param int $depth
     */
    private function containsPassword($value, int $depth = 0): bool
    {
        if ($depth > 10) {
            return false;
        }
        if (is_string($value)) {
            return strpos($value, self::PASSWORD) !== false;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsPassword($item, $depth + 1)) {
                    return true;
                }
            }
        }

        return false;
    }
}
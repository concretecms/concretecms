<?php

namespace Concrete\Core\Database\Connection;

use Doctrine\DBAL\Driver\DriverException;

/**
 * A PDO driver exception that carries the message, code and SQLSTATE of the original
 * exception but NOT its stack trace nor the original exception itself.
 *
 * The original exception thrown while connecting contains the database password in
 * the arguments of stack frames we can't mark with #[\SensitiveParameter]
 * (Doctrine DBAL 2.x vendor code), so it must never be chained as "previous".
 *
 * @see https://github.com/concretecms/concretecms/issues/13307
 */
class SanitizedPDOException extends \PDOException implements DriverException
{
    /**
     * The driver specific error code.
     *
     * @var int|string|null
     */
    private $errorCode;

    /**
     * The SQLSTATE of the driver.
     *
     * @var string|null
     */
    private $sqlState;

    /**
     * Build a sanitized copy of a PDO exception (without the previous exception and its stack trace).
     *
     * @param \PDOException $exception
     *
     * @return static
     */
    public static function fromPDOException(\PDOException $exception)
    {
        $result = new static($exception->getMessage(), 0);
        $result->code = $exception->getCode();
        $result->errorInfo = $exception->errorInfo;
        if ($exception instanceof DriverException) {
            $result->errorCode = $exception->getErrorCode();
            $result->sqlState = $exception->getSQLState();
        } else {
            $result->errorCode = $exception->errorInfo[1] ?? $exception->getCode();
            $result->sqlState = $exception->errorInfo[0] ?? $exception->getCode();
        }

        return $result;
    }

    /**
     * {@inheritdoc}
     */
    public function getErrorCode()
    {
        return $this->errorCode;
    }

    /**
     * {@inheritdoc}
     */
    public function getSQLState()
    {
        return $this->sqlState;
    }
}
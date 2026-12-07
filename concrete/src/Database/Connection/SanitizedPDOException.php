<?php

namespace Concrete\Core\Database\Connection;

use Doctrine\DBAL\Driver\DriverException;
use Doctrine\DBAL\Driver\PDOException as DoctrinePDOException;

/**
 * A PDO driver exception that carries the message, code and SQLSTATE of the original
 * exception but NOT its stack trace nor the original exception itself.
 *
 * The original exception thrown while connecting contains the database password in
 * the arguments of stack frames we can't mark with #[\SensitiveParameter]
 * (Doctrine DBAL 2.x vendor code), so it must never be chained as "previous".
 *
 * It extends Doctrine's PDOException (what Doctrine's own PDOConnection throws) so that code
 * catching that type keeps working, but it doesn't call its constructor, because that one
 * chains the original exception as "previous".
 *
 * @see https://github.com/concretecms/concretecms/issues/13307
 */
class SanitizedPDOException extends DoctrinePDOException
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
     * @param string $message
     */
    public function __construct($message = '')
    {
        // Skip the parent constructor: it requires (and chains) the original exception.
        \PDOException::__construct((string) $message, 0);
    }

    /**
     * Build a sanitized copy of a PDO exception (without the previous exception and its stack trace).
     *
     * @param \PDOException $exception
     *
     * @return static
     */
    public static function fromPDOException(\PDOException $exception)
    {
        $result = new static($exception->getMessage());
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
<?php declare(strict_types=1);

namespace Concept\Components\Health\Checks;

use Concept\Components\Health\Contracts\HealthCheckInterface;
use Concept\Components\Health\Support\HealthResult;
use Psr\Container\ContainerInterface;
use Throwable;

/**
 * Optional DB smoke check. Soft-depends on illuminate/database (Capsule);
 * skips when Capsule is not available in the container.
 */
final class DatabasePingCheck implements HealthCheckInterface
{
    private const string NAME = 'database';
    private const string CAPSULE_MANAGER = 'Illuminate\\Database\\Capsule\\Manager';
    private const string METHOD_GET_CONNECTION = 'getConnection';
    private const string METHOD_SELECT = 'select';
    private const string METHOD_GET_DRIVER_NAME = 'getDriverName';
    private const string METHOD_GET_DATABASE_NAME = 'getDatabaseName';
    private const string METHOD_GET_CONFIG = 'getConfig';
    private const string PING_SQL = 'select 1';
    private const string MSG_PACKAGE_MISSING = 'illuminate/database not installed';
    private const string MSG_NOT_REGISTERED = 'CapsuleManager not registered';
    private const string MSG_API_UNAVAILABLE = 'CapsuleManager API unavailable';
    private const string MSG_CONNECTION_API_UNAVAILABLE = 'DB connection API unavailable';
    private const string MSG_CONNECTED = 'connected';
    private const string DETAIL_DRIVER = 'Driver';
    private const string DETAIL_DATABASE = 'Database';
    private const string DETAIL_HOST = 'Host';
    private const string DETAIL_PORT = 'Port';
    private const string DETAIL_PING = 'Ping';
    private const string DETAIL_ERROR = 'Error';

    public function __construct(
        private readonly ContainerInterface $container,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function run(): HealthResult
    {
        if (!class_exists(self::CAPSULE_MANAGER)) {
            return HealthResult::skip(self::MSG_PACKAGE_MISSING);
        }

        if (!$this->container->has(self::CAPSULE_MANAGER)) {
            return HealthResult::skip(self::MSG_NOT_REGISTERED);
        }

        try {
            $capsule = $this->container->get(self::CAPSULE_MANAGER);
            if (!is_object($capsule) || !method_exists($capsule, self::METHOD_GET_CONNECTION)) {
                return HealthResult::skip(self::MSG_API_UNAVAILABLE);
            }

            $connection = $capsule->getConnection();
            if (!is_object($connection) || !method_exists($connection, self::METHOD_SELECT)) {
                return HealthResult::skip(self::MSG_CONNECTION_API_UNAVAILABLE);
            }

            $connection->select(self::PING_SQL);

            return HealthResult::ok(self::MSG_CONNECTED, $this->connectionDetails($connection));
        } catch (Throwable $e) {
            return HealthResult::fail($e->getMessage(), [
                self::DETAIL_ERROR => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, scalar|null>
     */
    private function connectionDetails(object $connection): array
    {
        $details = [
            self::DETAIL_PING => self::PING_SQL,
        ];

        if (method_exists($connection, self::METHOD_GET_DRIVER_NAME)) {
            $driver = $connection->{self::METHOD_GET_DRIVER_NAME}();
            if (is_scalar($driver) || $driver === null) {
                $details[self::DETAIL_DRIVER] = $driver;
            }
        }

        if (method_exists($connection, self::METHOD_GET_DATABASE_NAME)) {
            $database = $connection->{self::METHOD_GET_DATABASE_NAME}();
            if (is_scalar($database) || $database === null) {
                $details[self::DETAIL_DATABASE] = $database;
            }
        }

        if (!method_exists($connection, self::METHOD_GET_CONFIG)) {
            return $details;
        }

        $config = $connection->{self::METHOD_GET_CONFIG}();
        if (!is_array($config)) {
            return $details;
        }

        $host = $config['host'] ?? null;
        if (is_scalar($host) || $host === null) {
            $details[self::DETAIL_HOST] = $host;
        }

        $port = $config['port'] ?? null;
        if (is_scalar($port) || $port === null) {
            $details[self::DETAIL_PORT] = $port;
        }

        return $details;
    }
}

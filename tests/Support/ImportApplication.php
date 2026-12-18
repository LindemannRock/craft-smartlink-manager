<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Support;

use craft\console\Application as ConsoleApplication;
use craft\console\Request;
use craft\console\User as ConsoleUser;
use craft\web\Session;

/**
 * @since 5.40.0
 */
final class ImportApplication extends ConsoleApplication
{
    public function __construct(
        private readonly ConsoleApplication $application,
        private readonly ConsoleUser $user,
        private readonly ImportSession $session = new ImportSession(),
    ) {
    }

    /** @param array<string, mixed> $bodyParams */
    public static function request(array $bodyParams): Request
    {
        return new ImportRequest($bodyParams);
    }

    public function getSession(): ImportSession
    {
        return $this->session;
    }

    public function get($id, $throwException = true): ?object
    {
        if ($id === 'session') {
            return $this->session;
        }
        if ($id === 'user') {
            return $this->user;
        }

        return $this->application->get($id, $throwException);
    }

    public function has($id, $checkInstance = false): bool
    {
        return in_array($id, ['session', 'user'], true) || $this->application->has($id, $checkInstance);
    }
}

/**
 * @since 5.40.0
 */
final class ImportSession extends Session
{
    /** @var array<string, mixed> */
    private array $values = [];

    public function has($key): bool
    {
        return array_key_exists((string)$key, $this->values);
    }

    public function get($key, $defaultValue = null): mixed
    {
        return $this->values[(string)$key] ?? $defaultValue;
    }

    public function set($key, $value): void
    {
        $this->values[(string)$key] = $value;
    }

    public function remove($key): mixed
    {
        $key = (string)$key;
        $value = $this->values[$key] ?? null;
        unset($this->values[$key]);

        return $value;
    }

    public function setNotice(string $message, array $settings = []): void
    {
        $this->set('notice', $message);
    }

    public function setError(string $message, array $settings = []): void
    {
        $this->set('error', $message);
    }
}

/**
 * @since 5.40.0
 */
final class ImportRequest extends Request
{
    /** @param array<string, mixed> $bodyParams */
    public function __construct(private readonly array $bodyParams)
    {
        parent::__construct();
    }

    public function getBodyParam($name, $defaultValue = null): mixed
    {
        return $this->bodyParams[$name] ?? $defaultValue;
    }

    public function getValidatedBodyParam(string $name): ?string
    {
        $value = $this->bodyParams[$name] ?? null;

        return is_scalar($value) ? (string)$value : null;
    }

    public function getQueryParam($name, $defaultValue = null): mixed
    {
        return $defaultValue;
    }

    public function getIsPost(): bool
    {
        return true;
    }

    public function getAcceptsJson(): bool
    {
        return true;
    }

    public function getIsAjax(): bool
    {
        return false;
    }

    public function getIsCpRequest(): bool
    {
        return false;
    }
}

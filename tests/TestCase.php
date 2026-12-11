<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private const FORCED_ENVIRONMENT = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'DB_URL' => '',
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'MAIL_MAILER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'BCRYPT_ROUNDS' => '4',
    ];

    protected function refreshApplication()
    {
        foreach (self::FORCED_ENVIRONMENT as $name => $value) {
            putenv($name.'='.$value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }

        parent::refreshApplication();

        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('test harus memakai sqlite, koneksi saat ini: '.config('database.default'));
        }
    }
}
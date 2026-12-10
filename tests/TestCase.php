<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if ($app['config']->get('database.default') !== 'mysql' || $app['config']->get('database.connections.mysql.database') !== 'geek_market_v3_test') {
            throw new \RuntimeException('Тесты разрешены только в MySQL geek_market_v3_test. Проверьте .env.testing.');
        }

        return $app;
    }
}

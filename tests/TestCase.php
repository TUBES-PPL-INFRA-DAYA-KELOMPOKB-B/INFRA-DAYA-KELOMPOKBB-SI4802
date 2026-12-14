<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $prev = set_error_handler(function (int $severity, string $message, string $file, int $line) use (&$prev) {
            if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
                return true;
            }

            return $prev ? $prev($severity, $message, $file, $line) : false;
        });

        try {
            return parent::createApplication();
        } finally {
            restore_error_handler();
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        }
    }
}

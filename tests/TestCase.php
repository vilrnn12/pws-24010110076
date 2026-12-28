<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;

abstract class TestCase extends BaseTestCase
{
    protected function captureLog(string $channel): string
    {
        $path = storage_path("logs/test-{$channel}.log");
        @unlink($path);

        config(["logging.channels.{$channel}" => [
            'driver' => 'single',
            'path' => $path,
            'formatter' => JsonFormatter::class,
        ]]);
        Log::forgetChannel($channel);

        return $path;
    }

    protected function logLines(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);

        return array_map(fn ($line) => json_decode($line, true), $lines);
    }
}

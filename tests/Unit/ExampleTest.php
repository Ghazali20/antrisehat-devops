<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_qa_environment_and_application_configuration_check(): void
    {
        $this->assertGreaterThanOrEqual(80200, PHP_VERSION_ID);
        $this->assertFileExists(__DIR__ . '/../../composer.json');
        $this->assertFileExists(__DIR__ . '/../../Dockerfile');
        $this->assertFileExists(__DIR__ . '/../../compose.yaml');
    }
}

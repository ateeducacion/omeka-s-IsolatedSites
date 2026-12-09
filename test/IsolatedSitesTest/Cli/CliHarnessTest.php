<?php

declare(strict_types=1);

namespace IsolatedSitesTest\Cli;

use IsolatedSitesTest\Support\CliHarness;
use OSC\Extension\Command;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

/**
 * The OSC\Extension interfaces use an enum (PHP 8.1); omeka-s-cli itself requires PHP 8.1.
 *
 * @requires PHP 8.1
 */
class CliHarnessTest extends TestCase
{
    public function testRunsACommandAndCapturesStreams(): void
    {
        $command = new class implements Command {
            public function configure(Definition $definition): void
            {
                $definition->name('demo:run')
                    ->argument('[id]', 'Id', 'intval', '7')
                    ->option('-f --force', 'Force')
                    ->option('-o --output <file>', 'File')
                    ->outputFormats(OutputFormat::Json);
            }

            public function execute(Input $input, Context $context): int
            {
                $context->reporter()->warning('w');
                $context->output()->formatted($input->values());
                return 3;
            }
        };

        $harness = new CliHarness();
        $this->assertSame(3, $harness->run($command, ['force' => true]));
        $this->assertSame(['id' => '7', 'force' => true, 'output' => null], json_decode($harness->stdout, true));
        $this->assertSame([['warning', 'w']], $harness->messages);

        // The filter converts a given value; a left-out optional argument keeps its default.
        $harness->run($command, ['id' => '9']);
        $this->assertSame(9, json_decode($harness->stdout, true)['id']);
        $this->assertSame('demo:run', $harness->definition['name']);
        $this->assertSame(['force', 'output'], array_keys($harness->definition['options']));
    }

    public function testUndeclaredInputNameThrows(): void
    {
        $command = new class implements Command {
            public function configure(Definition $definition): void
            {
                $definition->name('demo:run');
            }

            public function execute(Input $input, Context $context): int
            {
                return $input->value('typo');
            }
        };

        $this->expectException(\InvalidArgumentException::class);
        (new CliHarness())->run($command);
    }
}

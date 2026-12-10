<?php

declare(strict_types=1);

namespace IsolatedSitesTest\Support;

use Laminas\ServiceManager\ServiceManager;
use OSC\Extension\Command;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\Omeka;
use OSC\Extension\Output;
use OSC\Extension\OutputFormat;
use OSC\Extension\Reporter;
use OSC\Extension\Verbosity;

/**
 * Runs an omeka-s-cli extension command the way omeka-s-cli does, without omeka-s-cli:
 * configure(), then execute() with the given input, capturing stdout data and stderr messages.
 *
 * Input is given already parsed, keyed by camelCase name; the format flag as $format.
 */
class CliHarness implements Context, Definition, Input, Omeka, Output, Reporter
{
    /** @var string Data the command printed (stdout). */
    public $stdout = '';

    /** @var array<int, array{0: string, 1: string}> Messages the command reported (stderr). */
    public $messages = [];

    /** @var array<string, mixed> What configure() declared. */
    public $definition = [];

    /** @var ServiceManager */
    private $services;

    /** @var array<string, mixed> */
    private $values = [];

    /** @var OutputFormat|null */
    private $format;

    /**
     * @param array<string, mixed> $services The services the command may get, by name; the API manager
     *                                       as 'Omeka\ApiManager'.
     */
    public function __construct(array $services = [])
    {
        $this->services = new ServiceManager(['services' => $services]);
    }

    /** @param array<string, mixed> $input */
    public function run(Command $command, array $input = [], ?OutputFormat $format = null): int
    {
        $this->stdout = '';
        $this->messages = [];
        $this->definition = ['name' => null, 'description' => null, 'arguments' => [], 'options' => [],
            'usages' => [], 'formats' => []];
        $command->configure($this);

        $this->values = [];
        foreach ($this->definition['arguments'] + $this->definition['options'] as $name => $declared) {
            $this->values[$name] = array_key_exists($name, $input)
                ? self::filtered($declared, $input[$name])
                : $declared['default'];
        }
        $undeclared = array_diff(array_keys($input), array_keys($this->values));
        if ($undeclared) {
            throw new \InvalidArgumentException('Undeclared input: ' . implode(', ', $undeclared));
        }
        if ($format !== null && !in_array($format, $this->definition['formats'], true)) {
            throw new \InvalidArgumentException("The command does not offer --{$format->value}.");
        }
        $this->format = $format;

        return $command->execute($this, $this);
    }

    /**
     * Like omeka-s-cli: the filter converts each given value; a left-out value keeps its default.
     *
     * @param array<string, mixed> $declared
     */
    private static function filtered(array $declared, mixed $value): mixed
    {
        $filter = $declared['filter'];
        if ($filter === null || is_bool($value)) {
            return $value;
        }
        return is_array($value) ? array_map($filter, $value) : $filter($value);
    }

    private static function camelCase(string $name): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $name))));
    }

    // Definition

    public function name(string $name): static
    {
        $this->definition['name'] = $name;
        return $this;
    }

    public function description(string $description): static
    {
        $this->definition['description'] = $description;
        return $this;
    }

    public function argument(
        string $spec,
        string $description = '',
        ?callable $filter = null,
        mixed $default = null
    ): static {
        $name = self::camelCase(trim($spec, '<>[].'));
        $this->definition['arguments'][$name] = ['spec' => $spec, 'filter' => $filter, 'description' => $description,
            'default' => $default];
        return $this;
    }

    public function option(
        string $spec,
        string $description = '',
        ?callable $filter = null,
        mixed $default = null
    ): static {
        preg_match('/--([a-z0-9-]+)\s*(.*)$/', $spec, $match);
        $switch = $match[2] === '';
        $this->definition['options'][self::camelCase($match[1])] = ['spec' => $spec, 'filter' => $filter,
            'description' => $description, 'switch' => $switch, 'default' => $switch ? false : $default];
        return $this;
    }

    public function usage(string $text): static
    {
        $this->definition['usages'][] = $text;
        return $this;
    }

    public function outputFormats(OutputFormat ...$formats): static
    {
        $this->definition['formats'] = $formats;
        return $this;
    }

    // Input

    public function value(string $name): mixed
    {
        if (!array_key_exists($name, $this->values)) {
            throw new \InvalidArgumentException("Undeclared argument or option '{$name}'.");
        }
        return $this->values[$name];
    }

    public function values(): array
    {
        return $this->values;
    }

    // Context

    public function reporter(): Reporter
    {
        return $this;
    }

    public function output(): Output
    {
        return $this;
    }

    public function omeka(): Omeka
    {
        return $this;
    }

    public function isOffline(): bool
    {
        return true;
    }

    // Omeka

    public function getPath(): string
    {
        return sys_get_temp_dir();
    }

    public function getServiceManager(): ServiceManager
    {
        return $this->services;
    }

    public function getApi(): \Omeka\Api\Manager
    {
        return $this->services->get('Omeka\ApiManager');
    }

    // Output

    public function format(OutputFormat $default): OutputFormat
    {
        return $this->format ?? $default;
    }

    public function formatted(mixed $data, OutputFormat $default = OutputFormat::Json): void
    {
        // Every format as JSON: tests assert on the data, not on table layout.
        $this->stdout .= json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            . "\n";
    }

    public function raw(string $text): void
    {
        $this->stdout .= $text;
    }

    // Reporter

    public function note(string $message): void
    {
        $this->messages[] = ['note', $message];
    }

    public function info(string $message): void
    {
        $this->messages[] = ['info', $message];
    }

    public function success(string $message): void
    {
        $this->messages[] = ['success', $message];
    }

    public function warning(string $message): void
    {
        $this->messages[] = ['warning', $message];
    }

    public function error(string $message): void
    {
        $this->messages[] = ['error', $message];
    }

    public function debug(string $message): void
    {
        $this->messages[] = ['debug', $message];
    }

    public function section(string $title, ?string $detail = null, ?string $status = null): void
    {
        $this->messages[] = ['section', $title];
    }

    public function isVerbose(Verbosity $level): bool
    {
        return true;
    }
}

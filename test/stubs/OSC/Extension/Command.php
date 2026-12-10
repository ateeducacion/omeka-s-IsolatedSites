<?php

namespace OSC\Extension;

/**
 * A command provided by an Omeka S module.
 *
 * Register it in the module's config/module.config.php:
 *     'omeka_s_cli' => ['commands' => [\MyModule\Cli\ListCommand::class]]
 * While the module is active, omeka-s-cli lists and runs it like its own commands. The class is
 * instantiated without constructor arguments.
 *
 * Lifecycle: omeka-s-cli calls configure() to learn the name, arguments and options, parses the command
 * line (adding the global options --base-path, -q, -v, --offline, --color; omeka-s-cli handles those,
 * and Input holds only the command's own), then calls execute().
 *
 * This interface never gains a required method: new hooks come as separate, optional interfaces. The
 * other interfaces are implemented by omeka-s-cli and may gain methods in a minor release.
 */
interface Command
{
    /** Declare the command's name, description, arguments, options and output formats. */
    public function configure(Definition $definition): void;

    /**
     * Run the command.
     *
     * @return int The exit code: 0 for success. An exception thrown from here prints its message as an
     *             error (the trace only with --debug) and exits 255.
     */
    public function execute(Input $input, Context $context): int;
}

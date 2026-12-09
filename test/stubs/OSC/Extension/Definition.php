<?php

namespace OSC\Extension;

/**
 * What configure() declares. Every method returns the definition, so calls can be chained.
 *
 * A definition omeka-s-cli can't use (a reserved name or flag, a malformed spec) leaves the command out
 * with a warning; the other commands keep working.
 */
interface Definition
{
    /**
     * The command name as typed, always 'prefix:name', e.g. 'code-snippet:list': two words joined by one
     * ':', each a lowercase letter followed by lowercase letters and digits, in parts joined by single
     * hyphens (the form of omeka-s-cli's own commands). The prefix must not be one that omeka-s-cli's own
     * commands use (module:, core:, item:, …).
     */
    public function name(string $name): static;

    /** One line, shown in the command list and in --help. */
    public function description(string $description): static;

    /**
     * A positional argument, read in the order declared.
     *
     * @param string        $spec    '<file>' required, '[file]' optional; '<files...>' and '[files...]'
     *                               repeat (the value is a list), and only the last argument may repeat.
     *                               Declare the required arguments before the optional ones. The name must
     *                               differ from help and version, and from json, table and csv when the
     *                               command offers them.
     * @param callable|null $filter  Converts the given value, e.g. 'intval'; it may throw to refuse the value
     *                               (the message is printed as an error). For a repeating argument it
     *                               converts each value. Not used for the default of an optional argument
     *                               left out.
     * @param mixed         $default Value when an optional argument is left out.
     */
    public function argument(string $spec, string $description = '', ?callable $filter = null, mixed $default = null): static;

    /**
     * An option. Options are never required: one that is not given has its default.
     *
     * @param string        $spec    The flags, short form optional, then what the option takes:
     *                               - '-f --force': a switch, true when given, false when not;
     *                               - '--level <n>': a value, which must follow when the option is given;
     *                               - '--level [n]': an optional value, true when given without one.
     *                               An option takes one value ('<n...>' is refused). A flag is a plain
     *                               name: '--no-cache' is the switch noCache, true when given.
     *                               Must not reuse a flag omeka-s-cli already uses: the global options
     *                               (-h --help, -V --version, -b --base-path, --color, --debug, --offline,
     *                               --skip-extensions, --verbosity, -q --quiet, -v --verbose, --nested) and
     *                               the format flags the command offers (-j, -t, -c). Later releases may add
     *                               global options; a command whose flag then clashes is left out with a
     *                               warning.
     * @param callable|null $filter  Converts a given value, e.g. 'intval'; it may throw to refuse the value
     *                               (the message is printed as an error). Not used for a switch.
     * @param mixed         $default Value when the option is not given. Not used for a switch, which is
     *                               always false then.
     */
    public function option(string $spec, string $description = '', ?callable $filter = null, mixed $default = null): static;

    /** One example invocation, shown in --help; call it again for more. */
    public function usage(string $text): static;

    /** The data formats the command offers; each adds its flag (-j, -t, -c). */
    public function outputFormats(OutputFormat ...$formats): static;
}

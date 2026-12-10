<?php

namespace OSC\Extension;

/**
 * Messages for the user. They go to stderr, so they never mix with data on stdout, and follow the
 * verbosity (see Verbosity): -q leaves only errors; -vv adds debug(). Each call prints one line. Colour
 * only marks status, and is off when the output is not a terminal, with NO_COLOR, or with --color never.
 */
interface Reporter
{
    /** A step or remark, e.g. 'Exporting 12 snippets'. Shown from Verbosity::Outcomes. */
    public function note(string $message): void;

    /** Detail: why or where (selected versions, paths, URLs). Shown from Verbosity::Detail, the default. */
    public function info(string $message): void;

    /** An outcome, e.g. 'Snippet 3 deleted.'. Shown in green, from Verbosity::Outcomes. */
    public function success(string $message): void;

    /** Something the user should know about that did not stop the command. Shown in yellow, from Verbosity::Outcomes. */
    public function warning(string $message): void;

    /**
     * An error message, shown in red, always (also with -q). To fail the command, return a non-zero exit
     * code or throw.
     */
    public function error(string $message): void;

    /** Shown dimmed, from Verbosity::Debug (-vv). */
    public function debug(string $message): void;

    /**
     * A heading for a group of messages, with an optional detail and status, e.g. 'Modules', 'CodeSnippets',
     * 'installed'. Shown from Verbosity::Outcomes.
     */
    public function section(string $title, ?string $detail = null, ?string $status = null): void;

    /**
     * Whether the run is at least this verbose, e.g. isVerbose(Verbosity::Debug) before collecting detail
     * only debug() would show.
     */
    public function isVerbose(Verbosity $level): bool;
}

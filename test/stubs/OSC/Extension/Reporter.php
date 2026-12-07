<?php

namespace OSC\Extension;

/**
 * Messages for the user. They go to stderr, so they never mix with data on stdout, and follow the
 * verbosity: -q leaves only errors; -v adds debug(). Each call prints one line. Colour only marks
 * status, and is off when the output is not a terminal, with NO_COLOR, or with --color never.
 */
interface Reporter
{
    /** A step or remark, e.g. 'Exporting 12 snippets'. */
    public function note(string $message): void;

    /** Detail: why or where (selected versions, paths, URLs). */
    public function info(string $message): void;

    /** An outcome, e.g. 'Snippet 3 deleted.'. Shown in green. */
    public function success(string $message): void;

    /** Something the user should know about that did not stop the command. Shown in yellow. */
    public function warning(string $message): void;

    /**
     * An error message, shown in red, also with -q. To fail the command, return a non-zero exit code
     * or throw.
     */
    public function error(string $message): void;

    /** Only shown with -v. Shown dimmed. */
    public function debug(string $message): void;

    /** A heading for a group of messages, with an optional detail and status, e.g. 'Modules', 'CodeSnippets', 'installed'. */
    public function section(string $title, ?string $detail = null, ?string $status = null): void;
}

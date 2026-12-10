<?php

namespace OSC\Extension;

/** The parsed command line. Only the command's own arguments and options; never the global ones. */
interface Input
{
    /**
     * One argument or option by its camelCase name ('--active-only' → 'activeOnly', '[file]' → 'file').
     *
     * @throws \InvalidArgumentException For a name the command did not declare (catches typos).
     */
    public function value(string $name): mixed;

    /**
     * All of the command's arguments and options, keyed by camelCase name, in declaration order. One that
     * was not given has its default (a switch: false; otherwise null unless declared).
     */
    public function values(): array;
}

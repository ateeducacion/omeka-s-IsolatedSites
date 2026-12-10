<?php

namespace OSC\Extension;

/** What execute() can use besides its input. */
interface Context
{
    /** Messages for the user. */
    public function reporter(): Reporter;

    /** Data: the command's result. */
    public function output(): Output;

    /** The running Omeka S: installed, bootstrapped, with administrator rights. */
    public function omeka(): Omeka;

    /**
     * Whether the user asked not to contact remote services (--offline, OMEKA_S_CLI_OFFLINE). A command that
     * calls a remote service of its own should honour it: skip the call, or fail with a clear message.
     */
    public function isOffline(): bool;
}

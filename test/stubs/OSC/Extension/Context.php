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
}

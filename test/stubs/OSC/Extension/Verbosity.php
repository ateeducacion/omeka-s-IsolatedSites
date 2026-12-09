<?php

namespace OSC\Extension;

/**
 * How much the user asked to see, from least to most:
 * - Quiet (-q): errors only;
 * - Outcomes: also warnings, outcomes, notes and sections;
 * - Detail (the default): also info();
 * - Verbose (-v): also the detail of sub-commands;
 * - Debug (-vv): also debug().
 *
 * Ask with Reporter::isVerbose(). A minor release may add a level, so never match every case without a
 * default arm.
 */
enum Verbosity
{
    case Quiet;
    case Outcomes;
    case Detail;
    case Verbose;
    case Debug;
}

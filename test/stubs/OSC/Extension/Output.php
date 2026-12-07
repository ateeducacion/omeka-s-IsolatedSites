<?php

namespace OSC\Extension;

/** Data output on stdout. Never silenced by -q. */
interface Output
{
    /** The format the user chose with -j/-t/-c, or $default when none was given. */
    public function format(OutputFormat $default): OutputFormat;

    /**
     * Print data in the chosen format (see format()). Table and CSV take a list of rows (arrays of
     * columns); other data is printed as JSON.
     */
    public function formatted(mixed $data, OutputFormat $default = OutputFormat::Json): void;

    /** Print text exactly as given, e.g. an exported document. */
    public function raw(string $text): void;
}

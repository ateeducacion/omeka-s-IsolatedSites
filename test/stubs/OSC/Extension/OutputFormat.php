<?php

namespace OSC\Extension;

/** The data formats a command can offer, with their flags. */
enum OutputFormat: string
{
    case Json = 'json';    // -j / --json
    case Table = 'table';  // -t / --table
    case Csv = 'csv';      // -c / --csv
}

<?php

namespace App\Enums;

/**
 * The form a catalogue record comes in. Each format is its own catalogue record.
 */
enum BookFormat: string
{
    case Print = 'print';
    case LargePrint = 'large-print';
    case Audiobook = 'audiobook';
}

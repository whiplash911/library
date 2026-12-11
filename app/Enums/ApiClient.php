<?php

namespace App\Enums;

/**
 * The clients allowed to request an API token. Each token is named after its client.
 */
enum ApiClient: string
{
    case Spa = 'spa';
    case Mobile = 'mobile';
}

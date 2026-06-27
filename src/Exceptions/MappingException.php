<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Exceptions;

use Exception;

class MappingException extends Exception
{
    public static function notConfigured(): self
    {
        return new self('The content connector has not been configured with valid table mappings.');
    }

    public static function missingIdentifier(string $field = 'slug'): self
    {
        return new self("The required unique identifier field [{$field}] is not mapped to a local column. Idempotent sync aborted.");
    }
}
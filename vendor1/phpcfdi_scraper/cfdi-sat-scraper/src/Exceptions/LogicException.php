<?php

declare(strict_types=1);

namespace phpcfdi_scraper\CfdiSatScraper\Exceptions;

use Throwable;

class LogicException extends \LogicException implements SatException
{
    public static function generic(string $message, Throwable $previous = null): self
    {
        return new self($message, 0, $previous);
    }
}

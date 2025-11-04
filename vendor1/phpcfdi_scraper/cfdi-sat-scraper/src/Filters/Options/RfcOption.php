<?php

declare(strict_types=1);

namespace phpcfdi_scraper\CfdiSatScraper\Filters\Options;

use phpcfdi_scraper\CfdiSatScraper\Contracts\FilterOption;

/**
 * RFC Option
 */
class RfcOption implements FilterOption
{
    /** @var string */
    protected $value;

    public function __construct(string $rfc)
    {
        $this->value = mb_strtoupper($rfc);
    }

    public function nameIndex(): string
    {
        return 'ctl00$MainContent$TxtRfcReceptor';
    }

    public function value(): string
    {
        return $this->value;
    }
}

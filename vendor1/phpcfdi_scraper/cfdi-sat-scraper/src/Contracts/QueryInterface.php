<?php

declare(strict_types=1);

namespace phpcfdi_scraper\CfdiSatScraper\Contracts;

use phpcfdi_scraper\CfdiSatScraper\Filters\DownloadType;

interface QueryInterface
{
    public function getDownloadType(): DownloadType;
}

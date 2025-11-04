<?php

declare(strict_types=1);

namespace phpcfdi_scraper\CfdiSatScraper\Contracts;

use phpcfdi_scraper\CfdiSatScraper\Exceptions\LoginException;
use phpcfdi_scraper\CfdiSatScraper\Exceptions\SatException;
use phpcfdi_scraper\CfdiSatScraper\Filters\DownloadType;
use phpcfdi_scraper\CfdiSatScraper\MetadataList;
use phpcfdi_scraper\CfdiSatScraper\QueryByFilters;
use phpcfdi_scraper\CfdiSatScraper\ResourceDownloader;
use phpcfdi_scraper\CfdiSatScraper\ResourceType;
use phpcfdi_scraper\CfdiSatScraper\SatScraper;

interface SatScraperInterface
{
    /**
     * Create a ResourceDownloader object with (optionally) a MetadataList.
     * Use the ResourceDownloader to retrieve the CFDI related files.
     *
     * @param ResourceType|null $resourceType
     * @param MetadataList|null $metadataList
     * @param int $concurrency
     * @return ResourceDownloader
     */
    public function resourceDownloader(
        ResourceType $resourceType = null,
        ?MetadataList $metadataList = null,
        int $concurrency = ResourceDownloader::DEFAULT_CONCURRENCY
    ): ResourceDownloader;

    /**
     * Initializes session on SAT
     *
     * @return SatScraper
     * @throws LoginException if session is not alive
     */
    public function confirmSessionIsAlive(): SatScraper;

    /**
     * Retrieve the MetadataList using specific UUIDS to download
     *
     * @param string[] $uuids
     * @param DownloadType $downloadType
     * @return MetadataList
     * @throws SatException on session or connection exception
     */
    public function listByUuids(array $uuids, DownloadType $downloadType): MetadataList;

    /**
     * Retrieve the MetadataList based on the query, but uses full days on dates (without time parts)
     *
     * @param QueryByFilters $query
     * @return MetadataList
     * @throws SatException on session or connection exception
     */
    public function listByPeriod(QueryByFilters $query): MetadataList;

    /**
     * Retrieve the MetadataList based on the query, but uses the period considering dates and times
     *
     * @param QueryByFilters $query
     * @return MetadataList
     * @throws SatException on session or connection exception
     */
    public function listByDateTime(QueryByFilters $query): MetadataList;
}

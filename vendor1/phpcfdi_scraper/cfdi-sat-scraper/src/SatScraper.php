<?php

declare(strict_types=1);

namespace PhpCfdi_scraper\CfdiSatScraper;

use PhpCfdi_scraper\CfdiSatScraper\Contracts\MetadataMessageHandler;
use PhpCfdi_scraper\CfdiSatScraper\Contracts\SatScraperInterface;
use PhpCfdi_scraper\CfdiSatScraper\Filters\DownloadType;
use PhpCfdi_scraper\CfdiSatScraper\Internal\MetadataDownloader;
use PhpCfdi_scraper\CfdiSatScraper\Internal\QueryResolver;
use PhpCfdi_scraper\CfdiSatScraper\Sessions\SessionManager;

class SatScraper implements SatScraperInterface
{
    /** @var SessionManager */
    private $sessionManager;

    /** @var SatHttpGateway */
    private $satHttpGateway;

    /** @var MetadataMessageHandler */
    protected $metadataMessageHandler;

    /**
     * SatScraper constructor.
     *
     * @param SessionManager $sessionManager
     * @param SatHttpGateway|null $satHttpGateway
     * @param MetadataMessageHandler|null $metadataMessageHandler
     */
    public function __construct(
        SessionManager $sessionManager,
        ?SatHttpGateway $satHttpGateway = null,
        ?MetadataMessageHandler $metadataMessageHandler = null
    ) {
        $this->sessionManager = $sessionManager;
        $this->satHttpGateway = $satHttpGateway ?? $this->createDefaultSatHttpGateway();
        $this->metadataMessageHandler = $metadataMessageHandler ?? new NullMetadataMessageHandler();
    }

    /**
     * Method factory to create a MetadataDownloader
     *
     * @internal
     */
    protected function createMetadataDownloader(): MetadataDownloader
    {
        return new MetadataDownloader($this->createQueryResolver(), $this->metadataMessageHandler);
    }

    /**
     * Method factory to create a SatHttpGateway
     *
     * @internal
     */
    protected function createDefaultSatHttpGateway(): SatHttpGateway
    {
        return new SatHttpGateway();
    }

    /**
     * Method factory to create a QueryResolver
     *
     * @internal
     */
    protected function createQueryResolver(): QueryResolver
    {
        return new QueryResolver($this->satHttpGateway);
    }

    public function resourceDownloader(
        ResourceType $resourceType = null,
        ?MetadataList $metadataList = null,
        int $concurrency = ResourceDownloader::DEFAULT_CONCURRENCY
    ): ResourceDownloader {
        $resourceType = $resourceType ?? ResourceType::xml();
        return new ResourceDownloader($this->satHttpGateway, $resourceType, $metadataList, $concurrency);
    }

    public function confirmSessionIsAlive(): self
    {
        $sessionManager = $this->getSessionManager();
        $sessionManager->setHttpGateway($this->getSatHttpGateway());

        if (! $sessionManager->hasLogin()) {
            $sessionManager->login();
        }
        $sessionManager->accessPortalMainPage();

        return $this;
    }

    public function listByUuids(array $uuids, DownloadType $downloadType): MetadataList
    {
        $this->confirmSessionIsAlive();
        return $this->createMetadataDownloader()->downloadByUuids($uuids, $downloadType);
    }

    public function listByPeriod(QueryByFilters $query): MetadataList
    {
        $this->confirmSessionIsAlive();
        return $this->createMetadataDownloader()->downloadByDate($query);
    }

    public function listByDateTime(QueryByFilters $query): MetadataList
    {
        $this->confirmSessionIsAlive();
        return $this->createMetadataDownloader()->downloadByDateTime($query);
    }

    public function getSessionManager(): SessionManager
    {
        return $this->sessionManager;
    }

    public function getSatHttpGateway(): SatHttpGateway
    {
        return $this->satHttpGateway;
    }

    public function getMetadataMessageHandler(): MetadataMessageHandler
    {
        return $this->metadataMessageHandler;
    }
}

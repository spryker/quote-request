<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\QuoteRequestVersionCollectionTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Orm\Zed\QuoteRequest\Persistence\SpyQuoteRequestVersion;
use Propel\Runtime\Collection\Collection;
use Spryker\Zed\QuoteRequest\Dependency\Service\QuoteRequestToUtilEncodingServiceInterface;
use Spryker\Zed\QuoteRequest\QuoteRequestConfig;

class QuoteRequestVersionMapper
{
    /**
     * @var \Spryker\Zed\QuoteRequest\QuoteRequestConfig
     */
    protected $quoteRequestConfig;

    /**
     * @var \Spryker\Zed\QuoteRequest\Dependency\Service\QuoteRequestToUtilEncodingServiceInterface
     */
    protected $encodingService;

    public function __construct(
        QuoteRequestConfig $quoteRequestConfig,
        QuoteRequestToUtilEncodingServiceInterface $encodingService
    ) {
        $this->quoteRequestConfig = $quoteRequestConfig;
        $this->encodingService = $encodingService;
    }

    public function mapEntityCollectionToTransferCollection(
        Collection $quoteRequestEntities
    ): QuoteRequestVersionCollectionTransfer {
        $quoteRequestVersionCollectionTransfer = new QuoteRequestVersionCollectionTransfer();

        foreach ($quoteRequestEntities as $quoteRequestEntity) {
            $quoteRequestVersionTransfer = $this->mapQuoteRequestVersionEntityToQuoteRequestVersionTransfer(
                $quoteRequestEntity,
                new QuoteRequestVersionTransfer(),
            );
            $quoteRequestVersionCollectionTransfer->addQuoteRequestVersion($quoteRequestVersionTransfer);
        }

        return $quoteRequestVersionCollectionTransfer;
    }

    protected function mapQuoteRequestVersionEntityToQuoteRequestVersionTransfer(
        SpyQuoteRequestVersion $quoteRequestVersionEntity,
        QuoteRequestVersionTransfer $quoteRequestVersionTransfer
    ): QuoteRequestVersionTransfer {
        $quoteRequestVersionTransfer->fromArray($quoteRequestVersionEntity->toArray(), true);
        $quoteRequestVersionTransfer->setMetadata($this->decodeMetadata($quoteRequestVersionEntity));

        if ($quoteRequestVersionEntity->getQuote()) {
            $quoteRequestVersionTransfer->setQuote($this->decodeQuote($quoteRequestVersionEntity->getQuote()));
        }

        return $quoteRequestVersionTransfer;
    }

    public function mapQuoteRequestVersionTransferToQuoteRequestVersionEntity(
        QuoteRequestVersionTransfer $quoteRequestVersionTransfer,
        SpyQuoteRequestVersion $quoteRequestVersionEntity
    ): SpyQuoteRequestVersion {
        $data = $quoteRequestVersionTransfer->modifiedToArray();
        unset($data['quote']);
        unset($data['metadata']);

        $quoteRequestVersionEntity->fromArray($data);

        $quoteData = $this->filterDisallowedQuoteData($quoteRequestVersionTransfer->getQuote());

        $quoteRequestVersionEntity
            ->setQuote($this->encodeQuoteData($quoteData))
            ->setMetadata($this->encodeMetadata($quoteRequestVersionTransfer));

        return $quoteRequestVersionEntity;
    }

    protected function decodeQuote(string $encodedQuoteData): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->fromArray($this->decodeQuoteData($encodedQuoteData), true);
    }

    protected function decodeQuoteData(string $data): array
    {
        return $this->encodingService->decodeJson($data, true);
    }

    protected function decodeMetadata(SpyQuoteRequestVersion $quoteRequestVersionEntity): array
    {
        return $this->encodingService->decodeJson($quoteRequestVersionEntity->getMetadata(), true);
    }

    protected function encodeMetadata(QuoteRequestVersionTransfer $quoteRequestVersionTransfer): string
    {
        return $this->encodingService->encodeJson($quoteRequestVersionTransfer->getMetadata(), JSON_OBJECT_AS_ARRAY);
    }

    protected function encodeQuoteData(array $quoteData): string
    {
        return $this->encodingService->encodeJson($quoteData, JSON_OBJECT_AS_ARRAY);
    }

    protected function filterDisallowedQuoteData(QuoteTransfer $quoteTransfer): array
    {
        $quoteData = $quoteTransfer->modifiedToArray(true, true);

        return $this->extractAllowedFields($quoteData, $this->quoteRequestConfig->getQuoteFieldsAllowedForSaving());
    }

    /**
     * @param array<string, mixed> $quoteData
     * @param array<int|string, string|array<int|string, mixed>> $keys
     *
     * @return array<string, mixed>
     */
    protected function extractAllowedFields(array $quoteData, array $keys): array
    {
        $result = [];

        foreach ($keys as $key => $dataKey) {
            if (is_array($dataKey) && is_string($key) && isset($quoteData[$key])) {
                $result[$key] = $this->extractAllowedFields($quoteData[$key], $dataKey);

                continue;
            }

            if (is_string($dataKey) && isset($quoteData[$dataKey])) {
                $result[$dataKey] = $quoteData[$dataKey];
            }
        }

        return $result;
    }
}

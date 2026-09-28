<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest\Business\Reader;

use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\MessageTransfer;
use Generated\Shared\Transfer\QuoteRequestCollectionTransfer;
use Generated\Shared\Transfer\QuoteRequestFilterTransfer;
use Generated\Shared\Transfer\QuoteRequestResponseTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionCollectionTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionFilterTransfer;
use Spryker\Zed\QuoteRequest\Dependency\Facade\QuoteRequestToCompanyUserFacadeInterface;
use Spryker\Zed\QuoteRequest\Persistence\QuoteRequestRepositoryInterface;

class QuoteRequestReader implements QuoteRequestReaderInterface
{
    /**
     * @var string
     */
    protected const GLOSSARY_KEY_QUOTE_REQUEST_NOT_EXISTS = 'quote_request.validation.error.not_exists';

    /**
     * @var \Spryker\Zed\QuoteRequest\Persistence\QuoteRequestRepositoryInterface
     */
    protected $quoteRequestRepository;

    /**
     * @var \Spryker\Zed\QuoteRequest\Dependency\Facade\QuoteRequestToCompanyUserFacadeInterface
     */
    protected $companyUserFacade;

    public function __construct(
        QuoteRequestRepositoryInterface $quoteRequestRepository,
        QuoteRequestToCompanyUserFacadeInterface $companyUserFacade
    ) {
        $this->quoteRequestRepository = $quoteRequestRepository;
        $this->companyUserFacade = $companyUserFacade;
    }

    public function getQuoteRequest(QuoteRequestFilterTransfer $quoteRequestFilterTransfer): QuoteRequestResponseTransfer
    {
        $quoteRequestFilterTransfer->requireQuoteRequestReference();

        $quoteRequestFilterTransfer = (new QuoteRequestFilterTransfer())
            ->fromArray($quoteRequestFilterTransfer->toArray(), true);

        if ($quoteRequestFilterTransfer->getIdCompanyUser()) {
            $quoteRequestFilterTransfer->setCompanyUser(
                (new CompanyUserTransfer())->setIdCompanyUser($quoteRequestFilterTransfer->getIdCompanyUser()),
            );
        }

        /** @var array<\Generated\Shared\Transfer\QuoteRequestTransfer> $quoteRequestTransfers */
        $quoteRequestTransfers = $this
            ->getQuoteRequestCollectionByFilter($quoteRequestFilterTransfer)
            ->getQuoteRequests()
            ->getArrayCopy();

        $quoteRequestTransfer = array_shift($quoteRequestTransfers);

        if (!$quoteRequestTransfer) {
            return (new QuoteRequestResponseTransfer())
                ->setIsSuccessful(false)
                ->addMessage((new MessageTransfer())->setValue(static::GLOSSARY_KEY_QUOTE_REQUEST_NOT_EXISTS));
        }

        if ($quoteRequestFilterTransfer->getWithVersions()) {
            $quoteRequestVersionFilterTransfer = (new QuoteRequestVersionFilterTransfer())
                ->setQuoteRequest($quoteRequestTransfer);

            $quoteRequestVersions = $this->getQuoteRequestVersionCollectionByFilter($quoteRequestVersionFilterTransfer)
                ->getQuoteRequestVersions();

            $quoteRequestTransfer->setQuoteRequestVersions($quoteRequestVersions);
        }

        return (new QuoteRequestResponseTransfer())
            ->setIsSuccessful(true)
            ->setQuoteRequest($quoteRequestTransfer);
    }

    public function getQuoteRequestCollectionByFilter(QuoteRequestFilterTransfer $quoteRequestFilterTransfer): QuoteRequestCollectionTransfer
    {
        $quoteRequestCollectionTransfer = $this->quoteRequestRepository
            ->getQuoteRequestCollectionByFilter($quoteRequestFilterTransfer);

        $quoteRequestCollectionTransfer = $this->expandQuoteRequestCollection(
            $quoteRequestCollectionTransfer,
            (bool)$quoteRequestFilterTransfer->getWithVersions(),
        );

        $quoteRequestCollectionTransfer = $this->expandQuoteRequestCollectionWithBusinessUnits($quoteRequestCollectionTransfer);

        return $quoteRequestCollectionTransfer;
    }

    public function getQuoteRequestVersionCollectionByFilter(
        QuoteRequestVersionFilterTransfer $quoteRequestVersionFilterTransfer
    ): QuoteRequestVersionCollectionTransfer {
        return $this->quoteRequestRepository
            ->getQuoteRequestVersionCollectionByFilter($quoteRequestVersionFilterTransfer);
    }

    public function findCustomerReference(CompanyUserTransfer $companyUserTransfer): ?string
    {
        $customerReferences = $this->companyUserFacade
            ->getCustomerReferencesByCompanyUserIds([$companyUserTransfer->getIdCompanyUserOrFail()]);

        return array_shift($customerReferences);
    }

    protected function expandQuoteRequestCollection(
        QuoteRequestCollectionTransfer $quoteRequestCollectionTransfer,
        bool $withVersions = false
    ): QuoteRequestCollectionTransfer {
        foreach ($quoteRequestCollectionTransfer->getQuoteRequests() as $quoteRequestTransfer) {
            $quoteRequestVersionFilterTransfer = (new QuoteRequestVersionFilterTransfer())
                ->setQuoteRequest($quoteRequestTransfer);

            $quoteRequestVersionTransfers = $this->quoteRequestRepository
                ->getQuoteRequestVersionCollectionByFilter($quoteRequestVersionFilterTransfer)
                ->getQuoteRequestVersions();

            if ($withVersions) {
                $quoteRequestTransfer->setQuoteRequestVersions($quoteRequestVersionTransfers);
            }

            $quoteRequestTransfer->setLatestVersion($quoteRequestVersionTransfers->offsetGet(0));

            if (!$quoteRequestTransfer->getIsLatestVersionVisible()) {
                if ($quoteRequestVersionTransfers->offsetExists(1)) {
                    $quoteRequestTransfer->setLatestVisibleVersion($quoteRequestVersionTransfers->offsetGet(1));
                }

                continue;
            }

            $quoteRequestTransfer->setLatestVisibleVersion($quoteRequestTransfer->getLatestVersion());
        }

        return $quoteRequestCollectionTransfer;
    }

    protected function expandQuoteRequestCollectionWithBusinessUnits(
        QuoteRequestCollectionTransfer $quoteRequestCollectionTransfer
    ): QuoteRequestCollectionTransfer {
        if (!$quoteRequestCollectionTransfer->getQuoteRequests()->count()) {
            return $quoteRequestCollectionTransfer;
        }

        $companyUserIds = [];

        foreach ($quoteRequestCollectionTransfer->getQuoteRequests() as $quoteRequestTransfer) {
            if (!in_array($quoteRequestTransfer->getCompanyUser()->getIdCompanyUser(), $companyUserIds, true)) {
                $companyUserIds[] = $quoteRequestTransfer->getCompanyUser()->getIdCompanyUser();
            }
        }

        $companyUserCriteriaFilterTransfer = (new CompanyUserCriteriaFilterTransfer())
            ->setCompanyUserIds($companyUserIds)
            ->setIncludeAnonymizedCustomers(true);

        $companyUserTransfers = $this->companyUserFacade
            ->getCompanyUserCollection($companyUserCriteriaFilterTransfer)
            ->getCompanyUsers()
            ->getArrayCopy();

        $companyUserTransfers = $this->mapCompanyUsers($companyUserTransfers);

        foreach ($quoteRequestCollectionTransfer->getQuoteRequests() as $quoteRequestTransfer) {
            $companyUserTransfer = $companyUserTransfers[$quoteRequestTransfer->getCompanyUser()->getIdCompanyUser()] ?? null;

            if ($companyUserTransfer === null) {
                continue;
            }

            $quoteRequestTransfer->getCompanyUser()
                ->setCompanyBusinessUnit($companyUserTransfer->getCompanyBusinessUnit());

            // The collection read hydrates the company user itself, so the customer behind it is
            // already loaded here. Carrying it over is what lets a collection response answer the
            // same customer fields the item read does. Only ever added, never cleared: a caller
            // that already has a customer on the quote request keeps it.
            if ($companyUserTransfer->getCustomer() !== null) {
                $quoteRequestTransfer->getCompanyUser()->setCustomer($companyUserTransfer->getCustomer());
            }
        }

        return $quoteRequestCollectionTransfer;
    }

    /**
     * @param array<\Generated\Shared\Transfer\CompanyUserTransfer> $companyUserTransfers
     *
     * @return array<\Generated\Shared\Transfer\CompanyUserTransfer>
     */
    protected function mapCompanyUsers(array $companyUserTransfers): array
    {
        $companyUserTransferMap = [];

        foreach ($companyUserTransfers as $companyUserTransfer) {
            $companyUserTransferMap[$companyUserTransfer->getIdCompanyUser()] = $companyUserTransfer;
        }

        return $companyUserTransferMap;
    }

    protected function getErrorResponse(string $message): QuoteRequestResponseTransfer
    {
        $messageTransfer = (new MessageTransfer())
            ->setValue($message);

        return (new QuoteRequestResponseTransfer())
            ->setIsSuccessful(false)
            ->addMessage($messageTransfer);
    }
}

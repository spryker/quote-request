<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest\Persistence;

use DateTime;
use Generated\Shared\Transfer\QuoteRequestTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionTransfer;

interface QuoteRequestEntityManagerInterface
{
    public function createQuoteRequest(QuoteRequestTransfer $quoteRequestTransfer): QuoteRequestTransfer;

    public function updateQuoteRequest(QuoteRequestTransfer $quoteRequestTransfer): QuoteRequestTransfer;

    public function createQuoteRequestVersion(QuoteRequestVersionTransfer $quoteRequestVersionTransfer): QuoteRequestVersionTransfer;

    public function updateQuoteRequestVersion(QuoteRequestVersionTransfer $quoteRequestVersionTransfer): QuoteRequestVersionTransfer;

    public function closeOutdatedQuoteRequests(DateTime $validUntil): void;

    public function updateQuoteRequestStatus(string $quoteRequestReference, string $fromStatus, string $toStatus): bool;

    /**
     * @param array<int> $quoteRequestIds
     *
     * @return void
     */
    public function deleteQuoteRequestsByIds(array $quoteRequestIds): void;

    /**
     * @param array<int> $quoteRequestIds
     *
     * @return void
     */
    public function deleteQuoteRequestVersionsByQuoteRequestIds(array $quoteRequestIds): void;
}

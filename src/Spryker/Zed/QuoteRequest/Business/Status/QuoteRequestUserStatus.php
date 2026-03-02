<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest\Business\Status;

use Generated\Shared\Transfer\QuoteRequestTransfer;
use Spryker\Zed\QuoteRequest\QuoteRequestConfig;

class QuoteRequestUserStatus implements QuoteRequestUserStatusInterface
{
    /**
     * @var \Spryker\Zed\QuoteRequest\QuoteRequestConfig
     */
    protected $quoteRequestConfig;

    public function __construct(QuoteRequestConfig $quoteRequestConfig)
    {
        $this->quoteRequestConfig = $quoteRequestConfig;
    }

    public function isQuoteRequestCancelable(QuoteRequestTransfer $quoteRequestTransfer): bool
    {
        return in_array($quoteRequestTransfer->getStatus(), $this->quoteRequestConfig->getUserCancelableStatuses(), true);
    }

    public function isQuoteRequestEditable(QuoteRequestTransfer $quoteRequestTransfer): bool
    {
        return in_array($quoteRequestTransfer->getStatus(), $this->quoteRequestConfig->getUserEditableStatuses(), true);
    }

    public function isQuoteRequestRevisable(QuoteRequestTransfer $quoteRequestTransfer): bool
    {
        return in_array($quoteRequestTransfer->getStatus(), $this->quoteRequestConfig->getUserRevisableStatuses(), true);
    }
}

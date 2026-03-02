<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\QuoteRequest\Checker;

use Generated\Shared\Transfer\QuoteTransfer;

interface QuoteCheckerInterface
{
    public function isEditableQuoteRequestVersion(QuoteTransfer $quoteTransfer): bool;

    public function isEditableQuoteShipmentSourcePrice(QuoteTransfer $quoteTransfer): bool;
}

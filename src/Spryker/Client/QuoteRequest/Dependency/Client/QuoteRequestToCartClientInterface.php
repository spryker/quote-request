<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\QuoteRequest\Dependency\Client;

use Generated\Shared\Transfer\QuoteTransfer;

interface QuoteRequestToCartClientInterface
{
    public function lockQuote(QuoteTransfer $quoteTransfer): QuoteTransfer;
}

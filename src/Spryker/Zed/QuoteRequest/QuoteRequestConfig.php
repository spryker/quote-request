<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig as SharedQuoteRequestConfig;
use Spryker\Zed\Kernel\AbstractBundleConfig;

/**
 * @method \Spryker\Shared\QuoteRequest\QuoteRequestConfig getSharedConfig()
 */
class QuoteRequestConfig extends AbstractBundleConfig
{
    /**
     * @api
     *
     * @return int
     */
    public function getInitialVersion(): int
    {
        return $this->getSharedConfig()->getInitialVersion();
    }

    /**
     * @api
     *
     * @return string
     */
    public function getInitialStatus(): string
    {
        return SharedQuoteRequestConfig::STATUS_DRAFT;
    }

    /**
     * @api
     *
     * Recursive whitelist definition for transfer persistence.
     * Structure:
     * - String values represent allowed scalar transfer fields
     * - Array keys represent nested transfer properties
     * - Nested arrays define allowed subfields recursively
     *
     * @return array<int|string, string|array<int|string, mixed>>
     */
    public function getQuoteFieldsAllowedForSaving(): array
    {
        return [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::ID_CUSTOMER,
                CustomerTransfer::CUSTOMER_REFERENCE,
                CustomerTransfer::COMPANY_USER_TRANSFER => [
                    CompanyUserTransfer::ID_COMPANY_USER,
                    CompanyUserTransfer::COMPANY,
                    CompanyUserTransfer::COMPANY_BUSINESS_UNIT => [
                        CompanyBusinessUnitTransfer::NAME,
                    ],
                ],
            ],
        ];
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getCancelableStatuses(): array
    {
        return $this->getSharedConfig()->getCancelableStatuses();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getEditableStatuses(): array
    {
        return $this->getSharedConfig()->getEditableStatuses();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getRevisableStatuses(): array
    {
        return $this->getSharedConfig()->getRevisableStatuses();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getUserCancelableStatuses(): array
    {
        return $this->getSharedConfig()->getUserCancelableStatuses();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getUserEditableStatuses(): array
    {
        return $this->getSharedConfig()->getUserEditableStatuses();
    }

    /**
     * @api
     *
     * @return array<string>
     */
    public function getUserRevisableStatuses(): array
    {
        return $this->getSharedConfig()->getUserRevisableStatuses();
    }

    /**
     * @api
     *
     * @return string
     */
    public function getQuoteRequestReferenceFormat(): string
    {
        return '%s-%s';
    }
}

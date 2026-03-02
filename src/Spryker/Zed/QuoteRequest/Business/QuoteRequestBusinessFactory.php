<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\QuoteRequest\Business;

use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\QuoteRequest\Business\Cleaner\QuoteRequestCleaner;
use Spryker\Zed\QuoteRequest\Business\Cleaner\QuoteRequestCleanerInterface;
use Spryker\Zed\QuoteRequest\Business\Reader\QuoteRequestReader;
use Spryker\Zed\QuoteRequest\Business\Reader\QuoteRequestReaderInterface;
use Spryker\Zed\QuoteRequest\Business\ReferenceGenerator\QuoteRequestReferenceGenerator;
use Spryker\Zed\QuoteRequest\Business\ReferenceGenerator\QuoteRequestReferenceGeneratorInterface;
use Spryker\Zed\QuoteRequest\Business\Sanitizer\QuoteRequestVersionSanitizer;
use Spryker\Zed\QuoteRequest\Business\Sanitizer\QuoteRequestVersionSanitizerInterface;
use Spryker\Zed\QuoteRequest\Business\Sender\QuoteRequestSender;
use Spryker\Zed\QuoteRequest\Business\Sender\QuoteRequestSenderInterface;
use Spryker\Zed\QuoteRequest\Business\Sender\QuoteRequestUserSender;
use Spryker\Zed\QuoteRequest\Business\Sender\QuoteRequestUserSenderInterface;
use Spryker\Zed\QuoteRequest\Business\Status\QuoteRequestStatus;
use Spryker\Zed\QuoteRequest\Business\Status\QuoteRequestStatusInterface;
use Spryker\Zed\QuoteRequest\Business\Status\QuoteRequestUserStatus;
use Spryker\Zed\QuoteRequest\Business\Status\QuoteRequestUserStatusInterface;
use Spryker\Zed\QuoteRequest\Business\Validator\QuoteRequestTimeValidator;
use Spryker\Zed\QuoteRequest\Business\Validator\QuoteRequestTimeValidatorInterface;
use Spryker\Zed\QuoteRequest\Business\Validator\QuoteValidator;
use Spryker\Zed\QuoteRequest\Business\Validator\QuoteValidatorInterface;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestTerminator;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestTerminatorInterface;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestUserTerminator;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestUserTerminatorInterface;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestUserWriter;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestUserWriterInterface;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestWriter;
use Spryker\Zed\QuoteRequest\Business\Writer\QuoteRequestWriterInterface;
use Spryker\Zed\QuoteRequest\Dependency\Facade\QuoteRequestToCalculationFacadeInterface;
use Spryker\Zed\QuoteRequest\Dependency\Facade\QuoteRequestToCartFacadeInterface;
use Spryker\Zed\QuoteRequest\Dependency\Facade\QuoteRequestToCompanyUserFacadeInterface;
use Spryker\Zed\QuoteRequest\QuoteRequestDependencyProvider;

/**
 * @method \Spryker\Zed\QuoteRequest\Persistence\QuoteRequestEntityManagerInterface getEntityManager()
 * @method \Spryker\Zed\QuoteRequest\Persistence\QuoteRequestRepositoryInterface getRepository()
 * @method \Spryker\Zed\QuoteRequest\QuoteRequestConfig getConfig()
 */
class QuoteRequestBusinessFactory extends AbstractBusinessFactory
{
    public function createQuoteRequestWriter(): QuoteRequestWriterInterface
    {
        return new QuoteRequestWriter(
            $this->getConfig(),
            $this->getEntityManager(),
            $this->createQuoteRequestReader(),
            $this->createQuoteRequestReferenceGenerator(),
            $this->createQuoteRequestVersionSanitizer(),
            $this->createQuoteRequestStatus(),
            $this->getQuoteRequestValidatorPlugins(),
        );
    }

    public function createQuoteRequestUserWriter(): QuoteRequestUserWriterInterface
    {
        return new QuoteRequestUserWriter(
            $this->getConfig(),
            $this->getEntityManager(),
            $this->createQuoteRequestReader(),
            $this->createQuoteRequestReferenceGenerator(),
            $this->createQuoteRequestVersionSanitizer(),
            $this->createQuoteRequestUserStatus(),
            $this->getQuoteRequestUserValidatorPlugins(),
        );
    }

    public function createQuoteRequestTimeValidator(): QuoteRequestTimeValidatorInterface
    {
        return new QuoteRequestTimeValidator(
            $this->createQuoteRequestReader(),
        );
    }

    public function createQuoteRequestSender(): QuoteRequestSenderInterface
    {
        return new QuoteRequestSender(
            $this->getEntityManager(),
            $this->createQuoteRequestReader(),
        );
    }

    public function createQuoteRequestUserSender(): QuoteRequestUserSenderInterface
    {
        return new QuoteRequestUserSender(
            $this->getEntityManager(),
            $this->createQuoteRequestReader(),
        );
    }

    public function createQuoteRequestTerminator(): QuoteRequestTerminatorInterface
    {
        return new QuoteRequestTerminator(
            $this->getEntityManager(),
            $this->getRepository(),
            $this->createQuoteRequestReader(),
            $this->createQuoteRequestStatus(),
        );
    }

    public function createQuoteRequestUserTerminator(): QuoteRequestUserTerminatorInterface
    {
        return new QuoteRequestUserTerminator(
            $this->getEntityManager(),
            $this->createQuoteRequestReader(),
            $this->createQuoteRequestUserStatus(),
        );
    }

    public function createQuoteRequestReader(): QuoteRequestReaderInterface
    {
        return new QuoteRequestReader(
            $this->getRepository(),
            $this->getCompanyUserFacade(),
        );
    }

    public function createQuoteRequestStatus(): QuoteRequestStatusInterface
    {
        return new QuoteRequestStatus(
            $this->getConfig(),
        );
    }

    public function createQuoteRequestUserStatus(): QuoteRequestUserStatusInterface
    {
        return new QuoteRequestUserStatus(
            $this->getConfig(),
        );
    }

    public function createQuoteRequestReferenceGenerator(): QuoteRequestReferenceGeneratorInterface
    {
        return new QuoteRequestReferenceGenerator(
            $this->getConfig(),
            $this->getRepository(),
        );
    }

    public function createQuoteRequestVersionSanitizer(): QuoteRequestVersionSanitizerInterface
    {
        return new QuoteRequestVersionSanitizer(
            $this->getCartFacade(),
            $this->getCalculationFacade(),
        );
    }

    public function createQuoteRequestCleaner(): QuoteRequestCleanerInterface
    {
        return new QuoteRequestCleaner(
            $this->getRepository(),
            $this->getEntityManager(),
        );
    }

    public function getCompanyUserFacade(): QuoteRequestToCompanyUserFacadeInterface
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::FACADE_COMPANY_USER);
    }

    public function getCalculationFacade(): QuoteRequestToCalculationFacadeInterface
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::FACADE_CALCULATION);
    }

    public function getCartFacade(): QuoteRequestToCartFacadeInterface
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::FACADE_CART);
    }

    /**
     * @return array<\Spryker\Zed\QuoteRequestExtension\Dependency\Plugin\QuoteRequestValidatorPluginInterface>
     */
    public function getQuoteRequestValidatorPlugins(): array
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::PLUGINS_QUOTE_REQUEST_VALIDATOR);
    }

    /**
     * @return array<\Spryker\Zed\QuoteRequestExtension\Dependency\Plugin\QuoteRequestUserValidatorPluginInterface>
     */
    public function getQuoteRequestUserValidatorPlugins(): array
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::PLUGINS_QUOTE_REQUEST_USER_VALIDATOR);
    }

    public function createQuoteValidator(): QuoteValidatorInterface
    {
        return new QuoteValidator(
            $this->getQuoteRequestPreCreateCheckPlugins(),
        );
    }

    /**
     * @return array<\Spryker\Zed\QuoteRequestExtension\Dependency\Plugin\QuoteRequestPreCreateCheckPluginInterface>
     */
    public function getQuoteRequestPreCreateCheckPlugins(): array
    {
        return $this->getProvidedDependency(QuoteRequestDependencyProvider::PLUGINS_QUOTE_REQUEST_QUOTE_CHECK);
    }
}

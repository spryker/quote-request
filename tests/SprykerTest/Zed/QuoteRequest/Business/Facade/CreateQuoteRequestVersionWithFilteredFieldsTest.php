<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\QuoteRequest\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\QuoteRequestFilterTransfer;
use Generated\Shared\Transfer\QuoteRequestTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\QuoteRequest\Business\QuoteRequestBusinessFactory;
use Spryker\Zed\QuoteRequest\Business\QuoteRequestFacade;
use Spryker\Zed\QuoteRequest\Persistence\QuoteRequestEntityManager;
use Spryker\Zed\QuoteRequest\Persistence\QuoteRequestPersistenceFactory;
use Spryker\Zed\QuoteRequest\QuoteRequestConfig;
use SprykerTest\Zed\QuoteRequest\QuoteRequestBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group QuoteRequest
 * @group Business
 * @group Facade
 * @group CreateQuoteRequestVersionWithFilteredFieldsTest
 * Add your own group annotations below this line
 */
class CreateQuoteRequestVersionWithFilteredFieldsTest extends Unit
{
    protected QuoteRequestBusinessTester $tester;

    protected CompanyUserTransfer $companyUserTransfer;

    protected function setUp(): void
    {
        parent::setUp();

        $customerTransfer = $this->tester->haveCustomer();

        $this->companyUserTransfer = $this->tester->createCompanyUser($customerTransfer);
    }

    public function testGivenAllowedCustomerFieldsWhenCreatingQuoteRequestVersionThenFieldsArePersisted(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuoteWithCustomerData();
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME,
                CustomerTransfer::LAST_NAME,
                CustomerTransfer::EMAIL,
            ],
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();

        $this->assertSame('John', $savedCustomer->getFirstName());
        $this->assertSame('Doe', $savedCustomer->getLastName());
        $this->assertSame('john.doe@example.com', $savedCustomer->getEmail());
    }

    public function testGivenDisallowedCustomerFieldsWhenCreatingQuoteRequestVersionThenFieldsAreFiltered(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuoteWithCustomerData();
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME,
            ],
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();
        $this->assertSame('John', $savedCustomer->getFirstName());
        $this->assertNull($savedCustomer->getLastName());
        $this->assertNull($savedCustomer->getEmail());
    }

    public function testGivenNestedCompanyUserFieldsWhenCreatingQuoteRequestVersionThenOnlyAllowedFieldsArePersisted(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuoteWithFullCompanyUserData();
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::ID_CUSTOMER,
                CustomerTransfer::CUSTOMER_REFERENCE,
                CustomerTransfer::COMPANY_USER_TRANSFER => [
                    CompanyUserTransfer::ID_COMPANY_USER,
                    CompanyUserTransfer::CUSTOMER => [
                        CustomerTransfer::FIRST_NAME,
                        CustomerTransfer::EMAIL,
                    ],
                    CompanyUserTransfer::COMPANY => [
                        CompanyTransfer::NAME,
                    ],
                ],
            ],
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();
        $savedCompanyUser = $savedCustomer->getCompanyUserTransfer();
        $this->assertNotNull($savedCompanyUser);
        $this->assertSame(999, $savedCompanyUser->getIdCompanyUser());
        $this->assertSame('Jane', $savedCompanyUser->getCustomer()->getFirstName());
        $this->assertSame('jane@example.com', $savedCompanyUser->getCustomer()->getEmail());
        $this->assertNull($savedCompanyUser->getCustomer()->getLastName());
        $this->assertSame('Acme Corp', $savedCompanyUser->getCompany()->getName());
    }

    public function testGivenDeeplyNestedStructureWhenCreatingQuoteRequestVersionThenRecursiveFilteringWorks(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuoteWithFullCompanyUserData();
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::COMPANY_USER_TRANSFER => [
                    CompanyUserTransfer::COMPANY_BUSINESS_UNIT => [
                        CompanyBusinessUnitTransfer::NAME,
                    ],
                ],
            ],
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();
        $savedCompanyUser = $savedCustomer->getCompanyUserTransfer();
        $this->assertNotNull($savedCompanyUser);
        $this->assertNotNull($savedCompanyUser->getCompanyBusinessUnit());
        $this->assertSame('Sales Department', $savedCompanyUser->getCompanyBusinessUnit()->getName());
        $this->assertNull($savedCompanyUser->getIdCompanyUser());
        $this->assertNull($savedCompanyUser->getCompany());
    }

    public function testGivenNoCustomerInConfigWhenCreatingQuoteRequestVersionThenCustomerDataIsFiltered(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuoteWithCustomerData();
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();
        $this->assertNull($savedCustomer);
    }

    public function testGivenEmptyCompanyUserTransferWhenCreatingQuoteRequestVersionThenNoErrorsOccur(): void
    {
        // Arrange
        $quoteTransfer = $this->tester->createQuoteWithCustomer($this->tester->haveCustomer());
        $quoteRequestTransfer = $this->createQuoteRequestWithQuote($this->companyUserTransfer, $quoteTransfer, [
            QuoteTransfer::ITEMS,
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME,
                CustomerTransfer::COMPANY_USER_TRANSFER => [
                    CompanyUserTransfer::ID_COMPANY_USER,
                ],
            ],
        ]);

        // Act
        $savedQuoteRequestTransfer = $this->retrieveQuoteRequest($quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $savedCustomer = $savedQuoteRequestTransfer->getLatestVersion()->getQuote()->getCustomer();
        $this->assertNotNull($savedCustomer->getFirstName());
        $this->assertNull($savedCustomer->getCompanyUserTransfer());
    }

    protected function createQuoteWithCustomerData(): QuoteTransfer
    {
        $customerTransfer = $this->tester->haveCustomer([
            'firstName' => 'John',
            'lastName' => 'Doe',
            'email' => 'john.doe@example.com',
        ]);

        return $this->tester->createQuoteWithFullCustomerData($customerTransfer);
    }

    protected function createQuoteWithFullCompanyUserData(): QuoteTransfer
    {
        $companyUserTransfer = (new CompanyUserTransfer())
            ->setIdCompanyUser(999)
            ->setCustomer(
                (new CustomerTransfer())
                    ->setFirstName('Jane')
                    ->setLastName('Smith')
                    ->setEmail('jane@example.com'),
            )
            ->setCompany(
                (new CompanyTransfer())
                    ->setName('Acme Corp'),
            )
            ->setCompanyBusinessUnit(
                (new CompanyBusinessUnitTransfer())
                    ->setName('Sales Department'),
            );

        $customerTransfer = $this->tester->haveCustomer([
            'firstName' => 'John',
            'lastName' => 'Doe',
            'email' => 'john.doe@example.com',
        ]);

        $customerTransfer->setCompanyUserTransfer($companyUserTransfer);

        return $this->tester->createQuoteWithFullCustomerData($customerTransfer);
    }

    protected function retrieveQuoteRequest(string $quoteRequestReference): QuoteRequestTransfer
    {
        $filterTransfer = (new QuoteRequestFilterTransfer())
            ->setQuoteRequestReference($quoteRequestReference)
            ->setWithVersions(true)
            ->setIdCompanyUser($this->companyUserTransfer->getIdCompanyUser());

        $quoteRequestResponseTransfer = $this->tester->getFacade()->getQuoteRequest($filterTransfer);

        return $quoteRequestResponseTransfer->getQuoteRequest();
    }

    /**
     * @param array<int|string, string|array<int|string, mixed>> $allowedFields
     */
    protected function getMockedFacade(array $allowedFields): QuoteRequestFacade
    {
        $configMock = $this->getMockBuilder(QuoteRequestConfig::class)
            ->onlyMethods(['getQuoteFieldsAllowedForSaving'])
            ->getMock();
        $configMock->method('getQuoteFieldsAllowedForSaving')->willReturn($allowedFields);
        $configMock->setSharedConfig($this->tester->getSharedModuleConfig());

        $persistenceFactory = new QuoteRequestPersistenceFactory();
        $persistenceFactory->setConfig($configMock);

        $entityManager = new QuoteRequestEntityManager();
        $entityManager->setFactory($persistenceFactory);

        $businessFactory = new QuoteRequestBusinessFactory();
        $businessFactory->setConfig($configMock);
        $businessFactory->setEntityManager($entityManager);

        return $this->tester->getFacade()->setFactory($businessFactory);
    }

    /**
     * @param \Generated\Shared\Transfer\CompanyUserTransfer $companyUserTransfer
     * @param \Generated\Shared\Transfer\QuoteTransfer $quoteTransfer
     * @param array<int|string, string|array<int|string, mixed>> $allowedFields
     *
     * @return \Generated\Shared\Transfer\QuoteRequestTransfer
     */
    public function createQuoteRequestWithQuote(
        CompanyUserTransfer $companyUserTransfer,
        QuoteTransfer $quoteTransfer,
        array $allowedFields
    ): QuoteRequestTransfer {
        $quoteRequestVersionTransfer = (new QuoteRequestVersionTransfer())
            ->setQuote($quoteTransfer);

        $quoteRequestTransfer = (new QuoteRequestTransfer())
            ->setCompanyUser($companyUserTransfer)
            ->setLatestVersion($quoteRequestVersionTransfer);

        $quoteRequestResponseTransfer = $this->getMockedFacade($allowedFields)
            ->createQuoteRequest($quoteRequestTransfer);

        $this->tester->addCleanupQuoteRequest($quoteRequestResponseTransfer->getQuoteRequest());

        return $quoteRequestResponseTransfer->getQuoteRequest();
    }
}

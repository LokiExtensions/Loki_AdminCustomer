<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Unit\Plugin;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Loki\AdminCustomer\Model\AddressOwnership;
use Loki\AdminCustomer\Plugin\AddressFormContext;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

class AddressFormContextTest extends TestCase
{
    public function testMetadataRejectsMismatchedAddressBeforeLoadingFields(): void
    {
        $ownership = $this->createMock(AddressOwnership::class);
        $ownership->expects(self::once())->method('validate')->with(12, 45)
            ->willThrowException(new NoSuchEntityException(__('Address not found.')));
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['parent_id', null, 12], ['entity_id', null, 45]]);
        $plugin = new AddressFormContext($ownership, $request);
        $this->expectException(NoSuchEntityException::class);
        $plugin->beforeGet($this->createMock(FormDefinitionProvider::class), 'customer_address_form');
    }

    public function testDataLoadingValidatesTheSuppliedIdentifier(): void
    {
        $ownership = $this->createMock(AddressOwnership::class);
        $ownership->expects(self::once())->method('validate')->with(12, 46)
            ->willThrowException(new NoSuchEntityException(__('Address not found.')));
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['parent_id', null, 12], ['entity_id', null, 45]]);
        $plugin = new AddressFormContext($ownership, $request);
        $this->expectException(NoSuchEntityException::class);
        $plugin->beforeGetData($this->createMock(FormDefinitionProvider::class), 'customer_address_form', 46, '');
    }

    public function testUnrelatedFormDoesNotLoadCustomerData(): void
    {
        $ownership = $this->createMock(AddressOwnership::class);
        $ownership->expects(self::never())->method('validate');
        $plugin = new AddressFormContext($ownership, $this->createMock(RequestInterface::class));
        self::assertNull($plugin->beforeGet($this->createMock(FormDefinitionProvider::class), 'cms_page_form'));
    }
}

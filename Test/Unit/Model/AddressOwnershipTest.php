<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Test\Unit\Model;

use Loki\AdminCustomer\Model\AddressOwnership;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

class AddressOwnershipTest extends TestCase
{
    public function testMatchingParentIsAccepted(): void
    {
        $this->guard(12)->validate(12, 3);
        self::assertTrue(true);
    }

    public function testDifferentParentIsRejected(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->guard(12)->validate(13, 3);
    }

    public function testNewAddressDoesNotLoadAnExistingAddress(): void
    {
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->expects(self::once())->method('getById')->with(12)
            ->willReturn($this->createMock(CustomerInterface::class));
        $addresses = $this->createMock(AddressRepositoryInterface::class);
        $addresses->expects(self::never())->method('getById');
        (new AddressOwnership($customers, $addresses))->validate(12, 0);
    }

    private function guard(int $parentId): AddressOwnership
    {
        $customers = $this->createMock(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturn($this->createMock(CustomerInterface::class));
        $address = $this->createMock(AddressInterface::class);
        $address->method('getCustomerId')->willReturn($parentId);
        $addresses = $this->createMock(AddressRepositoryInterface::class);
        $addresses->method('getById')->willReturn($address);
        return new AddressOwnership($customers, $addresses);
    }
}

<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Model;

use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class AddressOwnership
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly AddressRepositoryInterface $addresses
    ) {
    }

    public function validate(int $customerId, int $addressId): void
    {
        $this->customers->getById($customerId);
        if ($addressId !== 0) {
            $address = $this->addresses->getById($addressId);
            if ((int)$address->getCustomerId() !== $customerId) {
                throw NoSuchEntityException::singleField('address_id', $addressId);
            }
        }
    }
}

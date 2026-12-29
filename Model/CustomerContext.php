<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Model;

use Magento\Backend\Model\Session;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Controller\RegistryConstants;
use Magento\Customer\Model\Customer\Mapper;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;

class CustomerContext
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly Mapper $mapper,
        private readonly Registry $registry,
        private readonly Session $session
    ) {
    }

    public function initialize(int $customerId): CustomerInterface
    {
        if ($customerId < 1) {
            throw NoSuchEntityException::singleField('id', $customerId);
        }
        $customer = $this->customers->getById($customerId);
        $this->registry->unregister(RegistryConstants::CURRENT_CUSTOMER_ID);
        $this->registry->register(RegistryConstants::CURRENT_CUSTOMER_ID, $customerId);
        $this->session->setCustomerData([
            'account' => $this->mapper->toFlatArray($customer),
            'customer_id' => $customerId,
            'address' => [],
        ]);
        return $customer;
    }
}

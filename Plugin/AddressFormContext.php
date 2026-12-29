<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Plugin;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Loki\AdminCustomer\Model\AddressOwnership;
use Magento\Framework\App\RequestInterface;

class AddressFormContext
{
    public function __construct(
        private readonly AddressOwnership $ownership,
        private readonly RequestInterface $request
    ) {
    }

    public function beforeGet(
        FormDefinitionProvider $subject,
        string $namespace,
        string $routeBase = ''
    ): ?array {
        if ($namespace === 'customer_address_form') {
            $this->ownership->validate(
                (int)$this->request->getParam('parent_id'),
                (int)$this->request->getParam('entity_id')
            );
        }
        return null;
    }

    public function beforeGetData(
        FormDefinitionProvider $subject,
        string $namespace,
        string|int|null $identifier,
        string $routeBase
    ): ?array {
        if ($namespace === 'customer_address_form') {
            $this->ownership->validate((int)$this->request->getParam('parent_id'), (int)$identifier);
        }
        return null;
    }
}

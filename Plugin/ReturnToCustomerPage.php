<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Plugin;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * The core account actions are GET links that always redirect to the core customer page
 */
class ReturnToCustomerPage
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RedirectInterface $redirect
    ) {
    }

    public function afterExecute(ActionInterface $subject, Redirect $result): Redirect
    {
        if (!str_contains($this->redirect->getRefererUrl(), '/loki_customer/index/form/')) {
            return $result;
        }

        return $result->setPath('loki_customer/index/form', ['id' => (int)$this->request->getParam('customer_id')]);
    }
}

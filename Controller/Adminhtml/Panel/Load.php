<?php declare(strict_types=1);

namespace Loki\AdminCustomer\Controller\Adminhtml\Panel;

use Loki\AdminCustomer\Model\CustomerContext;
use Loki\AdminCustomer\Model\NativePanel;
use Loki\AdminCustomer\Model\PanelItemOwnership;
use Loki\AdminCustomer\Model\TabPolicy;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\ForwardFactory;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

class Load extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::manage';

    public function __construct(
        Context $context,
        private readonly CustomerContext $customerContext,
        private readonly TabPolicy $tabPolicy,
        private readonly NativePanel $nativePanel,
        private readonly PanelItemOwnership $ownership,
        private readonly Validator $formKeyValidator,
        private readonly ForwardFactory $forwardFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $request = $this->getRequest();
        $customerId = (int)$request->getParam('id');
        $tab = (string)$request->getParam('tab');
        if (!$this->tabPolicy->isAllowed($tab, $customerId)
            || in_array($tab, ['account', 'addresses'], true)
        ) {
            return $this->response(403, (string)__('You are not authorized to access this customer section.'));
        }
        try {
            if ($request->getParam('delete') !== null) {
                if (!$request->isPost() || !$this->formKeyValidator->validate($request)
                    || !in_array($tab, ['cart', 'wishlist'], true)
                ) {
                    return $this->response(400, (string)__('Invalid request.'));
                }
                $itemId = (int)$request->getParam('delete');
                $this->ownership->validate($tab, $itemId, $customerId);
                $request->setParam('delete', $itemId);
                $request->setParam('loki_customer_panel', 1);
                return $this->forwardFactory->create()->setModule('customer')->setController('index')->forward($tab);
            }
            $this->customerContext->initialize($customerId);
            return $this->response(200, $this->nativePanel->render($tab, $customerId, true));
        } catch (NoSuchEntityException) {
            return $this->response(404, (string)__('The customer or item no longer exists.'));
        } catch (\Exception $exception) {
            $this->logger->error('Unable to load customer section.', ['exception' => $exception, 'section' => $tab]);
            return $this->response(500, (string)__('This customer section could not be loaded. Please try again.'));
        }
    }

    private function response(int $status, string $body): ResultInterface
    {
        return $this->resultFactory->create('raw')
            ->setHttpResponseCode($status)
            ->setHeader('Content-Type', 'text/html; charset=UTF-8', true)
            ->setContents($body);
    }
}

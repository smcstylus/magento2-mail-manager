<?php
/**
 * SMCstylus_MailManager – "Emails" tab of the customer page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Block\Adminhtml\Customer;

use Magento\Backend\Block\Template\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Controller\RegistryConstants;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Registry;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
use SMCstylus\MailManager\Block\Adminhtml\AbstractEmailsTab;
use SMCstylus\MailManager\Model\EmailRepository;

class EmailsTab extends AbstractEmailsTab implements TabInterface
{
    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customerRepository;
    /** @var string|null */
    private ?string $email = null;

    /**
     * @param Context $context
     * @param EmailRepository $repository
     * @param Registry $registry
     * @param AuthorizationInterface $authorization
     * @param CustomerRepositoryInterface $customerRepository
     * @param array $data
     */
    public function __construct(
        Context $context,
        EmailRepository $repository,
        Registry $registry,
        AuthorizationInterface $authorization,
        CustomerRepositoryInterface $customerRepository,
        array $data = []
    ) {
        parent::__construct($context, $repository, $registry, $authorization, $data);
        $this->customerRepository = $customerRepository;
    }

    private function customerId(): int
    {
        return (int)$this->registry->registry(RegistryConstants::CURRENT_CUSTOMER_ID);
    }

    /**
     * @return bool
     */
    public function canShowTab()
    {
        return $this->customerId() > 0 && $this->authorization->isAllowed('SMCstylus_MailManager::customer_tab');
    }

    /**
     * @inheritdoc
     */
    protected function loadEmails(): array
    {
        return $this->repository->getForCustomer($this->customerId(), $this->getSearchAddress(), self::LIMIT);
    }

    /**
     * The customer's address, to find emails sent before the customer id was known.
     *
     * @return string
     */
    private function getSearchAddress(): string
    {
        if ($this->email === null) {
            try {
                $this->email = (string)$this->customerRepository->getById($this->customerId())->getEmail();
            } catch (\Throwable $e) {
                $this->email = '';
            }
        }

        return $this->email;
    }

    /**
     * @return string|null
     */
    public function getTabClass()
    {
        return null;
    }

    /**
     * @return string|null
     */
    public function getTabUrl()
    {
        return null;
    }

    /**
     * @return bool
     */
    public function isAjaxLoaded()
    {
        return false;
    }
}

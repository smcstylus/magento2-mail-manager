<?php
/**
 * SMCstylus_MailManager – Remembers what a TransportBuilder is building.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Plugin\Mail;

use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Store\Api\Data\StoreInterface;
use SMCstylus\MailManager\Model\Config;
use SMCstylus\MailManager\Model\MailContext;

class TransportBuilderContext
{
    /** @var MailContext */
    private MailContext $context;
    /** @var Config */
    private Config $config;

    /**
     * @param MailContext $context
     * @param Config $config
     */
    public function __construct(MailContext $context, Config $config)
    {
        $this->context = $context;
        $this->config = $config;
    }

    /**
     * @param TransportBuilder $subject
     * @param mixed $templateIdentifier
     * @return null
     */
    public function beforeSetTemplateIdentifier(TransportBuilder $subject, $templateIdentifier)
    {
        // a new template starts a new email: drop what a failed earlier build may have left on this builder
        $this->context->forget($subject);
        if ($this->config->isActive()) {
            $this->context->remember($subject, ['template_id' => $templateIdentifier === null ? null : (string)$templateIdentifier]);
        }

        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param array $templateOptions
     * @return null
     */
    public function beforeSetTemplateOptions(TransportBuilder $subject, $templateOptions)
    {
        $store = is_array($templateOptions) ? ($templateOptions['store'] ?? null) : null;
        if ($store instanceof StoreInterface) {
            $store = $store->getId();
        }
        if (is_numeric($store) && $this->config->isActive()) {
            $this->context->remember($subject, ['store_id' => (int)$store]);
        }

        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param array $templateVars
     * @return null
     */
    public function beforeSetTemplateVars(TransportBuilder $subject, $templateVars)
    {
        if (!is_array($templateVars) || !$this->config->isActive()) {
            return null;
        }
        $data = [];
        $order = $templateVars['order'] ?? null;
        if ($order instanceof OrderInterface && $order->getEntityId()) {
            $data['order_id'] = (int)$order->getEntityId();
            if ($order->getCustomerId()) {
                $data['customer_id'] = (int)$order->getCustomerId();
            }
        }
        $customer = $templateVars['customer'] ?? null;
        // CustomerSecure and other data objects answer getId() through __call
        $customerId = is_object($customer) && is_callable([$customer, 'getId']) ? $customer->getId() : null;
        if (is_numeric($customerId)) {
            $data['customer_id'] = (int)$customerId;
        }
        if ($data) {
            $this->context->remember($subject, $data);
        }

        return null;
    }

    /**
     * @param TransportBuilder $subject
     * @param TransportInterface $transport
     * @return TransportInterface
     */
    public function afterGetTransport(TransportBuilder $subject, $transport)
    {
        if (is_object($transport) && $this->config->isActive()) {
            $this->context->bind($subject, $transport);
        } else {
            $this->context->forget($subject);
        }

        return $transport;
    }
}

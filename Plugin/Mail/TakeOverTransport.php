<?php
/**
 * SMCstylus_MailManager – Sends every email through Mail Manager.
 *
 * Declared with a low sortOrder so it wraps Magento's own "Disable Email Communications" plugin: emails
 * that Magento would drop are still logged. With the module off, Magento sends as usual.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Plugin\Mail;

use Magento\Framework\Mail\TransportInterface;
use SMCstylus\MailManager\Model\Config;
use SMCstylus\MailManager\Model\Dispatcher;
use SMCstylus\MailManager\Model\MailContext;

class TakeOverTransport
{
    /** @var Config */
    private Config $config;

    /** @var Dispatcher */
    private Dispatcher $dispatcher;

    /** @var MailContext */
    private MailContext $context;

    /**
     * @param Config $config
     * @param Dispatcher $dispatcher
     * @param MailContext $context
     */
    public function __construct(Config $config, Dispatcher $dispatcher, MailContext $context)
    {
        $this->config = $config;
        $this->dispatcher = $dispatcher;
        $this->context = $context;
    }

    /**
     * @param TransportInterface $subject
     * @param \Closure $proceed
     * @return mixed
     */
    public function aroundSendMessage(TransportInterface $subject, \Closure $proceed)
    {
        // off, or on without a host (a black hole otherwise): Magento sends as usual
        if (!$this->config->isActive()) {
            return $proceed();
        }
        $this->dispatcher->handle($subject->getMessage(), $this->context->take($subject));

        return null;
    }
}

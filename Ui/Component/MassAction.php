<?php
/**
 * SMCstylus_MailManager – Mass actions of the Sent emails grid, each shown only with its permission.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Ui\Component;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Ui\Component\MassAction as CoreMassAction;

class MassAction extends CoreMassAction
{
    /** action name => resource */
    private const RESOURCES = [
        'resend' => 'SMCstylus_MailManager::resend',
        'delete' => 'SMCstylus_MailManager::delete',
    ];

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * @param ContextInterface $context
     * @param AuthorizationInterface $authorization
     * @param array $components
     * @param array $data
     */
    public function __construct(ContextInterface $context, AuthorizationInterface $authorization, array $components = [], array $data = [])
    {
        parent::__construct($context, $components, $data);
        $this->authorization = $authorization;
    }

    /**
     * @inheritdoc
     */
    public function prepare()
    {
        foreach ($this->getChildComponents() as $name => $action) {
            $resource = self::RESOURCES[$name] ?? null;
            if ($resource !== null && !$this->authorization->isAllowed($resource)) {
                $config = (array)$action->getData('config');
                $config['actionDisable'] = true;
                $action->setData('config', $config);
            }
        }
        parent::prepare();
    }
}

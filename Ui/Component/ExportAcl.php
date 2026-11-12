<?php
/**
 * SMCstylus_MailManager – Export permission of the Sent emails grid.
 *
 * Magento's grid export only checks the grid's own permission; this plugin also asks for the export one.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Ui\Component;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\ResultFactory;

class ExportAcl
{
    public const RESOURCE = 'SMCstylus_MailManager::export';
    public const NAMESPACE = 'smcmailmanager_email_listing';

    /** @var RequestInterface */
    private RequestInterface $request;
    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;
    /** @var ResultFactory */
    private ResultFactory $resultFactory;

    /**
     * @param RequestInterface $request
     * @param AuthorizationInterface $authorization
     * @param ResultFactory $resultFactory
     */
    public function __construct(RequestInterface $request, AuthorizationInterface $authorization, ResultFactory $resultFactory)
    {
        $this->request = $request;
        $this->authorization = $authorization;
        $this->resultFactory = $resultFactory;
    }

    /**
     * Around GridToCsv::execute and GridToXml::execute.
     *
     * @param object $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute($subject, callable $proceed)
    {
        if ($this->request->getParam('namespace') === self::NAMESPACE && !$this->authorization->isAllowed(self::RESOURCE)) {
            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setHttpResponseCode(403)->setContents('');
        }

        return $proceed();
    }
}

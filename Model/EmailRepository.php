<?php
/**
 * SMCstylus_MailManager – Email log repository.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\MailManager\Model\ResourceModel\Email as EmailResource;
use SMCstylus\MailManager\Model\ResourceModel\Email\CollectionFactory;

class EmailRepository
{
    /** @var EmailResource */
    private EmailResource $resource;

    /** @var EmailFactory */
    private EmailFactory $emailFactory;

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param EmailResource $resource
     * @param EmailFactory $emailFactory
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(EmailResource $resource, EmailFactory $emailFactory, CollectionFactory $collectionFactory)
    {
        $this->resource = $resource;
        $this->emailFactory = $emailFactory;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @param Email $email
     * @return Email
     */
    public function save(Email $email): Email
    {
        $this->resource->save($email);

        return $email;
    }

    /**
     * @param int $id
     * @return Email
     * @throws NoSuchEntityException
     */
    public function getById(int $id): Email
    {
        $email = $this->emailFactory->create();
        $this->resource->load($email, $id);
        if (!$email->getId()) {
            throw new NoSuchEntityException(__('The email with ID "%1" does not exist.', $id));
        }

        return $email;
    }

    /**
     * Queued emails whose next attempt is due (or never set), oldest first.
     *
     * @param int $limit
     * @param \DateTimeInterface $now
     * @return Email[]
     */
    public function getDue(int $limit, \DateTimeInterface $now): array
    {
        $utc = (new \DateTimeImmutable('@' . $now->getTimestamp()))->format('Y-m-d H:i:s');
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('status', Email::STATUS_QUEUED);
        $collection->getSelect()
            ->where('next_attempt_at IS NULL OR next_attempt_at <= ?', $utc)
            ->order(['created_at ASC', 'email_id ASC'])
            ->limit($limit);

        return array_values($collection->getItems());
    }

    /**
     * Emails of one order, newest first.
     *
     * @param int $orderId
     * @param int $limit
     * @return Email[]
     */
    public function getForOrder(int $orderId, int $limit): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('order_id', $orderId);
        $collection->getSelect()->order('email_id DESC')->limit($limit);

        return array_values($collection->getItems());
    }

    /**
     * Emails of one customer (by customer id, or sent to the customer's address), newest first.
     *
     * @param int $customerId
     * @param string $email
     * @param int $limit
     * @return Email[]
     */
    public function getForCustomer(int $customerId, string $email, int $limit): array
    {
        $collection = $this->collectionFactory->create();
        $select = $collection->getSelect();
        $db = $select->getConnection();
        $where = [$db->quoteInto('customer_id = ?', $customerId)];
        if ($email !== '') {
            // the whole address, alone or in a list ("a@x.test, b@y.test", "Name <a@x.test>"), never a longer one
            $pattern = '(^|[ ,<])' . preg_replace('/[^A-Za-z0-9@_]/', '\\\\$0', $email) . '($|[ ,>])';
            foreach (['recipients', 'cc', 'bcc'] as $field) {
                $where[] = $db->quoteInto("$field REGEXP ?", $pattern);
            }
        }
        $select->where(implode(' OR ', $where))->order('email_id DESC')->limit($limit);

        return array_values($collection->getItems());
    }

    /**
     * @param Email $email
     * @return void
     */
    public function delete(Email $email): void
    {
        $this->resource->delete($email);
    }
}

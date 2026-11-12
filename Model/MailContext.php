<?php
/**
 * SMCstylus_MailManager – What is known about an email before it is sent.
 *
 * Plugins on TransportBuilder remember the template, store, order and customer per builder, then move
 * them onto the transport it returns; the sending plugin takes them from there. Shared instance.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

class MailContext
{
    /** @var array<int, array> builder object id => data */
    private array $builders = [];

    /** @var array<int, array> transport object id => data */
    private array $transports = [];

    /**
     * @param object $builder
     * @param array $data
     * @return void
     */
    public function remember(object $builder, array $data): void
    {
        $id = spl_object_id($builder);
        $this->builders[$id] = array_merge($this->builders[$id] ?? [], $data);
    }

    /**
     * @param object $builder
     * @return void
     */
    public function forget(object $builder): void
    {
        unset($this->builders[spl_object_id($builder)]);
    }

    /**
     * @param object $builder
     * @param object $transport
     * @return void
     */
    public function bind(object $builder, object $transport): void
    {
        $id = spl_object_id($builder);
        $this->transports[spl_object_id($transport)] = $this->builders[$id] ?? [];
        unset($this->builders[$id]);
    }

    /**
     * @param object $transport
     * @return array{template_id?:?string, store_id?:?int, order_id?:?int, customer_id?:?int}
     */
    public function take(object $transport): array
    {
        $id = spl_object_id($transport);
        $data = $this->transports[$id] ?? [];
        unset($this->transports[$id]);

        return $data;
    }
}

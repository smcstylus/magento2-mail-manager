<?php
/**
 * SMCstylus_MailManager – MIME message parser.
 *
 * Turns the raw message Magento built into what the log shows: decoded subject, addresses, the HTML
 * (or the text as HTML) and the list of attachments. Walks nested multipart bodies.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Laminas\Mail\Header\HeaderInterface;
use Laminas\Mail\Headers;
use Laminas\Mime\Decode;

class MessageParser
{
    /**
     * @param string $raw
     * @return array{subject:string, from:string, to:string[], cc:string[], bcc:string[], html:string, text:string, attachments:array}
     */
    public function parse(string $raw): array
    {
        $headers = null;
        $body = '';
        Decode::splitMessage($raw, $headers, $body);
        $out = [
            'subject' => $this->value($headers, 'Subject'),
            'from' => implode(', ', $this->addresses($headers, 'From', true)),
            'to' => $this->addresses($headers, 'To'),
            'cc' => $this->addresses($headers, 'Cc'),
            'bcc' => $this->addresses($headers, 'Bcc'),
            'html' => '',
            'text' => '',
            'attachments' => [],
        ];
        $this->walk($headers, (string)$body, $out);
        if ($out['html'] === '' && $out['text'] !== '') {
            $out['html'] = nl2br(htmlspecialchars($out['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return $out;
    }

    /**
     * @param Headers $headers
     * @param string $body
     * @param array $out
     * @return void
     */
    private function walk(Headers $headers, string $body, array &$out): void
    {
        $type = strtolower($this->param($headers, 'Content-Type', null) ?: 'text/plain');
        if (str_starts_with($type, 'multipart/')) {
            $boundary = (string)$this->param($headers, 'Content-Type', 'boundary');
            if ($boundary === '') {
                return;
            }
            foreach (Decode::splitMime($body, $boundary) as $part) {
                $ph = null;
                $pb = '';
                Decode::splitMessage($part, $ph, $pb);
                $this->walk($ph, (string)$pb, $out);
            }
            return;
        }
        $decoded = $this->decode($body, strtolower($this->value($headers, 'Content-Transfer-Encoding')));
        $name = (string)($this->param($headers, 'Content-Disposition', 'filename') ?: $this->param($headers, 'Content-Type', 'name'));
        $disposition = strtolower((string)$this->param($headers, 'Content-Disposition', null));
        if ($name !== '' || $disposition === 'attachment') {
            $out['attachments'][] = ['name' => $name, 'size' => strlen($decoded), 'type' => $type];
            return;
        }
        $charset = (string)$this->param($headers, 'Content-Type', 'charset');
        if ($charset !== '' && strtolower($charset) !== 'utf-8') {
            try {
                $decoded = (string)mb_convert_encoding($decoded, 'UTF-8', $charset);
            } catch (\Throwable $e) {
                // unknown charset: keep the bytes as they are
            }
        }
        if ($type === 'text/html' && $out['html'] === '') {
            $out['html'] = $decoded;
        } elseif ($type === 'text/plain' && $out['text'] === '') {
            $out['text'] = $decoded;
        }
    }

    private function decode(string $body, string $encoding): string
    {
        switch ($encoding) {
            case 'base64':
                return (string)base64_decode(preg_replace('/\s+/', '', $body));
            case 'quoted-printable':
                return quoted_printable_decode($body);
            default:
                return $body;
        }
    }

    /**
     * @param Headers $headers
     * @param string $name
     * @return HeaderInterface|null
     */
    private function header(Headers $headers, string $name): ?HeaderInterface
    {
        $h = $headers->get($name);
        if ($h instanceof \ArrayIterator) {
            $h = $h->current();
        }

        return $h instanceof HeaderInterface ? $h : null;
    }

    private function value(Headers $headers, string $name): string
    {
        $h = $this->header($headers, $name);

        return $h ? trim($h->getFieldValue(HeaderInterface::FORMAT_RAW)) : '';
    }

    /**
     * The main value (parameter null) or one parameter of a structured header.
     */
    private function param(Headers $headers, string $name, ?string $parameter): ?string
    {
        $h = $this->header($headers, $name);
        if (!$h) {
            return null;
        }
        if ($parameter === null) {
            return method_exists($h, 'getType') ? $h->getType()
                : (method_exists($h, 'getDisposition') ? $h->getDisposition() : trim(explode(';', $h->getFieldValue())[0]));
        }

        return method_exists($h, 'getParameter') ? $h->getParameter($parameter) : null;
    }

    /**
     * @return string[]
     */
    private function addresses(Headers $headers, string $name, bool $withNames = false): array
    {
        $h = $this->header($headers, $name);
        if (!$h || !method_exists($h, 'getAddressList')) {
            return [];
        }
        $list = [];
        foreach ($h->getAddressList() as $address) {
            $email = (string)$address->getEmail();
            $label = (string)$address->getName();
            $list[] = $withNames && $label !== '' ? "$label <$email>" : $email;
        }

        return $list;
    }
}

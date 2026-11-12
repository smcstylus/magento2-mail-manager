<?php
/**
 * SMCstylus_MailManager – SMTP client.
 *
 * Sends a raw MIME message through the configured server with Laminas Mail, keeping the connection open
 * for the next message until close(). Applies the Return-Path and, when set, the redirect address.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-mail-manager
 */

declare(strict_types=1);

namespace SMCstylus\MailManager\Model;

use Laminas\Mail\Message;
use Laminas\Mail\Transport\Smtp;
use Laminas\Mail\Transport\SmtpOptions;
use SMCstylus\MailManager\Model\OAuth\MicrosoftTokenProvider;

class SmtpSender
{
    /** Laminas connection class per sign-in setting */
    private const CONNECTION_CLASS = [
        'none' => 'smtp',
        'login' => 'login',
        'plain' => 'plain',
        'crammd5' => 'crammd5',
        'xoauth2_microsoft' => 'xoauth2',
    ];

    /** @var Config */
    private Config $config;

    /** @var MicrosoftTokenProvider */
    private MicrosoftTokenProvider $tokenProvider;

    /** @var Smtp|null */
    private ?Smtp $transport = null;

    /**
     * @param Config $config
     * @param MicrosoftTokenProvider $tokenProvider
     */
    public function __construct(Config $config, MicrosoftTokenProvider $tokenProvider)
    {
        $this->config = $config;
        $this->tokenProvider = $tokenProvider;
    }

    /**
     * @param string $raw MIME message as built by Magento
     * @return void
     * @throws \RuntimeException with the server's reply
     */
    public function send(string $raw): void
    {
        $retried = false;
        while (true) {
            try {
                $this->transport()->send($this->buildMessage($raw));
                return;
            } catch (\Throwable $e) {
                $reply = $this->lastReply();
                $this->close();
                // a refused OAuth2 token (revoked, rotated): ask for a fresh one, once
                if (!$retried && $this->config->getAuth() === 'xoauth2_microsoft' && str_starts_with($reply, '535')) {
                    $retried = true;
                    $this->tokenProvider->clear();
                    continue;
                }
                throw new \RuntimeException($reply ?: (trim($e->getMessage()) ?: get_class($e)), 0, $e);
            }
        }
    }

    /**
     * The message to hand to Laminas, with the Return-Path and the redirect applied.
     *
     * @param string $raw
     * @return Message
     */
    private function buildMessage(string $raw): Message
    {
        $message = Message::fromString($raw)->setEncoding('utf-8');
        $returnPath = $this->config->getReturnPath();
        if ($returnPath !== '') {
            $message->setSender($returnPath);
        }
        $redirect = $this->config->getRedirectTo();
        if ($redirect !== '') {
            $original = [];
            foreach ($message->getTo() as $address) {
                $original[] = $address->getEmail();
            }
            $message->setTo($redirect);
            $message->getHeaders()->removeHeader('Cc');
            $message->getHeaders()->removeHeader('Bcc');
            $message->setSubject('[→ ' . implode(', ', $original) . '] ' . (string)$message->getSubject());
        }

        return $message;
    }

    /**
     * The server's last reply with its code (Laminas keeps only the text in its exception).
     *
     * @return string
     */
    private function lastReply(): string
    {
        $connection = $this->transport ? $this->transport->getConnection() : null;
        $lines = $connection ? (array)$connection->getResponse() : [];
        $line = trim((string)end($lines));

        return preg_match('/^[2-5]\d\d[ -]/', $line) ? $line : '';
    }

    /**
     * Connects and signs in with the saved settings, then quits; sends nothing.
     *
     * @return string what was checked
     * @throws \RuntimeException with the server's reply
     */
    public function testConnection(): string
    {
        $this->close();
        $options = new SmtpOptions($this->options());
        $config = array_merge($options->getConnectionConfig(), ['host' => $options->getHost(), 'port' => $options->getPort()]);
        $connection = null;
        try {
            $connection = (new Smtp($options))->plugin($options->getConnectionClass(), $config);
            $connection->connect();
            $connection->helo($options->getName());
            $connection->quit();
            $connection->disconnect();
        } catch (\Throwable $e) {
            $lines = $connection ? (array)$connection->getResponse() : [];
            $reply = trim((string)end($lines));
            throw new \RuntimeException(
                preg_match('/^[2-5]\d\d[ -]/', $reply) ? $reply : (trim($e->getMessage()) ?: get_class($e)),
                0,
                $e
            );
        }
        $user = $this->config->getAuth() === 'none' ? '' : $this->config->getUsername();

        return $user === ''
            ? (string)__('Connected to %1:%2.', $options->getHost(), $options->getPort())
            : (string)__('Connected to %1:%2 and signed in as %3.', $options->getHost(), $options->getPort(), $user);
    }

    /**
     * Ends the SMTP session, if one is open.
     *
     * @return void
     */
    public function close(): void
    {
        if ($this->transport !== null) {
            try {
                $this->transport->disconnect();
            } catch (\Throwable $e) {
                // the server already closed the connection
            }
            $this->transport = null;
        }
    }

    private function transport(): Smtp
    {
        if ($this->transport === null) {
            $this->transport = new Smtp(new SmtpOptions($this->options()));
        }

        return $this->transport;
    }

    /**
     * @return array
     */
    private function options(): array
    {
        $auth = $this->config->getAuth();
        $config = [];
        if ($auth === 'xoauth2_microsoft') {
            $config['username'] = $this->config->getUsername();
            $config['access_token'] = $this->tokenProvider->getToken();
        } elseif ($auth !== 'none') {
            $config['username'] = $this->config->getUsername();
            $config['password'] = $this->config->getPassword();
        }
        $encryption = $this->config->getEncryption();
        if ($encryption === 'ssl' || $encryption === 'tls') {
            $config['ssl'] = $encryption;
        }

        return [
            'name' => 'localhost',
            'host' => $this->config->getHost(),
            'port' => $this->config->getPort() ?: 587,
            'connection_class' => self::CONNECTION_CLASS[$auth] ?? 'login',
            'connection_config' => $config,
        ];
    }
}

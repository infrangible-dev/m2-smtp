<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Controller\Adminhtml\Smtp;

use FeWeDev\Base\Arrays;
use FeWeDev\Base\Json;
use Infrangible\Core\Controller\Adminhtml\Ajax;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\Server;
use Infrangible\Smtp\Model\TestServer;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Exception\MailException;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends a test email from the configuration page with the entered settings of a server, before they are saved.
 */
class Mail extends Ajax implements HttpPostActionInterface
{
    /** The ACL resource of the configuration of the module */
    public const ADMIN_RESOURCE = 'Infrangible_Smtp::config_infrangible_smtp';

    /** The value of an obscured password field that was not changed */
    private const OBSCURED_PASSWORD = '******';

    /** The sender identities of Stores > Configuration > General > Store Email Addresses */
    private const SENDER_IDENTITIES = ['general', 'sales', 'support', 'custom1', 'custom2'];

    /**
     * @param Arrays               $arrays
     * @param Json                 $json
     * @param Context              $context
     * @param LoggerInterface      $logging
     * @param MailFactory          $mailFactory
     * @param TestServer           $testServer
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Arrays $arrays,
        Json $json,
        Context $context,
        LoggerInterface $logging,
        private readonly MailFactory $mailFactory,
        private readonly TestServer $testServer,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
        parent::__construct($arrays, $json, $context, $logging);
    }

    /**
     * Sends the test email through the selected server only and answers with success or the error.
     *
     * Throws nothing; without the tag, PHPStan would take the NotFoundException of ActionInterface::execute().
     *
     * @return ResponseInterface
     * @throws void
     */
    public function execute(): ResponseInterface
    {
        $serverName = $this->getParam('infrangible_smtp_test_mail_server');

        if (!in_array($serverName, Config::SERVER_NAMES, true)) {
            $this->setErrorResponse(__('Please select a server.')->render());

            return $this->getResponse();
        }

        $senderIdentity = $this->getParam('infrangible_smtp_test_mail_sender');

        if (!in_array($senderIdentity, self::SENDER_IDENTITIES, true)) {
            $this->setErrorResponse(__('Please select a sender.')->render());

            return $this->getResponse();
        }

        $receivers = array_values(
            array_filter(array_map('trim', explode(';', $this->getParam('infrangible_smtp_test_mail_receiver'))))
        );

        if ($receivers === []) {
            $this->setErrorResponse(__('Please enter a receiver.')->render());

            return $this->getResponse();
        }

        foreach ($receivers as $receiver) {
            if (filter_var($receiver, FILTER_VALIDATE_EMAIL) === false) {
                $this->setErrorResponse(__('"%1" is not a valid email address.', $receiver)->render());

                return $this->getResponse();
            }
        }

        $mail = $this->mailFactory->create();
        $mail->addSender(
            $this->getConfigValue(sprintf('trans_email/ident_%s/email', $senderIdentity)),
            $this->getConfigValue(sprintf('trans_email/ident_%s/name', $senderIdentity))
        );

        foreach ($receivers as $receiver) {
            $mail->addReceiver($receiver);
        }

        $mail->setType('text/plain');
        $mail->setSubject(__('SMTP Mail Test')->render());
        $mail->setBody(__('This is a test message.')->render());

        $this->testServer->setServer($this->getServer($serverName));

        try {
            $mail->send();

            $this->setSuccessResponse(__('The message was successfully sent.')->render());
        } catch (MailException $exception) {
            $this->logging->error($exception);
            $this->setErrorResponse($exception->getMessage());
        } finally {
            $this->testServer->setServer(null);
        }

        return $this->getResponse();
    }

    /**
     * Returns the entered settings of the server; an unchanged password is read from the configuration.
     *
     * @param string $serverName
     *
     * @return Server
     */
    private function getServer(string $serverName): Server
    {
        $prefix = sprintf('infrangible_smtp_%s_', $serverName);
        $password = $this->getParam($prefix . 'password');

        if ($password === self::OBSCURED_PASSWORD) {
            // Magento decrypts the password when it reads the configuration (backend model Encrypted in config.xml)
            $password = $this->getConfigValue(sprintf('infrangible_smtp/%s/password', $serverName));
        }

        return new Server(
            $serverName,
            $this->getParam($prefix . 'host'),
            (int)$this->getParam($prefix . 'port'),
            $this->getParam($prefix . 'ssl'),
            $this->getParam($prefix . 'connection_class'),
            $this->getParam($prefix . 'username'),
            $password
        );
    }

    /**
     * Returns a trimmed text parameter of the request, or an empty string.
     *
     * @param string $name
     *
     * @return string
     */
    private function getParam(string $name): string
    {
        $value = $this->getRequest()->getParam($name);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * Returns a setting in the scope of the configuration page (store view, website or default).
     *
     * @param string $path
     *
     * @return string
     */
    private function getConfigValue(string $path): string
    {
        $store = $this->getParam('store');
        $website = $this->getParam('website');

        if ($store !== '') {
            $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $store);
        } elseif ($website !== '') {
            $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_WEBSITE, $website);
        } else {
            $value = $this->scopeConfig->getValue($path);
        }

        return is_scalar($value) ? trim((string)$value) : '';
    }
}

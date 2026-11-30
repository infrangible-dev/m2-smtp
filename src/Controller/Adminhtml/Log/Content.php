<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Controller\Adminhtml\Log;

use Infrangible\Smtp\Model\LogFactory;
use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Shows the stored content of a sent email in the frame of the log entry.
 */
class Content extends Action implements HttpGetActionInterface
{
    /** The ACL resource of the log */
    public const ADMIN_RESOURCE = 'Infrangible_Smtp::smtp_log';

    /**
     * The content is shown in a sandbox: no scripts, forms or plugins of the email run in the admin, and it loads only
     * images and inline styles.
     */
    private const CONTENT_SECURITY_POLICY =
        "sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline'; font-src * data:";

    /**
     * @param Context     $context
     * @param LogFactory  $logFactory
     * @param LogResource $logResource
     */
    public function __construct(
        Context $context,
        private readonly LogFactory $logFactory,
        private readonly LogResource $logResource
    ) {
        parent::__construct($context);
    }

    /**
     * Shows the content as HTML in a sandbox, other content types as text, or the 404 page if there is no entry.
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $logId = $this->getRequest()->getParam('log_id');

        if (is_scalar($logId) && (string)$logId !== '') {
            $log = $this->logFactory->create();

            $this->logResource->load($log, (string)$logId);

            if ($log->getId()) {
                $body = $log->getData('body');
                $body = is_string($body) ? $body : '';
                $type = $log->getData('type');
                $isHtml = is_string($type) && stripos($type, 'html') !== false;

                /** @var Raw $result */
                $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
                $result->setHeader('Content-Security-Policy', self::CONTENT_SECURITY_POLICY, true);
                $result->setHeader('X-Content-Type-Options', 'nosniff', true);

                $result->setHeader(
                    'Content-Type',
                    $isHtml ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8',
                    true
                );
                $result->setContents($body);

                return $result;
            }
        }

        /** @var Forward $resultForward */
        $resultForward = $this->resultFactory->create(ResultFactory::TYPE_FORWARD);

        return $resultForward->forward('noroute');
    }
}

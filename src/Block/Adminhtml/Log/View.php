<?php /** @noinspection PhpDeprecationInspection The form of Magento needs the deprecated registry. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Block\Adminhtml\Log;

use FeWeDev\Base\Arrays;
use Infrangible\Smtp\Model\Config\Source\LogServer;
use Infrangible\Smtp\Model\Config\Source\LogStatus;
use Infrangible\Smtp\Model\Log;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;

/**
 * Shows a sent email.
 */
class View extends \Infrangible\BackendWidget\Block\View
{
    /**
     * @param Context                                $context
     * @param Registry                               $registry
     * @param FormFactory                            $formFactory
     * @param Arrays                                 $arrays
     * @param \Infrangible\Core\Helper\Registry      $registryHelper
     * @param \Infrangible\BackendWidget\Helper\Form $formHelper
     * @param LogStatus                              $logStatus
     * @param LogServer                              $logServer
     * @param array                                  $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Arrays $arrays,
        \Infrangible\Core\Helper\Registry $registryHelper,
        \Infrangible\BackendWidget\Helper\Form $formHelper,
        private readonly LogStatus $logStatus,
        private readonly LogServer $logServer,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $arrays, $registryHelper, $formHelper, $data);
    }

    /**
     * Adds the fields.
     *
     * @param Form $form
     *
     * @return void
     */
    protected function prepareFields(Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')->render()]);

        $this->addTextField($fieldSet, 'from', __('From')->render());
        $this->addTextField($fieldSet, 'sender', __('Sender')->render());
        $this->addTextField($fieldSet, 'to', __('To')->render());
        $this->addTextField($fieldSet, 'cc', __('Cc')->render());
        $this->addTextField($fieldSet, 'bcc', __('Bcc')->render());
        $this->addTextField($fieldSet, 'reply_to', __('Reply-To')->render());
        $this->addTextField($fieldSet, 'subject', __('Subject')->render());
        $this->addTextField($fieldSet, 'encoding', __('Encoding')->render());
        $this->addTextField($fieldSet, 'type', __('Content Type')->render());
        $this->addIframeButtonField(
            $fieldSet,
            'body',
            __('Content')->render(),
            __('View')->render(),
            'infrangible_smtp/log/content'
        );
        $this->addOptionsField(
            $fieldSet,
            'status',
            __('Status')->render(),
            $this->logStatus->toOptionArray(),
            Log::STATUS_NEW
        );
        $this->addOptionsField(
            $fieldSet,
            'server',
            __('Server')->render(),
            $this->logServer->toOptionArray(),
            null
        );
        $this->addTextareaField($fieldSet, 'message', __('Errors')->render());
        $this->addDateIsoField($fieldSet, 'created_at', __('Created At')->render());
        $this->addDateIsoField($fieldSet, 'updated_at', __('Updated At')->render(), false);
    }
}

<?php /** @noinspection PhpDeprecationInspection The list of sent emails is a legacy grid of Magento. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Block\Adminhtml\Log;

use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\BackendWidget\Helper\Grid as GridHelper;
use Infrangible\BackendWidget\Helper\Session;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Registry;
use Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer\LogBcc;
use Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer\LogCc;
use Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer\LogSubject;
use Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer\LogTo;
use Infrangible\Smtp\Model\Config\Source\LogServer;
use Infrangible\Smtp\Model\Config\Source\LogStatus;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Helper\Data;
use Magento\Eav\Model\Config;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Framework\Validator\UniversalFactory;

/**
 * The list of sent emails.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /** The columns of the list: all but the content */
    private const LIST_COLUMNS = [
        'log_id',
        'from',
        'sender',
        'to',
        'cc',
        'bcc',
        'reply_to',
        'subject',
        'encoding',
        'type',
        'status',
        'server',
        'message',
        'created_at',
        'updated_at'
    ];

    /**
     * @param Context          $context
     * @param Data             $backendHelper
     * @param Database         $databaseHelper
     * @param Arrays           $arrays
     * @param Variables        $variables
     * @param Registry         $registryHelper
     * @param GridHelper       $gridHelper
     * @param Session          $sessionHelper
     * @param UniversalFactory $universalFactory
     * @param Config           $eavConfig
     * @param LogStatus        $logStatus
     * @param LogServer        $logServer
     * @param array            $data
     *
     * @phpstan-param array<int|string, mixed> $data
     */
    public function __construct(
        Context $context,
        Data $backendHelper,
        Database $databaseHelper,
        Arrays $arrays,
        Variables $variables,
        Registry $registryHelper,
        GridHelper $gridHelper,
        Session $sessionHelper,
        UniversalFactory $universalFactory,
        Config $eavConfig,
        private readonly LogStatus $logStatus,
        private readonly LogServer $logServer,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $backendHelper,
            $databaseHelper,
            $arrays,
            $variables,
            $registryHelper,
            $gridHelper,
            $sessionHelper,
            $universalFactory,
            $eavConfig,
            $data
        );
    }

    /**
     * Sorts the newest emails first.
     *
     * @return void
     * @throws FileSystemException
     */
    public function _construct(): void
    {
        parent::_construct();

        $this->setDefaultSort('created_at');
        $this->setDefaultDir('DESC');
    }

    /**
     * Selects all columns but the content, which can be large and is not shown in the list.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    protected function prepareCollection(AbstractDb $collection): void
    {
        if ($collection instanceof AbstractCollection) {
            $collection->addFieldToSelect(self::LIST_COLUMNS);
        }
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addTextColumn('from', __('From')->render());
        $this->addTextColumn('sender', __('Sender')->render());
        $this->addTextColumnWithRenderer('to', __('To')->render(), LogTo::class);
        $this->addTextColumnWithRenderer('cc', __('Cc')->render(), LogCc::class);
        $this->addTextColumnWithRenderer('bcc', __('Bcc')->render(), LogBcc::class);
        $this->addTextColumn('reply_to', __('Reply-To')->render());
        $this->addTextColumnWithRenderer('subject', __('Subject')->render(), LogSubject::class);
        $this->addTextColumn('encoding', __('Encoding')->render());
        $this->addTextColumn('type', __('Content Type')->render());
        $this->addOptionsColumn('status', __('Status')->render(), $this->logStatus->toArray());
        $this->addOptionsColumn('server', __('Server')->render(), $this->logServer->toArray());
        $this->addDatetimeColumn('created_at', __('Created At')->render());
        $this->addDatetimeColumn('updated_at', __('Updated At')->render());
    }

    /**
     * Returns the columns that are hidden by default.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return ['sender', 'cc', 'bcc', 'reply_to', 'encoding', 'type', 'updated_at'];
    }
}

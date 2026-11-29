<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Component\Modulate\Administrator\Table;

defined('_JEXEC') or die;

use Alpinist\Table\AlpTable;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

class LayoutTable extends Table
{
    public $id;
    public $group_key;
    public $ordering;
    public $visibled;
    public $disabled;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__tsumiki_modulate_layouts', ['id'], $db, $dispatcher);
        $this->_autoincrement = false;
    }
}
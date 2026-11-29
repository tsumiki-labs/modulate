<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Component\Modulate\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\ParameterType;
use Tsumiki\Component\Modulate\Administrator\Trait\ListModelComplementMethodsTrait;

class LayoutsModel extends ListModel implements CurrentUserInterface
{
    use CurrentUserTrait;
    use ListModelComplementMethodsTrait;

    protected array $handlerModels = [];

    /**
     * @inheritDoc
     */
    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $query = $this->getDatabase()->createQuery();
        $query->select('*')->from($db->quoteName('#__tsumiki_modulate_layouts'));
        if ($condition = $this->createCondition($query, 'user_id', ParameterType::INTEGER)) {
            $query->where($condition);
        }
        if ($condition = $this->createCondition($query, 'group_key', ParameterType::STRING)) {
            $query->where($condition);
        }
        $query->setLimit(0, 0);

        return $query;
    }

    /**
     * @inheritDoc
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id) . ':' . $this->createStoreIds([
                'filter.user_id',
                'filter.group_key',
            ]);
    }

    /**
     * @inheritDoc
     */
    protected function populateState($ordering = null, $direction = null)
    {
        throw new \Exception('This model must use [ignore_request => true]');
    }

    /**
     * Apply layout to modules
     *
     * @param array $modules
     * @param int|null $saveHandlerId
     * @param int $menuId
     *
     * @return bool|array
     *
     * @since version
     * @throws \Exception
     */
    public function applyLayouts(array $modules, ?int $saveHandlerId, int $menuId): bool|array
    {
        $handlers = [];
        $appliedModules = [];
        $saveHandler = null;
        $layoutModel = null;
        foreach ($modules as $module) {
            if ($module->module !== 'mod_tsumiki_modulate') {
                $appliedModules[$module->position][$module->id] = $module;
                continue;
            }
            if (!$module->position) {
                continue;
            }
            // If handler module overlap at the same position, the first one takes precedence.
            if (!isset($this->handlerModels[$module->position])) {
                /** @var $layoutModel \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel */
                $layoutModel ??= $this->getMVCFactory()->createModel('Layout', 'Administrator', ['ignore_request' => true]);
                $handler = $layoutModel->withModule($module, $menuId);
                $handler->setCurrentUser($this->getCurrentUser());
                /** @var $handler \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel */
                $this->handlerModels[$module->position] = $handler;
                $saveHandlerId && $saveHandler ??= (($saveHandlerId == $module->id) ? $handler : null);
            }
        }
        if (!$this->handlerModels) {
            // There are no handler
            return false;
        }

        // Load stored personal layout settings
        $this->setState('filter.user_id', $this->getCurrentUser()->id);
        $this->setState('filter.group_key', array_filter(array_column($this->handlerModels, 'groupKey')));
        $layoutModel->cacheItems(array_column($this->getItems(), null, 'group_key'));

        // apply personal layout settings
        $hasApplicableModules = false;
        foreach ($this->handlerModels as $position => $handler) {
            $appliedModules[$position] ??= [];
            /** @var $handler \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel */
            $handler->applyLayout($appliedModules[$position], $saveHandler);
            if (!$handler->isActive($saveHandler)) {
                unset($this->handlerModels[$position]);
                continue;
            }
            $hasApplicableModules || $hasApplicableModules = $handler->hasApplicableModule();
        }
        if (!$hasApplicableModules) {
            // There are no handler
            $this->handlerModels = [];
        }

        return array_merge(array_reduce($appliedModules, function ($carry, $item) {
            return array_merge($carry, array_values($item));
        }, []), array_column(array_filter($this->handlerModels, fn($handler) => $handler->isShowable()), 'module'));
    }

    /**
     * @param $position
     *
     * @return \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel|null
     *
     * @since version
     */
    public function getLayoutHandler($position): LayoutModel|null
    {
        return $this->handlerModels[$position] ?? null;
    }
}

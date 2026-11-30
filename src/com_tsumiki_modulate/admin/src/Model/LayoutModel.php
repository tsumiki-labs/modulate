<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Component\Modulate\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Model\AfterDeleteEvent;
use Joomla\CMS\Event\Model\BeforeDeleteEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

class LayoutModel extends AdminModel implements CurrentUserInterface
{
    use CurrentUserTrait;

    const SHOW_HIDE = '1';
    const SHOW_EDIT = '2';
    const SHOW_ALL = '3';
    const SHOW_ONLY_ALL = '4';
    const SHOW_DEFAULT = self::SHOW_EDIT;

    const GROUP_ID = '1';
    const GROUP_POSITION = '2';
    const GROUP_MENU = '3';
    const GROUP_DEFAULT = self::GROUP_ID;

    const LAYOUT_ADD = 'add';
    const LAYOUT_EDIT = 'edit';
    const LAYOUT_NONE = 'none';
    const LAYOUT_SAVE = 'save';

    const ORDERING_DISALLOWED = '0';
    const ORDERING_ALLOWED = '1';
    const ORDERING_DEFAULT = self::ORDERING_ALLOWED;

    const STATE_DISALLOWED = '0';
    const STATE_ALLOWED = '1';
    const STATE_DEFAULT = self::STATE_ALLOWED;

    const VISIBILITY_DEFAULT = self::VISIBILITY_VISIBLE;
    const VISIBILITY_VISIBLE = '1';
    const VISIBILITY_DISABLE = '0';

    public readonly object $module;
    public readonly string $groupKey;

    protected $cachedItems = [];
    protected Registry $params;
    protected string $showType;
    protected bool $isEditing;
    protected bool $hasApplicableModule;
    protected int $hasModule;

    public function __construct($config = [], ?MVCFactoryInterface $factory = null, ?FormFactoryInterface $formFactory = null)
    {
        parent::__construct($config, $factory, $formFactory);
        $this->setUseExceptions(true);
    }

    /**
     * Attach a handler module
     *
     * @param object $module mod_tsumiki_modulate
     * @param int $menuId active menu id
     *
     * @return $this
     *
     * @throws \Exception
     */
    protected function attachModule(object $module, int $menuId): self
    {
        $module->module == 'mod_tsumiki_modulate' || throw new \Exception('Module is not Tsumiki module.');

        $this->module = $module;
        $this->params = new Registry($module->params);
        if ($this->isApplicable()) {
            $this->groupKey = $this->createGroupkey(
                $this->getStoreGroup(),
                $module->id,
                $menuId,
                $module->position
            );
        } else {
            $this->groupKey = '';
        }

        return $this;
    }

    /**
     * Create group key
     *
     * @param $group
     * @param $moduleId
     * @param $menuId
     * @param $position
     *
     * @return string
     */
    protected function createGroupKey($group, $moduleId, $menuId, $position): string
    {
        return match ($group) {
            self::GROUP_ID => $moduleId . '::',
            self::GROUP_MENU => $moduleId . ':' . $menuId . ':',
            self::GROUP_POSITION => '::' . $position,
        };
    }

    /**
     * Get handlers by handlerid and menuid.
     *
     * @param int $handlerId
     * @param int $menuId
     *
     * @return array|\Tsumiki\Component\Modulate\Administrator\Model\LayoutModel[]
     * @throws \Exception
     */
    protected function getSaveHandlers(int $handlerId, int $menuId): array
    {
        $modulesModel = Factory::getApplication()->bootComponent('com_modules')->getMVCFactory()->createModel('Modules', 'Administrator', ['ignore_request' => true]);
        $modulesModel->setState('list.select', ['a.id', 'a.params', 'a.position', 'a.module']);
        $modulesModel->setState('filter.menuitem', $menuId);
        $modulesModel->setState('filter.state', 1);
        $modulesModel->setState('filter.module', 'mod_tsumiki_modulate');
        $modulesModel->setState('list.limit', 0);
        $modulesModel->setState('list.start', 0);
        $modulesModel->setState('list.ordering', 'a.ordering');
        $handlerModels = [];
        $validPoisition = null;
        $positions = [];
        foreach ($modulesModel->getItems() ?: [] as $module) {
            $moduleId = $module->id;
            $handler = $this->withModule($module, $menuId);
            if ($module->id == $handlerId) {
                $validPoisition = $handler->isShowAll() ? true : $moduleId;
            }
            if ($handler->isApplicable() && !isset($positions[$module->position])) {
                $positions[$module->position] = true;
                $handlerModels[$moduleId] = $handler;
            }
        }
        // Check accessible handler module.
        if (!$validPoisition) {
            throw new \Exception(Text::_('JGLOBAL_AUTH_ACCESS_DENIED'), 500);
        }

        if ($validPoisition !== true) {
            $handlerModels = [$validPoisition => $handlerModels[$validPoisition]];
        }

        return $handlerModels;
    }

    /**
     * Load item by group key
     *
     * @param string $groupKey
     * @param bool $returnTable
     *
     * @return object|false
     *
     * @throws \Exception
     */
    protected function loadItem(string $groupKey, bool $returnTable = true): object|false
    {
        $table = $this->getTable();
        if (!$table->load([
                'user_id' => $this->getCurrentUser()->id,
                'group_key' => $groupKey ?? $this->groupKey,
            ], true)
            && !$returnTable) {
            return false;
        }
        if ($returnTable) {
            return $table;
        }
        $properties = get_object_vars($table);

        return ArrayHelper::toObject($properties);
    }

    /**
     * Reorder modules
     *
     * @param array $ordering
     * @param          $modules
     *
     * @return array
     *
     * @since version
     */
    protected function reorderModules(array &$ordering, $modules): array
    {
        if (!$modules) {
            return [];
        }
        $moduleIds = array_keys($modules);
        foreach ($this->mergeOrdering($moduleIds, array_intersect($ordering, $moduleIds)) as $id) {
            if (!is_object($module = $modules[$id] ?? null)) {
                continue;
            }
            $result[] = $module;
        }

        return $result;
    }

    /**
     * Reset layout
     *
     * @param          $menuId
     *
     * @throws \Exception
     */
    protected function resetLayout()
    {
        $this->module || throw new \Exception('Module is not attached');
        if (($item = $this->loadItem($this->groupKey)) && $item->id) {
            $dispatcher = $this->getDispatcher();
            $dispatcher->dispatch($this->event_before_delete, new BeforeDeleteEvent($this->event_before_delete, [
                'context' => 'com_tsumiki_modulate.layout',
                'subject' => $item,
            ]));
            $item->delete();
            $dispatcher->dispatch($this->event_after_delete, new AfterDeleteEvent($this->event_after_delete, [
                'context' => 'com_tsumiki_modulate.layout',
                'subject' => $item,
            ]));
        }
    }

    /**
     * Save layout
     *
     * @param          $menuId
     * @param array $ordering
     * @param array $visibled
     * @param array $disabled
     *
     * @throws \Exception
     */
    protected function saveLayout($menuId, array $ordering, array $visibled, array $disabled)
    {
        $this->module || throw new \Exception('Module is not attached');

        $modulesModel = Factory::getApplication()->bootComponent('com_modules')->getMVCFactory()->createModel('Modules', 'Administrator', ['ignore_request' => true]);
        $modulesModel->setState('list.select', ['a.id', 'a.module']);
        $modulesModel->setState('filter.state', 1);
        $modulesModel->setState('list.limit', 0);
        $modulesModel->setState('list.start', 0);
        $modulesModel->setState('filter.position', $this->module->position);
        $modulesModel->setState('filter.menuitem', $menuId);
        $positionModules = array_column($modulesModel->getItems(), 'id');
        /** @var $layout \Tsumiki\Component\Modulate\Administrator\Table\LayoutTable */
        $layout = $this->loadItem($this->groupKey);

        //Apply only to the modules currently being displayed.
        $ordering = array_intersect($ordering, $positionModules);
        $disabled = array_intersect($disabled, $positionModules);
        $visibled = array_intersect($visibled, $positionModules);

        switch ($this->getStoreGroup()) {
            case self::GROUP_ID:
            case self::GROUP_POSITION:
                // Merge ordering settings
                $ordering = $this->mergeOrdering(explode(',', $layout->ordering), $ordering);
                // Merge existing settings
                $tempDisabled = array_unique(array_merge($disabled, array_diff(explode(',', $layout?->disabled), $visibled)));
                $tempVisibled = array_unique(array_merge($visibled, array_diff(explode(',', $layout?->visibled), $disabled)));
                // refilter by position
                $modulesModel->setState('filter.menuitem', null);
                $positionModules = array_column($modulesModel->getItems(), 'id');
                $ordering = array_intersect($ordering, $positionModules);
                $disabled = array_intersect($tempDisabled, $positionModules);
                $visibled = array_intersect($tempVisibled, $positionModules);
                break;
            case self::GROUP_MENU:
                break;
        }
        sort($visibled);
        sort($disabled);
        $data = [
            'id' => $layout->id,
            'group_key' => $this->groupKey,
            'user_id' => $this->getCurrentUser()->id,
            'ordering' => implode(',', array_filter($ordering)),
            'visibled' => implode(',', array_filter($visibled)),
            'disabled' => implode(',', array_filter($disabled)),
        ];
        $this->save($data);
    }

    /**
     * Apply layout
     *
     * @param array $modules
     * @param \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel|null $saveHandler
     *
     * @throws \Exception
     */
    public function applyLayout(array &$modules, ?self $saveHandler = null): void
    {
        $this->module || throw new \Exception('Module is not attached');
        $this->hasApplicableModule = false;
        $this->hasModule = 0;
        if (!$modules && !$this->isApplicable()) {
            return;
        }
        /** @var $setting  \Tsumiki\Component\Modulate\Administrator\Table\LayoutTable */
        $defaultVisibility = $this->getDefaultVisibility();

        $layout = $this->getItem();
        $disabled = explode(',', $layout?->disabled ?? '');
        $visibled = explode(',', $layout?->visibled ?? '');

        $ordering = explode(',', $layout?->ordering ?? '');
        $this->isEditing = $this->isApplicable() && (($saveHandler) && ($saveHandler->isShowAll() || $saveHandler === $this));
        $results = [];
        $orderingGroup = [];

        foreach ($modules as $module) {
            $params = new Registry($module->params);
            $allowState = $params->get('allow_state', self::STATE_DEFAULT);
            if ($allowState === self::STATE_ALLOWED) {
                $this->hasApplicableModule = true;
                $state = match ($defaultVisibility) {
                    self::VISIBILITY_VISIBLE => (!$disabled || !in_array($module->id, $disabled)) ? 1 : 0,
                    self::VISIBILITY_DISABLE => (!$visibled || !in_array($module->id, $visibled)) ? 0 : 1
                };
                if ($this->isEditing) {
                    // In the layout position, display all modules and disable caching.
                    $params->set('cache', 0);
                    if (!is_null($state)) {
                        $params->set('apply_state', $state);
                    }
                    $module->params = $params->toString();
                } else {
                    if ($state == 0) {
                        // module should be disabled
                        continue;
                    }
                }
            }
            // Aggregate only those items for which `allow_ordering` is enabled, and reflect their order.
            $allowOrdering = $params->get('allow_ordering', self::ORDERING_DEFAULT);
            switch ($allowOrdering) {
                case self::ORDERING_ALLOWED:
                    $this->hasApplicableModule = true;
                    $orderingGroup[$module->id] = $module;
                    break;
                case self::ORDERING_DISALLOWED:
                    $results = array_merge($results, $this->reorderModules($ordering, $orderingGroup));
                    $orderingGroup[$module->id] = $module;
                    $orderingGroup = [];
                    // Items that are not allowed by `allow_ordering` will be merged each time.
                    $results[$module->id] = $module;
                    break;
            }
        }
        if ($this->hasApplicableModule) {
            $modules = array_merge($results, $this->reorderModules($ordering, $orderingGroup));
        }
        $this->hasModule = count($modules);

        // reflect params to module.
        $this->params->set('has_modules', $this->hasModule);
        if ($this->params->get('absolute', 1)) {
            $this->params->set('style', 'system-none');
        }
        $this->params->set('cache', 0);
        if ($saveHandler) {
            $this->params->set('layout', ($this == $saveHandler) ? self::LAYOUT_SAVE : self::LAYOUT_NONE);
        } else {
            $this->params->set('layout', ($this->isShowAll() || $this->hasModule) ? self::LAYOUT_EDIT : self::LAYOUT_ADD);
        }
        $this->module->params = $this->params->toString();
    }

    /**
     * Cache items
     *
     * @param array $items
     *
     *
     * @since version
     */
    public function cacheItems(array $items): void
    {
        $this->cachedItems = $items;
    }

    /**
     * Delete by module
     *
     * @param object $module
     *
     * @return void
     * @throws \Exception
     */
    public function deleteByModule(object $module): void
    {
        $dispatcher = $this->getDispatcher();
        $subject = (object)['userId' => null, 'moduleId' => $module->id];
        $dispatcher->dispatch($this->event_before_delete, new BeforeDeleteEvent($this->event_before_delete, [
            'context' => 'com_tsumiki_modulate.layouts',
            'subject' => $subject,
        ]));
        $db = $this->getDatabase();
        $query = $db->createQuery()->delete('#__tsumiki_modulate_layouts')->where('group_key like :group_key ESCAPE ' . $db->quote('!'));

        // is last group positioned module?
        if ((new Registry($module->params))->get('store_group', self::GROUP_DEFAULT) == self::GROUP_POSITION) {
            if ($module->position) {
                $modulesModel = Factory::getApplication()->bootComponent('com_modules')->getMVCFactory()->createModel('Modules', 'Administrator', ['ignore_request' => true]);
                $modulesModel->setState('list.select', ['a.id', 'a.module', 'a.params']);
                $modulesModel->setState('list.limit', 0);
                $modulesModel->setState('list.start', 0);
                $modulesModel->setState('filter.position', $module->position);
                $canDeletePosition = true;
                $items = $modulesModel->getItems();
                foreach ($items as $item) {
                    if ((new Registry($item->params))->get('store_group', self::GROUP_DEFAULT) == self::GROUP_POSITION) {
                        $canDeletePosition = false;
                        break;
                    }
                }
                if ($canDeletePosition) {
                    $groupKey = '%::' . str_replace(
                            ['!', '%', '_'],
                            ['!!', '!%', '!_'],
                            $module->position
                        );
                    $query->bind(':group_key', $groupKey);
                    $db->setQuery($query)->execute();
                }
            }
        }
        // delete by module id
        $groupKey = $module->id . ':%';
        $query->bind(':group_key', $groupKey);
        $db->setQuery($query)->execute();

        // Trigger the after event.
        $dispatcher->dispatch($this->event_after_delete, new AfterDeleteEvent($this->event_after_delete, [
            'context' => 'com_tsumiki_modulate.layouts',
            'subject' => $subject,
        ]));
    }

    /**
     * Delete by user id
     *
     * @param int $userId
     *
     * @return void
     * @throws \Exception
     */
    public function deleteByUserId(int $userId): void
    {
        $dispatcher = $this->getDispatcher();
        $subject = (object)['userId' => $userId, 'groupId' => null];
        $dispatcher->dispatch($this->event_before_delete, new BeforeDeleteEvent($this->event_before_delete, [
            'context' => 'com_tsumiki_modulate.layouts',
            'subject' => $subject,
        ]));
        $db = $this->getDatabase();
        $query = $db->createQuery();
        $query
            ->delete('#__tsumiki_modulate_layouts')
            ->where('user_id = :user_id')
            ->bind(':user_id', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
        // Trigger the after event.
        $dispatcher->dispatch($this->event_after_delete, new AfterDeleteEvent($this->event_after_delete, [
            'context' => 'com_tsumiki_modulate.layouts',
            'subject' => $subject,
        ]));
    }

    /**
     * @return mixed|\stdClass
     */
    public function getDefaultVisibility()
    {
        return $this->params->get('default_visibility', self::VISIBILITY_DEFAULT);
    }

    /**
     * @inheritDoc
     */
    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm('com_tsumiki_modulate.layout', 'layout', ['control' => 'jform', 'load_data' => $loadData]);
    }

    /**
     * @inheritDoc
     */
    public function getItem($pk = null)
    {
        return $this->cachedItems[$pk ??= $this->groupKey] ??= $this->loadItem($pk, false);
    }

    /**
     * @return mixed|\stdClass
     */
    public function getShowType()
    {
        return $this->showType ??= $this->params->get('show_type', self::SHOW_DEFAULT);
    }

    /**
     * @return mixed|\stdClass
     */
    public function getStoreGroup()
    {
        return $this->params->get('store_group', self::GROUP_DEFAULT);
    }

    /**
     * @inheritDoc
     */
    public function getTable($name = 'Layout', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    /**
     * @return bool
     */
    public function hasApplicableModule(): bool
    {
        return $this->hasApplicableModule;
    }

    /**
     * @param object|null $saveHandler
     *
     * @return bool
     */
    public function isActive(?object $saveHandler = null): bool
    {
        return ($this->hasApplicableModule || ($this->isShowAll() && (is_null($saveHandler) || $saveHandler === $this)));
    }

    /**
     * @return bool
     */
    public function isApplicable(): bool
    {
        return $this->getShowType() != self::SHOW_ONLY_ALL;
    }

    /**
     * @return bool
     */
    public function isEditing(): bool
    {
        return $this->isEditing;
    }

    /**
     * Check `All` is selected under `show_all`.
     *
     * @return bool
     *
     * @since version
     */
    public function isShowAll(): bool
    {
        return $this->getShowType() == self::SHOW_ONLY_ALL || $this->showType == self::SHOW_ALL;
    }

    public function isShowable(): bool
    {
        return $this->getShowType() != self::SHOW_HIDE;
    }

    /**
     * Merge ordering
     *
     * Apply an order to the ids present in the $soruce array.
     *
     * @param array $source
     * @param array $override
     *
     * @return array
     */
    public function mergeOrdering(array $source, array $override)
    {
        $source = array_values($source);
        $sourceMap = array_flip($source);
        $exists = array_values(array_filter($override, fn($id) => isset($sourceMap[$id])));
        $existsMap = array_flip($override);
        // Apply an order to the ids present in the $soruce.
        $matched = null;
        $existIndex = 0;
        foreach ($source as $sourceIndex => $id) {
            if (isset($existsMap[$id])) {
                $matched ??= $sourceIndex;
                $source[$sourceIndex] = $exists[$existIndex++];
            }
        }
        $insertIndex = $matched ?? count($source);
        foreach ($override as $id) {
            $found = array_search($id, $source, true);
            if ($found !== false) {
                // This id is applied already. The new id should be added after this.
                $insertIndex = $found + 1;
            } else {
                // It is new id
                array_splice($source, $insertIndex, 0, [$id]);
                $insertIndex++;
            }
        }

        return $source;
    }

    /**
     * reset layout
     *
     * @param $handlerId
     * @param $menuitem
     *
     * @throws \Exception
     */
    public function resetLayouts(int $handlerId, int $menuId)
    {
        foreach ($this->getSaveHandlers($handlerId, $menuId) as $handler) {
            $handler->resetLayout();
        }
    }

    /**
     * Save posted data
     *
     * @param $handlerId
     * @param $menuitem
     * @param $ordering
     * @param $visibled
     * @param $disabled
     *
     * @throws \Exception
     */
    public function saveLayouts(int $handlerId, int $menuId, array $ordering, array $visibled, array $disabled)
    {
        foreach ($this->getSaveHandlers($handlerId, $menuId) as $handler) {
            $handler->saveLayout($menuId, $ordering, $visibled, $disabled);
        }
    }

    /**
     * With module
     *
     * @param object $module
     * @param int $menuId
     *
     * @return self
     * @throws \Exception
     */
    public function withModule(object $module, int $menuId): self
    {
        return (new self([], $this->getMVCFactory(), $this->getFormFactory()))->attachModule($module, $menuId);
    }
}
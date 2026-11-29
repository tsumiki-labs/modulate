<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Plugin\System\Modulate\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Model\AfterDeleteEvent;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Event\Module\AfterCleanModuleListEvent;
use Joomla\CMS\Event\Module\AfterRenderModuleEvent;
use Joomla\CMS\Event\User\AfterDeleteEvent as AfterDeleteUserEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;
use Tsumiki\Component\Modulate\Administrator\Model\LayoutModel;
use Tsumiki\Component\Modulate\Administrator\Model\LayoutsModel;

class Modulate extends CMSPlugin implements SubscriberInterface
{

    protected array $layoutingPositions = [];
    protected array $customizedPositions = [];
    protected array $groupedMenus = [];
    protected array $groupedIds = [];
    protected LayoutsModel $layoutsModel;
    protected bool $processRender = false;

    public static function getSubscribedEvents(): array
    {
        $app = Factory::getApplication();
        if ($app->isClient('site')) {
            if (!is_null($app->getInput()->get('tsumiki_modulate_layout', null))) {
                return [
                    'onAfterCleanModuleList' => 'onAfterCleanModuleList',
                    'onAfterRenderModule' => 'onAfterRenderModule',
                    'onUserAfterDelete' => 'onUserAfterDelete',
                    'onExtensionAfterDelete' => 'onExtensionAfterDelete',
                ];
            } else {
                return [
                    'onAfterCleanModuleList' => 'onAfterCleanModuleList',
                    'onUserAfterDelete' => 'onUserAfterDelete',
                    'onExtensionAfterDelete' => 'onExtensionAfterDelete',
                ];
            }
        }
        if ($app->isClient('administrator')) {
            return [
                'onContentPrepareForm' => 'onContentPrepareForm',
                'onUserAfterDelete' => 'onUserAfterDelete',
                'onExtensionAfterDelete' => 'onExtensionAfterDelete',
            ];
        }

        return [];
    }

    protected function addSwitcher($fieldId, $value)
    {
        $data = [
            'autocomplete' => '',
            'autofocus' => '',
            'class' => '',
            'description' => '',
            'disabled' => '',
            'group' => '',
            'hidden' => '',
            'hint' => '',
            'id' => $fieldId,
            'label' => '',
            'labelclass' => '',
            'multiple' => '',
            'name' => $fieldId,
            'onchange' => '',
            'onclick' => '',
            'pattern' => '',
            'validationtext' => '',
            'readonly' => '',
            'repeat' => '',
            'required' => '',
            'size' => '0',
            'spellcheck' => '',
            'validate' => '',
            'value' => $value,
            'dataAttribute' => '',
            'dataAttributes' => [],
            'parentclass' => '',
            'options' => [
                (object)[
                    'value' => '0',
                    'text' => '',
                    'disable' => false,
                    'class' => '',
                    'selected' => false,
                    'checked' => false,
                    'onclick' => '',
                    'onchange' => '',
                ],
                (object)[
                    'value' => '1',
                    'text' => '',
                    'disable' => false,
                    'class' => '',
                    'selected' => false,
                    'checked' => false,
                    'onclick' => '',
                    'onchange' => '',
                ]
            ]
        ];

        return '<div class="controls">' . LayoutHelper::render('joomla.form.field.radio.switcher', $data) . '</div>';
    }

    protected function getLayoutsModel()
    {
        if (!isset($this->layoutsModel)) {
            $app = $this->getApplication();
            $this->layoutsModel
                = $app
                ->bootComponent('com_tsumiki_modulate')
                ->getMVCFactory()
                ->createModel('Layouts', 'Administrator', ['ignore_request' => true]);
        }

        return $this->layoutsModel;
    }

    public function onAfterCleanModuleList(AfterCleanModuleListEvent $event)
    {
        $app = $this->getApplication();
        $user = $app->getIdentity();
        if ($user->guest) {
            return;
        }
        $handlerId = $app->getInput()->getInt('tsumiki_modulate_layout', null);
        $model = $this->getLayoutsModel();
        $model->setCurrentUser($user);
        if ($modules = $model->applyLayouts(
            $event->getModules(),
            $handlerId,
            $app->getMenu()?->getActive()?->id ?? 0,
        )) {
            $this->processRender = !empty($handlerId);
            $event->updateModules($modules);
        }
    }

    public function onAfterRenderModule(AfterRenderModuleEvent $event)
    {
        if (!$this->processRender) {
            return;
        }
        $module = $event->getModule();
        $model = $this->getLayoutsModel();
        if (($module->module !== 'mod_tsumiki_modulate') && $model->getLayoutHandler($module->position)?->isEditing()) {
            $params = new Registry($module->params);
            $buttons = [];
            $ordringClass = $params->get('allow_ordering', LayoutModel::ORDERING_DEFAULT) ? 'allow-ordering' : 'disallow-ordering';
            $stateContent = '';
            $stateClass = '';
            if ($params->get('allow_state', LayoutModel::STATE_DEFAULT)) {
                $state = $params->get('apply_state');
                $stateClass = ' state-' . ($state ? 'visible' : 'disable');
                $stateContent .= '<div class="tsumiki-modulate-state">';
                $stateContent .= $this->addSwitcher('tsumiki-modulate-state-' . $module->id, $state);
                $stateContent .= ' </div> ';
            }
            $content = '<div class="' . $ordringClass . $stateClass . '" data-tsumiki-modulate="' . $module->id . '">';
            $content .= $module->content;
            $content .= $stateContent;
            $content .= '</div> ';
            $module->content = $content;;
        }
    }

    public function onContentPrepareForm(PrepareFormEvent $event)
    {
        $input = $this->getApplication()->getInput();
        if (($input->get('option') != 'com_modules') || ($input->get('layout') != 'edit')) {
            return;
        }
        $data = $event->getData();
        /** @var $form Form */
        $form = $event->getForm();
        if ($data->module == 'mod_tsumiki_modulate') {
            $form->setFieldAttribute('style', 'showon', 'absolute:0', 'params');
            $form->setFieldAttribute('bootstrap_size', 'showon', 'absolute:0', 'params');
            $form->setFieldAttribute('style', 'showon', 'absolute:0', 'params');
            $form->setFieldAttribute('header_tag', 'showon', 'absolute:0', 'params');
            $form->setFieldAttribute('header_class', 'showon', 'absolute:0', 'params');
            $form->setFieldAttribute('module_tag', 'showon', 'absolute:0', 'params');
        } else {
            $xml = realpath(__DIR__ . '/../../forms/layout.xml');
            $this->getApplication()->getLanguage()->load('plg_system_tsumiki_modulate');
            $form->loadFile($xml, false);
        }
    }

    public function onExtensionAfterDelete(AfterDeleteEvent $event)
    {
        $context = $event->getContext();
        if ($context != 'com_modules.module') {
            return;
        }
        $module = $event->getItem();
        if ($module->module != 'mod_tsumiki_modulate') {
            return;
        }
        $this->getApplication()
            ->bootComponent('com_tsumiki_modulate')
            ->getMVCFactory()
            ->createModel('Layout', 'Administrator', ['ignore_request' => true])
            ->deleteByModule();
    }

    public function onUserAfterDelete(AfterDeleteUserEvent $event)
    {
        $user = $event->getUser();
        $userId = is_array($user) ? ($user['id'] ?? null) : ($user->id ?? null);
        if ($userId) {
            $this->getApplication()
                ->bootComponent('com_tsumiki_modulate')
                ->getMVCFactory()
                ->createModel('Layout', 'Administrator', ['ignore_request' => true])
                ->deleteByUserId($userId);
        }
    }
}

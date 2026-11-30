<?php
/**
 * Alpinist Extension for Joomla!
 *
 * @package        Alpinist/com_alpcore
 * @copyright      Copyright (C) 2009-2026 GROON Solutions, Inc. All rights reserved.
 * @license        GNU General Public License v2 or later
 **/

namespace Tsumiki\Component\Modulate\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class LayoutController extends BaseController
{
    public function reset()
    {
        if (!Session::checkToken()) {
            throw new \Exception(Text::_('JINVALID_TOKEN'), 403);
        }
        $userId = $this->app->getIdentity()->id;
        if (!$userId) {
            throw new \Exception(Text::_('JGLOBAL_AUTH_ACCESS_DENIED'), 403);
        }
        $input = $this->app->getInput()->post;
        $handlerId = $input->getInt('handler_id', 0);
        $menuId = $input->getInt('menu_id', 0);
        $redirect = $input->getString('redirect');
        /** @var $model \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel */
        $model = $this->getModel('Layout', 'Administrator', ['ignore_request' => true]);
        $model->setCurrentUser($this->app->getIdentity());
        $model->resetLayouts($handlerId, $menuId);
        if (Uri::isInternal($redirect)) {
            $this->setRedirect($redirect);
        } else {
            $this->setRedirect(Uri::base(true));
        }
        $this->redirect();
    }

    public function save()
    {
        if (!Session::checkToken()) {
            throw new \Exception(Text::_('JINVALID_TOKEN'), 403);
        }
        $userId = $this->app->getIdentity()->id;
        if (!$userId) {
            throw new \Exception(Text::_('JGLOBAL_AUTH_ACCESS_DENIED'), 403);
        }
        $input = $this->app->getInput()->post;
        $handlerId = $input->getInt('handler_id', 0);
        $menuId = $input->getInt('menu_id', 0);
        $ordering = $input->getString('ordering', '');
        $visibled = $input->getString('visible', '');
        $disabled = $input->getString('disable', '');
        $redirect = $input->getString('redirect');
        $ordering = array_filter(explode(',', $ordering));
        $visibled = array_filter(explode(',', $visibled));
        $disabled = array_filter(explode(',', $disabled));
        array_walk($ordering, function (&$value) {
            $value = (int)$value;
        });
        array_walk($visibled, function (&$value) {
            $value = (int)$value;
        });
        array_walk($disabled, function (&$value) {
            $value = (int)$value;
        });
        /** @var $model \Tsumiki\Component\Modulate\Administrator\Model\LayoutModel */
        $model = $this->getModel('Layout', 'Administrator', ['ignore_request' => true]);
        $model->setCurrentUser($this->app->getIdentity());
        $model->saveLayouts($handlerId, $menuId, $ordering, $visibled, $disabled);
        if (Uri::isInternal($redirect)) {
            $this->setRedirect($redirect);
        } else {
            $this->setRedirect(Uri::base(true));
        }
        $this->redirect();
    }
}
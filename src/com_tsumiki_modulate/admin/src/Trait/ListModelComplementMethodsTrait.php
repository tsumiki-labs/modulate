<?php
/**
 * Tsumiki. Extensions for Joomla!
 *
 * @copyright  Copyright (C) 2026 Tsumiki. labs
 * @license    GNU General Public License version 2 or later
 **/

namespace Tsumiki\Component\Modulate\Administrator\Trait;

use Joomla\Database\QueryInterface;

defined('_JEXEC') or die;

trait ListModelComplementMethodsTrait
{
    protected $placeholderIndex = 0;

    /**
     * Create where condition and bind
     *
     * @param \Joomla\Database\QueryInterface $query
     * @param string $filterName
     * @param string $parameterType
     *
     * @return false|string
     */
    protected function createCondition(QueryInterface $query, string $filterName, string $parameterType)
    {
        $db = $this->getDatabase();
        $name ??= $filterName;
        if (!is_null($value = $this->getState('filter.' . $filterName, null))) {
            if (is_array($value)) {
                if (!empty($value)) {
                    return $db->quoteName($name) . ' IN (' . implode(',', $query->bindArray($value, $parameterType)) . ')';
                }
            } else {
                $this->placeholderIndex++;
                $placeholder = ':' . $name . '_' . $this->placeholderIndex;
                $query->bind($placeholder, $value, $parameterType);

                return $db->quoteName($name) . ' = ' . $placeholder;
            }
        }

        return false;
    }

    /**
     * Create storeIds from array
     *
     * @param $filters
     *
     * @return string
     */
    protected function createStoreIds($filters)
    {
        $ids = [];
        foreach ($filters as $name) {
            $id = $this->getState($name, '');
            if (is_array($id)) {
                $ids[] = implode(',', $ids);
            } else {
                $ids[] = $id;
            }
        }

        return implode(':', $ids);
    }

}

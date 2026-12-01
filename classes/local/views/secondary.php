<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_entities\local\views;

use core\navigation\views\secondary as core_secondary;
use local_entities\pool\pool_access;

/**
 * Class secondary_navigation_view.
 *
 * Custom implementation for a plugin.
 *
 * @package     local_entities
 * @category    navigation
 * @copyright   2022 Thomas Winkler <thomas.winkler@wunderbyte.at>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secondary extends core_secondary {
    /**
     * Define a custom secondary nav order/view.
     *
     * @return void
     */
    public function initialise(): void {
        $context = \context_system::instance();

        $canview = has_capability('local/entities:view', $context);
        $canedit = has_capability('local/entities:edit', $context);

        if ($canview) {
            $this->add(
                get_string('entitieslist', 'local_entities'),
                '/local/entities/entities.php',
                \navigation_node::TYPE_CUSTOM,
                'entitieslist',
                'entitieslist'
            );
        }
        if (pool_access::can_manage()) {
            $this->add(
                get_string('pools', 'local_entities'),
                '/local/entities/pools.php',
                \navigation_node::TYPE_CUSTOM,
                'pools',
                'pools',
                new \pix_icon('i/users', get_string('pools', 'local_entities'))
            );
        }
        if (has_capability('local/entities:manageplanning', $context)) {
            $this->add(
                get_string('planning', 'local_entities'),
                '/local/entities/planning.php',
                \navigation_node::TYPE_CUSTOM,
                'planning',
                'planning',
                new \pix_icon('i/calendar', get_string('planning', 'local_entities'))
            );
        }
        if ($canedit) {
            $this->add(
                get_string('categories', 'local_entities'),
                '/local/entities/categories.php',
                \navigation_node::TYPE_CUSTOM,
                'categories',
                'categories'
            );
            $this->add(
                get_string('import', 'local_entities'),
                '/local/entities/import.php',
                \navigation_node::TYPE_CUSTOM,
                'import',
                'import'
            );
            $this->add(
                get_string('settings'),
                '/admin/category.php?category=local_entities',
                \navigation_node::TYPE_CUSTOM,
                'settings',
                'settings'
            );
        }
        $this->initialised = true;
    }
}

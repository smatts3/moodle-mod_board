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

//use mod_board\task\commentalert;

defined('MOODLE_INTERNAL') || die;

/**
 * The board events observer script.
 * @package     mod_board
 * @author      Karen Holland <karen@brickfieldlabs.ie>
 * @copyright   2026 Brickfield Education Labs <https://www.brickfield.ie/>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class eventobservers {

    /**
     * The eventobservers monitoring all the events.
     *
     * @param \core\event\base $event event object.
     * @return bool
     */
    public static function comment_created(\core\event\base $event): bool {
        // Creating ad-hoc task to process sending notification to post author.
        echo('KH echo');
        debugging('KH debugging');
        $task = new commentalert();
        $task->set_custom_data([
            $event->other['noteid'],
        ]);
        \core\task\manager::queue_adhoc_task($task);

        return false;

    }
}

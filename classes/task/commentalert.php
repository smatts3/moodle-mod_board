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

/**
 * The board commentalert script.
 * @package     mod_board
 * @author      Karen Holland <karen@brickfieldlabs.ie>
 * @copyright   2026 Brickfield Education Labs <https://www.brickfield.ie/>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_board\task;

/**
 * Task function to process a single alert if comment is added.
 *
 * @package    mod_board
 * @author     Karen Holland <karen@brickfieldlabs.ie>
 * @copyright  2026 Brickfield Education Labs <https://www.brickfield.ie/>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class commentalert extends \core\task\adhoc_task {

    /**
     * Return the task's name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('processcommentalert', 'mod_board');
    }

    /**
     * Execute the task.
     * 
     * Send an alert if a comment is added to a post/note.
     * 
     */
    public function execute(): void {
        global $DB;
        mtrace("My task started");
        // Send message here.
        // Get user details from adhoc task's post id.
        // TODO fix from hard-coded going to Karen test a/c for now.
        $user = $DB->get_record('user', ['id' => 17]);
        $data = $this->get_custom_data();

        $message = new \core\message\message();
        $message->component = 'mod_board';
        $message->name = 'commentalert';
        $message->userfrom = core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = 'message subject 1';
        $message->fullmessage = 'message body';
        $message->fullmessageformat = FORMAT_MARKDOWN;
        $message->fullmessagehtml = '<p>message body</p>';
        $message->smallmessage = 'small message';
        $message->notification = 1;
        // TODO finish last ones.
        $message->contexturl = (new \moodle_url('/course/'))->out(false); // A relevant URL for the notification
        $message->contexturlname = 'Course list'; // Link title explaining where users get to for the contexturl
        mtrace("My task finished");
    }
}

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

namespace mod_board\local;

use mod_board\board;
use stdClass;

/**
 * Comment helper class.
 *
 * @package    mod_board
 * @copyright  2025 Brickfield Education Labs <https://www.brickfield.ie/>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class comment {
    /**
     * Add a comment.
     *
     * @param int $noteid
     * @param string $content
     * @param int|null $userid
     * @return stdClass
     */
    public static function create(int $noteid, string $content, ?int $userid = null): stdClass {
        global $DB, $USER;

        $note = board::get_note($noteid, MUST_EXIST);
        $column = board::get_column($note->columnid, MUST_EXIST);
        $board = board::get_board($column->boardid, MUST_EXIST);
        $context = board::context_for_board($board);

        $content = clean_param(html_to_text($content, 5000, false), PARAM_TEXT);

        $comment = (object)[
            'noteid' => $note->id,
            'content' => $content,
            'userid' => $userid ?? $USER->id,
            'timecreated' => time(),
            'deleted' => 0,
        ];
        $id = $DB->insert_record('board_comments', $comment);

        $comment = $DB->get_record('board_comments', ['id' => $id], '*', MUST_EXIST);

        $event = \mod_board\event\add_comment::create_from_comment($comment, $note, $column, $board, $context);
        $event->trigger();

        // Notify the owner of the post that a new comment has been added.
        // Wrapped so a messaging failure cannot break the comment-create request.
        try {
            self::notify_owner_of_new_comment($comment, $note, $column, $board, $context);
        } catch (\Throwable $e) {
            debugging(
                'mod_board: failed to send comment notification: ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }

        return $comment;
    }

    /**
     * Delete a comment.
     *
     * @param int $commentid
     * @return void
     */
    public static function delete(int $commentid): void {

        global $DB;

        $comment = $DB->get_record('board_comments', ['id' => $commentid]);
        if (!$comment || $comment->deleted) {
            return;
        }

        $DB->set_field('board_comments', 'deleted', 1, ['id' => $comment->id]);

        $note = board::get_note($comment->noteid);
        if (!$note) {
            return;
        }
        $column = board::get_column($note->columnid, MUST_EXIST);
        $board = board::get_board($column->boardid, MUST_EXIST);
        $context = board::context_for_board($board);

        $event = \mod_board\event\delete_comment::create_from_comment($comment, $note, $column, $board, $context);
        $event->trigger();
    }

        /**
     * Send a Moodle notification to the owner of a post when a new comment is added.
     *
     * Respects the recipient's notification preferences via message_send(). Skips
     * self-comments and deleted / suspended recipients.
     *
     * @param stdClass $comment The newly created comment record.
     * @param stdClass $note The note being commented on.
     * @param stdClass $column The column containing the note.
     * @param stdClass $boardrecord The board record.
     * @param \context_module $context The module context.
     * @return void
     */
    private static function notify_owner_of_new_comment(
        stdClass $comment,
        stdClass $note,
        stdClass $column,
        stdClass $boardrecord,
        \context_module $context
    ): void {
        global $DB;

        $recipientid = (int) $note->userid;
        $commenterid = (int) $comment->userid;

        // Don't notify users about their own comments on their own post.
        if ($recipientid <= 0 || $recipientid === $commenterid) {
            return;
        }

        // Skip deleted / suspended recipients.
        $recipient = \core_user::get_user($recipientid);
        if (!$recipient || !empty($recipient->deleted) || !empty($recipient->suspended)) {
            return;
        }

        // Load the no-reply user as the fromuser.
        $fromuser = \core_user::get_noreply_user();

        $course = $DB->get_record('course', ['id' => $boardrecord->course], '*', MUST_EXIST);

        $viewurl = new \moodle_url('/mod/board/view.php', ['id' => $context->instanceid]);

        // Build language string placeholders.
        $a = new stdClass();
        $a->fromuser = fullname($fromuser);
        $a->boardname = format_string($boardrecord->name, true, ['context' => $context]);
        $a->coursename = format_string(
            $course->fullname,
            true,
            ['context' => \context_course::instance($course->id)]
        );
        $a->comment = $comment->content;
        $a->noteheading = get_note_title($note);
        $a->url = $viewurl->out(false);

        $subject = get_string('comment_notification_subject', 'mod_board', $a);
        $fullmsg = get_string('comment_notification_body', 'mod_board', $a);
        $smallmsg = get_string('comment_notification_small', 'mod_board', $a);

        // HTML variant — escape user-supplied content.
        $htmla = clone $a;
        $htmla->commenter = s($a->commenter);
        $htmla->boardname = s($a->boardname);
        $htmla->coursename = s($a->coursename);
        $htmla->noteheading = s($a->noteheading);
        $htmla->comment = nl2br(s($a->comment));
        $htmla->url = (string) $viewurl;
        $fullmsghtml = get_string('comment_notification_body_html', 'mod_board', $htmla);

        $message = new \core\message\message();
        $message->component = 'mod_board';
        $message->name = 'comment_added';
        $message->userfrom = $fromuser;
        $message->userto = $recipient;
        $message->subject = $subject;
        $message->fullmessage = $fullmsg;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $fullmsghtml;
        $message->smallmessage = $smallmsg;
        $message->notification = 1;
        $message->contexturl = $viewurl->out(false);
        $message->contexturlname = $a->boardname;
        $message->courseid = $course->id;

        message_send($message);
    }
}

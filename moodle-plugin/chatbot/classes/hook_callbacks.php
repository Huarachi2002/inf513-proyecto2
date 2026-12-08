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

namespace local_chatbot;

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Injects the floating chat widget into every page footer.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (during_initial_install() || $PAGE->pagelayout === 'embedded' || $PAGE->pagelayout === 'print') {
            return;
        }
        if (requester::is_authenticated() && !has_capability('local/chatbot:use', \context_system::instance())) {
            return;
        }

        $html = $hook->renderer->render_from_template('local_chatbot/widget', [
            'welcome' => get_string('welcome_default', 'local_chatbot'),
            'error' => get_string('error', 'local_chatbot'),
            'title' => get_string('title', 'local_chatbot'),
            'userid' => requester::is_authenticated() ? (int) $USER->id : 0,
            'ticketok' => get_string('ticketok', 'local_chatbot'),
            'ticketerror' => get_string('ticketerror', 'local_chatbot'),
            'ticketinvalidci' => get_string('ticketinvalidci', 'local_chatbot'),
            'ticketinvalidemail' => get_string('ticketinvalidemail', 'local_chatbot'),
            'ticketfieldrequired' => get_string('ticketfieldrequired', 'local_chatbot'),
            'ticketfieldselect' => get_string('ticketfieldselect', 'local_chatbot'),
            'ticketfixfields' => get_string('ticketfixfields', 'local_chatbot'),
            'ticketrestart' => get_string('ticketrestart', 'local_chatbot'),
            'ticketrestartprompt' => get_string('ticketrestartprompt', 'local_chatbot'),
            'ticketselect' => get_string('ticketselect', 'local_chatbot'),
            'ticketcta' => get_string('ticketcta', 'local_chatbot'),
            'maxlength' => api_client::get_max_length(),
        ]);
        $hook->add_html($html);
        $PAGE->requires->js_call_amd('local_chatbot/widget', 'init');
    }
}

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
 * Upgrade steps for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_chatbot_upgrade(int $oldversion): bool {
    if ($oldversion < 2026110902) {
        // The single base URL became two service URLs; drop the settings that are now fixed.
        $apiurl = rtrim(trim((string) get_config('local_chatbot', 'apiurl')), '/');
        if ($apiurl !== '') {
            if (trim((string) get_config('local_chatbot', 'chaturl')) === '') {
                set_config('chaturl', $apiurl . '/chat', 'local_chatbot');
            }
            if (trim((string) get_config('local_chatbot', 'ticketurl')) === '') {
                set_config('ticketurl', $apiurl . '/tickets', 'local_chatbot');
            }
        }
        foreach (['apiurl', 'enabled', 'welcome', 'title', 'color', 'position', 'maxlength',
                'ratelimit', 'timeout', 'showfaqs', 'faqs'] as $name) {
            unset_config($name, 'local_chatbot');
        }
        upgrade_plugin_savepoint(true, 2026110902, 'local', 'chatbot');
    }
    if ($oldversion < 2026111800) {
        // The backend now authenticates with a service token; the RS256 key pair and the single options URL are gone.
        unset_config('privatekey', 'local_chatbot');
        unset_config('optionsurl', 'local_chatbot');
        upgrade_plugin_savepoint(true, 2026111800, 'local', 'chatbot');
    }

    return true;
}

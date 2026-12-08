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
 * External functions for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_chatbot_send_message' => [
        'classname' => \local_chatbot\external\send_message::class,
        'description' => 'Sends a message to the support chatbot and returns its reply.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/chatbot:use',
        'loginrequired' => true,
    ],
    'local_chatbot_submit_ticket' => [
        'classname' => \local_chatbot\external\submit_ticket::class,
        'description' => 'Sends a support ticket to the backend.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/chatbot:use',
        'loginrequired' => true,
    ],
    'local_chatbot_get_ticket_form_data' => [
        'classname' => \local_chatbot\external\get_ticket_form_data::class,
        'description' => 'Returns the priorities, categories and requester data for the support ticket form.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/chatbot:use',
        'loginrequired' => true,
    ],
];

foreach (array_keys($functions) as $name) {
    $public = $functions[$name];
    unset($public['capabilities']);
    $public['loginrequired'] = false;
    $public['description'] .= ' (visitors without a session)';
    $functions[$name . '_public'] = $public;
}

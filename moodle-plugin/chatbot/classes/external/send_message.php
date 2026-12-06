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

namespace local_chatbot\external;

use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * External function: send a message to the chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_message extends chatbot_external_api {
    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'message' => new external_value(PARAM_TEXT, 'User message'),
            'sessionid' => new external_value(PARAM_ALPHANUMEXT, 'Conversation id created by the widget'),
        ]);
    }

    /**
     * Handles the message: forwards it to the external backend, or echoes it when none is configured.
     *
     * @param string $message
     * @param string $sessionid
     * @return array
     */
    public static function execute(string $message, string $sessionid): array {
        [
            'message' => $message,
            'sessionid' => $sessionid,
        ] = self::validate_parameters(self::execute_parameters(), [
            'message' => $message,
            'sessionid' => $sessionid,
        ]);

        self::authorize_requester();

        $message = trim($message);
        if ($message === '' || \core_text::strlen($message) > \local_chatbot\api_client::get_max_length()) {
            throw new \invalid_parameter_exception('Invalid message length');
        }
        if ($sessionid === '' || \core_text::strlen($sessionid) > 64) {
            throw new \invalid_parameter_exception('Invalid session id');
        }

        if (!\local_chatbot\api_client::is_configured()) {
            // No backend configured yet: echo mode, handy for testing the widget.
            // Sending the word "fallback" simulates a backend that has no answer (shows the contact form).
            $nofallback = \core_text::strtolower($message) !== 'fallback';
            return ['reply' => 'Echo: ' . $message, 'fallback' => !$nofallback];
        }
        return \local_chatbot\api_client::send($message, $sessionid);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'reply' => new external_value(PARAM_TEXT, 'Chatbot reply'),
            'fallback' => new external_value(PARAM_BOOL, 'True when the backend had no answer'),
        ]);
    }
}

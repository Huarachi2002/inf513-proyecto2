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
 * External function: submit a support ticket to the backend.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_ticket extends chatbot_external_api {
    /** Maximum description length. */
    const MAX_DESCRIPTION = 2000;
    /** Maximum subject length. */
    const MAX_SUBJECT = 150;
    /** Maximum first and last name length. */
    const MAX_NAME = 100;

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sessionid' => new external_value(PARAM_ALPHANUMEXT, 'Conversation id created by the widget'),
            'subject' => new external_value(PARAM_TEXT, 'Ticket subject'),
            'email' => new external_value(PARAM_RAW_TRIMMED, 'Contact email, only used for visitors', VALUE_DEFAULT, ''),
            'ci' => new external_value(PARAM_RAW_TRIMMED, 'Identity card number, only used when the account has none', VALUE_DEFAULT, ''),
            'firstname' => new external_value(PARAM_TEXT, 'First name, only used for visitors', VALUE_DEFAULT, ''),
            'lastname' => new external_value(PARAM_TEXT, 'Last name, only used for visitors', VALUE_DEFAULT, ''),
            'usertype' => new external_value(PARAM_ALPHA, 'Teacher or student, only used when Moodle cannot tell', VALUE_DEFAULT, ''),
            'priorityid' => new external_value(PARAM_ALPHANUMEXT, 'Priority id from the priorities service'),
            'categoryid' => new external_value(PARAM_ALPHANUMEXT, 'Category id from the categories service'),
            'description' => new external_value(PARAM_TEXT, 'Description of the problem'),
        ]);
    }

    /**
     * Validates and forwards the ticket to the backend.
     *
     * @param string $sessionid
     * @param string $subject
     * @param string $email
     * @param string $ci
     * @param string $firstname
     * @param string $lastname
     * @param string $usertype
     * @param string $priorityid
     * @param string $categoryid
     * @param string $description
     * @return array
     */
    public static function execute(string $sessionid, string $subject, string $email,
            string $ci, string $firstname, string $lastname,
            string $usertype, string $priorityid, string $categoryid, string $description): array {

        $params = self::validate_parameters(self::execute_parameters(), [
            'sessionid' => $sessionid,
            'subject' => $subject,
            'email' => $email,
            'ci' => $ci,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'usertype' => $usertype,
            'priorityid' => $priorityid,
            'categoryid' => $categoryid,
            'description' => $description,
        ]);

        self::authorize_requester();

        $sessionid = $params['sessionid'];
        $ticket = [
            'subject' => trim($params['subject']),
            'email' => clean_param(\local_chatbot\user_profile::get_contact_email($params['email']), PARAM_EMAIL),
            'ci' => \local_chatbot\user_profile::get_contact_ci($params['ci']),
            'firstname' => trim(\local_chatbot\user_profile::get_contact_first_name($params['firstname'])),
            'lastname' => trim(\local_chatbot\user_profile::get_contact_last_name($params['lastname'])),
            'usertype' => \local_chatbot\user_profile::get_contact_user_type($params['usertype']),
            'priorityid' => $params['priorityid'],
            'categoryids' => [$params['categoryid']],
            'description' => trim($params['description']),
        ];
        self::validate_ticket($sessionid, $ticket);

        if (\local_chatbot\api_client::is_configured()) {
            \local_chatbot\api_client::submit_ticket($sessionid, $ticket);
        }
        // Without a backend (echo mode) the ticket is accepted but not stored anywhere.
        return ['ok' => true];
    }

    /**
     * Rejects incomplete or out-of-range ticket data (priority/category must be backend options).
     *
     * @param string $sessionid
     * @param array $ticket
     * @throws \invalid_parameter_exception
     */
    protected static function validate_ticket(string $sessionid, array $ticket): void {
        $options = \local_chatbot\api_client::get_ticket_options();
        $validids = fn(array $items): array => array_column($items, 'id');

        $valid = $sessionid !== '' && \core_text::strlen($sessionid) <= 64
            && $ticket['subject'] !== '' && \core_text::strlen($ticket['subject']) <= self::MAX_SUBJECT
            && $ticket['email'] !== '' && validate_email($ticket['email'])
            && preg_match(\local_chatbot\user_profile::CI_PATTERN, $ticket['ci']) === 1
            && in_array($ticket['usertype'], \local_chatbot\user_profile::SELECTABLE_TYPES, true)
            && self::is_valid_name($ticket['firstname']) && self::is_valid_name($ticket['lastname'])
            && in_array($ticket['priorityid'], $validids($options['priorities']), true)
            && array_diff($ticket['categoryids'], $validids($options['categories'])) === []
            && $ticket['description'] !== '' && \core_text::strlen($ticket['description']) <= self::MAX_DESCRIPTION;
        if (!$valid) {
            throw new \invalid_parameter_exception('Invalid ticket data');
        }
    }

    /**
     * Whether a first or last name is present and within the backend length limit.
     *
     * @param string $name
     * @return bool
     */
    protected static function is_valid_name(string $name): bool {
        return $name !== '' && \core_text::strlen($name) <= self::MAX_NAME;
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'True when the ticket was accepted'),
        ]);
    }
}

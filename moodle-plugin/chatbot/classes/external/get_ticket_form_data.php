<?php

namespace local_chatbot\external;

use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_chatbot\api_client;
use local_chatbot\user_profile;

class get_ticket_form_data extends chatbot_external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    public static function execute(): array {
        self::authorize_requester();

        return api_client::get_ticket_options() + [
            'ci' => user_profile::get_ci(),
            'email' => user_profile::get_email(),
            'firstname' => user_profile::get_first_name(),
            'lastname' => user_profile::get_last_name(),
            'usertype' => user_profile::get_detected_user_type(),
        ];
    }

    public static function execute_returns(): external_single_structure {
        $option = new external_single_structure([
            'id' => new external_value(PARAM_ALPHANUMEXT, 'Option id'),
            'name' => new external_value(PARAM_TEXT, 'Option label'),
        ]);
        return new external_single_structure([
            'priorities' => new external_multiple_structure($option, 'Available priorities'),
            'categories' => new external_multiple_structure($option, 'Available categories'),
            'ci' => new external_value(PARAM_RAW_TRIMMED, 'ID number saved in the Moodle profile, empty when there is none'),
            'email' => new external_value(PARAM_RAW_TRIMMED, 'Email of the logged-in user, empty for visitors'),
            'firstname' => new external_value(PARAM_TEXT, 'First name of the logged-in user, empty for visitors'),
            'lastname' => new external_value(PARAM_TEXT, 'Last name of the logged-in user, empty for visitors'),
            'usertype' => new external_value(PARAM_ALPHA, 'Teacher or student detected from the Moodle roles, empty when the person must choose'),
        ]);
    }
}

<?php

namespace local_chatbot\external;

use core_external\external_api;
use local_chatbot\requester;

abstract class chatbot_external_api extends external_api {
    protected static function authorize_requester(): void {
        if (!requester::is_authenticated()) {
            return;
        }
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/chatbot:use', $context);
    }
}

<?php

namespace local_chatbot;

class requester {
    public static function is_authenticated(): bool {
        return isloggedin() && !isguestuser();
    }
}

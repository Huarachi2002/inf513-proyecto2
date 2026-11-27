<?php

return [
    'jwt_secret'       => env('MOODLE_JWT_SECRET'),
    'jwt_issuer'       => 'helpdesk',
    'jwt_audience'     => 'chatbot-api',
    'token_days'       => (int) env('MOODLE_TOKEN_DAYS', 365),
    'chat_history_size' => 10,
    'chat_history_ttl_minutes' => 60,
    'no_answer_reply'  => 'Por ahora no tengo información sobre eso.',
    'unavailable_reply' => 'No puedo responder en este momento. Inténtalo de nuevo en unos minutos.',
];

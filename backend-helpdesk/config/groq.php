<?php

return [
    'api_key'  => env('GROQ_API_KEY'),
    'model'    => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
    'url'      => env('GROQ_URL', 'https://api.groq.com/openai/v1/chat/completions'),
    'timeout'  => (int) env('GROQ_TIMEOUT', 20),
];

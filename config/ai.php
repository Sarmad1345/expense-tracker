<?php

return [
    // Any OpenAI-compatible provider works; the default is Groq's free plan.
    'key' => env('GROQ_API_KEY'),
    'base_url' => env('AI_BASE_URL', 'https://api.groq.com/openai/v1'),
    'model' => env('AI_MODEL', 'openai/gpt-oss-120b'),

    // Per user, to stay inside the free quota.
    'daily_messages' => (int) env('AI_DAILY_MESSAGES', 40),
];

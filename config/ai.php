<?php

$cloudflareAccount = env('CLOUDFLARE_ACCOUNT_ID');

return [
    /*
     * Free OpenAI-compatible providers, tried from top to bottom. One without
     * a key is skipped. Check the keys with: php artisan ai:check
     */
    'providers' => [
        'groq' => [
            'label' => 'GPT OSS 120B (Groq)',
            'key' => env('GROQ_API_KEY'),
            'base_url' => 'https://api.groq.com/openai/v1',
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        ],
        'cloudflare' => [
            'label' => 'Llama 3.3 70B (Cloudflare)',
            'key' =>$cloudflareAccount ? env('CLOUDFLARE_API_TOKEN') : null,
            'base_url' => "https://api.cloudflare.com/client/v4/accounts/{$cloudflareAccount}/ai/v1",
            'model' => env('CLOUDFLARE_MODEL', '@cf/meta/llama-3.3-70b-instruct-fp8-fast'),
        ],
        'gemini' => [
            'label' => 'Gemini Flash Lite (Google)',
            'key' =>env('GEMINI_API_KEY'),
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        ],
        'openrouter' => [
            'label' => 'Any free model (OpenRouter)',
            'key' =>env('OPENROUTER_API_KEY'),
            'base_url' => 'https://openrouter.ai/api/v1',
            // Picks any free model that supports the tools in the request.
            'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
        ],
    ],

    /*
     * More models on the same providers and keys: selectable in the chat and
     * used as further backups. Models of one provider may share its quota.
     */
    'extra_models' => [
        'groq-gpt-oss-20b' => ['provider' => 'groq', 'model' => 'openai/gpt-oss-20b', 'label' => 'GPT OSS 20B (Groq)'],
        'groq-qwen' => ['provider' => 'groq', 'model' => 'qwen/qwen3.8-27b', 'label' => 'Qwen 3.8 27B (Groq)'],
        'cf-gpt-oss-120b' => ['provider' => 'cloudflare', 'model' => '@cf/openai/gpt-oss-120b', 'label' => 'GPT OSS 120B (Cloudflare)'],
        'cf-llama-scout' => ['provider' => 'cloudflare', 'model' => '@cf/meta/llama-4-scout-17b-16e-instruct', 'label' => 'Llama 4 Scout (Cloudflare)'],
        'cf-mistral' => ['provider' => 'cloudflare', 'model' => '@cf/mistralai/mistral-small-3.1-24b-instruct', 'label' => 'Mistral Small (Cloudflare)'],
        'or-nemotron' => ['provider' => 'openrouter', 'model' => 'nvidia/nemotron-3-ultra-550b-a55b:free', 'label' => 'Nemotron 3 Ultra (OpenRouter)'],
    ],

    // Optional cap per user per day; 0 means no cap (the providers still have theirs).
    'daily_messages' => (int) env('AI_DAILY_MESSAGES', 0),
];

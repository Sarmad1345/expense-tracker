<?php

namespace App\Console\Commands;

use App\Services\ExpenseChat;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class CheckAiProviders extends Command
{
    protected $signature = 'ai:check';

    protected $description = 'Send one tiny tool request to every AI provider and report which ones work';

    public function handle(): int
    {
        $working = 0;

        foreach (config('ai.providers') as $name => $provider) {
            if (empty($provider['key'])) {
                $this->line("{$name}: no key, skipped");
            }
        }

        foreach (ExpenseChat::providers() as $name => $provider) {
            try {
                // No user data is sent here.
                $message = Http::withToken($provider['key'])
                    ->timeout(30)
                    ->post(rtrim($provider['base_url'], '/').'/chat/completions', [
                        'model' => $provider['model'],
                        'messages' => [['role' => 'user', 'content' => 'Call the ping tool.']],
                        'tools' => [['type' => 'function', 'function' => [
                            'name' => 'ping',
                            'description' => 'Connection test.',
                            'parameters' => ['type' => 'object', 'properties' => (object) []],
                        ]]],
                        'max_tokens' => 500,
                    ])
                    ->throw()
                    ->json('choices.0.message');

                if (empty($message['tool_calls'])) {
                    $this->warn("{$name}: answers, but did not use the tool ({$provider['model']})");
                } else {
                    $working++;
                    $this->info("{$name}: OK ({$provider['model']})");
                }
            } catch (RequestException $e) {
                $this->error("{$name}: HTTP {$e->response->status()} ".mb_substr($e->response->body(), 0, 200));
            } catch (Throwable $e) {
                $this->error("{$name}: ".class_basename($e));
            }
        }

        return $working > 0 ? self::SUCCESS : self::FAILURE;
    }
}

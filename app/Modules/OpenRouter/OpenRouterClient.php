<?php

namespace App\Modules\OpenRouter;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The OpenRouter API (https://openrouter.ai/docs). Nothing about the person or
 * the household is sent, and neither keys nor photos are ever logged.
 */
class OpenRouterClient
{
    private const MODELS_CACHE_KEY = 'openrouter.photo_models';

    /** Roughly what two photos with the question and an answer need, for the price shown per model. */
    private const TYPICAL_INPUT_TOKENS = 5000;

    private const TYPICAL_OUTPUT_TOKENS = 500;

    /** Whether OpenRouter accepts the key. Keys that manage an account are refused: they can do far more than ask a model. */
    public function acceptsKey(string $key): bool
    {
        $response = $this->send(fn (): Response => $this->http(10)->withToken($key)->get('/key'));

        if (in_array($response->status(), [401, 403], true)) {
            return false;
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new OpenRouterUnavailable("OpenRouter answered with HTTP {$response->status()}.");
        }

        return ! $response->json('data.is_management_key') && ! $response->json('data.is_provisioning_key');
    }

    /**
     * Models that read images, answer in a fixed format and are offered without
     * storing the request; most popular first. Kept for a day.
     *
     * @return array<string, array{name: string, cost: float}> by model id; cost in USD for one typical use
     */
    public function models(): array
    {
        $cached = Cache::get(self::MODELS_CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        $response = $this->send(fn (): Response => $this->http(10)->get('/models', [
            'input_modalities' => 'image',
            'supported_parameters' => 'structured_outputs',
            'zdr' => 'true',
            'sort' => 'most-popular',
        ]));

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new OpenRouterUnavailable("OpenRouter answered with HTTP {$response->status()}.");
        }

        $models = [];
        foreach ($response->json('data') as $model) {
            $id = $model['id'] ?? null;
            $prompt = (float) ($model['pricing']['prompt'] ?? -1);
            $completion = (float) ($model['pricing']['completion'] ?? -1);

            // Negative prices mark routers that pick a model by themselves.
            if (! is_string($id) || strlen($id) > 200 || $prompt < 0 || $completion < 0
                || ! in_array('image', (array) ($model['architecture']['input_modalities'] ?? []), true)) {
                continue;
            }

            $models[$id] = [
                'name' => (string) ($model['name'] ?? $id),
                'cost' => $prompt * self::TYPICAL_INPUT_TOKENS + $completion * self::TYPICAL_OUTPUT_TOKENS
                    + (float) ($model['pricing']['request'] ?? 0),
            ];
        }

        if ($models === []) {
            throw new OpenRouterUnavailable('OpenRouter listed no suitable model.');
        }

        Cache::put(self::MODELS_CACHE_KEY, $models, now()->addDay());

        return $models;
    }

    /**
     * Ask a model about photos and get its answer in the given JSON schema.
     *
     * @param  list<string>  $jpegs
     * @param  array<string, mixed>  $schema
     */
    public function ask(string $key, string $model, string $question, array $jpegs, array $schema): Response
    {
        $photos = array_map(fn (string $jpeg): array => [
            'type' => 'image_url',
            'image_url' => ['url' => 'data:image/jpeg;base64,'.base64_encode($jpeg)],
        ], $jpegs);

        return $this->send(fn (): Response => $this->http((int) config('services.openrouter.timeout'))->withToken($key)->post('/chat/completions', [
            'model' => $model,
            'messages' => [['role' => 'user', 'content' => [['type' => 'text', 'text' => $question], ...$photos]]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'package', 'strict' => true, 'schema' => $schema]],
            // Room for models that think before they answer.
            'max_completion_tokens' => 4000,
            // Only providers that do not keep the photos.
            'provider' => ['zdr' => true, 'data_collection' => 'deny'],
        ]));
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::baseUrl((string) config('services.openrouter.base_url'))
            ->withUserAgent('Holdout')
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout($timeout);
    }

    /** @param callable(): Response $request */
    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            // Without the original exception, so that nothing of the request ends up in a log.
            throw new OpenRouterUnavailable('OpenRouter is not reachable.');
        }
    }
}

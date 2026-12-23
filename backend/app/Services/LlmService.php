<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class LlmService
{
    public function __construct(private readonly SettingsService $settings) {}

    public function enabled(): bool
    {
        return $this->settings->hasLlmApiKey();
    }

    public function model(): ?string
    {
        return $this->settings->get(SettingsService::LLM_MODEL);
    }

    /**
     * Chat completions em qualquer API compatível com OpenAI.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>|null  $jsonSchema
     *
     * @throws LlmException
     */
    public function chat(array $messages, ?array $jsonSchema = null, int $timeout = 120): string
    {
        if (! $this->enabled()) {
            throw new LlmException('LLM não configurado: adicione a chave da API no painel.');
        }

        $payload = [
            'model' => $this->model() ?: 'subq-savant-1.4',
            'messages' => $messages,
        ];

        if ($jsonSchema !== null) {
            $payload['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'result',
                    'strict' => true,
                    'schema' => $jsonSchema,
                ],
            ];
        }

        $response = Http::withToken((string) $this->settings->get(SettingsService::LLM_API_KEY))
            ->timeout($timeout)
            ->acceptJson()
            ->post(
                rtrim((string) $this->settings->get(SettingsService::LLM_BASE_URL, 'https://api.subq.ai/v1'), '/')
                    .'/chat/completions',
                $payload
            );

        if ($response->failed()) {
            throw new LlmException(
                'Falha na API do LLM (HTTP '.$response->status().'). Verifique a chave e o modelo.'
            );
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new LlmException('O LLM retornou uma resposta vazia.');
        }

        return $content;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        try {
            $this->chat([['role' => 'user', 'content' => 'Reply with exactly: OK']], null, 30);

            return ['ok' => true, 'message' => 'Conexão com o LLM funcionando.'];
        } catch (LlmException $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }
}

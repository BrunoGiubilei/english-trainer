<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    public const LLM_BASE_URL = 'llm_base_url';

    public const LLM_MODEL = 'llm_model';

    public const LLM_API_KEY = 'llm_api_key';

    private const SECRET_KEYS = [self::LLM_API_KEY];

    public function get(string $key, ?string $default = null): ?string
    {
        $setting = Setting::query()->where('key', $key)->first();

        if ($setting === null || $setting->value === null) {
            return $default;
        }

        if (in_array($key, self::SECRET_KEYS, true)) {
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $setting->value;
    }

    public function set(string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            Setting::query()->where('key', $key)->delete();

            return;
        }

        if (in_array($key, self::SECRET_KEYS, true)) {
            $value = Crypt::encryptString($value);
        }

        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function hasLlmApiKey(): bool
    {
        return filled($this->get(self::LLM_API_KEY));
    }

    /**
     * Config pública do LLM: nunca inclui a chave.
     *
     * @return array{base_url: string, model: string, configured: bool}
     */
    public function llmPublicConfig(): array
    {
        return [
            'base_url' => $this->get(self::LLM_BASE_URL, 'https://api.subq.ai/v1'),
            'model' => $this->get(self::LLM_MODEL, 'subq-savant-1.4'),
            'configured' => $this->hasLlmApiKey(),
        ];
    }
}

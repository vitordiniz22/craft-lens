<?php

declare(strict_types=1);

namespace vitordiniz22\craftlens\models;

use Craft;
use craft\base\Model;
use craft\errors\MissingComponentException;
use craft\helpers\App;
use vitordiniz22\craftlens\enums\AiProvider;

/**
 * Lens plugin settings.
 */
class Settings extends Model
{
    // API Configuration
    public string $aiProvider = 'openai';
    public string $openaiApiKey = '';
    public string $openaiModel = 'gpt-6-luna';
    public string $geminiApiKey = '';
    public string $geminiModel = 'gemini-3.8-flash';

    // Claude (Anthropic) Configuration
    public string $claudeApiKey = '';
    public string $claudeModel = 'claude-sonnet-5';

    // Processing Options
    public bool $autoProcessOnUpload = true;
    public bool $enableQualityAnalysis = false;
    public string $customInstructions = '';

    // Volume Settings
    public array $enabledVolumes = [];

    // Semantic Search
    public bool $enableSemanticSearch = false;

    // Logging
    public int $logRetentionDays = 15;

    // Supported models per provider (single source of truth for validation and defaults)
    public const OPENAI_MODELS = [
        'gpt-6.1-sol', 'gpt-6.1-terra', 'gpt-6-luna',
        'gpt-5.6-sol', 'gpt-5.6-terra', 'gpt-5.6-luna',
        'gpt-5.4', 'gpt-5.4-mini', 'gpt-5.4-nano',
    ];
    public const GEMINI_MODELS = [
        'gemini-3.8-flash', 'gemini-3.1-pro-preview', 'gemini-3.5-flash-lite',
        'gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.5-pro',
    ];
    public const CLAUDE_MODELS = [
        'claude-sonnet-5', 'claude-opus-5-5', 'claude-haiku-4-5-20251001',
        'claude-sonnet-4-6', 'claude-opus-4-6',
    ];

    public function rules(): array
    {
        return [
            // AI Provider
            [['aiProvider'], 'required'],
            [['aiProvider'], 'in', 'range' => array_column(AiProvider::cases(), 'value')],

            // Provider API keys (conditionally required)
            [['openaiApiKey'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::OpenAi->value,
                'message' => Craft::t('lens', 'Add your OpenAI API key or set the $OPENAI_API_KEY environment variable.'), ],
            [['geminiApiKey'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::Gemini->value,
                'message' => Craft::t('lens', 'Add your Gemini API key or set the $GEMINI_API_KEY environment variable.'), ],
            [['claudeApiKey'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::Claude->value,
                'message' => Craft::t('lens', 'Add your Claude API key or set the $ANTHROPIC_API_KEY environment variable.'), ],
            [['claudeModel'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::Claude->value],
            [['claudeModel'], 'in', 'range' => self::CLAUDE_MODELS],
            [['openaiModel'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::OpenAi->value],
            [['openaiModel'], 'in', 'range' => self::OPENAI_MODELS],
            [['geminiModel'], 'required', 'when' => fn() => $this->aiProvider === AiProvider::Gemini->value],
            [['geminiModel'], 'in', 'range' => self::GEMINI_MODELS],

            // Boolean toggles
            [[
                'autoProcessOnUpload',
                'enableQualityAnalysis',
                'enableSemanticSearch',
            ], 'boolean'],

            // Arrays
            [['enabledVolumes'], 'safe'],

            // Prompt
            [['customInstructions'], 'trim'],
            [['customInstructions'], 'string', 'max' => 5000],

            // Logging
            [['logRetentionDays'], 'integer', 'min' => 1, 'max' => 365],
            [['logRetentionDays'], 'default', 'value' => 15],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'aiProvider' => Craft::t('lens', 'AI Provider'),
            'openaiApiKey' => Craft::t('lens', 'OpenAI API Key'),
            'openaiModel' => Craft::t('lens', 'OpenAI Model'),
            'geminiApiKey' => Craft::t('lens', 'Gemini API Key'),
            'geminiModel' => Craft::t('lens', 'Gemini Model'),
            'claudeApiKey' => Craft::t('lens', 'Claude API Key'),
            'claudeModel' => Craft::t('lens', 'Claude Model'),
            'autoProcessOnUpload' => Craft::t('lens', 'Auto-Process on Upload'),
            'enableQualityAnalysis' => Craft::t('lens', 'Enable Image Assessment'),
            'customInstructions' => Craft::t('lens', 'Custom Instructions'),
            'enabledVolumes' => Craft::t('lens', 'Enabled Volumes'),
            'enableSemanticSearch' => Craft::t('lens', 'Semantic Asset Search'),
            'logRetentionDays' => Craft::t('lens', 'Log Retention (days)'),
        ];
    }

    /**
     * Returns the AI provider as an enum.
     */
    public function getAiProviderEnum(): AiProvider
    {
        return AiProvider::from($this->aiProvider);
    }

    /**
     * Returns the currently configured model name for the active AI provider.
     */
    public function getCurrentModel(): string
    {
        return match ($this->getAiProviderEnum()) {
            AiProvider::OpenAi => $this->openaiModel,
            AiProvider::Gemini => $this->geminiModel,
            AiProvider::Claude => $this->claudeModel,
        };
    }

    /**
     * Checks whether a given API key property resolves to a non-empty value.
     */
    public function hasApiKey(string $property): bool
    {
        $value = App::parseEnv($this->{$property});

        return $value !== null && $value !== '';
    }

    /**
     * Returns a parsed API key for a given property, supporting environment variables.
     */
    private function getApiKey(string $property): string
    {
        $value = App::parseEnv($this->{$property});

        if ($value === null || $value === '') {
            $provider = $this->getAiProviderEnum()->label();

            throw new MissingComponentException(
                Craft::t('lens', '{provider} API key is not configured. Add it to your .env file or enter it directly in the API key field.', [
                    'provider' => $provider,
                ])
            );
        }

        return $value;
    }

    /**
     * Returns the parsed OpenAI API key, supporting environment variables.
     */
    public function getOpenaiApiKey(): string
    {
        return $this->getApiKey('openaiApiKey');
    }

    /**
     * Returns the parsed Gemini API key, supporting environment variables.
     */
    public function getGeminiApiKey(): string
    {
        return $this->getApiKey('geminiApiKey');
    }

    /**
     * Returns the parsed Claude API key, supporting environment variables.
     */
    public function getClaudeApiKey(): string
    {
        return $this->getApiKey('claudeApiKey');
    }

    /**
     * Get IDs of volumes explicitly enabled for Lens processing.
     *
     * @return int[] empty array means no volume is enabled and Lens analyzes nothing
     */
    public function getEnabledVolumeIds(): array
    {
        if (empty($this->enabledVolumes)) {
            return [];
        }

        $ids = [];

        foreach (Craft::$app->getVolumes()->getAllVolumes() as $volume) {
            if (in_array($volume->uid, $this->enabledVolumes, true)) {
                $ids[] = $volume->id;
            }
        }

        return $ids;
    }

    /**
     * Check whether a given volume is enabled for Lens processing.
     * Temporary uploads have no volume ID and are never enabled.
     */
    public function isVolumeEnabled(?int $volumeId): bool
    {
        return in_array($volumeId, $this->getEnabledVolumeIds(), true);
    }
}

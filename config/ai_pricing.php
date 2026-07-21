<?php

// Intentional declarative catalog: one explicit array entry per billable model_id.
// Excluded from Sonar copy-paste detection — see sonar-project.properties sonar.cpd.exclusions.

return [
    'batch_discount' => 0.5,
    'currency' => 'USD',

    /*
    |--------------------------------------------------------------------------
    | Per API model_id rates (paid tier, USD)
    |--------------------------------------------------------------------------
    |
    | Keys must match config/ai.php model_id values (and TTS API model names).
    | billing: tokens | per_image | per_second
    |
    | Veo per_second rates are split by native audio:
    |   per_second_with_audio / per_second_without_audio
    |   per_second = this app's default (YouTube = without audio; TTS is separate)
    |
    */
    'models' => [
        'gemini-3.5-flash' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 1.50,
                'output_per_1m' => 9.00,
            ],
        ],
        'gemini-3.1-pro-preview' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 2.00,
                'output_per_1m' => 12.00,
                'input_per_1m_over_200k' => 4.00,
                'output_per_1m_over_200k' => 18.00,
                'long_context_threshold' => 200_000,
            ],
        ],
        'gemini-3-flash-preview' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 0.50,
                'output_per_1m' => 3.00,
            ],
        ],
        'gemini-3.1-flash-lite' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 0.25,
                'output_per_1m' => 1.50,
            ],
        ],
        'gemini-3.1-flash-tts-preview' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 1.00,
                'output_per_1m' => 20.00,
            ],
        ],
        'gemini-2.5-flash-preview-tts' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 0.50,
                'output_per_1m' => 10.00,
            ],
        ],
        // Alias used by VertexGeminiTtsProvider fallback list.
        'gemini-2.5-flash-tts' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 0.50,
                'output_per_1m' => 10.00,
            ],
        ],
        'gemini-3.1-flash-image-preview' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 0.50,
                'output_per_1m' => 3.00,
                'image_output_per_1m' => 60.00,
                'default_image_output_tokens' => 1120, // ~1K image
            ],
        ],
        'gemini-3-pro-image-preview' => [
            'supports_batch' => true,
            'billing' => 'tokens',
            'standard' => [
                'input_per_1m' => 2.00,
                'output_per_1m' => 12.00,
                'image_output_per_1m' => 120.00,
                'default_image_output_tokens' => 1120, // ~1K/2K image
            ],
        ],
        'veo-3.1-fast-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            // YouTube pipeline generates silent clips (TTS is separate).
            'standard' => [
                'per_second_with_audio' => 0.15,
                'per_second_without_audio' => 0.10,
                'per_second' => 0.10,
            ],
        ],
        'veo-3.1-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            'standard' => [
                'per_second_with_audio' => 0.40,
                'per_second_without_audio' => 0.20,
                'per_second' => 0.20,
            ],
        ],
        'veo-3.1-lite-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            // Lite is without-audio only.
            'standard' => [
                'per_second_without_audio' => 0.03,
                'per_second' => 0.03,
            ],
        ],
        'veo-3.0-fast-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            'standard' => [
                'per_second_with_audio' => 0.15,
                'per_second_without_audio' => 0.10,
                'per_second' => 0.10,
            ],
        ],
        'veo-3.0-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            'standard' => [
                'per_second_with_audio' => 0.40,
                'per_second_without_audio' => 0.20,
                'per_second' => 0.20,
            ],
        ],
        // Present in catalog but rates not confirmed for this app yet.
        'imagen-3.0-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_image',
            'standard' => null,
        ],
        'imagen-3.0-fast-generate-001' => [
            'supports_batch' => false,
            'billing' => 'per_image',
            'standard' => null,
        ],
        'google-cloud-tts' => [
            'supports_batch' => false,
            'billing' => 'tokens',
            'standard' => null,
        ],
        'deepgram' => [
            'supports_batch' => false,
            'billing' => 'per_second',
            'standard' => null,
        ],
    ],
];

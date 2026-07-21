<?php

declare(strict_types=1);

return [
    'text' => [
        'default_model' => 'vertex-gemini-3.1-pro',
        'models' => [
            'vertex-gemini-3.5-flash' => [
                'name' => 'Gemini 3.5 Flash (Vertex)',
                'model_id' => 'gemini-3.5-flash',
            ],
            'vertex-gemini-3.1-pro' => [
                'name' => 'Gemini 3.1 Pro (Vertex)',
                'model_id' => 'gemini-3.1-pro-preview',
            ],
            'vertex-gemini-3-flash' => [
                'name' => 'Gemini 3 Flash (Vertex)',
                'model_id' => 'gemini-3-flash-preview',
            ],
            'vertex-gemini-3.1-flash-lite' => [
                'name' => 'Gemini 3.1 Flash-Lite (Vertex)',
                'model_id' => 'gemini-3.1-flash-lite',
            ],
            'vertex-gemini-3.1-flash-tts' => [
                'name' => 'Gemini 3.1 Flash TTS (Vertex)',
                'model_id' => 'gemini-3.1-flash-tts-preview',
            ],
            'vertex-gemini-2.5-flash-tts' => [
                'name' => 'Gemini 2.5 Flash TTS (Vertex)',
                'model_id' => 'gemini-2.5-flash-preview-tts',
            ],
            'vertex-gemini-flash' => [
                'name' => 'Gemini 3 Flash (Vertex)',
                'model_id' => 'gemini-3-flash-preview',
            ],
            'vertex-gemini-pro' => [
                'name' => 'Gemini 3.1 Pro (Vertex)',
                'model_id' => 'gemini-3.1-pro-preview',
            ],
        ],
    ],

    'image' => [
        'default_model_key' => 'vertex-gemini-3.1-flash-image',
        'disable_batch_safety_filters' => false,
        'models' => [
            'vertex-gemini-3.1-flash-image' => [
                'name' => 'Nano Banana 2 (Vertex)',
                'model_id' => 'gemini-3.1-flash-image-preview',
                'aspect_ratios' => ['1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '21:9', '1:4', '4:1', '1:8', '8:1'],
            ],
            'vertex-gemini-3-pro-image' => [
                'name' => 'Nano Banana Pro (Vertex)',
                'model_id' => 'gemini-3-pro-image-preview',
                'aspect_ratios' => ['1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '21:9'],
            ],
            'vertex-imagen-3' => [
                'name' => 'Imagen 3 (Vertex)',
                'model_id' => 'imagen-3.0-generate-001',
                'aspect_ratios' => ['1:1', '3:4', '4:3', '9:16', '16:9'],
            ],
            'vertex-imagen-3-fast' => [
                'name' => 'Imagen 3 Fast (Vertex)',
                'model_id' => 'imagen-3.0-fast-generate-001',
                'aspect_ratios' => ['1:1', '3:4', '4:3', '9:16', '16:9'],
            ],
        ],
    ],

    'video' => [
        'default_model_key' => 'veo-3.1-fast-vertex',
        'models' => [
            'veo-3.1-fast-vertex' => [
                'name' => 'Veo 3.1 Fast (Vertex)',
                'model_id' => 'veo-3.1-fast-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'veo-3.1-standard-vertex' => [
                'name' => 'Veo 3.1 Standard (Vertex)',
                'model_id' => 'veo-3.1-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'veo-3.1-lite-vertex' => [
                'name' => 'Veo 3.1 Lite (Vertex)',
                'model_id' => 'veo-3.1-lite-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'veo-3.0-fast-vertex' => [
                'name' => 'Veo 3.0 Fast (Vertex)',
                'model_id' => 'veo-3.0-fast-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'veo-3.0-standard-vertex' => [
                'name' => 'Veo 3.0 Standard (Vertex)',
                'model_id' => 'veo-3.0-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'vertex-veo-fast' => [
                'name' => 'Veo 3.1 Fast (Vertex)',
                'model_id' => 'veo-3.1-fast-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
            'vertex-veo' => [
                'name' => 'Veo 3.1 Standard (Vertex)',
                'model_id' => 'veo-3.1-generate-001',
                'aspect_ratios' => ['16:9', '9:16'],
                'duration_seconds' => [4, 6, 8],
            ],
        ],
    ],

    'tts' => [
        'http' => [
            'timeout' => 120,
            'max_attempts' => 5,
            'retry_sleep_ms' => 2000,
        ],
    ],

    'vertex' => [
        'project_id' => '',
        'location' => 'global',
        'credentials_path' => '',
        'api_endpoint' => 'https://{location}-aiplatform.googleapis.com',
        'http' => [
            'timeout' => 900,
            'max_attempts' => 3,
            'retry_sleep_ms' => 1000,
        ],
        'batch' => [
            'gcs_bucket' => '',
            'gcs_upload_endpoint' => 'https://storage.googleapis.com',
            'ensure_bucket' => true,
            'bucket_location' => '',
            'reference_cache_ttl' => 604800,
        ],
    ],

    'google' => [
        'tts_api_endpoint' => 'https://texttospeech.googleapis.com/v1/text:synthesize',
        'credentials_path' => '',
        'http' => [
            'timeout' => 120,
        ],
    ],

    'deepgram' => [
        'api_key' => '',
        'api_endpoint' => 'https://api.deepgram.com/v1/listen',
        'http' => [
            'timeout' => 300,
        ],
    ],

    'outbound' => [
        'allowed_hosts' => [],
    ],

    'request' => [
        'max_execution_seconds' => 0,
    ],
];

<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

function ai_config(): array
{
    return [
        'url' => trim((string) env('OMNI_API_URL', 'https://omni.ib-center.com/v1/chat/completions')),
        'key' => trim((string) env('OMNI_API_KEY', '')),
        'model' => trim((string) env('OMNI_MODEL', '')),
        'timeout' => (int) env('OMNI_TIMEOUT', '30'),
    ];
}

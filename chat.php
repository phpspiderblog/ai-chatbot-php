<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Only POST requests are allowed.']);
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['chatbot_csrf'] ?? '', $csrf)) {
    respond(403, ['error' => 'Invalid request token. Refresh the page and try again.']);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    respond(400, ['error' => 'Invalid JSON request.']);
}

$message = trim((string) ($payload['message'] ?? ''));
if ($message === '') {
    respond(400, ['error' => 'Message cannot be empty.']);
}

$config = getChatbotConfig();
$apiKey = $config['openai_api_key'];
$model = $config['openai_model'];

if ($apiKey === '') {
    respond(500, ['error' => 'Missing OpenAI API key. Set OPENAI_API_KEY or create ai-chatbot-php/config.php.']);
}

$_SESSION['chat_history'] = $_SESSION['chat_history'] ?? [];
$_SESSION['chat_history'][] = [
    'role' => 'user',
    'content' => $message,
];
$_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -12);

$reply = createOpenAiResponse($apiKey, $model, $_SESSION['chat_history']);

$_SESSION['chat_history'][] = [
    'role' => 'assistant',
    'content' => $reply,
];
$_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -12);

respond(200, ['reply' => $reply]);

function getChatbotConfig(): array
{
    $config = [
        'openai_api_key' => getenv('OPENAI_API_KEY') ?: '',
        'openai_model' => getenv('OPENAI_MODEL') ?: '',
    ];
    $configPath = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';

    if (is_file($configPath)) {
        $fileConfig = require $configPath;
        if (is_array($fileConfig)) {
            $config['openai_api_key'] = $config['openai_api_key'] ?: (string) ($fileConfig['openai_api_key'] ?? '');
            $config['openai_model'] = $config['openai_model'] ?: (string) ($fileConfig['openai_model'] ?? '');
        }
    }

    return [
        'openai_api_key' => trim($config['openai_api_key']),
        'openai_model' => trim($config['openai_model']) ?: 'gpt-5.4-mini',
    ];
}

function createOpenAiResponse(string $apiKey, string $model, array $history): string
{
    $input = [];
    foreach ($history as $item) {
        $role = $item['role'] === 'assistant' ? 'assistant' : 'user';
        $input[] = [
            'role' => $role,
            'content' => (string) $item['content'],
        ];
    }

    $body = [
        'model' => $model,
        'instructions' => 'You are a helpful, concise chatbot for a web application.',
        'input' => $input,
        'max_output_tokens' => 700,
    ];

    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => 45,
    ]);

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($raw === false) {
        respond(502, ['error' => 'OpenAI request failed: ' . $curlError]);
    }

    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        respond(502, ['error' => 'OpenAI returned an unreadable response.']);
    }

    if ($status < 200 || $status >= 300) {
        $message = $data['error']['message'] ?? 'OpenAI returned an error.';
        respond($status, ['error' => $message]);
    }

    $text = extractResponseText($data);
    if ($text === '') {
        respond(502, ['error' => 'OpenAI returned no text output.']);
    }

    return $text;
}

function extractResponseText(array $data): string
{
    if (isset($data['output_text']) && is_string($data['output_text'])) {
        return trim($data['output_text']);
    }

    $parts = [];
    foreach ($data['output'] ?? [] as $outputItem) {
        foreach ($outputItem['content'] ?? [] as $content) {
            if (($content['type'] ?? '') === 'output_text' && isset($content['text'])) {
                $parts[] = (string) $content['text'];
            }
        }
    }

    return trim(implode("\n", $parts));
}

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

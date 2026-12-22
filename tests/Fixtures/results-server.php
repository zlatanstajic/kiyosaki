<?php

declare(strict_types=1);

header('Content-Type: application/json');

switch ($_SERVER['REQUEST_URI']) {
    case '/results':
        http_response_code(201);
        echo json_encode([
            'data' => [[
                'Round' => 69,
                'method' => $_SERVER['REQUEST_METHOD'],
                'accept' => $_SERVER['HTTP_ACCEPT'] ?? null,
                'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
                'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'payload' => json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR),
            ]],
            'TotalPages' => 1,
        ], JSON_THROW_ON_ERROR);
        break;
    case '/paginated':
        $payload = json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR);
        $data = match ($payload['page'] ?? null) {
            1 => [['Round' => 68, 'page' => $payload['page']]],
            2 => [['Round' => 69, 'page' => $payload['page']]],
            default => [],
        };
        echo json_encode(['data' => $data, 'TotalPages' => 2], JSON_THROW_ON_ERROR);
        break;
    case '/invalid':
        http_response_code(200);
        echo '{';
        break;
    case '/large':
        echo json_encode(['data' => [['Round' => 69, 'padding' => str_repeat('x', 4096)]], 'TotalPages' => 1], JSON_THROW_ON_ERROR);
        break;
    default:
        http_response_code(503);
        echo '{"data":[{"Round":69}],"TotalPages":1}';
}

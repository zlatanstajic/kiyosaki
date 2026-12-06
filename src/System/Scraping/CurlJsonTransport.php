<?php

declare(strict_types=1);

namespace Kiyosaki\System\Scraping;

use RuntimeException;

/** @internal */
final readonly class CurlJsonTransport
{
    public function __construct(
        private string $url,
        private int $timeoutSeconds,
    ) {}

    public function __invoke(string $payload): string
    {
        $handle = curl_init($this->url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize the HTTP client.');
        }

        curl_setopt_array($handle, [
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_USERAGENT => 'Kiyosaki/2.0 (+https://github.com/zlatanstajic/kiyosaki)',
        ]);
        $response = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        if (! is_string($response) || $status < 200 || $status >= 300) {
            throw new RuntimeException(sprintf(
                'Unable to fetch official results: HTTP %d%s.',
                $status,
                $error === '' ? '' : ' - '.$error,
            ));
        }

        return $response;
    }
}

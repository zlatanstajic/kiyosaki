<?php

declare(strict_types=1);

namespace Kiyosaki\System\Scraping;

use CurlHandle;
use RuntimeException;

/** @internal */
final readonly class CurlJsonTransport
{
    /** 5 MiB; a full year of draws is well under 1 MiB. */
    public const int DEFAULT_MAXIMUM_BYTES = 5_242_880;

    public function __construct(
        private string $url,
        private int $timeoutSeconds,
        private int $maximumBytes = self::DEFAULT_MAXIMUM_BYTES,
    ) {}

    public function __invoke(string $payload): string
    {
        $handle = curl_init($this->url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize the HTTP client.');
        }

        $body = '';
        $tooLarge = false;
        curl_setopt_array($handle, [
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_USERAGENT => 'Kiyosaki/2.0 (+https://github.com/zlatanstajic/kiyosaki)',
            CURLOPT_WRITEFUNCTION => function (CurlHandle $handle, string $chunk) use (&$body, &$tooLarge): int {
                if (strlen($body) + strlen($chunk) > $this->maximumBytes) {
                    $tooLarge = true;

                    return 0;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);
        $completed = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        if ($tooLarge) {
            throw new RuntimeException(sprintf(
                'Official results response exceeds %d bytes.',
                $this->maximumBytes,
            ));
        }

        if ($completed !== true || $status < 200 || $status >= 300) {
            throw new RuntimeException(sprintf(
                'Unable to fetch official results: HTTP %d%s.',
                $status,
                $error === '' ? '' : ' - '.$error,
            ));
        }

        return $body;
    }
}

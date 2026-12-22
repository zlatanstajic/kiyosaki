<?php

declare(strict_types=1);

namespace Kiyosaki\Tests\System;

use Kiyosaki\System\Scraping\CurlJsonTransport;
use Kiyosaki\System\Scraping\CurlResultsClient;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

#[WithEnvironmentVariable('no_proxy', '127.0.0.1')]
final class CurlResultsClientTest extends TestCase
{
    /** @var resource|null */
    private $server = null;

    /** @var resource */
    private $serverLog;

    private string $baseUrl;

    protected function setUp(): void
    {
        $this->server = proc_open(
            [PHP_BINARY, '-n', '-S', '127.0.0.1:0', __DIR__.'/../Fixtures/results-server.php'],
            [0 => ['pipe', 'r'], 1 => ['redirect', 2], 2 => ['pipe', 'w']],
            $pipes,
            env_vars: array_diff_key(getenv(), ['PHP_CLI_SERVER_WORKERS' => true]),
        );
        self::assertIsResource($this->server);
        fclose($pipes[0]);
        $this->serverLog = $pipes[2];

        try {
            stream_set_blocking($this->serverLog, false);
            $output = '';
            $deadline = hrtime(true) + 5_000_000_000;
            do {
                $output .= stream_get_contents($this->serverLog);
                if (preg_match('~\((http://127\.0\.0\.1:[1-9][0-9]*)\) started~', $output, $match) === 1) {
                    $this->baseUrl = $match[1];

                    return;
                }
                usleep(10_000);
            } while (proc_get_status($this->server)['running'] && hrtime(true) < $deadline);

            self::fail('PHP fixture server failed to start. '.$output);
        } catch (Throwable $exception) {
            $this->stopServer();

            throw $exception;
        }
    }

    protected function tearDown(): void
    {
        $this->stopServer();
    }

    private function stopServer(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            fclose($this->serverLog);
            proc_close($this->server);
            $this->server = null;
        }
    }

    public function test_fetch_posts_json_and_returns_the_draw_from_a_created_response(): void
    {
        $client = $this->client('/results');

        self::assertSame([
            'Round' => 69,
            'method' => 'POST',
            'accept' => 'application/json',
            'contentType' => 'application/json',
            'userAgent' => 'Kiyosaki/2.0 (+https://github.com/zlatanstajic/kiyosaki)',
            'payload' => [
                'game' => 'loto',
                'startDate' => '2026-01-01',
                'endDate' => '2026-12-31',
                'page' => 1,
                'pageSize' => 200,
                'lang' => 'sr-Latn-RS',
            ],
        ], json_decode($client->fetch(69, 2026), true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_fetch_requests_the_second_page_and_keeps_draws_from_both_pages(): void
    {
        $client = $this->client('/paginated');

        self::assertSame(
            ['Round' => 69, 'page' => 2],
            json_decode($client->fetch(69, 2026), true, flags: JSON_THROW_ON_ERROR),
        );
        self::assertSame(
            ['Round' => 68, 'page' => 1],
            json_decode($client->fetch(68, 2026), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_fetch_rejects_invalid_json_from_a_successful_response(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Official results API returned invalid JSON.');

        $this->client('/invalid')->fetch(69, 2026);
    }

    public function test_fetch_rejects_an_error_status_even_with_a_valid_draw_body(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to fetch official results: HTTP 503.');

        $this->client('/unavailable')->fetch(69, 2026);
    }

    public function test_fetch_rejects_a_response_larger_than_the_byte_limit(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Official results response exceeds 1024 bytes.');

        $this->client('/large', 1024)->fetch(69, 2026);
    }

    public function test_fetch_accepts_a_response_within_the_byte_limit(): void
    {
        $draw = json_decode($this->client('/large', 8192)->fetch(69, 2026), true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($draw);
        self::assertSame(69, $draw['Round']);
    }

    private function client(string $path, int $maximumBytes = CurlJsonTransport::DEFAULT_MAXIMUM_BYTES): CurlResultsClient
    {
        return new CurlResultsClient(transport: new CurlJsonTransport($this->baseUrl.$path, 2, $maximumBytes));
    }
}

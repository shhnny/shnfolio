<?php

namespace App\Storage;

use Aws\Credentials\Credentials;
use Aws\Exception\CredentialsException;
use Closure;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Promise\RejectedPromise;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class UpstashBlobCredentialProvider
{
    public const CREDENTIALS_ENDPOINT = 'https://blob.upstash.io/v1/credentials';

    private const REFRESH_MARGIN_SECONDS = 300;

    /**
     * @var array{
     *     accessKeyId: string,
     *     secretAccessKey: string,
     *     sessionToken: string,
     *     endpoint: string,
     *     bucket: string,
     *     publicUrl: string,
     *     region: string,
     *     expiresAt: int
     * }|null
     */
    private ?array $cachedCredentials = null;

    private int $refreshAt = 0;

    /** @var Closure(): int */
    private Closure $clock;

    public function __construct(?Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): int => time();
    }

    /**
     * @return array{
     *     endpoint: string,
     *     region: string,
     *     bucket: string,
     *     credentials: callable(): PromiseInterface
     * }
     */
    public function s3Configuration(string $expectedBucket): array
    {
        $credentials = $this->currentCredentials($expectedBucket);

        return [
            'endpoint' => $credentials['endpoint'],
            'region' => $credentials['region'],
            'bucket' => $credentials['bucket'],
            'credentials' => $this->awsCredentialsProvider($expectedBucket),
        ];
    }

    /**
     * @return callable(): PromiseInterface
     */
    private function awsCredentialsProvider(string $expectedBucket): callable
    {
        $provider = function () use ($expectedBucket): PromiseInterface {
            try {
                $credentials = $this->currentCredentials($expectedBucket);

                return Create::promiseFor(new Credentials(
                    $credentials['accessKeyId'],
                    $credentials['secretAccessKey'],
                    $credentials['sessionToken'],
                    $credentials['expiresAt'],
                ));
            } catch (RuntimeException $exception) {
                return new RejectedPromise(
                    new CredentialsException($exception->getMessage()),
                );
            }
        };

        return $provider;
    }

    /**
     * @return array{
     *     accessKeyId: string,
     *     secretAccessKey: string,
     *     sessionToken: string,
     *     endpoint: string,
     *     bucket: string,
     *     publicUrl: string,
     *     region: string,
     *     expiresAt: int
     * }
     */
    private function currentCredentials(string $expectedBucket): array
    {
        $now = ($this->clock)();

        if ($this->cachedCredentials !== null && $now < $this->refreshAt) {
            return $this->cachedCredentials;
        }

        $this->cachedCredentials = $this->fetchCredentials($expectedBucket, $now);
        $this->refreshAt = $this->cachedCredentials['expiresAt'] - self::REFRESH_MARGIN_SECONDS;

        return $this->cachedCredentials;
    }

    /**
     * @return array{
     *     accessKeyId: string,
     *     secretAccessKey: string,
     *     sessionToken: string,
     *     endpoint: string,
     *     bucket: string,
     *     publicUrl: string,
     *     region: string,
     *     expiresAt: int
     * }
     */
    private function fetchCredentials(string $expectedBucket, int $now): array
    {
        $token = config('services.upstash_blob.token');

        if (! is_string($token) || trim($token) === '') {
            throw new RuntimeException('UPSTASH_BLOB_TOKEN is not configured.');
        }

        try {
            $response = Http::acceptJson()
                ->withToken(trim($token))
                ->connectTimeout(3)
                ->timeout(10)
                ->send('POST', self::CREDENTIALS_ENDPOINT);
        } catch (ConnectionException) {
            throw new RuntimeException('Unable to contact the Upstash Blob credential service.');
        }

        if ($response->unauthorized()) {
            throw new RuntimeException('Upstash rejected the configured blob token.');
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                "Upstash Blob credential request failed with HTTP {$response->status()}.",
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('Upstash returned an invalid credential response.');
        }

        $accessKeyId = $payload['accessKeyId'] ?? null;
        $secretAccessKey = $payload['secretAccessKey'] ?? null;
        $sessionToken = $payload['sessionToken'] ?? null;
        $endpoint = $payload['endpoint'] ?? null;
        $bucket = $payload['bucket'] ?? null;
        $publicUrl = $payload['publicUrl'] ?? null;
        $region = $payload['region'] ?? null;
        $expiresAt = $payload['expiresAt'] ?? null;

        if (
            ! is_string($accessKeyId) || trim($accessKeyId) === ''
            || ! is_string($secretAccessKey) || trim($secretAccessKey) === ''
            || ! is_string($sessionToken) || trim($sessionToken) === ''
            || ! is_string($endpoint) || trim($endpoint) === ''
            || ! is_string($bucket) || trim($bucket) === ''
            || ! is_string($publicUrl) || trim($publicUrl) === ''
            || ! is_string($region) || trim($region) === ''
        ) {
            throw new RuntimeException('Upstash returned an incomplete credential response.');
        }

        if (! is_int($expiresAt) || $expiresAt <= $now + self::REFRESH_MARGIN_SECONDS) {
            throw new RuntimeException('Upstash returned expired or invalid credentials.');
        }

        if (! $this->isValidEndpoint($endpoint)) {
            throw new RuntimeException('Upstash returned an invalid S3 endpoint.');
        }

        $normalizedPublicUrl = $this->normalizePublicUrl($publicUrl);

        if ($normalizedPublicUrl === null) {
            throw new RuntimeException('Upstash returned an invalid public URL.');
        }

        $configuredPublicUrl = $this->normalizePublicUrl(
            config('filesystems.disks.upstash.url'),
        );

        if ($configuredPublicUrl === null) {
            throw new RuntimeException('The configured Upstash public URL is invalid.');
        }

        if ($normalizedPublicUrl !== $configuredPublicUrl) {
            throw new RuntimeException('Upstash returned an unexpected public URL.');
        }

        if ($bucket !== $expectedBucket) {
            throw new RuntimeException('Upstash returned credentials for an unexpected bucket.');
        }

        if (isset($payload['visibility']) && $payload['visibility'] !== 'public') {
            throw new RuntimeException('The configured Upstash Blob bucket is not public.');
        }

        return [
            'accessKeyId' => $accessKeyId,
            'secretAccessKey' => $secretAccessKey,
            'sessionToken' => $sessionToken,
            'endpoint' => $endpoint,
            'bucket' => $bucket,
            'publicUrl' => $publicUrl,
            'region' => $region,
            'expiresAt' => $expiresAt,
        ];
    }

    private function normalizePublicUrl(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return null;
        }

        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';

        if (
            strtolower($scheme) !== 'https'
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || isset($parts['port'])
            || ! in_array($path, ['', '/'], true)
        ) {
            return null;
        }

        $normalizedUrl = 'https://'.strtolower($host);

        return filter_var($normalizedUrl, FILTER_VALIDATE_URL) === false
            ? null
            : $normalizedUrl;
    }

    private function isValidEndpoint(string $endpoint): bool
    {
        $parts = parse_url($endpoint);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';

        return strtolower($scheme) === 'https'
            && str_ends_with($host, '.r2.cloudflarestorage.com')
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment'])
            && ! isset($parts['port'])
            && in_array($path, ['', '/'], true);
    }
}

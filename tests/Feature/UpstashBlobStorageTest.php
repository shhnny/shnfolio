<?php

use App\Storage\UpstashBlobCredentialProvider;
use Aws\CommandInterface;
use Aws\Credentials\Credentials;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;

const UPSTASH_BLOB_TEST_BUCKET_DISPLAY_NAME = 'shnfolio-images';
const UPSTASH_BLOB_TEST_BUCKET_ID = '00000000-0000-4000-8000-000000000001';
const UPSTASH_BLOB_TEST_PUBLIC_URL = 'https://b74ac45833f0.blob.upstash.io';

beforeEach(function () {
    config([
        'services.upstash_blob.token' => 'test-upstash-token',
        'filesystems.disks.upstash.bucket' => UPSTASH_BLOB_TEST_BUCKET_ID,
        'filesystems.disks.upstash.url' => UPSTASH_BLOB_TEST_PUBLIC_URL,
    ]);
});

test('it exchanges the server token for validated temporary S3 credentials', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload(),
        ),
    ]);

    $diskConfig = app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID);
    $credentials = $diskConfig['credentials'];
    $awsCredentials = $credentials()->wait();

    expect($diskConfig['endpoint'])->toBe('https://account.r2.cloudflarestorage.com')
        ->and($diskConfig['region'])->toBe('auto')
        ->and($diskConfig['bucket'])->toBe(UPSTASH_BLOB_TEST_BUCKET_ID)
        ->and($awsCredentials)->toBeInstanceOf(Credentials::class)
        ->and($awsCredentials->getAccessKeyId())->toBe('test-access-key');

    Http::assertSent(fn (Request $request): bool => $request->url()
        === UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT);
});

test('it reports an unauthorized token without exposing credentials', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response([], 401),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash rejected the configured blob token.');
});

test('it rejects an unexpected credential endpoint', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload([
                'endpoint' => 'https://r2.cloudflarestorage.com.attacker.example',
            ]),
        ),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned an invalid S3 endpoint.');
});

test('it rejects the display name when the S3 bucket UUID is expected', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload([
                'bucket' => UPSTASH_BLOB_TEST_BUCKET_DISPLAY_NAME,
            ]),
        ),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned credentials for an unexpected bucket.');
});

test('it rejects an incorrect S3 bucket UUID', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload([
                'bucket' => '00000000-0000-4000-8000-000000000002',
            ]),
        ),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned credentials for an unexpected bucket.');
});

test('it rejects a missing public URL in the credential response', function () {
    Http::preventStrayRequests();
    $payload = upstashBlobCredentialPayload();
    unset($payload['publicUrl']);

    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response($payload),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned an incomplete credential response.');
});

test('it rejects a malformed public URL in the credential response', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload([
                'publicUrl' => 'not-a-url',
            ]),
        ),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned an invalid public URL.');
});

test('it rejects a public URL that differs from the configured bucket URL', function () {
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload([
                'publicUrl' => 'https://different-bucket.blob.upstash.io',
            ]),
        ),
    ]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'Upstash returned an unexpected public URL.');
});

test('it refreshes temporary credentials before expiration', function () {
    Http::preventStrayRequests();

    $now = time();
    $clockTime = $now;
    $requestCount = 0;
    $credentialProvider = new UpstashBlobCredentialProvider(
        static function () use (&$clockTime): int {
            return $clockTime;
        },
    );

    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => function () use (&$requestCount, $now) {
            $requestCount++;

            return Http::response(upstashBlobCredentialPayload([
                'accessKeyId' => "test-access-key-{$requestCount}",
                'expiresAt' => $requestCount === 1 ? $now + 600 : $now + 3600,
            ]));
        },
    ]);

    $diskConfig = $credentialProvider->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID);
    $credentials = $diskConfig['credentials'];
    $firstCredentials = $credentials()->wait();

    $clockTime = $now + 301;
    $refreshedCredentials = $credentials()->wait();

    expect($firstCredentials->getAccessKeyId())->toBe('test-access-key-1')
        ->and($refreshedCredentials->getAccessKeyId())->toBe('test-access-key-2');

    Http::assertSentCount(2);
});

test('it generates public URLs without presigning them', function () {
    fakeUpstashBlobCredentialExchange();

    /** @var FilesystemAdapter $disk */
    $disk = Storage::disk('upstash');

    $url = $disk->url('projects/cover.png');

    expect($url)->toBe('https://b74ac45833f0.blob.upstash.io/projects/cover.png');
});

test('it uploads a five mebibyte image with one ACL-free PUT request', function () {
    fakeUpstashBlobCredentialExchange();

    $requests = [];
    config([
        'filesystems.disks.upstash.handler' => static function (
            CommandInterface $command,
            RequestInterface $request,
        ) use (&$requests): PromiseInterface {
            $requests[] = [
                'command' => $command->getName(),
                'bucket' => $command['Bucket'],
                'request' => $request,
            ];

            return Create::promiseFor(new Result(['ETag' => '"test-etag"']));
        },
    ]);

    $stored = Storage::disk('upstash')->put(
        'projects/cover.png',
        str_repeat('x', 5 * 1024 * 1024),
    );

    expect($stored)->toBeTrue()
        ->and($requests)->toHaveCount(1)
        ->and($requests[0]['command'])->toBe('PutObject')
        ->and($requests[0]['bucket'])->toBe(UPSTASH_BLOB_TEST_BUCKET_ID)
        ->and($requests[0]['request']->getMethod())->toBe('PUT')
        ->and($requests[0]['request']->hasHeader('x-amz-acl'))->toBeFalse();
});

test('it deletes files and checks file existence through the configured S3 disk', function () {
    fakeUpstashBlobCredentialExchange();

    $operations = [];
    config([
        'filesystems.disks.upstash.handler' => static function (
            CommandInterface $command,
            RequestInterface $request,
        ) use (&$operations): PromiseInterface {
            $operations[] = $command->getName();

            return Create::promiseFor(new Result);
        },
    ]);

    $disk = Storage::disk('upstash');

    expect($disk->exists('projects/cover.png'))->toBeTrue();
    expect($disk->delete('projects/cover.png'))->toBeTrue();

    expect($operations)->toBe(['HeadObject', 'DeleteObject']);
});

test('the local public disk remains available without Upstash configuration', function () {
    Http::preventStrayRequests();
    config(['filesystems.disks.public.url' => 'http://localhost/storage']);
    config([
        'portfolio.image_disk' => 'public',
        'services.upstash_blob.token' => null,
    ]);

    /** @var FilesystemAdapter $disk */
    $disk = Storage::disk('public');

    expect($disk->url('projects/local.png'))
        ->toBe('http://localhost/storage/projects/local.png');
});

test('it reports a missing token without making a request', function () {
    Http::preventStrayRequests();
    config(['services.upstash_blob.token' => null]);

    expect(fn () => app(UpstashBlobCredentialProvider::class)
        ->s3Configuration(UPSTASH_BLOB_TEST_BUCKET_ID))
        ->toThrow(RuntimeException::class, 'UPSTASH_BLOB_TOKEN is not configured.');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function upstashBlobCredentialPayload(array $overrides = []): array
{
    return array_replace([
        'accessKeyId' => 'test-access-key',
        'secretAccessKey' => 'test-secret-key',
        'sessionToken' => 'test-session-token',
        'endpoint' => 'https://account.r2.cloudflarestorage.com',
        'bucket' => UPSTASH_BLOB_TEST_BUCKET_ID,
        'publicUrl' => UPSTASH_BLOB_TEST_PUBLIC_URL,
        'region' => 'auto',
        'expiresAt' => time() + 3600,
        'visibility' => 'public',
    ], $overrides);
}

function fakeUpstashBlobCredentialExchange(): void
{
    Http::preventStrayRequests();
    Http::fake([
        UpstashBlobCredentialProvider::CREDENTIALS_ENDPOINT => Http::response(
            upstashBlobCredentialPayload(),
        ),
    ]);
}

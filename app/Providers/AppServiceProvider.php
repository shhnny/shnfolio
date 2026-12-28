<?php

namespace App\Providers;

use App\Storage\UpstashBlobCredentialProvider;
use Aws\Command;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerUpstashFilesystem();
        $this->configureDefaults();
    }

    private function registerUpstashFilesystem(): void
    {
        Storage::extend('upstash', function (Application $app, array $config): FilesystemAdapter {
            $bucket = $config['bucket'] ?? null;

            if (! is_string($bucket) || $bucket === '') {
                throw new RuntimeException('UPSTASH_BLOB_BUCKET_ID is not configured.');
            }

            $credentialProvider = $app->make(UpstashBlobCredentialProvider::class);
            $diskConfig = array_merge(
                $config,
                $credentialProvider->s3Configuration($bucket),
            );

            $options = is_array($config['options'] ?? null)
                ? $config['options']
                : [];

            $options['mup_threshold'] = 16 * 1024 * 1024;
            $options['before_upload'] = static function (Command $command): void {
                unset($command['ACL']);
            };

            $diskConfig['options'] = $options;

            $filesystemManager = $app->make('filesystem');
            $disk = $filesystemManager->createS3Driver($diskConfig);

            if (! $disk instanceof FilesystemAdapter) {
                throw new RuntimeException('Laravel did not create an S3 filesystem adapter.');
            }

            return $disk;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

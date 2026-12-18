<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\AzureBlobStorage\AzureBlobStorageAdapter;
use League\Flysystem\Filesystem;
use MicrosoftAzure\Storage\Blob\BlobRestProxy;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Storage::extend('azure', function ($app, $config) {
            $connectionString = "DefaultEndpointsProtocol=https;AccountName={$config['name']};AccountKey={$config['key']};EndpointSuffix=core.windows.net";

            $client  = BlobRestProxy::createBlobService($connectionString);
            $adapter = new AzureBlobStorageAdapter($client, $config['container'], $config['prefix'] ?? '');

            return new FilesystemAdapter(
                new Filesystem($adapter),
                $adapter,
                $config
            );
        });

        \Illuminate\Support\Facades\Event::listen(\SocialiteProviders\Manager\SocialiteWasCalled::class, \SocialiteProviders\Azure\AzureExtendSocialite::class . '@handle');

        Route::pattern('id', '[0-9]+');

        RateLimiter::for('public-email', function (Request $request) {
            $email = $request->input('email');

            if (!is_string($email) || trim($email) === '') {
                return Limit::none();
            }

            return Limit::perHour(10)->by('email:' . strtolower(trim($email)));
        });

        RateLimiter::for('public-ip', function(Request $request){
            return [
                Limit::perMinute(60)->by($request->ip())
            ];
        });

        RateLimiter::for('authenticated', function (Request $request) {
            return [
                Limit::perMinute(300)->by('user:' . ($request->user()?->id ?? 'ip:' . $request->ip())),
                Limit::perMinute(1000)->by('ip:' . $request->ip())
            ];
        });

        Model::preventLazyLoading();

        if ($this->app->isProduction()) {
            Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
                Log::warning("N+1 detectado: relação [{$relation}] em " . get_class($model));
            });
        }

        VerifyEmail::createUrlUsing(function ($notifiable) {
            $apiUrl = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(config('auth.verification.expire', 60)),
                [
                    'id'   => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );

            $query = parse_url($apiUrl, PHP_URL_QUERY);

            $id   = $notifiable->getKey();
            $hash = sha1($notifiable->getEmailForVerification());

            return rtrim(config('app.frontend_url'), '/')
                . "/verify-email?id={$id}&hash={$hash}&{$query}";
        });
    }
}

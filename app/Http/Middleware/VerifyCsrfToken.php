<?php

namespace App\Http\Middleware;

use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // 'localhost:3000/*',
        'livewire/*',
        // Server-to-server from lakasir-cloud, authenticated by a shared
        // secret, never by a browser session cookie.
        'api/cloud/provision',
    ];

    public function __construct(Application $app, Encrypter $encrypter)
    {
        parent::__construct($app, $encrypter);

        if (config('scalar.standalone_mode')) {
            $this->except[] = 'api/*';
        }
    }
}

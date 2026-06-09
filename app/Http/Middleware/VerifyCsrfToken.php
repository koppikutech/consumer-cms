<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/*',  // Exclude all API routes from CSRF protection
        'whatsapp/*',  // Specifically exclude WhatsApp routes
        'admin/ckeditor_image_upload',
        'tap',
        '/whatsapp/generate/otp',
        '/whatsapp/validate/otp',
        '/pinpoint/generate/otp',
        '/register',
    ];
}

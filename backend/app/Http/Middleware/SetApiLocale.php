<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = app()->getLocale();
        app()->setLocale('vi');

        try {
            $response = $next($request);

            // Trả tiếng Việt UTF-8 trực tiếp (không escape \uXXXX) trong JSON response.
            if ($response instanceof JsonResponse) {
                $response->setEncodingOptions(
                    $response->getEncodingOptions() | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
            }

            return $response;
        } finally {
            app()->setLocale($locale);
        }
    }
}

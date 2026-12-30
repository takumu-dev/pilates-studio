<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A user has a language. A visitor has only the language that this browser keeps.
 */
final class SetLanguage
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookie = $request->cookie('language');

        $language = $request->user()->language
            ?? Language::tryFrom(is_string($cookie) ? $cookie : '')
            ?? Language::Indonesian;

        app()->setLocale($language->value);

        return $next($request);
    }
}

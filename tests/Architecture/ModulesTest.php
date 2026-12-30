<?php

declare(strict_types=1);

use App\Modules\Messages\Data\MessageKind;
use App\Support\Language;
use App\Support\RefusalReason;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * @return list<class-string>
 */
function moduleClasses(string $folder): array
{
    $classes = [];

    foreach (File::glob(app_path("Modules/*/{$folder}")) as $path) {
        foreach (File::allFiles($path) as $file) {
            $classes[] = 'App\\'.str_replace('/', '\\', Str::between($file->getPathname(), app_path('/'), '.php'));
        }
    }

    return $classes;
}

/**
 * The keys of all texts, each with the names of its values. Laravel has its own texts only in English.
 *
 * @return array<string, list<string>>
 */
function texts(string $language): array
{
    $texts = [];
    $laravel = base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/{$language}/*.php");

    foreach ([...File::glob($laravel), ...File::glob(lang_path("{$language}/*.php"))] as $file) {
        foreach (Arr::dot(require $file, basename($file, '.php').'.') as $key => $text) {
            // The names of the form fields. In English, Laravel uses the name in the code.
            if (is_string($text) && ! Str::startsWith($key, ['validation.attributes', 'validation.custom'])) {
                preg_match_all('/:\w+/', strtolower($text), $values);
                $texts[$key] = Arr::sort(array_unique($values[0]));
            }
        }
    }

    return Arr::map(Arr::sortRecursive($texts), array_values(...));
}

test('each text is in Indonesian and in English, with the same values', function () {
    expect(texts('id'))->toBe(texts('en'));
});

test('the sentences of the packages are also in Indonesian', function () {
    $sentences = [];

    foreach ([
        'laravel/fortify/src/Actions',
        'laravel/fortify/src/Http',
        'laravel/framework/src/Illuminate/Foundation/Exceptions/views',
        'laravel/framework/src/Illuminate/Mail/resources/views',
    ] as $folder) {
        foreach (File::allFiles(base_path("vendor/{$folder}")) as $file) {
            preg_match_all("/__\\('([^']+)'/", $file->getContents(), $found);
            $sentences = [...$sentences, ...$found[1]];
        }
    }

    expect($sentences)->not->toBeEmpty()
        ->and(array_values(array_diff($sentences, array_keys(File::json(lang_path('id.json'))))))->toBe([]);
});

test('each text of a page or an email is in the language files', function () {
    $keys = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        // t('booking.taken') in a page, and title: 'schedule.title' in a menu.
        $pattern = $file->getFilename() === 'menu.ts' ? "/\\btitle:\s*'([^']+)'/" : "/\\bt\(\s*'([^']+)'/";
        preg_match_all($pattern, $file->getContents(), $found);
        $keys = [...$keys, ...$found[1]];
    }

    // __('messages.button_help') in an email.
    foreach (File::allFiles(resource_path('views')) as $file) {
        preg_match_all("/__\\(\s*'([^']+)'/", $file->getContents(), $found);
        $keys = [...$keys, ...$found[1]];
    }

    expect($keys)->not->toBeEmpty()
        ->and(array_values(array_diff($keys, array_keys(texts('en')))))->toBe([]);
});

test('each reason of a refusal has a text', function () {
    $missing = [];

    foreach (array_filter(moduleClasses('Data'), fn (string $class) => is_a($class, RefusalReason::class, true)) as $reasons) {
        foreach ($reasons::cases() as $reason) {
            foreach (Language::cases() as $language) {
                if (! Lang::hasForLocale($reason->value, $language->value)) {
                    $missing[] = "{$language->value}: {$reason->value}";
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

test('each kind of email has its texts', function () {
    $missing = [];

    foreach (MessageKind::cases() as $kind) {
        foreach (Language::cases() as $language) {
            foreach (['subject', 'text', 'button', 'note'] as $part) {
                if (! Lang::hasForLocale("{$kind->value}.{$part}", $language->value)) {
                    $missing[] = "{$language->value}: {$kind->value}.{$part}";
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

test('each action has only the public method handle(), and each query only get()', function (string $folder, string $method) {
    $wrong = [];

    foreach (moduleClasses($folder) as $class) {
        $methods = array_diff(
            array_column(new ReflectionClass($class)->getMethods(ReflectionMethod::IS_PUBLIC), 'name'),
            ['__construct'],
        );

        if (array_values($methods) !== [$method]) {
            $wrong[$class] = array_values($methods);
        }
    }

    expect($wrong)->toBe([]);
})->with([['Actions', 'handle'], ['Queries', 'get']]);

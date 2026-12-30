<?php

declare(strict_types=1);

use App\Support\RefusalReason;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

const LANGUAGES = ['en', 'id'];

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
 * The keys of all texts, each with the names of its values.
 *
 * @return array<string, list<string>>
 */
function texts(string $language): array
{
    $texts = [];

    foreach (File::glob(lang_path("{$language}/*.php")) as $file) {
        foreach (Arr::dot(require $file, basename($file, '.php').'.') as $key => $text) {
            preg_match_all('/:\w+/', $text, $values);
            $texts[$key] = Arr::sort(array_map(strtolower(...), array_unique($values[0])));
        }
    }

    return Arr::map(Arr::sortRecursive($texts), array_values(...));
}

test('each text is in Indonesian and in English, with the same values', function () {
    expect(texts('id'))->toBe(texts('en'));
});

test('each text of a page is in the language files', function () {
    $keys = [];

    foreach (File::allFiles(resource_path('js')) as $file) {
        // t('booking.taken') in a page, and title: 'schedule.title' in a menu.
        $pattern = $file->getFilename() === 'menu.ts' ? "/\\btitle:\s*'([^']+)'/" : "/\\bt\(\s*'([^']+)'/";
        preg_match_all($pattern, $file->getContents(), $found);
        $keys = [...$keys, ...$found[1]];
    }

    expect($keys)->not->toBeEmpty()
        ->and(array_values(array_diff($keys, array_keys(texts('en')))))->toBe([]);
});

test('each reason of a refusal has a text', function () {
    $missing = [];

    foreach (array_filter(moduleClasses('Data'), fn (string $class) => is_a($class, RefusalReason::class, true)) as $reasons) {
        foreach ($reasons::cases() as $reason) {
            foreach (LANGUAGES as $language) {
                if (! Lang::hasForLocale($reason->value, $language)) {
                    $missing[] = "{$language}: {$reason->value}";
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

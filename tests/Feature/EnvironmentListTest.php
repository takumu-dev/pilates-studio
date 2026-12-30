<?php

declare(strict_types=1);

/**
 * @return list<string>
 */
function environmentVariables(string $pattern, string ...$files): array
{
    $text = implode("\n", array_map(fn (string $file): string => (string) file_get_contents($file), $files));
    preg_match_all($pattern, $text, $matches);

    return array_values(array_unique($matches[1]));
}

test('the list names each variable of the example file', function () {
    $listed = environmentVariables('/^\| `([A-Z_]+)`/m', base_path('docs/environment.md'));
    $example = environmentVariables('/^([A-Z_]+)=/m', base_path('.env.example'));

    expect(array_diff($example, $listed))->toBe([]);
});

test('the application or the image reads each variable in the list', function () {
    $listed = environmentVariables('/^\| `([A-Z_]+)`/m', base_path('docs/environment.md'));
    $read = [
        ...environmentVariables("/env\\('([A-Z_]+)'/", ...glob(config_path('*.php')) ?: []),
        // Laravel also reads its own configuration files.
        ...environmentVariables("/env\\('([A-Z_]+)'/", ...glob(base_path('vendor/laravel/framework/config/*.php')) ?: []),
        ...environmentVariables('/\\$\\{([A-Z_]+)/', base_path('docker/start.sh')),
    ];

    expect($listed)->not->toBe([])
        ->and(array_diff($listed, $read))->toBe([]);
});

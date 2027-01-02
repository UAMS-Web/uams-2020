<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;

/**
 * The block editor settings the theme fixes in theme.json (UAMS-Web/uams-2020#934, #937 and #938).
 *
 * `blockVisibility.allowEditing` is read by WordPress 7.1 and later, where `false` removes the editor's controls for
 * hiding a block. Saved settings are still honored on the page, so the setting only takes the controls away.
 *
 * @command  vendor/bin/pest tests/Unit/ThemeJsonTest.php
 */
it('turns off the editor controls for hiding a block', function (): void {
    $raw = file_get_contents(dirname(__DIR__, 2).'/theme.json');
    Assert::assertIsString($raw);

    $themeJson = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    Assert::assertIsArray($themeJson);

    Assert::assertSame(['allowEditing' => false], $themeJson['settings']['blockVisibility'] ?? null);
});

/**
 * Reads the theme's `theme.json` settings.
 *
 * @return array<string, mixed>
 */
function themeJsonSettings(): array
{
    $raw = file_get_contents(dirname(__DIR__, 2).'/theme.json');
    Assert::assertIsString($raw);

    $themeJson = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    Assert::assertIsArray($themeJson);
    Assert::assertIsArray($themeJson['settings']);

    return $themeJson['settings'];
}

it('offers no default duotone filters', function (): void {
    $color = themeJsonSettings()['color'];
    Assert::assertIsArray($color);

    Assert::assertFalse($color['defaultDuotone'] ?? null);
    Assert::assertFalse($color['customDuotone'] ?? null);
    Assert::assertSame([], $color['duotone'] ?? null);
});

it('offers no default shadows', function (): void {
    Assert::assertSame(['defaultPresets' => false, 'presets' => []], themeJsonSettings()['shadow'] ?? null);
});

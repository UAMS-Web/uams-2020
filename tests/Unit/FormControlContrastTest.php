<?php

/**
 * Pins the form control border color to one that meets WCAG 2.1 SC 1.4.11.
 *
 * The compiled stylesheet is checked rather than the Sass source alone, because
 * the theme ships `assets/css/app.css` built ahead of time: a source change that
 * never reached the compiled file would leave the live borders unchanged.
 */

declare(strict_types=1);

/**
 * Returns the WCAG contrast ratio between two six-digit hex colors.
 *
 * @param  string  $first  A color such as `#767475`.
 * @param  string  $second  A color such as `#ffffff`.
 */
function formControlContrastRatio(string $first, string $second): float
{
    $luminance = static function (string $hex): float {
        // Convert each sRGB channel to linear light, then weight it.
        $channels = array_map(
            static function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hex, '#'), 2),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    $lighter = max($luminance($first), $luminance($second));
    $darker = min($luminance($first), $luminance($second));

    return ($lighter + 0.05) / ($darker + 0.05);
}

/**
 * Returns the border color of the first compiled rule that starts with the given selector and sets a border.
 *
 * The same selector list can open several rules (one for typography, one for the box), so the
 * search moves past rules that carry no border shorthand.
 *
 * @param  string  $selector  The selector the rule begins with.
 */
function compiledFormControlBorder(string $selector): string
{
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/css/app.css');

    // Read each rule that opens with the selector until one sets a solid border.
    $offset = 0;
    while (($start = strpos($css, '}'.$selector, $offset)) !== false) {
        $end = (int) strpos($css, '}', $start + 1);
        $rule = substr($css, $start + 1, $end - $start);

        if (preg_match('/border:1px solid (#[0-9a-f]{6})/', $rule, $match) === 1) {
            return $match[1];
        }

        $offset = $end;
    }

    throw new RuntimeException("No compiled rule starting with {$selector} sets a border.");
}

it('computes the WCAG contrast ratio of the old and new border colors', function (): void {
    expect(round(formControlContrastRatio('#a9a7a8', '#ffffff'), 2))->toBe(2.39)
        ->and(round(formControlContrastRatio('#767475', '#ffffff'), 2))->toBe(4.64);
});

it('gives each compiled form control a border of at least 3:1 against white and #faf8f9', function (string $selector): void {
    $border = compiledFormControlBorder($selector);

    expect(formControlContrastRatio($border, '#ffffff'))->toBeGreaterThanOrEqual(3.0)
        ->and(formControlContrastRatio($border, '#faf8f9'))->toBeGreaterThanOrEqual(3.0);
})->with([
    'text input' => '.form-control,',
    'input group addon' => '.input-group-text{',
    'custom select' => '.custom-select{',
    'file input label' => '.custom-file-label{',
    'Gravity Forms text input' => '#genesis-content .gform_wrapper input[type=email],',
    'Gravity Forms select' => '#genesis-content .gform_wrapper select{',
]);

it('points the Sass input border color at $gray-600', function (): void {
    $variables = (string) file_get_contents(dirname(__DIR__, 2).'/assets/scss/uams-supporting/variables.scss');

    expect($variables)->toContain('$input-border-color: $gray-600;');
});

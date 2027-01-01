<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;
use Uams2020\Tests\Support\BlockTemplateScenario;

/**
 * Where a block links the email addresses and phone numbers typed in its plain-text fields (UAMS-Web/uams-2020#925).
 *
 * Each block is rendered from its base fixture case with the field set to text that holds both. The field names
 * are the ACF names the block reads, and the unchanged sinks are the headings and button text.
 *
 * @command  vendor/bin/pest tests/Unit/BlockContactLinksTest.php
 */
$contactText = 'Fax: 501-686-6081. Write to info@uams.edu or call (501) 686-6080, ext. 12';
$mailLink = '<a class="contact-link" href="mailto:info@uams.edu">info@uams.edu</a>';
$phoneLink = '<a class="contact-link" href="tel:+15016866080;ext=12">(501) 686-6080, ext. 12</a>';

$contactSinks = [
    'action bar body' => ['action-bar', static fn (array $f, string $text): array => array_replace($f, ['action_bar_section' => [array_replace($f['action_bar_section'][0], ['action_bar_section_body' => $text])]])],
    'image side-by-side body-only layout' => ['image-side-by-side', static fn (array $f, string $text): array => array_replace($f, ['side_text_layout' => 'body-only', 'side_layout_body_text' => $text])],
    'image side-by-side link list layout' => ['image-side-by-side', static fn (array $f, string $text): array => array_replace($f, ['side_text_layout' => 'link-list', 'side_layout_link_text' => $text])],
    'link list description' => ['link-list', static fn (array $f, string $text): array => array_replace($f, ['link_list_description' => $text])],
    'link list item body' => ['link-list', static fn (array $f, string $text): array => array_replace($f, ['link_list_section' => [array_replace($f['link_list_section'][0], ['link_list_section_body' => $text])]])],
    'second link list description' => ['link-list-2', static fn (array $f, string $text): array => array_replace($f, ['link_list_description' => $text])],
    'second link list item body' => ['link-list-2', static fn (array $f, string $text): array => array_replace($f, ['link_list_section' => [array_replace($f['link_list_section'][0], ['link_list_section_body' => $text])]])],
    'stacked description' => ['stacked', static fn (array $f, string $text): array => array_replace($f, ['stacked_description' => $text])],
    'stacked card body' => ['stacked', static fn (array $f, string $text): array => array_replace($f, ['stacked_section' => [array_replace($f['stacked_section'][0], ['stacked_section_body' => $text])]])],
];

$baseCases = [];
foreach (json_decode((string) file_get_contents(__DIR__.'/../Fixtures/block-templates.json'), true, flags: JSON_THROW_ON_ERROR) as $case) {
    if ($case['label'] === 'fields') {
        $baseCases[$case['name']] = $case;
    }
}

it('links the email address and phone number in a plain-text field', function (string $block, Closure $change) use ($baseCases, $contactText, $mailLink, $phoneLink): void {
    $case = $baseCases[$block];
    $case['fields'] = $change($case['fields'], $contactText);
    $html = BlockTemplateScenario::render($case)['html'];

    Assert::assertStringContainsString($mailLink, $html);
    Assert::assertStringContainsString($phoneLink, $html);
    // The fax number stays text, and the field the editor typed is not touched
    Assert::assertStringContainsString('Fax: 501-686-6081.', $html);
    Assert::assertStringNotContainsString('tel:+15016866081', $html);
})->with($contactSinks);

it('passes the whole typed value through the escaping function, so typed HTML is not printed as markup', function (string $block, Closure $change) use ($baseCases): void {
    $case = $baseCases[$block];
    $case['fields'] = $change($case['fields'], '<script>x()</script>');
    $html = BlockTemplateScenario::render($case)['html'];

    // The scenario's escaping double marks what it is given, and the only place the text appears is inside it
    Assert::assertStringContainsString('HTML(<script>x()</script>)', $html);
    Assert::assertSame(1, substr_count($html, '<script>x()</script>'));
})->with($contactSinks);

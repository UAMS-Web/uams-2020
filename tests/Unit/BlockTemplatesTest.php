<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;
use Uams2020\Tests\Support\BlockTemplateScenario;
use Uams2020\Tests\Support\TraceString;

use function Brain\Monkey\Functions\when;
use function Patchwork\relay;

$blockTemplateCases = json_decode(file_get_contents(__DIR__.'/../Fixtures/block-templates.json'), true, flags: JSON_THROW_ON_ERROR);
$blockCasesByName = [];
foreach ($blockTemplateCases as $case) {
    $blockCasesByName[$case['name']][] = $case;
}

foreach ($blockCasesByName as $name => $cases) {
    /**
     * Gallery has fourteen explicit density literals whose 1-to-0 mutations are equivalent:
     * the real first-party dimension helper scales only densities greater than 1.
     * Native sizing is executed here; no mock receipt distinguishes the equal inputs.
     * Fourteen first class-name appends equal assignment to an empty local string.
     * Unused module-ID numeric literals and concatenations preserve arithmetic and
     * conversion effects; changing plus to minus stays tested because errors differ.
     * Side-image scalar fallbacks become empty arrays immediately. Its unused width
     * index/default changes preserve the real image lookup and WordPress filters.
     * The final gallery crop predicate changes only an unused ratio assignment;
     * native comparison effects are checked separately below.
     * The double-category local index is never read. The strip-tags flags 49, 50
     * and 51 are all true to WordPress, which has no raw-flag filter.
     * Stacked initial more-link strings are overwritten before use or remain unused.
     */
    it('pins '.$name.' block markup and external boundary arguments', function (array $case): void {
        $actual = BlockTemplateScenario::render($case);
        Assert::assertTrue($case['expected'] === $actual, 'Block output or calls changed: '.$case['name'].' / '.$case['label']);
    })->with(array_combine(array_map(static fn (array $case): string => $case['name'].' / '.$case['label'], $cases), array_map(static fn (array $case): array => [$case], $cases)));
}

$blockBaseCases = array_column(array_filter($blockTemplateCases, static fn (array $case): bool => $case['label'] === 'fields'), null, 'name');

it('preserves livewhale module caller string conversions', function (string $source) use ($blockBaseCases): void {
    $case = $blockBaseCases['livewhale'];
    $module = ['acf_fc_layout' => 'modules_uams_livewhale', 'livewhale_heading' => 'Calendar', 'livewhale_id' => 23, 'livewhale_background_color' => 'bg-white', 'livewhale_geo' => 'include', 'livewhale_geo_region' => []];
    $index = $source === 'index' ? new TraceString('7', '[index-conversion]') : 0;
    if ($source === 'anchor') {
        $module['anchor_id'] = new TraceString('module-anchor', '[anchor-conversion]');
    }

    when('get_stylesheet_directory')->justReturn(dirname(__DIR__, 2));
    $actual = BlockTemplateScenario::render($case, static fn () => uamswp_module($module, $index));
    Assert::assertStringContainsString(($source === 'index' ? '[index-conversion]' : '[anchor-conversion]').'<section', $actual['html']);
    Assert::assertStringContainsString('id="23"', $actual['html']);
})->with(['index', 'anchor']);

it('preserves native gallery crop comparison conversions', function (string $crop, int $comparisons) use ($blockBaseCases): void {
    $case = $blockBaseCases['gallery'];
    $case['fields']['gallery_crop'] = new TraceString($crop, '[crop-conversion]');
    $case['fields']['gallery_images'] = [];
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringStartsWith(str_repeat('[crop-conversion]', $comparisons), $actual['html']);
    Assert::assertSame($comparisons, substr_count($actual['html'], '[crop-conversion]'));
})->with([['1.7778', 2], ['1.3333', 3], ['1', 4], ['0.75', 4]]);

it('retains native gallery failures for malformed crop ratios', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['gallery'];
    $case['fields']['gallery_crop'] = 'portrait';
    $this->expectException(TypeError::class);
    BlockTemplateScenario::render($case);
});

foreach ($blockBaseCases as $name => $baseCase) {
    $geoKeys = array_values(array_filter(array_keys($baseCase['fields']), static fn (string $key): bool => str_ends_with($key, '_geo')));
    if ($geoKeys === []) {
        continue;
    }

    if (count($geoKeys) !== 1) {
        throw new LogicException('Ambiguous geo field for '.$name);
    }

    $geoKey = $geoKeys[0];
    it('preserves '.$name.' loose geo comparisons for caller values', function (string $selection, int $conversions) use ($baseCase, $geoKey): void {
        $case = $baseCase;
        $case['fields'][$geoKey] = new TraceString($selection, '[geo-comparison]');
        $case['fields'][$geoKey.'_region'] = ['AR'];
        $case['variables']['is_preview'] = false;
        $case['admin'] = false;
        $case['in_region'] = true;
        $case['out_region'] = true;
        $actual = BlockTemplateScenario::render($case);
        $expected = str_repeat('[geo-comparison]', $conversions).$baseCase['expected']['html'];
        Assert::assertTrue($expected === $actual['html'], 'Geo comparison or visibility changed for '.$case['name'].' '.$selection);
    })->with([['include', 1], ['exclude', 2]]);
}

$blockCasesByLabel = [];
foreach ($blockTemplateCases as $case) {
    $blockCasesByLabel[$case['name']][$case['label']] = $case;
}

$assertConvertedMarkup = static function (string $html, string $expected, string $marker, int $conversions): void {
    Assert::assertSame($conversions, substr_count($html, $marker));
    Assert::assertTrue($expected === str_replace($marker, '', $html), 'Caller conversion changed the established block markup.');
};

it('preserves native news format comparisons', function (string $format, int $conversions) use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['news']['format-'.$format];
    $case['fields']['news_format'] = new TraceString($format, '[format-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[format-conversion]', $conversions);
})->with([['grid', 2], ['cards', 3], ['full', 4], ['side', 5]]);

it('preserves native CTA action comparisons', function (string $label, string $action) use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['cta'][$label];
    $case['fields']['cta_bar_action_type'] = new TraceString($action, '[action-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[action-conversion]', 5);
})->with([['fields', 'url'], ['action-phone-large', 'phone'], ['action-none-large', 'none']]);

it('preserves native CTA size comparisons', function (string $label, string $size, int $conversions) use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['cta'][$label];
    $case['fields']['cta_bar_size'] = new TraceString($size, '[size-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[size-conversion]', $conversions);
})->with([['fields', 'large', 3], ['action-phone-small', 'small', 2]]);

it('preserves native side-by-side layout comparisons', function (string $layout, int $conversions) use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['image-side-by-side']['layout-'.$layout];
    $case['fields']['side_text_layout'] = new TraceString($layout, '[layout-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[layout-conversion]', $conversions);
})->with([['body-only', 1], ['link-list', 1], ['blockquote-citation', 1], ['blockquote-citation-link', 1]]);

it('preserves native gallery column comparisons', function (string $columns, int $conversions) use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['gallery']['gallery-'.$columns.'-none'];
    $case['fields']['gallery_columns'] = new TraceString($columns, '[column-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[column-conversion]', $conversions);
})->with([['2', 1], ['3', 2], ['4', 3]]);

it('preserves native gallery crop-item comparisons', function () use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['gallery']['gallery-3-none'];
    $case['fields']['gallery_crop'] = [new TraceString('none', '[crop-item-conversion]')];
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[crop-item-conversion]', 1);
});

it('preserves native hero automatic-color comparisons', function () use ($blockBaseCases, $assertConvertedMarkup): void {
    $case = $blockBaseCases['hero'];
    $case['fields']['hero'][0]['hero_background_color'] = new TraceString('auto', '[color-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[color-conversion]', 1);
});

it('inherits counter starts from a true boolean field', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['counter'];
    foreach ($case['fields']['counter_list_section'] as &$row) {
        $row['counter_list_section_start_inherit'] = true;
    }

    unset($row);
    $actual = BlockTemplateScenario::render($case);
    Assert::assertTrue($case['expected']['html'] === $actual['html'], 'Boolean counter inheritance changed.');
});

it('preserves native inherited custom-start comparisons', function () use ($blockCasesByLabel, $assertConvertedMarkup): void {
    $case = $blockCasesByLabel['counter']['start-custom'];
    $case['fields']['counter_list_start'] = new TraceString('custom', '[start-conversion]');
    $actual = BlockTemplateScenario::render($case);
    $assertConvertedMarkup($actual['html'], $case['expected']['html'], '[start-conversion]', 4);
});

it('deduplicates section classes and removes empty or zero tokens', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['section'];
    $case['variables']['block']['className'] = 'uams-module  custom alignfull custom class 0 ';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertTrue($case['expected']['html'] === $actual['html'], 'Section class normalization changed.');
});

it('uses the legacy link-list fallback icon when icons are enabled', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['link-list-2']['toggle-link_list_icons'];
    $case['fields']['link_list_section'][1]['link_list_section_icon'] = false;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertSame(1, substr_count($actual['html'], 'class="ATTR(fas fa-link) fa-stack-1x fa-inverse"'));
    Assert::assertStringContainsString($case['fields']['link_list_section'][0]['link_list_section_icon'].') fa-stack-1x fa-inverse', $actual['html']);
});

it('floors fractional counter values above the display threshold', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['counter'];
    foreach ($case['fields']['counter_list_section'] as &$row) {
        $row['counter_list_section_start_inherit'] = false;
        $row['counter_list_section_start_override'] = 'custom';
        $row['counter_list_section_start_custom'] = '2024-03-15T11:59:57+00:00';
        $row['counter_list_section_rate'] = 0.5;
    }

    unset($row);
    $actual = BlockTemplateScenario::render($case);
    Assert::assertSame(2, substr_count($actual['html'], '<span class="value">1</span>'));
});

it('hides a phone CTA whose phone number is empty', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['cta']['action-none-large'];
    $case['fields']['cta_bar_action_type'] = 'phone';
    $case['fields']['cta_bar_phone'] = false;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertTrue($case['expected']['html'] === $actual['html'], 'Missing phone did not retain the established no-action markup.');
});

it('chooses more-link contrast for each supported light and dark background', function (string $name, string $background, string $color) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel[$name][$name === 'gallery' ? 'gallery-3-none' : 'more'];
    $case['fields'][$name.'_background_color'] = $background;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('class="btn btn-'.($name === 'stacked' ? 'outline-' : '').$color.'"', $actual['html']);
})->with([
    ['gallery', 'bg-gray', 'primary'], ['gallery', 'bg-auto', 'primary'], ['gallery', 'bg-red', 'white'],
    ['stacked', 'bg-gray', 'primary'], ['stacked', 'bg-auto', 'primary'], ['stacked', 'bg-red', 'white'],
]);

it('prints the escaped target on the more link only when the link has one', function (string $name, string $target, bool $printed) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel[$name][$name === 'gallery' ? 'gallery-3-none' : 'more'];
    $case['fields'][$name.'_more_button_url']['target'] = $target;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertSame(1, preg_match('/<a [^\n]*?class="btn btn-[a-z-]+"[^\n]*?>HTML\('.$name.'_more_button_text/', $actual['html'], $matches), 'The more link was not rendered.');
    Assert::assertSame($printed, str_contains($matches[0], ' target="ATTR('.$target.')"'));
    Assert::assertSame($printed, str_contains($matches[0], ' target='));
    Assert::assertStringEndsWith(($printed ? ' target="ATTR('.$target.')"' : '"').'>HTML('.$name.'_more_button_text', $matches[0]);
})->with([
    ['gallery', '_blank', true],
    ['gallery', '', false],
    ['stacked', '_blank', true],
    ['stacked', '', false],
]);

it('gives the more link an accessible name that contains its visible text', function (string $name, string $description, string $label) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel[$name][$name === 'gallery' ? 'gallery-3-none' : 'more'];
    $case['fields'][$name.'_more_button_text'] = 'Learn more';
    $case['fields'][$name.'_more_button_description'] = $description;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('aria-label="ATTR('.$label.')"', $actual['html']);
    Assert::assertStringContainsString('>HTML(Learn more)</a>', $actual['html']);
})->with([
    ['gallery', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['gallery', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['stacked', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['stacked', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
]);

it('gives each item button and link an accessible name that contains its visible text', function (string $name, ?string $rows, string $text, string $description, string $value, string $label) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    if ($rows === null) {
        $case['fields'][$text] = 'Learn more';
        $case['fields'][$description] = $value;
    } else {
        foreach (array_keys($case['fields'][$rows]) as $row) {
            $case['fields'][$rows][$row][$text] = 'Learn more';
            $case['fields'][$rows][$row][$description] = $value;
        }
    }
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('aria-label="ATTR('.$label.')"', $actual['html']);
    Assert::assertStringContainsString('>HTML(Learn more)</a>', $actual['html']);
})->with([
    ['stacked', 'stacked_section', 'stacked_section_button_text', 'stacked_section_button_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['stacked', 'stacked_section', 'stacked_section_button_text', 'stacked_section_button_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['action-bar', 'action_bar_section', 'action_bar_section_button_text', 'action_bar_section_button_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['action-bar', 'action_bar_section', 'action_bar_section_button_text', 'action_bar_section_button_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['overlay', 'overlay_section', 'overlay_section_button_text', 'overlay_section_button_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['overlay', 'overlay_section', 'overlay_section_button_text', 'overlay_section_button_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['hero', 'hero', 'hero_button_text', 'hero_button_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['hero', 'hero', 'hero_button_text', 'hero_button_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['cta', null, 'cta_bar_button_text', 'cta_bar_button_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['cta', null, 'cta_bar_button_text', 'cta_bar_button_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['link-list', 'link_list_section', 'link_list_section_title', 'link_list_section_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['link-list', 'link_list_section', 'link_list_section_title', 'link_list_section_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
    ['link-list-2', 'link_list_section', 'link_list_section_title', 'link_list_section_description', 'ABC Department overview', 'Learn more: ABC Department overview'],
    ['link-list-2', 'link_list_section', 'link_list_section_title', 'link_list_section_description', 'Learn more about the ABC Department', 'Learn more about the ABC Department'],
]);

it('keeps a blank more-link URL when the stored stacked link is false', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['stacked']['more'];
    $case['fields']['stacked_more_button_url'] = false;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('href="URL()" class="btn btn-outline-primary"', $actual['html']);
    Assert::assertSame(1, preg_match('/<a [^\n]*?class="btn btn-outline-[a-z]+"[^\n]*?>HTML\(stacked_more_button_text/', $actual['html'], $matches), 'The more link was not rendered.');
    Assert::assertStringNotContainsString(' target=', $matches[0]);
    Assert::assertStringEndsWith('">HTML(stacked_more_button_text', $matches[0]);
});

/**
 * Every template in blocks/, keyed by its fixture name: the fifteen that lib/blocks.php
 * registers through acf_register_block_type, and the three it does not (the second link
 * list is referenced nowhere; both category tiles still render through lib/modules.php).
 * The coverage test below checks this list against the pinned registration payload.
 */
$blockSinkCases = [
    ['link-list', 'fields', [
        'class="uams-module link-list link-list-layout-splitATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(link-list-block-7)" aria-label="ATTR(link_list_heading <&")"',
        '<span class="title">HTML(link_list_heading <&")</span>',
        '<p class="note">HTML(link_list_description <&")</p>',
        'href="URL(https://example.test/go?x="<&)" target="ATTR(_blank)" aria-label="ATTR(link_list_section_title <&": link_list_section_description <&")" data-moduletitle="ATTR(link_list_heading <&")">HTML(link_list_section_title <&")</a>',
        '<p>HTML(link_list_section_body <&")</p>',
    ]],
    ['action-bar', 'fields', [
        'class="uams-module action-barATTR( custom class alignwide) count-3 ATTR(bg-white)" id="ATTR(action-bar-block-7)" aria-label="ATTR(action_bar_heading <&")"',
        '<h2 class="sr-only">HTML(action_bar_heading <&")</h2>',
        '<h3 class="h5" data-moduletitle="ATTR(action_bar_heading <&")">HTML(action_bar_section_heading <&")</h3>',
        '<p>HTML(action_bar_section_body <&")</p>',
        'href="URL(https://example.test/go?x="<&)" aria-label="ATTR(action_bar_section_button_text <&": action_bar_section_button_description <&")" target="ATTR(_blank)" data-moduletitle="ATTR(action_bar_heading <&")" data-itemtitle="ATTR(action_bar_section_heading <&")">HTML(action_bar_section_button_text <&")</a>',
    ]],
    ['call-out', 'fields', [
        'class="uams-module extra-padding call-outATTR( custom class alignwide) ATTR(bg-white) bg-image" id="ATTR(call-out-block-7)" aria-label="ATTR(call_out_heading <&")"',
        '<h2>HTML(call_out_heading <&")</h2>',
        '<p>POST(call_out_body <&")</p>',
    ]],
    ['content', 'fields', [
        'class="uams-module content-blockATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(content-block-7)" aria-label="ATTR(content_heading <&")"',
        '<span class="title">HTML(content_heading <&")</span>',
        '<div class="module-body">POST(content_content <&")</div>',
    ]],
    ['counter', 'fields', [
        'class="uams-module link-list counter-list link-list-layout-splitATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(link-list-block-7)" aria-label="ATTR(counter_list_heading <&")"',
        '<span class="title">HTML(counter_list_heading <&")</span>',
        '<p class="note">POST(counter_list_description <&")</p>',
        'data-unit-singular="ATTR(counter_list_section_unit <&")" data-unit-plural="ATTR(counter_list_section_units <&")" id="item-ATTR(link-list-block-7-row-1)"',
        '<h3 class="h5">HTML(counter_list_section_title <&")</h3>',
        '<span class="append">HTML(counter_list_section_units <&")</span>',
    ]],
    ['hero', 'fields', [
        'class="hero carousel ATTR(uams-hero-block custom class alignwide) slide multiple-slides" id="carousel-ATTR(hero-block-7)"',
        'alt="ATTR(hero_image_alt_text <&")"',
        '<h2>HTML(hero_heading <&")</h2>',
        '<p>POST(hero_body <&")</p>',
        'href="URL(https://example.test/go?x="<&)" aria-label="ATTR(hero_button_text <&": hero_button_description <&")" target="ATTR(_blank)" data-itemtitle="ATTR(hero_heading <&")">HTML(hero_button_text <&")</a>',
    ]],
    ['image-side-by-side', 'fields', [
        'class="uams-module no-padding side-by-side ATTR(uams-side-by-side-block custom class alignwide) image-on-ATTR(right) image-background-ATTR(top) ATTR(bg-white)" id="side-by-side-ATTR(CLASS(image-side-block-7))" aria-label="ATTR(side_heading <&")"',
        'aria-label="ATTR(Override <&)" role="img"',
        '<h2 class="h3">HTML(side_heading <&")</h2>',
        '<p>HTML(side_layout_link_text <&")</p>',
        '<a href="URL(https://example.test/go?x="<&)" aria-label="ATTR(List <&: List description)" data-moduletitle="ATTR(side_heading <&")">',
        '<a class="btn btn-primary" href="URL(https://example.test/go?x="<&)" aria-label="ATTR(CTA <&: CTA description)" target="ATTR(_blank)" data-moduletitle="ATTR(side_heading <&")">HTML(CTA <&)</a>',
    ]],
    ['livewhale', 'fields', [
        'class="uams-module link-list link-list-layout-split livewhaleATTR( custom class alignwide) ATTR(bg-white)" id="0" aria-label="ATTR(livewhale_heading <&")"',
        '<span class="title">HTML(livewhale_heading <&")</span>',
        'data-options="id=0&format=html"',
    ]],
    ['news', 'fields', [
        'news_title="ATTR(TEXT(news_title <&))"',
        'category="ATTR(TEXT(news_category <&))"',
        'advanced_cat="ATTR(TEXT(news_advanced_cat <&))"',
        'style="ATTR(bg-white alignwide)"',
        'news_position="ATTR(news_position <&")"',
    ]],
    ['section', 'fields', [
        'class="ATTR(uams-module section-block block-section alignfull custom class) ATTR(bg-white)" id="ATTR(uams-section-block-7)" aria-label="ATTR(section_heading <&")"',
        '<span class="title">HTML(section_heading <&")</span>',
    ]],
    ['iframe', 'fields', [
        'class="ATTR(uams-module uams-iframe custom class alignwide)" id="ATTR(uams-iframe-block-7)"',
        'src="URL(https://example.test/embed)"',
        'title="ATTR(iframe_title <&")"',
        'height:ATTR(410)px',
        'sandbox="ATTR(allow-forms)"',
    ]],
    ['link-list-2', 'fields', [
        'class="uams-module link-listATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(link-list-block-7)" aria-label="ATTR(link_list_heading <&")"',
        '<span class="title">HTML(link_list_heading <&")</span>',
        '<p class="note">HTML(link_list_description <&")</p>',
        'href="URL(https://example.test/go?x="<&)" target="ATTR(_blank)" aria-label="ATTR(link_list_section_title <&": link_list_section_description <&")">HTML(link_list_section_title <&")</a>',
        '<p>HTML(link_list_section_body <&")</p>',
    ]],
    ['link-list-2', 'toggle-link_list_icons', [
        'class="ATTR(link_list_section_icon <&") fa-stack-1x fa-inverse"',
    ]],
    ['post-category-tiles', 'fields', [
        'class="uams-module stacked-image-text post-category-tilesATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(stacked-image-text-block-7)" aria-label="ATTR(post_tiles_heading <&")"',
        '<span class="title">HTML(post_tiles_heading <&")</span>',
        'href="URL(category:71)" aria-label="Full list of ATTR(Category & <name>) stories" data-moduletitle="ATTR(post_tiles_heading <&")" data-categorytitle="ATTR(Category & <name>)">HTML(Category & <name>)</a>',
        '<p class="card-text">HTML(STRIPPED(',
        'aria-label="ATTR(post_tiles_section_post_button_text <&": Post <title> &)" data-moduletitle="ATTR(post_tiles_heading <&")" data-categorytitle="ATTR(Category & <name>)">HTML(post_tiles_section_post_button_text <&")</a>',
        '>HTML(post_tiles_section_category_button_text <&")</a>',
    ]],
    ['post-category-tile', 'fields', [
        'class="uams-module post-category-tileATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(post-category-tile-block-7)"',
        '<p>HTML(STRIPPED(',
        'aria-label="ATTR(post_tile_post_button_text <&": Post <title> &)"',
        'href="URL(category:71)" class="btn btn-outline-primary"',
    ]],
    ['overlay', 'fields', [
        'class="uams-module no-padding text-image-overlayATTR( custom class alignwide)" id="ATTR(CLASS(text-image-overlay-block-7))"',
        'item bg-image item-1 ATTR(auto)"',
    ]],
    ['gallery', 'gallery-3-none', [
        'class="uams-module gallery-blockATTR( custom class alignwide) ATTR(bg-white)" id="ATTR(uams-gallery-block-7)"',
        'data-target="#modal_0_ATTR(uams-gallery-block-7)"',
        'id="modal_0_ATTR(uams-gallery-block-7)"',
        '<p class="lead">HTML(gallery_more_text <&")</p>',
        '>HTML(gallery_more_button_text <&")</a>',
    ]],
    ['stacked', 'more', [
        '<p class="lead">HTML(stacked_more_text <&")</p>',
        'href="URL(https://example.test/go?x="<&)" class="btn btn-outline-primary" aria-label="ATTR(stacked_more_button_text <&": stacked_more_button_description <&")" target="ATTR(_blank)">HTML(stacked_more_button_text <&")</a>',
    ]],
    ['cta', 'fields', [
        'class="uams-module cta-bar ATTR( custom class alignwide) ATTR(horizontal) ATTR(bg-white)',
        '<h2>HTML(cta_bar_heading <&")</h2>',
        'href="URL(https://example.test/go?x="<&)" aria-label="ATTR(cta_bar_button_text <&": cta_bar_button_description <&")" class=" btn btn-primary btn-lg" target="ATTR(_blank)" data-moduletitle="ATTR(cta_bar_heading <&")">HTML(cta_bar_button_text <&")</a>',
    ]],
];

it('escapes editor-controlled values at every block sink', function (string $name, string $label, array $needles) use ($blockCasesByLabel): void {
    $actual = BlockTemplateScenario::render($blockCasesByLabel[$name][$label]);
    foreach ($needles as $needle) {
        Assert::assertStringContainsString($needle, $actual['html']);
    }
})->with(array_combine(array_map(static fn (array $case): string => $case[0].' / '.$case[1], $blockSinkCases), $blockSinkCases));

it('asserts escaping sinks for every registered block template and the three unregistered ones', function () use ($blockSinkCases, $blockCasesByName): void {
    $registrations = json_decode(file_get_contents(__DIR__.'/../Fixtures/page-builder-registrations.json'), true, flags: JSON_THROW_ON_ERROR);
    $registered = array_map(static fn (array $block): string => basename($block['render_template'], '.php'), $registrations['blocks']);
    sort($registered);
    $covered = array_values(array_unique(array_column($blockSinkCases, 0)));
    $unregistered = array_values(array_diff(array_keys($blockCasesByName), $registered));
    sort($unregistered);

    Assert::assertCount(15, $registered);
    Assert::assertSame([], array_values(array_diff($registered, $covered)), 'A registered block render template has no escaping sink assertions.');
    Assert::assertSame(['link-list-2', 'post-category-tile', 'post-category-tiles'], $unregistered);
    Assert::assertSame([], array_values(array_diff($unregistered, $covered)), 'An unregistered block template has no escaping sink assertions.');
});

it('keeps empty nested link targets in the printed false arm', function (string $name, string $repeater, string $urlKey) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    foreach ($case['fields'][$repeater] as &$row) {
        $row[$urlKey]['target'] = '';
    }

    unset($row);
    $actual = BlockTemplateScenario::render($case);
    $attribute = ' target="ATTR(_blank)"';
    $expected = str_replace($attribute, '', $case['expected']['html']);
    Assert::assertTrue($expected === $actual['html'], 'Empty nested target changed printed block markup.');
})->with([
    ['hero', 'hero', 'hero_button_url'],
    ['link-list-2', 'link_list_section', 'link_list_section_url'],
    ['stacked', 'stacked_section', 'stacked_section_button_url'],
]);

it('does not carry the previous row link into a row without one', function (string $name, string $repeater, string $urlKey) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $first = $case['fields'][$repeater][0];
    $second = $first;
    $second[$urlKey] = false;
    $case['fields'][$repeater] = [$first, $second];
    $actual = BlockTemplateScenario::render($case);
    Assert::assertSame(2, preg_match_all('/<a [^>]*stretched-link[^>]*>/', $actual['html'], $matches), 'Expected one anchor per row.');
    Assert::assertStringContainsString(' target=', $matches[0][0]);
    Assert::assertStringNotContainsString(' target=', $matches[0][1]);
    Assert::assertSame(1, preg_match('/href="(URL\(\))?"/', $matches[0][1]), 'The second row reused the first row link.');
})->with([
    ['link-list-2', 'link_list_section', 'link_list_section_url'],
    ['stacked', 'stacked_section', 'stacked_section_button_url'],
]);

it('renders an action bar with no rows without reading an undefined row count', function (mixed $rows) use ($blockBaseCases): void {
    $case = $blockBaseCases['action-bar'];
    $case['fields']['action_bar_section'] = $rows;
    $warnings = [];
    set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
        $warnings[] = $message;

        return true;
    });
    try {
        $actual = BlockTemplateScenario::render($case);
    } finally {
        restore_error_handler();
    }

    Assert::assertSame([], $warnings);
    Assert::assertStringContainsString(' count-3 ', $actual['html']);
})->with([[[]], [false]]);

it('treats a non-numeric caller id as the first module in the CTA block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['cta'];
    unset($case['variables']['block']);
    $case['variables']['id'] = 'abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('cta-bar-module-1', $actual['html']);
});

it('treats a non-numeric module index as the first module in the tiles block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tiles'];
    unset($case['variables']['block']);
    $case['variables']['i'] = 'abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('stacked-image-text-module-1', $actual['html']);
});

it('keeps a caller id over the block id in the tiles block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tiles'];
    $case['variables']['id'] = 'chosen';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('stacked-image-text-chosen', $actual['html']);
    Assert::assertStringNotContainsString('block-7', $actual['html']);
});

it('reads a non-numeric category term id as zero in the tiles block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tiles'];
    $case['fields']['post_tiles_section'][0]['post_tiles_section_category']['term_id'] = 'abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('category:0', $actual['html']);
    Assert::assertStringNotContainsString('category:abc', $actual['html']);
});

it('passes the strip-tags break flag as true in the tiles block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tiles'];
    $case['content'] = 'Short';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('STRIPPED(Short)1', $actual['html']);
});

it('prints only text region names in the CTA and tiles geo preview', function (string $name, string $geoKey, array $variables, bool $admin) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['fields'][$geoKey] = 'include';
    $case['fields'][$geoKey.'_region'] = ['AR', ['nested']];
    $case['variables'] = array_merge($case['variables'], $variables);
    $case['admin'] = $admin;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('HTML(Include) region(s): HTML(AR, )<hr>', $actual['html']);
})->with([
    ['cta', 'cta_bar_geo', ['is_preview' => true], false],
    ['post-category-tiles', 'post_tiles_geo', ['is_preview' => false], true],
]);

it('treats a non-numeric module index as the first module in the stacked and gallery blocks', function (string $name, string $prefix) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    unset($case['variables']['block']);
    $case['variables']['i'] = 'abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString($prefix.'module-1', $actual['html']);
})->with([['stacked', 'stacked-image-text-'], ['gallery', 'uams-gallery-']]);

it('keeps a caller id over the block id in the stacked and gallery blocks', function (string $name, string $prefix) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['variables']['id'] = 'chosen';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString($prefix.'chosen', $actual['html']);
    Assert::assertStringNotContainsString('block-7', $actual['html']);
})->with([['stacked', 'stacked-image-text-'], ['gallery', 'uams-gallery-']]);

it('prints only text region names in the stacked and gallery geo preview', function (string $name, string $geoKey) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['fields'][$geoKey] = 'include';
    $case['fields'][$geoKey.'_region'] = ['AR', ['nested']];
    $case['variables']['is_preview'] = true;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('HTML(Include) region(s): HTML(AR, )<hr>', $actual['html']);
})->with([['stacked', 'stacked_geo'], ['gallery', 'gallery_geo']]);

it('treats a non-numeric module index as the first module in the side-by-side block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    unset($case['variables']['block']);
    $case['variables']['i'] = 'abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('CLASS(image-side-module-1)', $actual['html']);
});

it('keeps a caller id over the block id in the side-by-side block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    $case['variables']['id'] = 'chosen';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('CLASS(image-side-chosen)', $actual['html']);
    Assert::assertStringNotContainsString('block-7', $actual['html']);
});

it('prints only text region names in the side-by-side geo preview', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    $case['fields']['side_image_geo'] = 'include';
    $case['fields']['side_image_geo_region'] = ['AR', ['nested']];
    $case['variables']['is_preview'] = true;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('HTML(Include) region(s): HTML(AR, )<hr>', $actual['html']);
});

it('reads a non-numeric side image id as zero in the side-by-side block', function (mixed $value) use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    $case['fields']['side_image'] = $value;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('sized:[0,576,324', $actual['html']);
})->with(['abc', false, null, ['nested']]);

it('skips link list rows that are not arrays in the side-by-side block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    $case['fields']['side_text_layout'] = 'link-list';
    $row = $case['fields']['side_link_list'][0];
    $case['fields']['side_link_list'] = [$row, 'text'];
    $actual = BlockTemplateScenario::render($case);
    $case['fields']['side_link_list'] = [$row, []];
    $expected = BlockTemplateScenario::render($case);
    Assert::assertTrue($expected['html'] === $actual['html'], 'A non-array link row rendered differently from an empty row.');
});

it('reads a multi-select crop of none as no crop in the gallery block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['gallery'];
    $case['fields']['gallery_crop'] = 'none';
    $expected = BlockTemplateScenario::render($case);
    $case['fields']['gallery_crop'] = ['none'];
    $actual = BlockTemplateScenario::render($case);
    Assert::assertTrue($expected['html'] === $actual['html'], 'A crop list of none rendered differently from the none string.');
});

it('keeps an empty CTA link target without adding text to the anchor', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['cta'];
    $case['fields']['cta_bar_button_url']['target'] = '';
    $actual = BlockTemplateScenario::render($case);
    $expected = str_replace(' target="ATTR(_blank)"', '', $case['expected']['html']);
    Assert::assertTrue($expected === $actual['html'], 'Empty CTA target changed the anchor.');
});

it('keeps a blank hero URL from a nonempty link group', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['hero'];
    $case['fields']['hero'][0]['hero_button_url']['url'] = '';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertSame(1, substr_count($actual['html'], 'href="URL()"'));
});

it('keeps an empty single-category image alternative in either image path', function (bool $resizer) use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tile'];
    $case['resizer'] = $resizer;
    $case['meta_alt'] = '';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('alt="ATTR()"', $actual['html']);
})->with([true, false]);

it('omits an absent quote speaker title while retaining the quotation', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['image-side-by-side']['layout-blockquote-citation'];
    $case['fields']['side_quote_speaker_title'] = false;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringNotContainsString('<br>', $actual['html']);
    Assert::assertStringContainsString('HTML('.$case['fields']['side_quote_speaker_name'].')', $actual['html']);
});

it('preserves partial CTA link groups and their observable escaping calls', function (array $group, array $prefix, bool $hasLink) use ($blockBaseCases): void {
    $case = $blockBaseCases['image-side-by-side'];
    $escapes = array_values(array_filter($case['expected']['calls'], static fn (array $call): bool => $call[0] === 'esc_attr'));
    Assert::assertSame([['esc_attr', '_blank'], ['esc_attr', 'CTA <&: CTA description'], ['esc_attr', $case['fields']['side_heading']]], array_slice($escapes, 0, 3));
    $case['fields']['side_cta'] = $group;
    $actual = BlockTemplateScenario::render($case);
    $expected = array_merge(array_map(static fn (string $value): array => ['esc_attr', $value], $prefix), array_slice($escapes, 3));
    $observed = array_values(array_filter($actual['calls'], static fn (array $call): bool => $call[0] === 'esc_attr'));
    Assert::assertTrue($expected === $observed, 'Partial CTA changed the actual attribute-escaping boundary.');
    Assert::assertSame($hasLink ? 1 : 0, substr_count($actual['html'], '<a class="btn btn-primary"'));
    Assert::assertStringContainsString('HTML(Partial CTA)', $actual['html']);
    if (! $hasLink) {
        $anchor = '<a class="btn btn-primary" href="URL(https://example.test/go?x="<&)" aria-label="ATTR(CTA <&: CTA description)" target="ATTR(_blank)" data-moduletitle="ATTR('.$case['fields']['side_heading'].')">';
        $expectedHtml = str_replace($anchor.'HTML(CTA <&)', 'HTML(Partial CTA)', $case['expected']['html'], $replaced);
        Assert::assertSame(1, $replaced);
        Assert::assertTrue($expectedHtml === $actual['html'], 'A partial CTA changed the saved complete markup.');
    }

    if ($hasLink) {
        Assert::assertStringContainsString('<a class="btn btn-primary" href="URL(https://example.test/partial)" data-moduletitle="ATTR('.$case['fields']['side_heading'].')">', $actual['html']);
    }
})->with([
    [['side_cta_text' => 'Partial CTA'], [], false],
    [['side_cta_text' => 'Partial CTA', 'side_cta_url' => ['url' => 'https://example.test/partial', 'target' => '']], ['side_heading <&"'], true],
    [['side_cta_text' => 'Partial CTA', 'side_cta_url' => ['url' => '', 'target' => '_blank']], ['_blank'], false],
]);

it('preserves explicitly supplied false and true news link flags', function (bool $link) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['news'][$link ? 'fields' : 'toggle-news_include_link'];
    $expected = $blockCasesByLabel['news'][$link ? 'toggle-news_include_link' : 'fields']['expected']['html'];
    $case['variables']['link'] = $link;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertTrue($expected === $actual['html'], 'A supplied news link flag was overwritten.');
    Assert::assertNotContains(['get_field', 'news_include_link', []], $actual['calls']);
})->with([false, true]);

it('removes each shortcode delimiter from news text fields', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['news'];
    $case['fields']['news_category'] = 'category[one]"tail';
    $case['fields']['news_advanced_cat'] = 'advanced[two]"tail';
    $case['fields']['news_title'] = 'Title[three]"tail';
    $actual = BlockTemplateScenario::render($case);
    foreach (['category="ATTR(TEXT(categoryonetail))"', 'advanced_cat="ATTR(TEXT(advancedtwotail))"', 'news_title="ATTR(TEXT(Titlethreetail))"'] as $attribute) {
        Assert::assertStringContainsString($attribute, $actual['html']);
    }
});

it('preserves news module caller index and anchor conversions', function (string $source) use ($blockBaseCases): void {
    $case = $blockBaseCases['news'];
    $module = ['acf_fc_layout' => 'modules_news_grid'] + $case['fields'];
    $index = $source === 'index' ? new TraceString('7', '[news-index-conversion]') : 0;
    if ($source === 'anchor') {
        $module['anchor_id'] = new TraceString('module-anchor', '[news-anchor-conversion]');
    }

    when('class_exists')->alias(static fn ($name) => $name === 'UAMS_Syndicate_News_Base' ? true : relay());
    when('get_stylesheet_directory')->justReturn(dirname(__DIR__, 2));

    $actual = BlockTemplateScenario::render($case, static fn () => uamswp_module($module, $index));
    Assert::assertStringContainsString(($source === 'index' ? '[news-index-conversion]' : '[news-anchor-conversion]').'SHORTCODE(', $actual['html']);
})->with(['index', 'anchor']);

it('renders the module with an empty-array index as the first module', function (string $name) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $layouts = ['news' => 'modules_news_grid', 'livewhale' => 'modules_uams_livewhale', 'overlay' => 'modules_text_overlay', 'hero' => 'modules_hero'];
    $module = ['acf_fc_layout' => $layouts[$name]] + $case['fields'];
    when('class_exists')->alias(static fn ($class) => $class === 'UAMS_Syndicate_News_Base' ? true : relay());
    when('get_stylesheet_directory')->justReturn(dirname(__DIR__, 2));
    $actual = BlockTemplateScenario::render($case, static fn () => uamswp_module($module, []));
    Assert::assertStringContainsString('Begin Module', $actual['html']);
    $markers = ['news' => 'id="ATTR(53)"])', 'livewhale' => 'HTML(livewhale_heading <&")</span>', 'overlay' => 'text-image-overlay', 'hero' => 'class="hero carousel'];
    Assert::assertStringContainsString($markers[$name], $actual['html']);
})->with(['news', 'livewhale', 'overlay', 'hero']);

it('treats a non-array block and region as empty in the content, livewhale, news, overlay and hero blocks', function (string $name, mixed $unexpected) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['variables']['geo'] = 'include';
    $empty = $case;
    $empty['variables']['block'] = [];
    $empty['variables']['geo_region'] = [];
    $case['variables']['block'] = $unexpected;
    $case['variables']['geo_region'] = $unexpected;

    Assert::assertSame(BlockTemplateScenario::render($empty)['html'], BlockTemplateScenario::render($case)['html'], 'A non-array value must render like an empty one: '.$name);
})->with(function () {
    foreach (['content', 'livewhale', 'news', 'overlay', 'hero'] as $name) {
        foreach (['false' => false, 'empty string' => '', 'null' => null, 'string' => 'text', 'number' => 7] as $label => $unexpected) {
            yield $name.' with '.$label => [$name, $unexpected];
        }
    }
});

it('keeps the caller id over the block id and treats a missing slide disable flag as enabled', function (string $name, string $expectedId) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['variables']['id'] = 8;
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString($expectedId, $actual['html']);
    Assert::assertStringNotContainsString('block-7', $actual['html']);
})->with([['overlay', 'text-image-overlay-8'], ['hero', 'carousel-ATTR(hero-8)']]);

it('renders hero slides whose disable flag is missing', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['hero'];
    $withFlag = BlockTemplateScenario::render($case);
    foreach ($case['fields']['hero'] as $index => $row) {
        unset($case['fields']['hero'][$index]['hero_disable']);
    }

    Assert::assertSame($withFlag['html'], BlockTemplateScenario::render($case)['html']);
});

it('prints only the text of each region in the editor preview of every region block', function (string $name) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['variables']['is_preview'] = true;
    $case['variables']['geo'] = 'include';
    $case['variables']['geo_region'] = [['nested']];

    Assert::assertStringContainsString('region(s): ', BlockTemplateScenario::render($case)['html']);
})->with(['content', 'livewhale', 'news', 'overlay', 'hero']);

it('releases an ephemeral fullscreen field before iframe markup', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['iframe'];
    $values = $case['fields'];
    $variables = $case['variables'];
    $body = static function () use ($values, $variables): void {
        when('get_field')->alias(static function ($key) use ($values) {
            if ($key === 'iframe_allow_fullscreen') {
                return new class
                {
                    public function __destruct()
                    {
                        echo '[fullscreen-release]';
                    }
                };
            }

            Assert::assertArrayHasKey($key, $values);

            return $values[$key];
        });
        (static function (array $variables): void {
            extract($variables, EXTR_SKIP);
            require dirname(__DIR__, 2).'/blocks/iframe.php';
        })($variables);
    };
    $actual = BlockTemplateScenario::render($case, $body);
    Assert::assertTrue('[fullscreen-release]'.$case['expected']['html'] === $actual['html'], 'Fullscreen field lifetime changed.');
});

it('escapes the same sinks in link-list-2 as in link-list for the same input', function (string $label) use ($blockTemplateCases): void {
    $sinks = static function (string $name) use ($blockTemplateCases, $label): array {
        $case = array_values(array_filter($blockTemplateCases, static fn (array $case): bool => $case['name'] === $name && $case['label'] === $label))[0];
        preg_match_all('/(?:ATTR|HTML|URL)\([^)]*\)/', BlockTemplateScenario::render($case)['html'], $matches);

        return array_values(array_unique($matches[0]));
    };
    $sinksLinkList2 = $sinks('link-list-2');
    expect($sinksLinkList2)->not->toBeEmpty();
    $sinksLinkList = $sinks('link-list');
    sort($sinksLinkList2);
    sort($sinksLinkList);
    expect($sinksLinkList2)->toBe($sinksLinkList);
})->with(['fields', 'preview', 'custom-anchor']);

it('escapes the icon class in link-list-2', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['link-list-2'];
    $case['fields']['link_list_icons'] = true;
    $html = BlockTemplateScenario::render($case)['html'];
    expect($html)->toContain('<span class="ATTR(link_list_section_icon <&") fa-stack-1x fa-inverse"></span>');
    $case['fields']['link_list_section'][0]['link_list_section_icon'] = '';
    expect(BlockTemplateScenario::render($case)['html'])->toContain('<span class="ATTR(fas fa-link) fa-stack-1x fa-inverse"></span>');
});

it('keeps a caller-supplied link-list-2 id when a block is also set', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['link-list-2'];
    $case['variables']['id'] = 'caller-id';
    expect(BlockTemplateScenario::render($case)['html'])->toContain('id="ATTR(link-list-caller-id)"');
});

it('counts a link-list-2 module index that is not an integer as its integer part', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['link-list-2']['no-block'];
    $case['variables']['i'] = 4.5;
    expect(BlockTemplateScenario::render($case)['html'])->toContain('id="ATTR(link-list-module-5)"');
});

it('prints non-text preview regions of link-list-2 as empty text', function () use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel['link-list-2']['preview'];
    $case['fields']['link_list_geo'] = 'include';
    $case['fields']['link_list_geo_region'] = ['AR', ['x'], 7];
    expect(BlockTemplateScenario::render($case)['html'])->toStartWith('HTML(Include) region(s): HTML(AR, , 7)<hr>');
});

it('keeps a caller-supplied id when a block is also set', function (string $name) use ($blockBaseCases): void {
    $case = $blockBaseCases[$name];
    $case['variables']['id'] = 'caller-id';
    expect(BlockTemplateScenario::render($case)['html'])->toContain('caller-id');
})->with(['action-bar', 'call-out', 'content', 'counter', 'link-list', 'post-category-tile', 'section']);

it('counts a module index that is not an integer as its integer part', function (string $name) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel[$name]['no-block'];
    $case['variables']['i'] = 4.5;
    expect(BlockTemplateScenario::render($case)['html'])->toMatch('/module-5(?![.\d])/');
})->with(['action-bar', 'call-out', 'content', 'counter', 'link-list', 'post-category-tile', 'section']);

it('prints non-text preview regions as empty text', function (string $name, string $prefix) use ($blockCasesByLabel): void {
    $case = $blockCasesByLabel[$name]['preview'];
    $case['admin'] = true;
    $case['fields'][$prefix.'_geo'] = 'include';
    $case['fields'][$prefix.'_geo_region'] = ['AR', ['x'], 7];
    expect(BlockTemplateScenario::render($case)['html'])->toContain('region(s): ')->toContain('AR, , 7');
})->with([
    ['action-bar', 'action_bar'],
    ['call-out', 'call_out'],
    ['link-list', 'link_list'],
    ['post-category-tile', 'post_tile'],
]);

it('reads a non-numeric category term id as zero in the tile block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tile'];
    $case['fields']['post_tile_category']['term_id'] = '71abc';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('href="URL(category:71)"', $actual['html']);
    Assert::assertStringNotContainsString('category:71abc', $actual['html']);
});

it('passes the strip-tags break flag as true in the tile block', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tile'];
    $case['content'] = 'Short';
    $actual = BlockTemplateScenario::render($case);
    Assert::assertStringContainsString('STRIPPED(Short)1', $actual['html']);
});

it('prints nothing for the tile excerpt when the link pattern cannot run', function () use ($blockBaseCases): void {
    $case = $blockBaseCases['post-category-tile'];
    $case['content'] = 'see https://example.test/'.str_repeat('a', 400);
    $actual = BlockTemplateScenario::render($case, static function () use ($case): void {
        $limit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '1');
        set_error_handler(static function (int $severity, string $message): never {
            throw new ErrorException($message, 0, $severity);
        });
        try {
            extract($case['variables'], EXTR_SKIP);
            require __DIR__.'/../../blocks/post-category-tile.php';
        } catch (ErrorException|TypeError) {
            echo '[type-error]';
        } finally {
            restore_error_handler();
            ini_set('pcre.backtrack_limit', (string) $limit);
        }
    });

    Assert::assertStringNotContainsString('[type-error]', $actual['html']);
    Assert::assertStringNotContainsString('STRIPPED(', $actual['html']);
});

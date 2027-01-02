<?php

declare(strict_types=1);

namespace Uams2020\Tests\Integration;

use Uams2020\Tests\Support\IntegrationTestCase;

require_once dirname(__DIR__, 2).'/lib/embeds.php';

/**
 * A Content block keeps the video frames of the listed hosts and nothing else
 * that `wp_kses_post()` removes (UAMS-Web/uams-2020#927).
 */
final class ContentBlockEmbedsTest extends IntegrationTestCase
{
    public function test_a_youtube_frame_keeps_its_title_size_fullscreen_and_lazy_loading_attributes(): void
    {
        $frame = '<iframe title="Tour of the clinic" width="560" height="315" src="https://www.youtube.com/embed/abc123" allow="accelerometer; encrypted-media" allowfullscreen loading="lazy" frameborder="0"></iframe>';

        $html = uamswp_kses_content('<p>Before</p>'.$frame.'<p>After</p>');

        $this->assertStringContainsString('src="https://www.youtube.com/embed/abc123"', $html);
        foreach (['title="Tour of the clinic"', 'width="560"', 'height="315"', 'allowfullscreen', 'loading="lazy"', 'allow="accelerometer; encrypted-media"'] as $kept) {
            $this->assertStringContainsString($kept, $html);
        }

        $this->assertStringContainsString('</iframe>', $html);
        $this->assertStringContainsString('<p>Before</p>', $html);
    }

    /** @dataProvider listedHosts */
    public function test_every_listed_host_keeps_its_frame(string $src): void
    {
        $this->assertStringContainsString('src="'.$src.'"', uamswp_kses_content('<iframe src="'.$src.'"></iframe>'));
    }

    public static function listedHosts(): array
    {
        return [
            'YouTube' => ['https://www.youtube.com/embed/abc'],
            'YouTube, privacy-enhanced' => ['https://www.youtube-nocookie.com/embed/abc'],
            'Vimeo' => ['https://player.vimeo.com/video/12345'],
        ];
    }

    /** @dataProvider refusedFrames */
    public function test_a_frame_outside_the_list_is_removed(string $frame): void
    {
        $html = uamswp_kses_content('<p>Text</p>'.$frame);

        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('<p>Text</p>', $html);
    }

    public static function refusedFrames(): array
    {
        return [
            'another host' => ['<iframe src="https://evil.test/embed"></iframe>'],
            'a host that only ends with a listed one' => ['<iframe src="https://evil-youtube.com/embed"></iframe>'],
            'a listed host inside a longer one' => ['<iframe src="https://www.youtube.com.evil.test/embed"></iframe>'],
            'a listed host as a user name' => ['<iframe src="https://www.youtube.com@evil.test/embed"></iframe>'],
            'a listed host in the path' => ['<iframe src="https://evil.test/www.youtube.com/embed"></iframe>'],
            'plain http' => ['<iframe src="http://www.youtube.com/embed/abc"></iframe>'],
            'a script address' => ['<iframe src="javascript:alert(1)"></iframe>'],
            'a data address' => ['<iframe src="data:text/html,<p>x</p>"></iframe>'],
            'no address' => ['<iframe title="Empty"></iframe>'],
            'an address with a listed host in srcdoc only' => ['<iframe srcdoc="<script>alert(1)</script>" src="https://evil.test/"></iframe>'],
            'an unclosed frame' => ['<iframe src="https://evil.test/embed">'],
        ];
    }

    public function test_scripts_and_event_attributes_are_still_removed(): void
    {
        $html = uamswp_kses_content('<p onclick="steal()">Text</p><script>alert(1)</script><iframe src="https://www.youtube.com/embed/abc" onload="steal()" srcdoc="hello"></iframe>');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('onload', $html);
        $this->assertStringNotContainsString('srcdoc', $html);
        $this->assertStringContainsString('src="https://www.youtube.com/embed/abc"', $html);
    }
}

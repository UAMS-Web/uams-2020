<?php

declare(strict_types=1);
/**
 * Video frames in editor text
 *
 * Keeps the video frames of a short list of hosts in the rich text a Content block prints, which `wp_kses_post()`
 * would remove, and gives the Content Security Policy the same list (UAMS-Web/uams-2020#927).
 */

/**
 * The hosts whose video frames an editor may embed in a Content block, each with the reason it is listed.
 *
 * One list serves two readers: `uamswp_kses_content()` keeps a frame only when its host is here, and the `frame-src`
 * directive of the Content Security Policy allows the same hosts, so a frame that is kept is also one the browser loads
 * (UAMS-Web/uams-2020#927). YouTube and Vimeo are the hosts of the video blocks WordPress embeds for the editor
 * (`core-embed/youtube` and `core-embed/vimeo` in `lib/misc.php`), and the only video hosts in the frames of the pages
 * saved for UAMS-Web/uams-operations#457. Add a host only with the reason an editor needs it.
 *
 * @return array<string, string> Host name (no scheme) mapped to the reason it is listed.
 */
function uamswp_embed_video_hosts(): array
{
    return [
        'www.youtube.com' => 'YouTube, the address its share and embed code gives',
        'www.youtube-nocookie.com' => 'YouTube in privacy-enhanced mode, the address its embed code gives when that option is on',
        'player.vimeo.com' => 'Vimeo, the address its embed code gives',
    ];
}

add_filter('wp_kses_allowed_html', 'uamswp_content_kses_tags', 10, 2);
/**
 * The tags and attributes of the `uamswp_content` context of `wp_kses()`: everything `wp_kses_post()` allows, and the
 * `<iframe>` attributes an embed code gives. `uamswp_kses_content()` then keeps only the frames of listed hosts.
 *
 * @param  mixed  $tags  The allowed tags so far.
 * @param  mixed  $context  The context `wp_kses_allowed_html()` was asked for.
 * @return mixed The tags for this context, or `$tags` for any other.
 */
function uamswp_content_kses_tags($tags, $context)
{
    if ($context !== 'uamswp_content') {
        return $tags;
    }

    $allowed = wp_kses_allowed_html('post');
    $allowed['iframe'] = [
        'src' => true,
        'title' => true,
        'width' => true,
        'height' => true,
        'allow' => true,
        'allowfullscreen' => true,
        'loading' => true,
        'frameborder' => true,
        'referrerpolicy' => true,
        'class' => true,
        'id' => true,
    ];

    return $allowed;
}

/**
 * Prints an editor's rich text as `wp_kses_post()` does, and keeps a video frame from a host in `uamswp_embed_video_hosts()`.
 *
 * `wp_kses_post()` removes every `<iframe>`, which hid the videos editors had embedded in Content blocks since theme
 * 1.6.1 (UAMS-Web/uams-2020#927). A frame stays only with an https `src` on a listed host, with no user name in the
 * address; the attributes it may carry are the ones an embed code gives. Every other frame, every script and every
 * event attribute is removed, as before.
 */
function uamswp_kses_content(string $html): string
{
    $hosts = array_keys(uamswp_embed_video_hosts());
    $clean = wp_kses($html, 'uamswp_content');

    // After `wp_kses()` every attribute is double-quoted, so each opening tag can be read with one pattern.
    return (string) preg_replace_callback('#<iframe\b[^>]*>#i', static function (array $tag) use ($hosts): string {
        if (preg_match('#\ssrc="([^"]*)"#i', $tag[0], $src) !== 1) {
            return '';
        }

        $url = wp_parse_url(str_starts_with($src[1], '//') ? 'https:'.html_entity_decode($src[1]) : html_entity_decode($src[1]));

        return is_array($url)
            && ($url['scheme'] ?? '') === 'https'
            && ! isset($url['user'])
            && in_array($url['host'] ?? '', $hosts, true)
            ? $tag[0]
            : '';
    }, $clean);
}

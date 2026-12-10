<?php

/** @var int|false $i Module index, set by uamswp_module() when this template is included as a module; an ACF block always has $block and an id, so the index is not read. */
/*
 *
 * UAMS Post Category Tile (Single)
 *
 */

$blockData = isset($block) ? uamswp_field_array($block) : [];
$moduleData = isset($module) ? uamswp_field_array($module) : [];

// Create id attribute allowing for custom "anchor" value.
if (empty($id)) {
    $id = '';
}
if (empty($id) && isset($block)) {
    $id = $blockData['id'] ?? null;
}
if (empty($id)) {
    $id = ! empty($moduleData['anchor_id']) ? sanitize_title_with_dashes(uamswp_field_text($moduleData['anchor_id'])) : 'module-'.((int) $i + 1);
}

$id = 'post-category-tile-'.uamswp_field_text($id);
if (! empty($blockData['anchor'])) {
    $id = uamswp_field_text($blockData['anchor']);
}

$className = '';
if (! empty($blockData['className'])) {
    // @pest-mutate-ignore: ConcatEqualToEqual
    $className .= ' '.uamswp_field_text($blockData['className']);
}
if (! empty($blockData['align'])) {
    $className .= ' align'.uamswp_field_text($blockData['align']);
}

// Load values.
if (empty($heading)) {
    $heading = get_field('post_tile_heading');
}
if (empty($hide_heading)) {
    $hide_heading = get_field('post_tile_hide_heading');
}
if (empty($background_color)) {
    $background_color = get_field('post_tile_background_color');
}
if (empty($geo)) {
    $geo = get_field('post_tile_geo');
}
if (empty($geo_region)) {
    $geo_region = get_field('post_tile_geo_region');
}

// The item's selected category.
if (empty($category)) {
    $category = get_field('post_tile_category');
}

// The selected category is a term object; read its fields as typed values.
$category_data = is_object($category) ? get_object_vars($category) : [];
$category_slug = uamswp_field_text($category_data['slug'] ?? null);
$category_name = uamswp_field_text($category_data['name'] ?? null);
$category_id = (int) uamswp_field_text($category_data['term_id'] ?? null);
$heading = uamswp_field_text($heading);
$background_color = uamswp_field_text($background_color);

// GEO Logic
$geo_display = false;
$geo_regions = uamswp_field_array($geo_region);
if (! isset($geo) || $geo_regions === []) {
    $geo_display = true;
} else {
    if ($geo == 'include') {
        if (is_in_region($geo_regions)) {
            $geo_display = true;
        }
    } elseif ($geo == 'exclude') {
        if (is_not_in_region($geo_regions)) {
            $geo_display = true;
        }
    }
}
if (is_admin() && ! empty($geo) && $geo_regions !== []) {
    $geo_display = true;
    echo esc_html(ucwords(uamswp_field_text($geo))).' region(s): '.esc_html(implode(', ', array_map(uamswp_field_text(...), $geo_regions))).'<hr>';
}
if ($geo_display) {

    $args = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'category_name' => $category_slug,
        'posts_per_page' => 1,
    ];

    $arr_posts = new WP_Query($args);

    if ($arr_posts->have_posts()) {
        while ($arr_posts->have_posts()) {
            $arr_posts->the_post();

            // Load values.
            $image = get_post_thumbnail_id();
            $alt_text = uamswp_field_text(get_post_meta((int) $image, '_wp_attachment_image_alt', true));
            if (empty($post_button_text)) {
                $post_button_text = uamswp_field_text(get_field('post_tile_post_button_text')) ?: 'Read the Story';
            }
            if (empty($cat_button_text)) {
                $cat_button_text = uamswp_field_text(get_field('post_tile_category_button_text')) ?: 'View '.$category_name.' Archive';
            }

            // if ( ! has_excerpt() ) {
            //     $content = wp_trim_words(wp_strip_all_tags( get_the_content(), 40 )) ;
            //     $regex = "@(https?://([-\w\.]+[-\w])+(:\d+)?(/([\w/_\.#-]*(\?\S+)?[^\.\s])?)?)@";
            //     echo preg_replace($regex, ' ', $content);
            // } else {
            //     $content = get_the_excerpt();
            // }

            ?>

<section class="uams-module post-category-tile<?php echo esc_attr($className); ?> <?php echo esc_attr($background_color); ?>" id="<?php echo esc_attr($id); ?>" aria-label="<?php echo esc_attr($heading); ?>">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12<?php echo $hide_heading ? ' sr-only' : ''; ?>">
                <h2 class="module-title"><span class="title"><?php echo esc_html($heading); ?></span></h2>
            </div>
            <div class="col-12">                
                <div class="inner-container">
                <?php if ($image) { ?>
                    <div class="image-container">
                        <picture>
                        <?php if (function_exists('bis_get_attachment_image')) { ?>      
                            <!-- 1:1 Aspect Ratio -->
                            <source 
                                media="(min-width: 1921px)" 
                                srcset="<?php echo image_sizer($image, 496, 496, 'center', 'center', 'aspect-1-1'); ?>">
                            <source 
                                media="(min-width: 1500px)" 
                                srcset="<?php echo image_sizer($image, 453, 453, 'center', 'center', 'aspect-1-1'); ?>">
                            <source 
                                media="(min-width: 1200px)" 
                                srcset="<?php echo image_sizer($image, 348, 348, 'center', 'center', 'thumbnail'); ?>">
                            <source 
                                media="(min-width: 992px)" 
                                srcset="<?php echo image_sizer($image, 273, 273, 'center', 'center', 'thumbnail'); ?>">
                            <source 
                                media="(min-width: 768px)" 
                                srcset="<?php echo image_sizer($image, 221, 221, 'center', 'center', 'thumbnail'); ?>">
                            <source 
                                media="(min-width: 576px)" 
                                srcset="<?php echo image_sizer($image, 173, 173, 'center', 'center', 'thumbnail'); ?>">
                            <source 
                                media="(min-width: 1px)" 
                                srcset="<?php echo image_sizer($image, 497, 497, 'center', 'center', 'aspect-1-1'); ?>">
                            <!-- Fallback -->
                            <img src="<?php echo image_sizer($image, 496, 496, 'center', 'center', 'aspect-1-1'); ?>" alt="<?php echo esc_attr($alt_text); ?>" />
                            <?php } else { ?>
                            <!-- Fallback -->
                            <img src="<?php echo wp_get_attachment_image_url($image, 'aspect-16-9'); ?>" alt="<?php echo esc_attr($alt_text); ?>" />
                            <?php } // endif?>
                        </picture>
                    </div>
                    <?php } // endif $image?>
                    <div class="text-container">
                        <h3><?php the_title(); ?></h3>
                        <p><?php
                                     if (! has_excerpt()) {
                                         $content = wp_trim_words(wp_strip_all_tags(get_the_content(), true));
                                         $regex = "@(https?://([-\w\.]+[-\w])+(:\d+)?(/([\w/_\.#-]*(\?\S+)?[^\.\s])?)?)@";
                                         echo esc_html(mb_strimwidth((string) preg_replace($regex, ' ', $content), 0, 176, ' ...'));
                                         // echo wp_trim_words((preg_replace($regex, ' ', $content)), 25, ' ...'); // Option for words, instead of characters
                                     } else {
                                         echo wp_kses_post(mb_strimwidth(get_the_excerpt(), 0, 176, ' ...'));
                                         // echo wp_trim_words(get_the_excerpt(), 25, ' ...');  // Words instead of character
                                     }?></p>
                        <div class="cta-container">
                            <a href="<?php the_permalink(); ?>" class="btn btn-primary" aria-label="<?php echo esc_attr(uamswp_label_in_name(uamswp_field_text($post_button_text), get_the_title())); ?>" data-moduletitle="<?php echo esc_attr($heading); ?>" data-categorytitle="<?php echo esc_attr($category_name); ?>"><?php echo esc_html(uamswp_field_text($post_button_text)); ?></a>
                            <a href="<?php echo esc_url(get_category_link($category_id)); ?>" class="btn btn-outline-primary" aria-label="<?php echo esc_attr(uamswp_label_in_name(uamswp_field_text($cat_button_text), 'Full list of '.uamswp_field_text($category_name).' stories')); ?>" data-moduletitle="<?php echo esc_attr($heading); ?>"  data-categorytitle="<?php echo esc_attr($category_name); ?>"><?php echo esc_html(uamswp_field_text($cat_button_text)); ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php }
        }
}?>
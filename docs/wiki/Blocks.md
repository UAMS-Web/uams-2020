# Blocks

<!-- cspell:ignore lightbox livewhale uams uamswp -->

The theme registers its blocks through Advanced Custom Fields PRO, so they exist only while that plugin is active. Every block has the `uams` keyword: type `uams` in the block inserter to list them all. Each block accepts an HTML anchor.

## The blocks

| Block | Name | Inserter category | What it is for |
| --- | --- | --- | --- |
| UAMS Action Bar | `acf/action-bar` | Text | A bar of links |
| UAMS Call-Out | `acf/call-out` | Text | Highlighted call-out text |
| UAMS CTA Bar | `acf/cta` | Text | A call-to-action bar with a button |
| UAMS Hero | `acf/hero` | Text | A hero image or slideshow |
| UAMS Link List | `acf/link-list` | Text | A list of linked tiles |
| UAMS News | `acf/uams-news` | Text | Syndicated UAMS news; see below |
| UAMS Text & Image Overlay | `acf/text-overlay` | Text | Text and a button on top of an image |
| UAMS Side-by-Side Image & Text | `acf/image-side` | Text | An image on one side and text on the other |
| UAMS Stacked Image & Text | `acf/text-stacked` | Text | An image stacked above text |
| UAMS LiveWhale Calendar | `acf/livewhale-calendar` | Text | A LiveWhale calendar widget |
| UAMS Gallery | `acf/uams-gallery` | Text | An image gallery with a lightbox |
| UAMS Counter List | `acf/counter-list` | Text | A list of counters |
| UAMS Section | `acf/uams-section` | Text | A section that holds other blocks; see below |
| UAMS iFrame | `acf/uams-iframe` | Embeds | An external page in an iframe; administrators only, see below |
| UAMS Content Block | `acf/uams-content` | Not in the inserter | Deprecated; see below |

The inserter category **Text** is WordPress's `common` category.

## When a block is available

- **Core blocks added in WordPress 6.9, 7.0 and 7.1**, such as Accordion, Tabs and Breadcrumbs, are not in the inserter. A page that already uses one still shows it.
- **UAMS News** is registered only while the UAMS news syndication plugin is active. Without it the block is not in the inserter.
- **UAMS Section** holds headings, paragraphs, embeds, lists, quotes, images, shortcodes, tables, files, and Gravity Forms and Formidable forms. Administrators can also place **UAMS iFrame** inside it.
- **UAMS iFrame** takes an `https://` address only, and when the site sets an approved host list (the `uamswp_iframe_allowed_hosts` filter), only an address on that list. Only administrators can insert it or see its fields; another editor opening a page that already holds one sees the preview and no fields. An address that fails the check shows a placeholder in the editor, and nothing on the published page.
- **On a page using the Marketing Landing Page template**, the inserter offers a shorter list: UAMS Hero and UAMS Counter List are left out, and the core blocks are offered only inside a **UAMS Section**.
- **UAMS Content Block** is deprecated in favor of **UAMS Section**. It is hidden from the inserter, and pages that already use it still show and edit it.

## Email addresses and phone numbers in plain text

Type an email address or phone number as plain text, such as `Write to info@uams.edu or call 501-686-6080, ext. 123`. It becomes a link on the page: a `mailto:` link for an address and a `tel:` link for a number. Do not type HTML for the link: the field shows it as text. The field keeps what was typed, and only that counts against its character limit.

It works in the body text of **UAMS Action Bar**, **UAMS Side-by-Side Image & Text** and **UAMS Stacked Image & Text** cards, and in the description and item text of **UAMS Link List** and the description of **UAMS Stacked Image & Text**. The same layouts in a Modules page work the same way. **UAMS Call-Out**, **UAMS Content Block**, **UAMS CTA Bar**, **UAMS Hero**, **UAMS Counter List** and **UAMS Text & Image Overlay** take HTML in their text, so a link can be added there the usual way.

| Typed | Link |
| --- | --- |
| `info@uams.edu` | `mailto:info@uams.edu` |
| `501-686-6080`, `501.686.6080`, `(501) 686-6080` | `tel:+15016866080` |
| `1-800-942-8267`, `+1 800-942-8267` | `tel:+18009428267` |
| `501-686-6080, ext. 123`, `501-686-6080 x123` | `tel:+15016866080;ext=123` |

- **Not linked:** a number without separators (`5016866080`) or with spaces alone (`501 686 6080`), a number that is part of a longer one or follows `$` or `#`, and anything inside a web address. Years, dates, amounts, ZIP codes and grant numbers do not have the shape of a phone number.
- **Fax numbers are not linked.** A number is a fax number when `fax` or `facsimile` follows it, or when it is the nearest label before it in the same sentence. In `Phone: 501-686-6080 Fax: 501-686-6081`, only the first is linked.
- **An ID typed exactly like a phone number is linked.** Put `#` right before it to prevent that.
- **Cards that are one link.** In **UAMS Stacked Image & Text** and **UAMS Link List**, where one link covers the whole card, the links in the text sit above it, so they can be followed.
- **Headings, quotes, speaker names and button text** are not linked.

## Hiding a block

The block editor's control for hiding a block is turned off for every block, whether it comes from WordPress, from this theme or from a plugin. The toolbar button (an eye), the **Hide** entry in a block's options menu and its keyboard shortcut are not offered. The setting is `blockVisibility.allowEditing` in `theme.json`, which WordPress reads from version 7.1; an install on an older version still offers the control.

- **Content that should not show:** remove the block, or keep the page as a draft. A hidden block stays in the page and is easy to forget.
- **A block hidden before the control was turned off** still prints nothing for visitors, whether it was hidden everywhere or on some screen sizes. The editor offers no way to show it again. A block hidden everywhere does not appear in the editing area; it is listed in List View with a crossed-out eye, and selecting it there shows a "Block is hidden" note in the block sidebar, where it can still be deleted. To show one, a developer has to change the block's stored setting; or copy its content into a new block and delete the old one.

## Picture styles, filters and shadows

The block editor's choices for making a picture look different are turned off:

- **Image styles:** the Image block offers no **Default** or **Rounded** style, so a picture cannot be cropped to an oval or circle.
- **Duotone filters:** no **Filters** panel, so a picture cannot be recolored in two colors.
- **Shadows:** no **Shadow** control on any block, so a drop shadow cannot be added.

A picture that already uses one keeps it for visitors: the rounded class, the duotone filter and the shadow are saved in the page and are still printed. In the editor, a saved duotone filter shows the picture in its original colors, and the choice cannot be changed or removed there. The shadow and duotone choices are `theme.json` settings that WordPress reads from 7.1; the style choices come from `assets/js/editor.js`.

## The same layouts as modules

A page using the **Modules** [page template](Page-templates.md) is built from the **UAMS Modules** field rather than from blocks. Its layouts match most of the blocks above: Content, Action Bar, Call-Out, Call-to-Action (CTA) Bar, Hero, Link List, UAMS News, Text & Image Overlay, Post Category Tile (Single and Double), Side-by-side Image & Text, Stacked Image & Text, LiveWhale Calendar, Gallery and Section. See [Building a page](Building-a-page.md).

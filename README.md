# Polente DE WordPress Theme

A modernist editorial, fast, and accessible block theme for polente.de (release 2.0.0).

## Description

This block theme targets WordPress 7.0 and later (tested up to 7.1, requires 7.0+, PHP 8.3+). It pairs high-contrast Gallery Slate (`#16182C`) and Editorial Crimson (`#BA081B`) tokens with crisp borders, card surfaces, and pure-CSS water-fill button interactions. JavaScript is limited to the optional light and dark mode toggle.

## Features

* Block theme compatible with the Site Editor (`theme.json` schema `wp/7.1`).
* 12-column responsive layout above `1024px` pairing an 8-column editorial feed (`2fr`) with a 4-column card-based sidebar (`1fr`), stacking cleanly below `1024px`.
* Sticky masthead header with brand monogram badge and animated crimson underline sweeps on navigation links.
* Dual-layer CSS water-fill wave hover animation on buttons, read-more links, search submit buttons, pagination buttons, comment submit buttons, and the theme toggle.
* Editorial post cards with subtle hover lift, offset shadow, title underline sweep, and featured image zoom.
* Pure-CSS scroll-driven reading progress bar on single articles (`@supports (animation-timeline: scroll())`).
* Single-column page templates (`Page`, `Page No Title`, `404`) plus an optional `Page with Sidebar` custom template.
* Light and dark mode following the OS preference, with a persistent toggle in every header.

## Typography

* Uses **Schibsted Grotesk** for headings and **Atkinson Hyperlegible** for body text, self-hosted as WOFF2 files in `src/assets/fonts/` and registered via `theme.json`.
* Preloads critical latin body (`atkinson-hyperlegible-latin-400-normal.woff2`) and heading (`schibsted-grotesk-latin-700-normal.woff2`) fonts in `<head>` with zero third-party requests.
* System font presets (`System Sans`, `System Mono`) remain available in the Site Editor.

## Color Modes

* The OS setting (`prefers-color-scheme`) is the default. This works without JavaScript.
* The header toggle stores the choice in `localStorage` and sets `data-theme="light|dark"` on `<html>`.
* Picking the mode that matches the OS clears the stored choice. The site follows the OS again.
* The script runs inline at the top of `<head>`, so there is no flash of the wrong mode.
* The toggle is a real `<button>` with `aria-pressed` and a "Dunkelmodus" label. It stays hidden without JavaScript.
* Dark values live in `src/color-modes.css`. They override both WordPress palette variables and semantic theme custom properties.
* Loaded on the front end only. The editor keeps the light palette, so swatches match what you pick.

## WordPress 7.0+ Support

* `theme.json` schema uses `https://schemas.wp.org/wp/7.1/theme.json` (`version: 3`).
* Customizable mobile menu via the `navigation-overlay` template part, pre-wired into every header.
* `textIndent` typography setting set to `subsequent`, so editors can opt paragraphs into the text-indent control.
* Styling and a localised `Startseite` label for the core Breadcrumbs block (`core/breadcrumbs`), with `aria-label="Brotkrümelnavigation"`.
* Core Time to Read block (`core/post-time-to-read`) integrated into post cards and article headers with `tabular-nums`.

## Requirements and Security

* WordPress 7.0 or later. Run core 7.1.2 or later. It fixes an unauthenticated LFI to RCE in page template resolution (CVE-2026-87902).
* Minimum PHP version: 8.3 (WordPress recommended version). PHP 8.5 is the reference version for linting and static analysis.
* JSON-LD output uses `JSON_HEX_TAG`, so no field can close the `<script>` element.
* `og:url` is built from the parsed request path. Raw query strings are not reflected.
* Search term highlighting splits markup on HTML tags so only plain text segments are wrapped in `<mark>`.
* `[blogroll]` shortcode only accepts data attributes. Markup wrappers and classes are fixed.
* Landmark `aria-label` attributes are set through the core HTML API (`WP_HTML_Tag_Processor`), not regex.

## Accessibility (WCAG 2.2 AA)

* High-contrast Gallery Slate (`#16182C`), Editorial Crimson (`#BA081B` light / `#FFB3AD` dark), and muted ink (`#46464D` light / `#C7C5CD` dark) tokens.
* Body text uses `Atkinson Hyperlegible` at `font-weight: 400` and `line-height: 1.6` for legibility.
* `scroll-padding-top: 5.5rem` prevents the sticky header from obscuring focused elements (WCAG 2.4.11).
* Visible focus outlines via `:focus-visible` and `forced-colors` (Windows High Contrast) rules.
* Minimum `44px` touch targets on buttons, pagination numbers, tag chips, theme toggle, and blogroll feed links.
* Skip-to-content link in every header template part, with zero nested `<header>` or `<footer>` landmarks.
* `prefers-reduced-motion` disables CSS wave and lift animations while keeping clear solid hover colors.
* Semantic landmarks: `<header>`, `<main id="content">`, `<aside aria-label="Seitenleiste">`, `<footer>`, `<nav aria-label="…">`.

## SEO and Performance

* `<meta name="description">` generated from excerpt, content, term description, author bio, search query, or tagline.
* Open Graph and Twitter Card tags with image dimensions, alt text, `article:published_time`, `article:modified_time`, `article:section`, and `article:tag`.
* JSON-LD structured data: `WebSite` with `SearchAction`, `BlogPosting` (with `wordCount`, `timeRequired`, `articleSection`, `keywords`, `publisher`), `BreadcrumbList`, `CollectionPage`, `ProfilePage`, and `SearchResultsPage`.
* `noindex, follow` applied to search result pages via `wp_robots`.
* Pagination-safe `rel="canonical"` for archives, author, post-type archive, and front page.
* Above-the-fold first post card renders immediately without fade delay; off-screen comments and footer use `content-visibility: auto`.
* `loading="lazy"` and `decoding="async"` enforced on attachment images unless `fetchpriority="high"`.

## Installation

1. Run `npm install` to install the build dependencies.
2. Run `npm run build` to create a distributable zip file in the `build` directory.
3. Upload the generated `polente-de.zip` file through the WordPress admin area under "Appearance" > "Themes" > "Add New".
4. Activate the theme.

## Customization

You can customize the theme's colors, fonts, and layout directly in the Site Editor (Appearance > Editor).

<?php
/**
 * Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Polente DE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'polentede_setup' ) ) :
	function polentede_setup() {
		load_theme_textdomain( 'polentede', get_template_directory() . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
	}
endif;
add_action( 'after_setup_theme', 'polentede_setup' );

/**
 * Register block patterns.
 */
function polentede_register_block_patterns() {
	register_block_pattern_category(
		'polentede',
		array( 'label' => __( 'Polente DE', 'polentede' ) )
	);
}
add_action( 'init', 'polentede_register_block_patterns' );

/**
 * Enqueue front-end styles with cache-busting.
 */
function polentede_enqueue_styles() {
	$theme_version = wp_get_theme( get_template() )->get( 'Version' );
	wp_enqueue_style(
		'polentede-style',
		get_template_directory_uri() . '/style.min.css',
		array(),
		$theme_version
	);
	// Front end only. The editor keeps the light palette so swatches match.
	wp_enqueue_style(
		'polentede-color-modes',
		get_template_directory_uri() . '/color-modes.min.css',
		array( 'polentede-style' ),
		$theme_version
	);
}
add_action( 'wp_enqueue_scripts', 'polentede_enqueue_styles' );

// Fonts are self-hosted via theme.json (fontFace) so there is no render-blocking
// external font stylesheet or third-party connection.

/**
 * Preload critical self-hosted WOFF2 fonts (body normal + heading bold) to
 * minimize layout shift and speed up Largest Contentful Paint.
 */
function polentede_preload_fonts() {
	$fonts = array(
		'/assets/fonts/atkinson-hyperlegible-latin-400-normal.woff2',
		'/assets/fonts/schibsted-grotesk-latin-700-normal.woff2',
	);
	foreach ( $fonts as $font_path ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . $font_path )
		);
	}
}
add_action( 'wp_head', 'polentede_preload_fonts', 1 );

/**
 * Light/dark mode switch.
 *
 * Printed inline at the top of <head> so a stored choice is applied before
 * first paint (no flash). Without JS the OS preference still applies through
 * CSS, and the toggle button stays hidden.
 *
 * Choosing the mode that matches the OS clears the stored value, so the site
 * follows the OS again from then on.
 */
function polentede_color_mode_script() {
	$script = <<<'JS'
(function () {
	var key = 'polentede-theme';
	var root = document.documentElement;
	var media = window.matchMedia('(prefers-color-scheme: dark)');

	function read() {
		try { return localStorage.getItem(key); } catch (e) { return null; }
	}
	function store(value) {
		try {
			if (value) { localStorage.setItem(key, value); } else { localStorage.removeItem(key); }
		} catch (e) {}
	}
	function apply(value) {
		if (value) { root.setAttribute('data-theme', value); } else { root.removeAttribute('data-theme'); }
	}
	function isDark() {
		var value = root.getAttribute('data-theme');
		return value ? value === 'dark' : media.matches;
	}
	function sync() {
		var pressed = String(isDark());
		document.querySelectorAll('.polentede-theme-toggle').forEach(function (button) {
			button.hidden = false;
			button.setAttribute('aria-pressed', pressed);
		});
	}

	var stored = read();
	if (stored === 'light' || stored === 'dark') {
		apply(stored);
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest && event.target.closest('.polentede-theme-toggle');
		if (!button) {
			return;
		}
		var next = isDark() ? 'light' : 'dark';
		if ((next === 'dark') === media.matches) {
			store(null);
			apply(null);
		} else {
			store(next);
			apply(next);
		}
		sync();
	});
	document.addEventListener('DOMContentLoaded', sync);
	media.addEventListener('change', sync);
})();
JS;
	wp_print_inline_script_tag( $script, array( 'id' => 'polentede-color-mode' ) );
}
add_action( 'wp_head', 'polentede_color_mode_script', 0 );

/**
 * Build the Agentic Resource Discovery (ARD) v0.9 manifest payload.
 *
 * @return array<string, mixed>
 */
function polentede_ard_manifest_data() {
	$site_name = trim( wp_strip_all_tags( html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	if ( '' === $site_name ) {
		$site_name = 'Website';
	}

	$home_url = home_url( '/' );
	$raw_host = strtolower( (string) wp_parse_url( $home_url, PHP_URL_HOST ) );
	$host     = preg_replace( '/[^a-z0-9.-]/', '', $raw_host );
	if ( ! is_string( $host ) || '' === $host ) {
		$host = 'localhost';
	}

	return array(
		'specVersion' => '0.9',
		'host'        => array(
			'displayName'      => $site_name,
			'identifier'       => $home_url,
			'documentationUrl' => $home_url,
		),
		'entries'     => array(
			array(
				'identifier'            => sprintf( 'urn:air:%s:rest-api', $host ),
				'displayName'           => sprintf( '%s WordPress REST API', $site_name ),
				'type'                  => 'application/json',
				'url'                   => rest_url(),
				'description'           => 'Read-only WordPress REST API exposing posts, pages, categories, and tags.',
				'representativeQueries' => array(
					sprintf( 'List recent blog posts on %s', $host ),
					sprintf( 'Fetch categories and tags from %s', $site_name ),
					'Search articles via the WordPress REST API',
				),
			),
			array(
				'identifier'            => sprintf( 'urn:air:%s:rss-feed', $host ),
				'displayName'           => sprintf( '%s RSS Feed', $site_name ),
				'type'                  => 'application/rss+xml',
				'url'                   => get_bloginfo( 'rss2_url' ),
				'description'           => 'RSS 2.0 syndication feed of the latest published articles.',
				'representativeQueries' => array(
					sprintf( 'Get the latest articles from %s RSS feed', $host ),
					sprintf( 'Subscribe to new posts on %s', $site_name ),
				),
			),
		),
	);
}

/**
 * Serve the ARD manifest directly at /.well-known/ai-catalog.json and /.well-known/ard.json
 * before WordPress runs the main query and renders a 404 HTML page.
 */
function polentede_serve_ard_manifest() {
	if ( empty( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
	if ( 'GET' !== $method && 'HEAD' !== $method ) {
		return;
	}

	$request_path = (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
	$catalog_path = (string) wp_parse_url( home_url( '/.well-known/ai-catalog.json' ), PHP_URL_PATH );
	$ard_path     = (string) wp_parse_url( home_url( '/.well-known/ard.json' ), PHP_URL_PATH );

	if ( $request_path !== $catalog_path && $request_path !== $ard_path ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: application/ai-catalog+json; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Content-Type-Options: nosniff' );

	if ( 'GET' === $method ) {
		echo wp_json_encode( polentede_ard_manifest_data(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
	exit;
}
add_action( 'init', 'polentede_serve_ard_manifest', 1 );

/**
 * Advertise the ARD AI Catalog endpoint in the document head.
 */
function polentede_ard_link_tag() {
	printf(
		'<link rel="ai-catalog" type="application/ai-catalog+json" href="%s">' . "\n",
		esc_url( home_url( '/.well-known/ai-catalog.json' ) )
	);
}
add_action( 'wp_head', 'polentede_ard_link_tag', 2 );

/**
 * Enqueue editor styles so the block editor matches the front end.
 */
function polentede_editor_assets() {
	add_editor_style( 'style.min.css' );
}
add_action( 'after_setup_theme', 'polentede_editor_assets' );

/**
 * Build a clean plain-text meta description for the current view.
 */
function polentede_get_meta_description() {
	$description = '';

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$excerpt     = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			$description = wp_trim_words( $excerpt, 30, '…' );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->description ) ) {
			$description = wp_strip_all_tags( $term->description );
		} else {
			$description = sprintf(
				/* translators: %s: archive title */
				__( 'Beiträge in %s.', 'polentede' ),
				single_term_title( '', false )
			);
		}
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author && ! empty( $author->description ) ) {
			$description = wp_strip_all_tags( $author->description );
		}
	} elseif ( is_search() ) {
		$description = sprintf(
			/* translators: %s: search query */
			__( 'Suchergebnisse für „%s“.', 'polentede' ),
			get_search_query()
		);
	}

	if ( '' === $description ) {
		$description = get_bloginfo( 'description', 'display' );
	}

	return trim( (string) ( preg_replace( '/\s+/u', ' ', (string) $description ) ?? '' ) );
}

/**
 * Output a meta description suitable for SEO.
 *
 * Singular: post excerpt or trimmed content.
 * Front/blog: site description (tagline).
 * Archives: term/author description if present, otherwise a generated label.
 */
function polentede_meta_description() {
	$description = polentede_get_meta_description();

	if ( '' !== $description ) {
		printf(
			'<meta name="description" content="%s">' . "\n",
			esc_attr( wp_html_excerpt( $description, 160, '…' ) )
		);
	}
}
add_action( 'wp_head', 'polentede_meta_description', 1 );

/**
 * Output Open Graph and Twitter Card tags for richer social previews.
 */
function polentede_social_meta() {
	$site_name = get_bloginfo( 'name' );
	$locale    = get_locale();
	$type      = is_singular( 'post' ) ? 'article' : 'website';
	$title     = wp_get_document_title();
	// Build the URL from the parsed request path, not the raw REQUEST_URI, so
	// arbitrary query strings are not reflected into og:url.
	global $wp;
	$url         = is_singular() ? get_permalink() : home_url( user_trailingslashit( $wp?->request ?? '' ) );
	$description = polentede_get_meta_description();

	$image        = '';
	$image_width  = 0;
	$image_height = 0;
	$image_alt    = '';
	$image_id     = 0;

	if ( is_singular() && has_post_thumbnail() ) {
		$image_id = (int) get_post_thumbnail_id();
	} elseif ( has_custom_logo() ) {
		$image_id = (int) get_theme_mod( 'custom_logo' );
	}

	if ( $image_id > 0 ) {
		$src = wp_get_attachment_image_src( $image_id, is_singular() ? 'large' : 'full' );
		if ( $src ) {
			$image        = (string) $src[0];
			$image_width  = (int) $src[1];
			$image_height = (int) $src[2];
		}
		$image_alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
		if ( '' === $image_alt ) {
			$image_alt = is_singular() ? get_the_title() : $site_name;
		}
	}

	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( $locale ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";

	if ( '' !== $description ) {
		echo '<meta property="og:description" content="' . esc_attr( wp_html_excerpt( $description, 200, '…' ) ) . '">' . "\n";
	}
	if ( '' !== $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		if ( $image_width > 0 && $image_height > 0 ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $image_width ) . '">' . "\n";
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $image_height ) . '">' . "\n";
		}
		if ( '' !== $image_alt ) {
			echo '<meta property="og:image:alt" content="' . esc_attr( $image_alt ) . '">' . "\n";
		}
	}

	echo '<meta name="twitter:card" content="' . ( '' !== $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $description ) {
		echo '<meta name="twitter:description" content="' . esc_attr( wp_html_excerpt( $description, 200, '…' ) ) . '">' . "\n";
	}
	if ( '' !== $image ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
	}

	if ( is_singular( 'post' ) ) {
		$published = get_the_date( DATE_W3C );
		$modified  = get_the_modified_date( DATE_W3C );
		echo '<meta property="article:published_time" content="' . esc_attr( $published ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( $modified ) . '">' . "\n";

		$categories = get_the_category();
		if ( ! empty( $categories ) && isset( $categories[0]->name ) ) {
			echo '<meta property="article:section" content="' . esc_attr( $categories[0]->name ) . '">' . "\n";
		}
		$tags = get_the_tags();
		if ( is_array( $tags ) ) {
			foreach ( array_slice( $tags, 0, 6 ) as $tag ) {
				echo '<meta property="article:tag" content="' . esc_attr( $tag->name ) . '">' . "\n";
			}
		}
	}
}
add_action( 'wp_head', 'polentede_social_meta', 2 );

/**
 * Emit JSON-LD structured data for the site, current post, archives, and breadcrumbs.
 */
function polentede_structured_data() {
	$graph    = array();
	$language = str_replace( '_', '-', get_locale() );

	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => get_bloginfo( 'name' ),
		'description'     => get_bloginfo( 'description', 'display' ),
		'inLanguage'      => $language,
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	$post = is_singular( 'post' ) ? get_queried_object() : null;
	if ( $post instanceof WP_Post ) {
		$author       = get_userdata( (int) $post->post_author );
		$plain_body   = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$word_count   = str_word_count( $plain_body );
		$read_minutes = max( 1, (int) ceil( $word_count / 200 ) );

		$article = array(
			'@type'            => 'BlogPosting',
			'@id'              => get_permalink( $post ) . '#article',
			'mainEntityOfPage' => get_permalink( $post ),
			'headline'         => get_the_title( $post ),
			'datePublished'    => get_the_date( DATE_W3C, $post ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
			'inLanguage'       => $language,
			'url'              => get_permalink( $post ),
			'wordCount'        => $word_count,
			'timeRequired'     => sprintf( 'PT%dM', $read_minutes ),
			'isPartOf'         => array( '@id' => home_url( '/#website' ) ),
			'publisher'        => array(
				'@type' => 'Person',
				'name'  => $author ? $author->display_name : get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
		);

		if ( $author ) {
			$article['author'] = array(
				'@type' => 'Person',
				'name'  => $author->display_name,
				'url'   => get_author_posts_url( $author->ID ),
			);
		}

		$categories = get_the_category( $post->ID );
		if ( ! empty( $categories ) && isset( $categories[0]->name ) ) {
			$article['articleSection'] = $categories[0]->name;
		}

		$tags = get_the_tags( $post->ID );
		if ( is_array( $tags ) && ! empty( $tags ) ) {
			$article['keywords'] = array_values( array_map( static fn( $t ) => $t->name, $tags ) );
		}

		if ( has_post_thumbnail( $post ) ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id( $post ), 'large' );
			if ( $src ) {
				$article['image'] = array(
					'@type'  => 'ImageObject',
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}

		$excerpt                = has_excerpt( $post ) ? get_the_excerpt( $post ) : $plain_body;
		$article['description'] = wp_html_excerpt( wp_trim_words( $excerpt, 30, '…' ), 200, '…' );

		$graph[] = $article;
	}

	if ( is_search() ) {
		$graph[] = array(
			'@type'      => 'SearchResultsPage',
			'name'       => wp_get_document_title(),
			'inLanguage' => $language,
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
		);
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			$graph[] = array(
				'@type'      => 'ProfilePage',
				'name'       => $author->display_name,
				'url'        => get_author_posts_url( $author->ID ),
				'inLanguage' => $language,
				'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
				'mainEntity' => array(
					'@type' => 'Person',
					'name'  => $author->display_name,
					'url'   => get_author_posts_url( $author->ID ),
				),
			);
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term     = get_queried_object();
		$term_url = $term ? get_term_link( $term ) : '';
		if ( $term_url && ! is_wp_error( $term_url ) ) {
			$graph[] = array(
				'@type'      => 'CollectionPage',
				'name'       => single_term_title( '', false ),
				'url'        => $term_url,
				'inLanguage' => $language,
				'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			);
		}
	}

	$breadcrumbs = array();
	if ( ( is_singular( array( 'post', 'page' ) ) && ! is_front_page() ) || is_category() || is_tag() || is_tax() ) {
		$breadcrumbs[] = array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'Startseite', 'polentede' ),
			'item'     => home_url( '/' ),
		);

		if ( is_singular( 'post' ) && $post instanceof WP_Post ) {
			$categories = get_the_category( $post->ID );
			if ( ! empty( $categories ) ) {
				$cat_link = get_category_link( $categories[0]->term_id );
				if ( $cat_link && ! is_wp_error( $cat_link ) ) {
					$breadcrumbs[] = array(
						'@type'    => 'ListItem',
						'position' => count( $breadcrumbs ) + 1,
						'name'     => $categories[0]->name,
						'item'     => $cat_link,
					);
				}
			}
			$breadcrumbs[] = array(
				'@type'    => 'ListItem',
				'position' => count( $breadcrumbs ) + 1,
				'name'     => get_the_title( $post ),
				'item'     => get_permalink( $post ),
			);
		} elseif ( is_singular( 'page' ) ) {
			$page_obj = get_queried_object();
			if ( $page_obj instanceof WP_Post ) {
				$ancestors = array_reverse( get_post_ancestors( $page_obj->ID ) );
				foreach ( $ancestors as $ancestor_id ) {
					$breadcrumbs[] = array(
						'@type'    => 'ListItem',
						'position' => count( $breadcrumbs ) + 1,
						'name'     => get_the_title( $ancestor_id ),
						'item'     => get_permalink( $ancestor_id ),
					);
				}
				$breadcrumbs[] = array(
					'@type'    => 'ListItem',
					'position' => count( $breadcrumbs ) + 1,
					'name'     => get_the_title( $page_obj ),
					'item'     => get_permalink( $page_obj ),
				);
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term     = get_queried_object();
			$term_url = $term ? get_term_link( $term ) : '';
			if ( $term_url && ! is_wp_error( $term_url ) ) {
				$breadcrumbs[] = array(
					'@type'    => 'ListItem',
					'position' => count( $breadcrumbs ) + 1,
					'name'     => single_term_title( '', false ),
					'item'     => $term_url,
				);
			}
		}
	}

	if ( count( $breadcrumbs ) > 1 ) {
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $breadcrumbs,
		);
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);

	// JSON_HEX_TAG escapes < and > so a "</script>" in any field cannot break
	// out of the script element (JSON_UNESCAPED_SLASHES alone would allow it).
	echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'polentede_structured_data', 5 );

/**
 * Keep search result pages out of search engine indexes while allowing link following.
 */
function polentede_robots( $robots ) {
	if ( is_search() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'polentede_robots' );

/**
 * Emit a canonical URL for non-singular contexts where core does not,
 * preserving paginated archive URLs.
 */
function polentede_extra_canonical() {
	if ( is_singular() ) {
		return; // Core handles this via rel_canonical().
	}

	$url = '';
	if ( is_front_page() || is_home() || is_category() || is_tag() || is_tax() || is_author() || is_post_type_archive() ) {
		if ( is_paged() ) {
			$url = get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
		} elseif ( is_front_page() || is_home() ) {
			$url = home_url( '/' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$url = get_term_link( get_queried_object() );
		} elseif ( is_author() ) {
			$url = get_author_posts_url( get_queried_object_id() );
		} elseif ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			if ( is_array( $post_type ) ) {
				$post_type = reset( $post_type );
			}
			if ( is_string( $post_type ) && '' !== $post_type ) {
				$url = get_post_type_archive_link( $post_type );
			}
		}
	}

	if ( $url && ! is_wp_error( $url ) ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'polentede_extra_canonical', 3 );

/**
 * Add an aria-label (plus optional extra attributes) to the first $tag in a
 * block's markup, unless that element already has one.
 *
 * Uses the core HTML API so attribute values are escaped for us and only the
 * target element is inspected, not labels on nested buttons or links.
 */
function polentede_add_aria_label( $block_content, $tag, $label, $extra = array() ) {
	$block_content = (string) $block_content;
	$processor     = new WP_HTML_Tag_Processor( $block_content );
	if ( ! $processor->next_tag( $tag ) || null !== $processor->get_attribute( 'aria-label' ) ) {
		return $block_content;
	}
	$processor->set_attribute( 'aria-label', $label );
	foreach ( $extra as $name => $value ) {
		$processor->set_attribute( $name, $value );
	}
	return $processor->get_updated_html();
}

/**
 * Add a meaningful aria-label to navigation blocks for screen-reader users.
 */
function polentede_navigation_aria_label( $block_content, $block ) {
	$label = ! empty( $block['attrs']['ariaLabel'] )
		? (string) $block['attrs']['ariaLabel']
		: __( 'Website-Navigation', 'polentede' );
	return polentede_add_aria_label( $block_content, 'nav', $label );
}
add_filter( 'render_block_core/navigation', 'polentede_navigation_aria_label', 10, 2 );

/**
 * Provide an aria-label for the comments pagination region.
 */
function polentede_comments_pagination_aria_label( $block_content ) {
	return polentede_add_aria_label( $block_content, 'nav', __( 'Kommentar-Seitennavigation', 'polentede' ) );
}
add_filter( 'render_block_core/comments-pagination', 'polentede_comments_pagination_aria_label' );

/**
 * Provide an aria-label for the query (post list) pagination region.
 */
function polentede_query_pagination_aria_label( $block_content ) {
	return polentede_add_aria_label( $block_content, 'nav', __( 'Beitrags-Seitennavigation', 'polentede' ) );
}
add_filter( 'render_block_core/query-pagination', 'polentede_query_pagination_aria_label' );

/**
 * Force decoding="async" and add a sensible default loading attribute on
 * content images that core may have left with eager loading. WP already adds
 * loading="lazy" by default; this is a belt-and-braces fallback for output
 * generated outside the standard image pipeline.
 */
function polentede_image_attributes( $attr ) {
	if ( empty( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	if ( empty( $attr['loading'] ) && 'high' !== ( $attr['fetchpriority'] ?? '' ) ) {
		$attr['loading'] = 'lazy';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'polentede_image_attributes' );

/**
 * Ensure a user-friendly aria-label on social link list.
 */
function polentede_social_links_aria_label( $block_content ) {
	return polentede_add_aria_label(
		$block_content,
		'ul',
		__( 'Social-Media-Links', 'polentede' ),
		array( 'role' => 'list' )
	);
}
add_filter( 'render_block_core/social-links', 'polentede_social_links_aria_label' );

/**
 * Provide an aria-label for the WP 7.0 Breadcrumbs block landmark.
 */
function polentede_breadcrumbs_aria_label( $block_content ) {
	return polentede_add_aria_label( $block_content, 'nav', __( 'Brotkrümelnavigation', 'polentede' ) );
}
add_filter( 'render_block_core/breadcrumbs', 'polentede_breadcrumbs_aria_label' );

/**
 * Drop the tag cloud aria-label when the post count is shown.
 *
 * Core labels a link "1und1 (9 Einträge)" while the visible text is "1und1 (9)".
 * The visible "(9)" is then missing from the accessible name, which fails
 * WCAG 2.5.3 Label in Name. Without the label the name is the visible text.
 */
function polentede_tag_cloud_data( $tags_data ) {
	foreach ( $tags_data as &$tag_data ) {
		if ( ! empty( $tag_data['show_count'] ) ) {
			$tag_data['aria_label'] = '';
		}
	}
	return $tags_data;
}
add_filter( 'wp_generate_tag_cloud_data', 'polentede_tag_cloud_data' );

/**
 * Inject the queried author's biography into the author archive template.
 *
 * The author template ships an empty paragraph with the `polentede-author-bio`
 * class. On author archives we fill it with the user's description; on any
 * other context the paragraph is removed so it doesn't render an empty block.
 */
function polentede_author_bio_content( $block_content, $block ) {
	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( ! str_contains( $class, 'polentede-author-bio' ) ) {
		return $block_content;
	}
	if ( ! is_author() ) {
		return '';
	}
	$author = get_queried_object();
	if ( ! $author instanceof WP_User ) {
		return '';
	}
	$bio = trim( (string) $author->description );
	if ( '' === $bio ) {
		return '';
	}
	// Use a callback so "$1" or "\1" inside the bio is not read as a backreference.
	$updated = preg_replace_callback(
		'/(<p\b[^>]*>)(.*?)(<\/p>)/is',
		static fn( $m ) => $m[1] . esc_html( $bio ) . $m[3],
		$block_content,
		1
	);
	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_core/paragraph', 'polentede_author_bio_content', 10, 2 );

/**
 * Localize the "Home" crumb in the WP 7.0 Breadcrumbs block so it follows the
 * site's text-domain translations rather than the block's built-in label.
 */
function polentede_breadcrumbs_items( $items ) {
	if ( empty( $items ) || ! is_array( $items ) ) {
		return $items;
	}
	$home = home_url( '/' );
	foreach ( $items as &$item ) {
		if ( ! empty( $item['url'] ) && untrailingslashit( $item['url'] ) === untrailingslashit( $home ) ) {
			$item['label'] = __( 'Startseite', 'polentede' );
		}
	}
	return $items;
}
add_filter( 'block_core_breadcrumbs_items', 'polentede_breadcrumbs_items' );

/**
 * Render the comment form submit button as a <button> so CSS ::before/::after
 * water-fill wave effects can animate cleanly inside it.
 */
function polentede_comment_submit_button( $submit_button, $args ) {
	$class_submit = trim( (string) ( $args['class_submit'] ?? 'submit' ) );
	if ( ! str_contains( ' ' . $class_submit . ' ', ' wp-element-button ' ) ) {
		$class_submit = trim( $class_submit . ' wp-element-button' );
	}
	return sprintf(
		'<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
		esc_attr( (string) ( $args['name_submit'] ?? 'submit' ) ),
		esc_attr( (string) ( $args['id_submit'] ?? 'submit' ) ),
		esc_attr( $class_submit ),
		esc_html( (string) ( $args['label_submit'] ?? __( 'Kommentar senden', 'polentede' ) ) )
	);
}
add_filter( 'comment_form_submit_button', 'polentede_comment_submit_button', 10, 2 );

/**
 * Highlight search terms safely in post excerpts on search result pages without
 * touching HTML tags or attributes.
 */
function polentede_highlight_search_excerpt( $block_content ) {
	if ( ! is_search() || '' === (string) $block_content ) {
		return $block_content;
	}
	$raw_query = trim( (string) get_search_query( false ) );
	if ( '' === $raw_query ) {
		return $block_content;
	}
	$raw_terms = preg_split( '/\s+/u', $raw_query, -1, PREG_SPLIT_NO_EMPTY );
	$terms     = array_values(
		array_filter(
			is_array( $raw_terms ) ? $raw_terms : array(),
			static fn( $t ) => mb_strlen( $t ) >= 2
		)
	);
	if ( empty( $terms ) ) {
		return $block_content;
	}
	$pattern = '/(' . implode( '|', array_map( static fn( $t ) => preg_quote( $t, '/' ), $terms ) ) . ')/iu';
	$parts   = preg_split( '/(<[^>]+>)/', (string) $block_content, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $block_content;
	}
	foreach ( $parts as $index => $segment ) {
		if ( 0 === $index % 2 && '' !== $segment ) {
			$updated = preg_replace( $pattern, '<mark class="polentede-search-highlight">$0</mark>', $segment );
			if ( is_string( $updated ) ) {
				$parts[ $index ] = $updated;
			}
		}
	}
	return implode( '', $parts );
}
add_filter( 'render_block_core/post-excerpt', 'polentede_highlight_search_excerpt' );

/**
 * Re-enable the legacy Link Manager (hidden by core since WP 3.5) so the
 * "Links" menu reappears in /wp-admin and stored bookmarks remain queryable.
 */
add_filter( 'pre_option_link_manager_enabled', '__return_true' );

/**
 * Render the Link Manager bookmarks via shortcode so they can be placed in
 * block-theme template parts. Accepts the same args as wp_list_bookmarks().
 *
 * Usage: [blogroll] or [blogroll category_name="Friends" categorize="0"]
 */
function polentede_blogroll_shortcode( $atts ) {
	// Only data attributes come from the shortcode. Markup wrappers stay fixed
	// so post authors cannot inject raw HTML through shortcode attributes.
	$atts = shortcode_atts(
		array(
			'categorize'       => 1,
			'category'         => '',
			'category_name'    => '',
			'orderby'          => 'name',
			'order'            => 'ASC',
			'limit'            => -1,
			'show_images'      => 0,
			'show_description' => 0,
		),
		$atts,
		'blogroll'
	);

	$args = array(
		'categorize'       => (int) (bool) $atts['categorize'],
		'category'         => implode( ',', array_filter( wp_parse_id_list( $atts['category'] ) ) ),
		'category_name'    => sanitize_text_field( $atts['category_name'] ),
		'orderby'          => sanitize_key( $atts['orderby'] ),
		'order'            => 'DESC' === strtoupper( (string) $atts['order'] ) ? 'DESC' : 'ASC',
		// Cast to int: get_bookmarks() compares against -1 strictly, so the
		// string "-1" from a shortcode would otherwise become LIMIT 1.
		'limit'            => (int) $atts['limit'],
		'show_images'      => (int) (bool) $atts['show_images'],
		'show_description' => (int) (bool) $atts['show_description'],
		'title_li'         => '',
		'title_before'     => '<h3 class="wp-block-heading">',
		'title_after'      => '</h3>',
		'category_before'  => '<div id="%id" class="%class">',
		'category_after'   => '</div>',
		'class'            => 'polentede-blogroll',
		'echo'             => 0,
	);

	return (string) wp_list_bookmarks( $args );
}
add_shortcode( 'blogroll', 'polentede_blogroll_shortcode' );

<?php
/**
 * Canestri: tema figlio di Twenty Twenty-Five.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$version = wp_get_theme()->get( 'Version' );
		wp_enqueue_style( 'canestri-style', get_stylesheet_uri(), array(), $version );
		wp_enqueue_script(
			'canestri-header',
			get_stylesheet_directory_uri() . '/assets/js/header.js',
			array(),
			$version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

/**
 * Con questo tema i modelli del Theme Builder di Elementor Pro non sostituiscono
 * i modelli a blocchi (articoli, pagine, prodotti).
 */
add_filter( 'elementor/theme/need_override_location', '__return_false' );

/**
 * Le pagine costruite con Elementor usano i modelli "Elementor Canvas" o
 * "Elementor a tutta larghezza", che non stampano header e footer di un tema a blocchi.
 * Solo in visualizzazione le mostriamo con il modello predefinito del tema, senza toccare il database.
 */
add_filter(
	'get_post_metadata',
	function ( $value, $object_id, $meta_key, $single ) {
		if ( '_wp_page_template' !== $meta_key || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $value;
		}
		static $busy = false;
		if ( $busy ) {
			return $value;
		}
		$busy     = true;
		$template = get_post_meta( $object_id, '_wp_page_template', true );
		$busy     = false;
		if ( in_array( $template, array( 'elementor_header_footer', 'elementor_canvas', 'elementor_theme' ), true ) ) {
			return $single ? 'default' : array( 'default' );
		}
		return $value;
	},
	10,
	4
);

/**
 * Scheda auto: etichetta tipologia, dettagli e pulsanti di contatto.
 */
function canestri_current_product() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$product = wc_get_product( get_the_ID() );
	return $product ? $product : null;
}

add_shortcode(
	'canestri_tipologia',
	function () {
		$product = canestri_current_product();
		if ( ! $product ) {
			return '';
		}
		$value = $product->get_attribute( 'pa_1-tipologia' );
		if ( ! $value ) {
			$terms = get_the_terms( $product->get_id(), 'product_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$value = end( $terms )->name;
			}
		}
		return $value ? '<p class="canestri-eyebrow">' . esc_html( $value ) . '</p>' : '';
	}
);

add_shortcode(
	'canestri_specs',
	function () {
		$product = canestri_current_product();
		if ( ! $product ) {
			return '';
		}
		$rows = '';
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute->get_visible() ) {
				continue;
			}
			$name = wc_attribute_label( $attribute->get_name(), $product );
			if ( false !== stripos( $name, 'tipologia' ) ) {
				continue;
			}
			$value = $attribute->is_taxonomy()
				? implode( ', ', wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) )
				: implode( ', ', $attribute->get_options() );
			if ( '' === trim( $value ) ) {
				continue;
			}
			$rows .= '<div class="canestri-spec"><dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		return $rows ? '<dl class="canestri-specs">' . $rows . '</dl>' : '';
	}
);

add_shortcode(
	'canestri_cta',
	function () {
		$product = canestri_current_product();
		$name    = $product ? $product->get_name() : get_the_title();
		$text    = rawurlencode( 'Buongiorno, vorrei un preventivo per ' . wp_strip_all_tags( $name ) . '. Data: ' );
		$out     = '<div class="wp-block-buttons canestri-cta-buttons">';
		$out    .= '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://wa.me/393408378262?text=' . $text . '">Chiedi su WhatsApp</a></div>';
		$out    .= '<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="tel:+390690622821">Chiama 06 9062 2821</a></div>';
		$out    .= '</div><p class="canestri-cta-link"><a href="' . esc_url( home_url( '/contact/' ) ) . '">Oppure compila il modulo di contatto</a></p>';
		return $out;
	}
);

/**
 * Rete di sicurezza: se Elementor o Elementor Pro (Theme Builder, modelli
 * "Canvas" o "a tutta larghezza", modelli prodotto) sostituiscono il file di
 * template, torniamo al modello a blocchi che WordPress ha già scelto per la pagina.
 */
add_filter(
	'template_include',
	function ( $template ) {
		global $_wp_current_template_content;
		if ( is_admin() || empty( $_wp_current_template_content ) ) {
			return $template;
		}
		$normalized = wp_normalize_path( (string) $template );
		if ( false !== strpos( $normalized, '/plugins/elementor' ) ) {
			return ABSPATH . WPINC . '/template-canvas.php';
		}
		return $template;
	},
	PHP_INT_MAX
);

/**
 * Pagine costruite con Elementor: modello largo senza sidebar, come sul sito attuale.
 */
function canestri_is_elementor_page( $post_id ) {
	return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true );
}

add_filter(
	'page_template_hierarchy',
	function ( $templates ) {
		$id = get_queried_object_id();
		$slug = get_post_field( 'post_name', $id );
		if ( $slug && file_exists( get_stylesheet_directory() . '/templates/page-' . $slug . '.html' ) ) {
			return $templates;
		}
		if ( $id && ! is_front_page() && canestri_is_elementor_page( $id ) && in_array( get_page_template_slug( $id ), array( '', 'default' ), true ) ) {
			array_unshift( $templates, 'page-elementor.php' );
		}
		return $templates;
	}
);

/**
 * Un solo H1 per pagina: se il contenuto Elementor ha già un H1 non stampiamo il titolo.
 * Il titolo inglese "About us" viene mostrato in italiano.
 */
add_filter(
	'render_block_core/post-title',
	function ( $html, $block ) {
		if ( is_admin() || ! is_singular() || empty( $block['attrs']['level'] ) || 1 !== (int) $block['attrs']['level'] ) {
			return $html;
		}
		$id = get_queried_object_id();
		if ( ! $id ) {
			return $html;
		}
		if ( canestri_is_elementor_page( $id ) ) {
			$data = (string) get_post_meta( $id, '_elementor_data', true );
			if ( false !== strpos( $data, '"header_size":"h1"' ) || false !== stripos( $data, '<h1' ) ) {
				return '';
			}
		}
		if ( 'about-us' === get_post_field( 'post_name', $id ) ) {
			$html = str_replace( '>About us<', '>Chi siamo<', $html );
		}
		return $html;
	},
	10,
	2
);

/**
 * Prestazioni: carichiamo gli script dei plugin solo dove servono.
 */
/** Percorso del modello dedicato alla pagina (templates/page-{slug}.html), se esiste. */
function canestri_slug_template() {
	if ( ! is_page() ) {
		return '';
	}
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	$file = get_stylesheet_directory() . '/templates/page-' . $slug . '.html';
	return ( $slug && file_exists( $file ) ) ? $file : '';
}

function canestri_page_has_form() {
	if ( is_page( 'contact' ) || is_front_page() || ( is_page() && 'page-citta' === get_page_template_slug( get_queried_object_id() ) ) ) {
		return true;
	}
	$tpl = canestri_slug_template();
	if ( $tpl ) {
		return false !== strpos( (string) file_get_contents( $tpl ), 'contact-form-7' );
	}
	if ( ! is_singular() ) {
		return false;
	}
	$id      = get_queried_object_id();
	$haystack = (string) get_post_field( 'post_content', $id ) . (string) get_post_meta( $id, '_elementor_data', true );
	return ( false !== strpos( $haystack, 'contact-form-7' ) || false !== strpos( $haystack, 'wpcf7' ) );
}

function canestri_trim_assets() {
	if ( is_admin() ) {
		return;
	}
	$styles  = array( 'sb-elementor-editor', 'wpb-get-a-quote-button-sweetalert2', 'wpb-get-a-quote-button-styles' );
	$scripts = array( 'wpb-get-a-quote-button-sweetalert2', 'wpb-get-a-quote-button-scripts' );
	if ( ! canestri_page_has_form() ) {
		$styles  = array_merge( $styles, array( 'contact-form-7', 'walcf7-datepicker-css' ) );
		$scripts = array_merge( $scripts, array( 'contact-form-7', 'walcf7-datepicker-js', 'walcf7-datepicker', 'google-recaptcha', 'wpcf7-recaptcha' ) );
	}
	foreach ( $styles as $h ) {
		wp_dequeue_style( $h );
	}
	foreach ( $scripts as $h ) {
		wp_dequeue_script( $h );
	}
}
add_action( 'wp_enqueue_scripts', 'canestri_trim_assets', 999 );
add_action( 'wp_print_footer_scripts', 'canestri_trim_assets', 1 );

/**
 * Prestazioni: niente file di Elementor e dei suoi addon nelle pagine che non sono fatte con Elementor.
 */
function canestri_strip_elementor_assets() {
	if ( is_admin() ) {
		return;
	}
	if ( is_singular() && ! is_front_page() && ! canestri_slug_template() && canestri_is_elementor_page( get_queried_object_id() ) ) {
		return;
	}
	if ( is_singular( 'product' ) ) {
		return;
	}
	$pattern = '#/(plugins/(elementor|elementor-pro|pro-elements|happy-elementor-addons)|uploads/elementor)/#';
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			if ( $src && preg_match( $pattern, $src ) ) {
				if ( $deps instanceof WP_Styles ) {
					wp_dequeue_style( $handle );
				} else {
					wp_dequeue_script( $handle );
				}
			}
		}
	}
	wp_dequeue_style( 'sb-elementor-shared-style' );
	foreach ( (array) wp_styles()->queue as $handle ) {
		if ( 0 === strpos( $handle, 'elementor-gf-' ) ) {
			wp_dequeue_style( $handle );
		}
	}
}
add_action( 'wp_print_styles', 'canestri_strip_elementor_assets', 1 );
add_action( 'wp_enqueue_scripts', 'canestri_strip_elementor_assets', 1000 );
add_action( 'wp_print_footer_scripts', 'canestri_strip_elementor_assets', 1 );

/**
 * Prestazioni: tutti gli script del front end in modalità "defer".
 * WordPress la applica solo dove l'ordine delle dipendenze lo consente.
 */
add_action(
	'wp_print_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}
		$scripts = wp_scripts();
		foreach ( (array) $scripts->queue as $handle ) {
			$todo = array( $handle );
			while ( $todo ) {
				$h = array_pop( $todo );
				if ( in_array( $h, array( 'jquery', 'jquery-core', 'jquery-migrate' ), true ) || empty( $scripts->registered[ $h ] ) || $scripts->get_data( $h, 'strategy' ) ) {
					continue;
				}
				$scripts->add_data( $h, 'strategy', 'defer' );
				$todo = array_merge( $todo, (array) $scripts->registered[ $h ]->deps );
			}
		}
	},
	1
);

/** Solo la prima immagine (la foto di apertura) viene caricata subito, le altre in lazy load. */
add_filter( 'wp_omit_loading_attr_threshold', function () { return 1; } );

/** Dimensioni corrette per le immagini dei riquadri categoria, così il telefono scarica file piccoli. */
/**
 * Foto della dimensione giusta: l'attributo sizes dice al browser quanto è larga davvero
 * l'immagine, così da telefono scarica la versione piccola e non quella da 1024 px.
 */
function canestri_set_sizes( $html, $sizes ) {
	return preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) use ( $sizes ) {
			$tag = $m[0];
			if ( false === strpos( $tag, 'srcset=' ) ) {
				/* srcset arriva dopo (wp_filter_content_tags): lasciamo un segnaposto letto da wp_content_img_tag. */
				return preg_replace( '/^<img\b/i', '<img data-csizes="' . esc_attr( $sizes ) . '"', $tag, 1 );
			}
			$auto = ''; // niente "auto": altrimenti il browser ignora le misure qui sotto.
			return preg_replace( '/\ssizes="[^"]*"/', ' sizes="' . $auto . $sizes . '"', $tag, 1 );
		},
		$html
	);
}
add_filter(
	'wp_content_img_tag',
	function ( $tag ) {
		if ( ! preg_match( '/\sdata-csizes="([^"]*)"/', $tag, $m ) ) {
			return $tag;
		}
		$tag = str_replace( $m[0], '', $tag );
		if ( false === strpos( $tag, 'srcset=' ) ) {
			return $tag;
		}
		$auto = ''; // niente "auto": altrimenti il browser ignora le misure qui sotto.
		return preg_replace( '/\ssizes="[^"]*"/', ' sizes="' . $auto . $m[1] . '"', $tag, 1 );
	},
	20
);
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) ) {
			return $html;
		}
		$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		switch ( $block['blockName'] ) {
			case 'woocommerce/product-template':
			case 'core/post-template':
				return canestri_set_sizes( $html, '(max-width: 600px) 55vw, (max-width: 781px) 45vw, 390px' );
			case 'core/group':
				if ( preg_match( '/(^|\s)canestri-gallery(\s|$)/', $class ) ) {
					return canestri_set_sizes( $html, '(max-width: 781px) 46vw, 300px' );
				}
				if ( false !== strpos( $class, 'canestri-occ-grid' ) ) {
					return canestri_set_sizes( $html, '(max-width: 781px) 46vw, 390px' );
				}
				if ( false !== strpos( $class, 'canestri-about-sec' ) ) {
					return canestri_set_sizes( $html, '(max-width: 781px) 92vw, 520px' );
				}
				break;
		}
		return $html;
	},
	20,
	2
);
add_filter(
	'render_block_core/cover',
	function ( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		$id    = isset( $block['attrs']['id'] ) ? (int) $block['attrs']['id'] : 0;
		if ( $id && false !== strpos( $class, 'canestri-cat-card' ) ) {
			$srcset = wp_get_attachment_image_srcset( $id, 'large' );
			if ( $srcset ) {
				$html = preg_replace( '/<img /', '<img srcset="' . esc_attr( $srcset ) . '" sizes="(max-width: 781px) 50vw, 300px" ', $html, 1 );
			}
		}
		if ( false !== strpos( $class, 'canestri-occ' ) ) {
			$html = canestri_set_sizes( $html, '(max-width: 781px) 46vw, 390px' );
		}
		return $html;
	},
	20,
	2
);

/** Fogli di stile dell'editor che alcuni plugin caricano anche sul sito pubblico. */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_user_logged_in() && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			wp_dequeue_style( 'wp-components' );
		}
	},
	1001
);

/** Toglie dal sito pubblico tutti i file di un plugin, in base al percorso. */
function canestri_strip_by_path( $pattern ) {
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			if ( $src && preg_match( $pattern, $src ) ) {
				if ( $deps instanceof WP_Styles ) {
					wp_dequeue_style( $handle );
				} else {
					wp_dequeue_script( $handle );
				}
			}
		}
	}
}

/** Niente widget chat flottante (Chaty) con questo tema: c'è già la barra WhatsApp e Chiama. */
function canestri_strip_chaty() {
	if ( ! is_admin() ) {
		canestri_strip_by_path( '#/plugins/chaty/#' );
	}
}
add_action( 'wp_enqueue_scripts', 'canestri_strip_chaty', 1002 );
add_action( 'wp_print_footer_scripts', 'canestri_strip_chaty', 1 );

/** Niente icone carrello e account che WooCommerce aggiunge da solo all'header. */
add_filter(
	'hooked_block_types',
	function ( $hooked, $position, $anchor, $context ) {
		return array_values( array_diff( (array) $hooked, array( 'woocommerce/mini-cart', 'woocommerce/customer-account' ) ) );
	},
	99,
	4
);
add_filter( 'render_block_woocommerce/mini-cart', function ( $html ) { return is_admin() ? $html : ''; } );
add_filter( 'render_block_woocommerce/customer-account', function ( $html ) { return is_admin() ? $html : ''; } );

/**
 * Pagina FAQ: dati strutturati FAQPage e testi SEO (se non impostati in Yoast).
 */
add_action(
	'wp_head',
	function () {
		$map = array( 'faq' => 'faq-schema.json', 'noleggio-auto-depoca-roma' => 'faq-epoca-schema.json' );
		$name = '';
		foreach ( $map as $slug => $f ) {
			if ( is_page( $slug ) ) {
				$name = $f;
			}
		}
		if ( '' === $name ) {
			return;
		}
		$file = get_stylesheet_directory() . '/assets/' . $name;
		if ( file_exists( $file ) ) {
			echo '<script type="application/ld+json">' . file_get_contents( $file ) . '</script>' . "\n"; // phpcs:ignore
		}
	}
);
add_filter(
	'wpseo_metadesc',
	function ( $desc ) {
		if ( is_page( 'faq' ) && '' === trim( (string) $desc ) ) {
			return 'Quanto costa un\'auto d\'epoca per il matrimonio a Roma, autista, nastri e fiori, prenotazione: tutte le risposte di Canestri Autonoleggi. Preventivo gratuito in giornata.';
		}
		if ( is_page( 'noleggio-auto-depoca-roma' ) && '' === trim( (string) $desc ) ) {
			return 'Noleggio auto d\'epoca a Roma con autista: Rolls-Royce, Bentley, Jaguar e cabrio storiche per matrimoni, cerimonie e servizi fotografici. Da 180 euro, preventivo in giornata.';
		}
		return $desc;
	}
);
add_filter(
	'wpseo_title',
	function ( $title ) {
		if ( is_page( 'faq' ) ) {
			return 'Domande frequenti sul noleggio auto per matrimoni a Roma | Canestri Autonoleggi';
		}
		if ( is_page( 'noleggio-auto-depoca-roma' ) ) {
			return 'Noleggio auto d\'epoca a Roma con autista, da 180 € | Canestri Autonoleggi';
		}
		return $title;
	}
);

/**
 * CSS del tema in linea, compresso e con le sole sezioni utili alla pagina:
 * i blocchi segnati con un marcatore nel foglio di stile (prodotto, contatti, Elementor, FAQ)
 * vengono scritti solo dove servono.
 */
function canestri_page_css( $file ) {
	$id   = get_queried_object_id();
	$keep = array(
		'product'   => is_singular( 'product' ),
		'contact'   => is_page( 'contact' ) || is_page( 'contatti' ) || ( $id && 'page-contact' === get_page_template_slug( $id ) ),
		'elementor' => is_singular( 'product' ) || ( is_singular() && ! is_front_page() && ! canestri_slug_template() && canestri_is_elementor_page( $id ) ),
		'faq'       => is_page( 'faq' ) || (bool) canestri_slug_template(),
	);
	$key = 'canestri_css_' . md5( $file . filemtime( $file ) . wp_json_encode( $keep ) );
	$css = get_transient( $key );
	if ( false !== $css ) {
		return $css;
	}
	$css = (string) file_get_contents( $file );
	$css = preg_replace_callback(
		'#/\*@(\w+)\*/(.*?)/\*@end\*/#s',
		function ( $m ) use ( $keep ) {
			return ! empty( $keep[ $m[1] ] ) ? $m[2] : '';
		},
		$css
	);
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = preg_replace( '/\s+/', ' ', $css );
	$css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
	$css = str_replace( ';}', '}', $css );
	$css = trim( $css );
	set_transient( $key, $css, WEEK_IN_SECONDS );
	return $css;
}

/**
 * Prestazioni: meno file che bloccano la prima visualizzazione.
 * - gli stili dei blocchi e il foglio di stile del tema vengono scritti dentro la pagina invece che caricati a parte;
 * - jQuery Migrate (serve solo a vecchi plugin) non viene caricato sul sito pubblico.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$file = get_stylesheet_directory() . '/style.css';
		if ( is_readable( $file ) ) {
			wp_dequeue_style( 'canestri-style' );
			wp_register_style( 'canestri-inline', false, array(), null );
			wp_enqueue_style( 'canestri-inline' );
			wp_add_inline_style( 'canestri-inline', canestri_page_css( $file ) );
		}
		/* jQuery e il banner cookie in fondo alla pagina: non bloccano più la prima visualizzazione. */
		foreach ( array( 'jquery', 'jquery-core', 'cookie-law-info' ) as $h ) {
			wp_script_add_data( $h, 'group', 1 );
		}
	},
	20
);
add_action(
	'wp_default_scripts',
	function ( $scripts ) {
		if ( is_admin() || empty( $scripts->registered['jquery'] ) ) {
			return;
		}
		$scripts->registered['jquery']->deps = array_diff( (array) $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
	}
);

/** Tutti gli script che dipendono da jQuery vanno nel footer, così jQuery non blocca l'intestazione. */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}
		$scripts = wp_scripts();
		$needs   = function ( $h, $seen = array() ) use ( &$needs, $scripts ) {
			if ( in_array( $h, $seen, true ) || empty( $scripts->registered[ $h ] ) ) {
				return false;
			}
			$seen[] = $h;
			foreach ( (array) $scripts->registered[ $h ]->deps as $d ) {
				if ( in_array( $d, array( 'jquery', 'jquery-core' ), true ) || $needs( $d, $seen ) ) {
					return true;
				}
			}
			return false;
		};
		foreach ( array_keys( $scripts->registered ) as $h ) {
			if ( $needs( $h ) ) {
				$scripts->add_data( $h, 'group', 1 );
			}
		}
		foreach ( array( 'jquery', 'jquery-core' ) as $h ) {
			$scripts->add_data( $h, 'group', 1 );
		}
	},
	1003
);

/** jQuery stampato all'inizio del footer, prima degli script in linea dei plugin che lo usano. */
add_action(
	'wp_footer',
	function () {
		if ( ! is_admin() && ! wp_script_is( 'jquery', 'done' ) ) {
			wp_print_scripts( array( 'jquery' ) );
		}
	},
	1
);

/**
 * I pochi fogli dei blocchi che bloccavano la prima visualizzazione (copertina, menu,
 * icone social, immagine prodotto) vengono scritti dentro la pagina: sono piccoli
 * e così il browser non aspetta altre richieste prima di disegnare l'hero.
 */
add_filter(
	'style_loader_tag',
	function ( $tag, $handle, $href ) {
		if ( is_admin() || ! $href || ! preg_match( '#/(blocks/(cover|navigation|social-links)/style\.min\.css|product-image(\.min)?\.css)#', $href ) ) {
			return $tag;
		}
		$path = wp_parse_url( $href, PHP_URL_PATH );
		$file = $path ? ABSPATH . ltrim( $path, '/' ) : '';
		if ( ! $file || ! is_readable( $file ) ) {
			return $tag;
		}
		$css = (string) file_get_contents( $file );
		if ( '' === $css || false !== stripos( $css, 'url(' ) || strlen( $css ) > 20000 ) {
			return $tag;
		}
		return '<style id="' . esc_attr( $handle ) . '-css">' . $css . '</style>' . "\n";
	},
	20,
	3
);

/**
 * WooCommerce scrive nella pagina tutti i dati dei prodotti mostrati (gallerie, attributi,
 * descrizioni: circa 80 KB in home) anche se le nostre schede non li usano.
 * Teniamo solo i campi essenziali, così l'HTML è molto più leggero da leggere sul telefono.
 */
add_filter(
	'script_module_data_@wordpress/interactivity',
	function ( $data ) {
		if ( is_admin() || is_singular( 'product' ) || empty( $data['state']['woocommerce/products']['products'] ) || ! is_array( $data['state']['woocommerce/products']['products'] ) ) {
			return $data;
		}
		$keep = array( 'id', 'name', 'slug', 'parent', 'type', 'permalink', 'is_purchasable', 'is_in_stock', 'has_options' );
		foreach ( $data['state']['woocommerce/products']['products'] as $pid => $product ) {
			if ( is_array( $product ) ) {
				$data['state']['woocommerce/products']['products'][ $pid ] = array_intersect_key( $product, array_flip( $keep ) );
			}
		}
		return $data;
	},
	99
);

/* "sizes=auto" fa usare al browser la larghezza a schermo e ignora le misure impostate dal tema: lo togliamo. */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

/**
 * Gli stili dei blocchi che stanno solo più in basso nella pagina (icone social del footer,
 * schede auto, news, colonne di "Chi siamo") vengono scritti in fondo alla pagina invece che
 * nell'intestazione: il browser disegna prima la parte alta senza doverli leggere.
 */
function canestri_late_style_handles() {
	return array( 'wp-block-social-links', 'wp-block-post-featured-image', 'wp-block-post-template', 'wp-block-read-more', 'wp-block-columns', 'wc-blocks-style-product-image', 'woocommerce-product-template-style' );
}
add_action(
	'wp_head',
	function () {
		if ( is_admin() || ! is_front_page() ) {
			return;
		}
		$GLOBALS['canestri_late_styles'] = array();
		foreach ( canestri_late_style_handles() as $h ) {
			if ( wp_style_is( $h, 'enqueued' ) ) {
				wp_dequeue_style( $h );
				$GLOBALS['canestri_late_styles'][] = $h;
			}
		}
	},
	1
);
add_action(
	'wp_footer',
	function () {
		if ( empty( $GLOBALS['canestri_late_styles'] ) ) {
			return;
		}
		wp_print_styles( $GLOBALS['canestri_late_styles'] );
	},
	1
);

/**
 * Shop (pagina Elementor ID 9): CSS di griglia, paginazione e filtri, e pulsante
 * "Mostra filtri" su mobile. Sostituiscono lo snippet "Shop mobile: pulsante Mostra filtri"
 * e il CSS aggiuntivo dell'editor.
 * Il CSS è scritto in linea (niente file in più da scaricare). Anche il JS è in linea
 * nel footer: un file esterno verrebbe ritardato da Velox DelayJS fino alla prima interazione.
 */
function canestri_is_shop_page() {
	return is_page( 9 ) || ( function_exists( 'is_shop' ) && is_shop() );
}
add_action(
	'wp_enqueue_scripts',
	function () {
		$file = get_stylesheet_directory() . '/assets/css/shop.css';
		if ( is_admin() || ! canestri_is_shop_page() || ! is_readable( $file ) ) {
			return;
		}
		wp_register_style( 'canestri-shop', false, array(), null );
		wp_enqueue_style( 'canestri-shop' );
		wp_add_inline_style( 'canestri-shop', canestri_page_css( $file ) );
	},
	21
);
add_action(
	'wp_footer',
	function () {
		$file = get_stylesheet_directory() . '/assets/js/shop-filtri.js';
		if ( is_admin() || ! canestri_is_shop_page() || ! is_readable( $file ) ) {
			return;
		}
		echo '<script id="canestri-shop-filtri-js">' . file_get_contents( $file ) . "</script>\n"; // phpcs:ignore
	},
	100
);

/**
 * Video YouTube: shortcode [canestri_video gruppo="shorts" max="6" layout="reel"].
 * Gruppi ed elenco in assets/video/video.json, copertine in assets/video/<ID>.webp (salvate nel tema:
 * all'apertura della pagina non parte nessuna richiesta verso YouTube). Il lettore youtube-nocookie
 * si carica solo al clic, con il JS in linea nel footer (un file esterno verrebbe ritardato da Velox).
 * Il CSS è in linea nell'head sulla home e sulla pagina /video/; altrove lo scrive lo shortcode stesso
 * (nei temi a blocchi il template viene generato prima di wp_head).
 */
function canestri_video_data() {
	static $data = null;
	if ( null === $data ) {
		$file = get_stylesheet_directory() . '/assets/video/video.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
		$data = is_array( $data ) ? $data : array();
	}
	return $data;
}
function canestri_video_page() {
	return is_front_page() || is_page( 'video' );
}
add_shortcode(
	'canestri_video',
	function ( $atts ) {
		$atts   = shortcode_atts( array( 'gruppo' => 'shorts', 'max' => 0, 'layout' => 'griglia', 'canale' => '' ), $atts, 'canestri_video' );
		$data   = canestri_video_data();
		$videos = isset( $data['gruppi'][ $atts['gruppo'] ] ) ? (array) $data['gruppi'][ $atts['gruppo'] ] : array();
		if ( 'shorts' === $atts['gruppo'] ) {
			$videos = canestri_video_shorts( $videos, 'reel' === $atts['layout'] );
		}
		if ( (int) $atts['max'] > 0 ) {
			$videos = array_slice( $videos, 0, (int) $atts['max'] );
		}
		if ( ! $videos ) {
			return '';
		}
		$GLOBALS['canestri_video_used'] = true;
		$short = 'shorts' === $atts['gruppo'];
		$dir   = get_stylesheet_directory();
		$uri   = get_stylesheet_directory_uri();
		$class = 'cn-video ' . ( 'reel' === $atts['layout'] ? 'cn-video--reel' : ( $short ? 'cn-video--short' : 'cn-video--wide cn-video--n' . count( $videos ) ) );
		$out   = '';
		if ( empty( $GLOBALS['canestri_video_css'] ) && ! canestri_video_page() ) {
			$file = $dir . '/assets/css/video.css';
			if ( is_readable( $file ) ) {
				$out .= '<style id="canestri-video-css">' . canestri_page_css( $file ) . '</style>';
			}
			$GLOBALS['canestri_video_css'] = true;
		}
		$out .= '<ul class="' . esc_attr( $class ) . '">';
		foreach ( $videos as $v ) {
			$id = isset( $v['id'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', $v['id'] ) : '';
			if ( ! $id ) {
				continue;
			}
			$title = isset( $v['titolo'] ) ? $v['titolo'] : '';
			if ( is_readable( $dir . '/assets/video/' . $id . '.webp' ) ) {
				$img = $uri . '/assets/video/' . $id . '.webp';
			} elseif ( ! empty( $v['img'] ) ) {
				$img = $v['img'];
			} else {
				$img = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
			}
			$w     = $short ? 360 : 640;
			$h     = $short ? 640 : 360;
			$out  .= '<li class="cn-video__card"><div class="cn-video__media' . ( $short ? '' : ' cn-video__media--wide' ) . '">';
			$out  .= '<img src="' . esc_url( $img ) . '" alt="" width="' . $w . '" height="' . $h . '" loading="lazy" decoding="async">';
			$badge = ! empty( $v['etichetta'] ) ? $v['etichetta'] : ( $short ? 'Shorts' : ( isset( $v['tipo'] ) ? $v['tipo'] : '' ) );
			if ( $badge ) {
				$out .= '<span class="cn-video__badge' . ( ! empty( $v['etichetta'] ) ? ' cn-video__badge--top' : '' ) . '">' . esc_html( $badge ) . '</span>';
			}
			$out .= '<div class="cn-video__meta">' . ( $short && ! empty( $v['tipo'] ) ? '<small>' . esc_html( $v['tipo'] ) . '</small>' : '' ) . '<strong>' . esc_html( $title ) . '</strong></div>';
			$out .= '<button type="button" class="cn-video__play" data-yt="' . esc_attr( $id ) . '" data-title="' . esc_attr( $title ) . '" aria-label="' . esc_attr( 'Guarda il video: ' . $title ) . '"></button>';
			$out .= '</div>';
			if ( ! empty( $v['link'] ) ) {
				$out .= '<a class="cn-video__link" href="' . esc_url( $v['link'] ) . '">' . esc_html( ! empty( $v['testo_link'] ) ? $v['testo_link'] : 'Scopri di più' ) . '</a>';
			}
			$out .= '</li>';
		}
		if ( $atts['canale'] && ! empty( $data['canale'] ) ) {
			$out .= '<li class="cn-video__card"><a class="cn-video__more" href="' . esc_url( $data['canale'] ) . '" target="_blank" rel="noopener">' . esc_html( $atts['canale'] ) . '<span>Apri YouTube</span></a></li>';
		}
		$out .= '</ul>';
		if ( 'reel' === $atts['layout'] ) {
			$out = '<div class="cn-slider"><button type="button" class="cn-slider__btn cn-slider__btn--prev" aria-label="Video precedenti" disabled></button>' . $out . '<button type="button" class="cn-slider__btn cn-slider__btn--next" aria-label="Video successivi"></button></div><div class="cn-slider__dots" aria-label="Scegli il video"></div>';
		}
		return $out;
	}
);
add_action(
	'wp_enqueue_scripts',
	function () {
		$file = get_stylesheet_directory() . '/assets/css/video.css';
		if ( is_admin() || ! canestri_video_page() || ! is_readable( $file ) ) {
			return;
		}
		wp_register_style( 'canestri-video', false, array(), null );
		wp_enqueue_style( 'canestri-video' );
		wp_add_inline_style( 'canestri-video', canestri_page_css( $file ) );
	},
	21
);
add_action(
	'wp_footer',
	function () {
		$file = get_stylesheet_directory() . '/assets/js/video.js';
		if ( is_admin() || empty( $GLOBALS['canestri_video_used'] ) || ! is_readable( $file ) ) {
			return;
		}
		echo '<script id="canestri-video-js">' . file_get_contents( $file ) . "</script>\n"; // phpcs:ignore
	},
	100
);

/**
 * Ultimi Shorts dal canale YouTube, senza toccare WordPress a mano.
 * Ogni ora WP-Cron legge il feed pubblico del canale (ultimi 15 video), salva l'elenco nell'opzione
 * canestri_yt_feed e prepara la copertina in uploads/canestri-video/<ID>.webp: la pagina non chiama mai YouTube.
 * Gli Shorts già presenti in video.json tengono titolo, etichetta e link scritti lì; per quelli nuovi il titolo
 * viene ripulito dagli hashtag e link ed etichetta dipendono dalle parole del titolo.
 * Ordine: dal più recente; in coda gli Shorts di video.json che il feed non contiene più.
 */
function canestri_video_feed_items() {
	$items = get_option( 'canestri_yt_feed' );
	return is_array( $items ) ? $items : array();
}
function canestri_video_shorts( $curated, $home ) {
	$data  = canestri_video_data();
	$byid  = array();
	foreach ( $curated as $v ) {
		if ( ! empty( $v['id'] ) ) {
			$byid[ $v['id'] ] = $v;
		}
	}
	$out  = array();
	$seen = array();
	foreach ( canestri_video_feed_items() as $f ) {
		if ( empty( $f['short'] ) || empty( $f['id'] ) ) {
			continue;
		}
		$id          = $f['id'];
		$out[]       = isset( $byid[ $id ] ) ? array_merge( array( 'img' => isset( $f['img'] ) ? $f['img'] : '' ), $byid[ $id ] ) : canestri_video_auto( $f );
		$seen[ $id ] = true;
	}
	foreach ( $curated as $v ) {
		if ( ! empty( $v['id'] ) && empty( $seen[ $v['id'] ] ) ) {
			$out[] = $v;
		}
	}
	if ( $home && ! empty( $data['nascondi_in_home'] ) ) {
		$hide = (array) $data['nascondi_in_home'];
		$out  = array_values( array_filter( $out, function ( $v ) use ( $hide ) { return ! in_array( $v['id'], $hide, true ); } ) );
	}
	return $out;
}
function canestri_video_auto( $f ) {
	$raw   = isset( $f['title'] ) ? $f['title'] : '';
	$title = preg_replace( '/#\S+/u', '', $raw );
	$title = preg_replace( '/\b(info|tel|whatsapp)\s*[:.]?\s*\+?[\d\s]{6,}/iu', '', $title );
	$title = trim( preg_replace( '/\s+/u', ' ', $title ), " -|:" );
	/* titoli fatti solo di parole chiave (tutto minuscolo, molte parole, nessuna punteggiatura): si usa un'etichetta */
	$keywords_only = '' !== $title && ! preg_match( '/[\p{Lu}.,:;!?]/u', $title ) && count( preg_split( '/\s+/u', $title ) ) >= 5;
	if ( '' === $title || $keywords_only || preg_match( '/^\d{1,2}\s+\p{L}+\s+\d{4}$/u', $title ) ) {
		$title = 'Nuovo video';
	} elseif ( function_exists( 'mb_strtolower' ) && mb_strtoupper( $title ) === $title ) {
		$title = mb_strtoupper( mb_substr( $title, 0, 1 ) ) . mb_strtolower( mb_substr( $title, 1 ) );
	}
	$words = strtolower( preg_replace( '#\#?(https?://|www\.)\S+#i', '', $raw ) );
	$v     = array( 'id' => $f['id'], 'titolo' => $title, 'tipo' => 'Novità', 'link' => '/contact/', 'testo_link' => 'Chiedi un preventivo', 'img' => isset( $f['img'] ) ? $f['img'] : '' );
	if ( preg_match( '/limobus|limo bus|discobus|disco bus|funnybus|party bus/', $words ) ) {
		$v = array_merge( $v, array( 'tipo' => 'Limo e Limobus', 'link' => '/prodotto/disco-bus-15-20-posti/', 'testo_link' => 'Scopri il limobus' ) );
	} elseif ( preg_match( '/ferrari|lamborghini|supercar|porsche|maserati/', $words ) && ! preg_match( '/limousine|limobus|hummer/', $words ) ) {
		$v = array_merge( $v, array( 'tipo' => 'Sportcar', 'link' => '/product-category/auto-a-noleggio-in-tutta-europa/sportcar/', 'testo_link' => 'Scopri le sportcar' ) );
	} elseif ( preg_match( '/limousine|hummer|stretch/', $words ) ) {
		$v = array_merge( $v, array( 'tipo' => 'Limo e Limobus', 'link' => '/noleggio-limousine-addio-celibato-nubilato-18-anni-compleanni-roma/', 'testo_link' => 'Scopri le limousine' ) );
	}
	if ( 'Nuovo video' === $title ) {
		foreach ( array( 'ferrari' => 'Supercar a noleggio a Roma', 'lamborghini' => 'Supercar a noleggio a Roma', 'hummer' => 'Hummer Limousine', 'chrysler' => 'Chrysler Limousine', 'lincoln' => 'Lincoln Limousine', 'jaguar' => 'Jaguar Limousine', 'discobus' => 'Disco bus a Roma', 'disco bus' => 'Disco bus a Roma', 'limobus' => 'Limobus a Roma', 'limousine' => 'Limousine a Roma', 'matrimon' => 'Auto per matrimonio', 'sposi' => 'Auto per matrimonio' ) as $k => $label ) {
			if ( false !== strpos( $words, $k ) ) {
				$v['titolo'] = $label;
				break;
			}
		}
	}
	if ( ! empty( $f['published'] ) && strtotime( $f['published'] ) > time() - 30 * DAY_IN_SECONDS ) {
		$v['tipo'] = 'Novità';
	}
	return $v;
}
function canestri_video_refresh() {
	$data = canestri_video_data();
	if ( empty( $data['canale_id'] ) ) {
		return;
	}
	$res = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $data['canale_id'] ), array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) || ! function_exists( 'simplexml_load_string' ) ) {
		return;
	}
	$xml = @simplexml_load_string( wp_remote_retrieve_body( $res ) );
	if ( ! $xml ) {
		return;
	}
	$up    = wp_upload_dir();
	$dir   = trailingslashit( $up['basedir'] ) . 'canestri-video/';
	$url   = trailingslashit( $up['baseurl'] ) . 'canestri-video/';
	$theme = get_stylesheet_directory() . '/assets/video/';
	wp_mkdir_p( $dir );
	$items = array();
	foreach ( $xml->entry as $e ) {
		$yt    = $e->children( 'http://www.youtube.com/xml/schemas/2015' );
		$id    = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $yt->videoId );
		$link  = (string) $e->link['href'];
		$short = false !== strpos( $link, '/shorts/' );
		if ( ! $id ) {
			continue;
		}
		$img = '';
		if ( ! is_readable( $theme . $id . '.webp' ) ) {
			/* il server può salvare in JPG se non gestisce WebP: si usa il file che esiste davvero */
			$file = '';
			foreach ( array( 'webp', 'jpg', 'jpeg', 'png' ) as $ext ) {
				if ( is_readable( $dir . $id . '.' . $ext ) ) {
					$file = $id . '.' . $ext;
					break;
				}
			}
			if ( ! $file ) {
				$file = canestri_video_thumb( $id, $short, $dir . $id );
			}
			if ( $file ) {
				$img = $url . $file;
			}
		}
		$items[] = array( 'id' => $id, 'short' => $short, 'title' => (string) $e->title, 'published' => (string) $e->published, 'img' => $img );
	}
	if ( $items ) {
		$old = wp_list_pluck( canestri_video_feed_items(), 'id' );
		update_option( 'canestri_yt_feed', $items, false );
		if ( wp_list_pluck( $items, 'id' ) !== $old ) {
			do_action( 'canestri_video_updated', $items );
		}
	}
}
function canestri_video_thumb( $id, $short, $dest ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$names = $short ? array( 'oar2.jpg', 'oardefault.jpg', 'sddefault.jpg', 'hqdefault.jpg' ) : array( 'maxresdefault.jpg', 'sddefault.jpg', 'hqdefault.jpg' );
	foreach ( $names as $n ) {
		$tmp = download_url( 'https://i.ytimg.com/vi/' . $id . '/' . $n, 10 );
		if ( is_wp_error( $tmp ) ) {
			continue;
		}
		$ed = wp_get_image_editor( $tmp );
		if ( ! is_wp_error( $ed ) ) {
			$s = $ed->get_size();
			$w = (int) $s['width'];
			$h = (int) $s['height'];
			if ( $w > 0 && $h > 0 ) {
				$ratio = $short ? 9 / 16 : 16 / 9;
				if ( $w / $h > $ratio ) {
					$cw = (int) round( $h * $ratio );
					$ed->crop( (int) ( ( $w - $cw ) / 2 ), 0, $cw, $h );
				} else {
					$ch = (int) round( $w / $ratio );
					$ed->crop( 0, (int) ( ( $h - $ch ) / 2 ), $w, $ch );
				}
				$ed->resize( $short ? 360 : 640, $short ? 640 : 360, true );
				$ed->set_quality( 72 );
				$webp  = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
				$saved = $ed->save( $dest . ( $webp ? '.webp' : '.jpg' ), $webp ? 'image/webp' : 'image/jpeg' );
				wp_delete_file( $tmp );
				if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) ) {
					return basename( $saved['path'] );
				}
				continue;
			}
		}
		wp_delete_file( $tmp );
	}
	return '';
}
add_action( 'canestri_video_refresh', 'canestri_video_refresh' );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'canestri_video_refresh' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'canestri_video_refresh' );
		}
	}
);
add_action( 'after_switch_theme', 'canestri_video_refresh' );
add_action( 'upgrader_process_complete', function () { wp_schedule_single_event( time() + 30, 'canestri_video_refresh' ); } );

/**
 * Il blocco Shortcode applica wpautop all'HTML già generato (nei template a blocchi gli shortcode
 * vengono espansi prima dei blocchi): per i video restituiamo l'HTML così com'è, senza <p> spezzati.
 */
add_filter(
	'pre_render_block',
	function ( $pre, $block ) {
		if ( null === $pre && isset( $block['blockName'] ) && 'core/shortcode' === $block['blockName'] && ! empty( $block['innerHTML'] ) && false !== strpos( $block['innerHTML'], 'cn-video' ) ) {
			return $block['innerHTML'];
		}
		return $pre;
	},
	10,
	2
);

/**
 * Aggiornamento del tema da remoto: POST /wp-json/canestri/v1/aggiorna-tema.
 * Solo per utenti che possono aggiornare i temi (autenticati, es. con password per applicazioni).
 * Richiama internamente l'endpoint di Git Updater con la sua chiave, che così non esce mai dal sito.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'canestri/v1',
			'/aggiorna-tema',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'update_themes' );
				},
				'callback'            => function () {
					$key = get_site_option( 'git_updater_api_key' );
					if ( ! $key ) {
						return new WP_Error( 'canestri_no_key', 'Chiave di Git Updater non trovata.', array( 'status' => 500 ) );
					}
					$req = new WP_REST_Request( 'GET', '/git-updater/v1/update' );
					$req->set_query_params( array( 'key' => $key, 'theme' => get_stylesheet() ) );
					$res = rest_do_request( $req );
					return rest_ensure_response(
						array(
							'stato'     => $res->get_status(),
							'risposta'  => $res->get_data(),
							'versione_prima' => wp_get_theme()->get( 'Version' ),
						)
					);
				},
			)
		);
	}
);

/**
 * 0.23.0: scheda auto, galleria con frecce sulla foto grande; la striscia delle miniature segue la foto attiva.
 * Nello shop e nelle categorie il pulsante delle auto invita a sceglierla invece di "Leggi tutto".
 */
add_filter(
	'woocommerce_single_product_carousel_options',
	function ( $options ) {
		$options['directionNav'] = true;
		$options['prevText']     = 'Foto precedente';
		$options['nextText']     = 'Foto successiva';
		return $options;
	}
);
add_filter(
	'woocommerce_product_add_to_cart_text',
	function ( $text, $product ) {
		return ( $product && ! $product->is_purchasable() ) ? 'Scegli quest’auto' : $text;
	},
	10,
	2
);
add_action(
	'wp_footer',
	function () {
		if ( ! is_singular( 'product' ) ) {
			return;
		}
		?>
<script id="canestri-galleria-js">
(function () {
	var g = document.querySelector('.woocommerce-product-gallery');
	if (!g) { return; }
	function height() {
		var img = g.querySelector('.flex-active-slide img') || g.querySelector('.woocommerce-product-gallery__image img');
		var h = img && img.offsetHeight ? img.offsetHeight + 'px' : '';
		if (h && g.style.getPropertyValue('--cn-main-h') !== h) { g.style.setProperty('--cn-main-h', h); }
	}
	function sync() {
		height();
		var strip = g.querySelector('.flex-control-thumbs');
		var a = strip && strip.querySelector('img.flex-active');
		if (a) {
			var li = a.parentNode;
			strip.scrollTo({ left: li.offsetLeft - (strip.clientWidth - li.offsetWidth) / 2, behavior: 'smooth' });
		}
	}
	// height() riscrive lo stile solo se l'altezza cambia, quindi l'osservatore non entra in ciclo.
	new MutationObserver(sync).observe(g, { subtree: true, attributes: true, attributeFilter: ['class', 'style'] });
	window.addEventListener('load', height);
	window.addEventListener('resize', sync);
})();
</script>
		<?php
	},
	100
);

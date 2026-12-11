<?php
/**
 * Plugin Name: Aggiornamento remoto (Git Updater)
 * Description: POST /wp-json/remoto/v1/aggiorna?tipo=theme|plugin&slug=<cartella> aggiorna un tema o plugin gestito da Git Updater. Solo per utenti con permesso di aggiornare temi/plugin (es. password per applicazioni). La chiave di Git Updater resta sul sito.
 * Version: 1.0.0
 *
 * Installazione: copiare in wp-content/mu-plugins/ (oppure incollare il codice in Code Snippets, senza la riga <?php).
 * Richiede Git Updater attivo e le password per applicazioni abilitate (attenzione a Wordfence: "Disable WordPress application passwords").
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'remoto/v1',
			'/aggiorna',
			array(
				'methods'             => 'POST',
				'args'                => array(
					'tipo' => array( 'required' => true, 'enum' => array( 'theme', 'plugin' ) ),
					'slug' => array( 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				),
				'permission_callback' => function ( $r ) {
					return current_user_can( 'plugin' === $r['tipo'] ? 'update_plugins' : 'update_themes' );
				},
				'callback'            => function ( $r ) {
					$key = get_site_option( 'git_updater_api_key' );
					if ( ! $key ) {
						return new WP_Error( 'remoto_no_key', 'Chiave di Git Updater non trovata.', array( 'status' => 500 ) );
					}
					$req = new WP_REST_Request( 'GET', '/git-updater/v1/update' );
					$req->set_query_params( array( 'key' => $key, $r['tipo'] => $r['slug'] ) );
					return rest_do_request( $req );
				},
			)
		);
	}
);

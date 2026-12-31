<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** The custom CSS of one page, which Divi keeps in its page settings. */
final class Page_Css {

	const KEY = '_et_pb_custom_css';

	const BYTES = 100000;

	public static function register(): void {
		Ability::register(
			'update-page-css',
			array(
				'label'       => 'Change the custom CSS of a Divi page',
				'description' => 'Replaces the custom CSS in the page settings of one page, Library item or Theme Builder layout. It applies only where that layout is shown. Read the present CSS and its css_version with get-site-design and post_id, and send the whole text back with your change. The reply has the previous CSS; send that to go back. Prefer Design settings and presets: CSS is for what they cannot do.',
				'destructive' => true,
				'properties'  => array(
					'post_id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version' => Ability::version_property( 'get-site-design: the `css_version` of the page' ),
					'css'     => array(
						'type'        => 'string',
						'maxLength'   => self::BYTES,
						'description' => 'All custom CSS of the page. An empty text removes it.',
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'css' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'update' ),
				'output'      => array(
					'saved'        => array( 'type' => 'boolean' ),
					'version'      => array( 'type' => 'string' ),
					'css'          => array( 'type' => 'string' ),
					'previous_css' => array( 'type' => 'string' ),
				),
			)
		);
	}

	public static function read( int $post_id ): string {
		return (string) get_post_meta( $post_id, self::KEY, true );
	}

	public static function version( int $post_id ): string {
		return Site_Styles::version( array( $post_id, self::read( $post_id ) ) );
	}

	public static function update( array $input ): array {
		Bridge::require_tested_divi();
		$post_id = (int) $input['post_id'];
		$dry_run = ! empty( $input['dry_run'] );
		$post    = Layout_Writer::editable_post( $post_id );
		$refusal = Bridge::edit_refusal( $post ) ?? ( Bridge::owns( $post ) ? null : sprintf( 'Post %d does not use the Divi Builder, so Divi would not show its CSS.', $post_id ) );
		if ( null === $refusal && ! et_pb_is_allowed( 'page_options' ) ) {
			$refusal = 'Divi\'s Role Editor does not give this account "Page Options" (Divi › Role Editor), which the CSS of a page needs.';
		}
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		$css = trim( str_replace( "\r\n", "\n", (string) $input['css'] ) );
		self::require_safe( $css );

		$lock = $dry_run ? '' : Bridge::lock( $post_id );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( sprintf( 'Another edit of post %d is being saved. Read it again and redo the change.', $post_id ) );
		}
		try {
			wp_cache_delete( $post_id, 'post_meta' );
			$before  = self::read( $post_id );
			$version = self::version( $post_id );
			if ( $version !== $input['version'] ) {
				throw new Refusal( sprintf( 'The CSS of post %1$d changed since it was read (version "%2$s", now "%3$s"). Read it again with get-site-design.', $post_id, $input['version'], $version ) );
			}
			$warnings = array();
			$editing  = Bridge::editing_user( $post_id );
			if ( null !== $editing ) {
				$open = sprintf( '%1$s has post %2$d open in the editor, and the next save there replaces its CSS.', $editing, $post_id );
				if ( ! $dry_run ) {
					throw new Refusal( $open . ' Nothing was saved. Try again a few minutes after the editor is closed.' );
				}
				$warnings[] = $open;
			}
			if ( ! $dry_run && $css !== $before ) {
				if ( '' === $css ) {
					delete_post_meta( $post_id, self::KEY );
				} else {
					update_post_meta( $post_id, self::KEY, wp_slash( $css ) );
				}
				Bridge::after_save( $post_id );
				\ET_Core_PageResource::remove_static_resources( in_array( $post->post_type, array_merge( Theme_Builder::AREAS, array( Library::POST_TYPE ) ), true ) ? 'all' : $post_id, 'all' );
				wp_cache_delete( $post_id, 'post_meta' );
				if ( self::read( $post_id ) !== $css ) {
					$warnings[] = 'The stored CSS differs from the one sent: a plugin or filter changed it while saving. The reply has the CSS as it is stored now; send previous_css to go back.';
				}
			}
			return Layout_Writer::with_warnings(
				array(
					'post_id'      => $post_id,
					'dry_run'      => $dry_run,
					'saved'        => ! $dry_run,
					'version'      => self::version( $post_id ),
					'css'          => $dry_run ? $css : self::read( $post_id ),
					'previous_css' => $before,
				),
				$warnings
			);
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( $post_id, $lock );
			}
		}
	}

	/** Refuses CSS that Divi's own filter would change, that breaks the CSS after it, or that loads rules from elsewhere. */
	private static function require_safe( string $css ): void {
		if ( strlen( $css ) > self::BYTES ) {
			throw new Refusal( sprintf( 'The CSS of a page can have %d bytes at most.', self::BYTES ) );
		}
		if ( false !== strpos( $css, '<' ) ) {
			throw new Refusal( 'CSS with "<" cannot be stored: it could end the style element of the page.' );
		}
		if ( sanitize_textarea_field( $css ) !== $css ) {
			throw new Refusal( 'Divi would change this CSS while saving. It takes out codes such as %20, tags and invalid characters; write a space as it is, and put images into the Media Library instead of data: addresses.' );
		}
		$left = self::without_texts( $css );
		if ( null === $left ) {
			throw new Refusal( 'A comment or a quoted text in this CSS is not closed, so the CSS after it would not work.' );
		}
		$depth = 0;
		foreach ( str_split( preg_replace( '/[^{}]/', '', $left ) ) as $brace ) {
			$depth += array(
				'{' => 1,
				'}' => -1,
				''  => 0,
			)[ $brace ];
			if ( $depth < 0 ) {
				break;
			}
		}
		if ( 0 !== $depth ) {
			throw new Refusal( 'The braces { } in this CSS do not match, so the CSS after it would not work.' );
		}
		self::require_own_imports( $css );
	}

	/** The CSS without comments and quoted texts, or null when one of them is not closed. */
	private static function without_texts( string $css ): ?string {
		$left = preg_replace( '~/\*.*?\*/|"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'|\\\\.~s', ' ', $css );
		return null === $left || preg_match( '~/\*|["\']~', $left ) ? null : $left;
	}

	/**
	 * Allows @import only in its plain form with an address of this site, and not next to comments, escapes or
	 * control characters: browsers and plugins that change CSS disagree on what those do to an address.
	 */
	private static function require_own_imports( string $css ): void {
		// A browser reads "@\69mport" as "@import", and "@im/**/port" becomes one when a plugin takes comments out.
		$plain = (string) preg_replace_callback(
			'/\\\\(?:([0-9a-f]{1,6})\s?|(.))/is',
			static function ( array $part ): string {
				$code = hexdec( $part[1] );
				return '' === $part[1] ? $part[2] : ( $code < 128 ? chr( (int) $code ) : '?' );
			},
			$css . "\n" . preg_replace( '~/\*.*?\*/~s', '', $css )
		);
		if ( false === stripos( $plain, '@import' ) ) {
			return;
		}
		$server = static function ( string $url ): string {
			// The usual ports of http and https both belong to the site.
			$port = (int) wp_parse_url( $url, PHP_URL_PORT );
			return strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) . ':' . ( in_array( $port, array( 80, 443 ), true ) ? 0 : $port );
		};
		$fine   = 0;
		preg_match_all( '~@import\s+(?:url\(\s*)?(["\']?)([^\s"\'()\\\\;]+)\1\s*\)?[^;{}"\'\\\\]*(?:;|$)~i', $css, $imports );
		foreach ( $imports[2] as $url ) {
			$fine += preg_match( '~^(?:https?:)?//~i', $url ) ? (int) ( $server( $url ) === $server( home_url() ) ) : (int) ( false === strpos( $url, ':' ) );
		}
		if ( preg_match( '~/\*|\\\\|[\x00-\x08\x0b-\x1f\x7f]~', str_replace( "\r", '', $css ) ) || substr_count( strtolower( $css ), '@import' ) !== $fine ) {
			throw new Refusal( '@import may load CSS from this site only, written as @import "address"; and with no comments, backslashes or control characters anywhere in the CSS. Add a font with add-font, or pick one that Divi has.' );
		}
	}
}

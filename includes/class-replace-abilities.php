<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Replacing texts and an image everywhere in one layout. */
final class Replace_Abilities {

	public static function register(): void {
		$count = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => 'How many times it should be found. The call is refused when it differs.',
		);
		$list  = array(
			'type'  => 'array',
			'items' => array( 'type' => 'object' ),
		);
		Ability::register(
			'replace-in-layout',
			array(
				'label'       => 'Replace text and images on a Divi 4 page',
				'description' => 'Finds and replaces a text, such as a phone number, a name or a word, or swaps one image or logo for another from the Media Library, everywhere in one page, Library item or Theme Builder layout, such as the header or footer of the site, or in one element. Texts are given as a visitor reads them and must match exactly, case included. Links, classes, CSS, code, dynamic content and global elements stay; when they hold the old text or image, `skipped` names them. Use dry_run first to see the changes.',
				'properties'  => array(
					'post_id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version' => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'texts'   => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'find', 'replace' ),
							'properties'           => array(
								'find'           => array(
									'type'        => 'string',
									'minLength'   => 1,
									'maxLength'   => 2000,
									'description' => 'The text as a visitor reads it, without HTML. It is not found across a bold word, a link or a line break.',
								),
								'replace'        => array(
									'type'        => 'string',
									'maxLength'   => 5000,
									'description' => 'The new text, without HTML. "" removes the old one.',
								),
								'expected_count' => $count,
							),
						),
					),
					'image'   => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'required'             => array( 'to_id' ),
						'properties'           => array(
							'from_id'        => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'description' => 'The image to replace, in every size WordPress made of it.',
							),
							'from_url'       => array(
								'type'        => 'string',
								'description' => 'Its address instead, for example when it is not in the Media Library.',
							),
							'to_id'          => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'description' => 'The new image in the Media Library. Alternative texts stay as they are.',
							),
							'expected_count' => $count,
						),
					),
					'element' => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+(\.[0-9]+)*$',
						'description' => 'Address of an element. Only it and what it holds are changed.',
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'replace' ),
				'output'      => array(
					'saved'               => array( 'type' => 'boolean' ),
					'version'             => array( 'type' => 'string' ),
					'restore_revision_id' => array( 'type' => 'integer' ),
					'replaced'            => array( 'type' => 'integer' ),
					'found'               => $list,
					'changes'             => $list,
					'skipped'             => $list,
				),
			)
		);
	}

	public static function replace( array $input ): array {
		$texts = self::texts( $input['texts'] ?? array() );
		$image = $input['image'] ?? null;
		if ( array() === $texts && null === $image ) {
			throw new Refusal( 'Send texts, image or both.' );
		}
		$swap  = null === $image ? null : new Image_Swap( (int) ( $image['from_id'] ?? 0 ), trim( (string) ( $image['from_url'] ?? '' ) ), (int) $image['to_id'] );
		$found = array();
		$reply = Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $texts, $image, $swap, &$found ): array {
				$plan = new Replacement( $content, $texts, $swap );
				if ( isset( $input['element'] ) ) {
					$plan->visit( Structure::path( $items, (string) $input['element'] ), (string) $input['element'] );
				} else {
					foreach ( array_values( $items ) as $index => $item ) {
						if ( ! Bridge::is_text( $item ) ) {
							$plan->visit( array( $item ), (string) $index );
						}
					}
				}
				$counts = $plan->counts();
				$found  = array();
				foreach ( $input['texts'] ?? array() as $text ) {
					$count = $counts[ Stored_Text::spaced( $text['find'] ) ] ?? 0;
					self::check_count( sprintf( '"%s"', $text['find'] ), $count, $text['expected_count'] ?? null, $plan->skipped() );
					$found[] = array(
						'find'  => $text['find'],
						'count' => $count,
					);
				}
				if ( null !== $image ) {
					self::check_count( 'The image', $plan->images(), $image['expected_count'] ?? null, $plan->skipped() );
				}
				if ( array() === $plan->edits() ) {
					throw new Refusal( 'Nothing was changed: the texts or the image were not found where they can be replaced. Texts are searched as a visitor reads them, case included.' . self::left_alone( $plan->skipped() ) );
				}
				$plan->verify();
				$found = array(
					'replaced' => array_sum( $counts ) + $plan->images(),
					'found'    => $found,
					'changes'  => $plan->changes(),
					'skipped'  => $plan->skipped(),
				);
				return $plan->edits();
			}
		);
		return $reply + $found;
	}

	/** Text => replacement. */
	private static function texts( array $list ): array {
		$texts = array();
		foreach ( $list as $text ) {
			$find = Stored_Text::spaced( (string) $text['find'] );
			if ( preg_match( '/[\r\n]/', $find . $text['replace'] ) ) {
				throw new Refusal( 'A text cannot hold a line break. Send each line on its own.' );
			}
			if ( '' === trim( $find ) ) {
				throw new Refusal( 'A text to find cannot be only spaces.' );
			}
			if ( $find === $text['replace'] ) {
				throw new Refusal( sprintf( '"%s" and its replacement are the same.', $find ) );
			}
			if ( isset( $texts[ $find ] ) ) {
				throw new Refusal( sprintf( '"%s" is listed twice.', $find ) );
			}
			$texts[ $find ] = (string) $text['replace'];
		}
		return $texts;
	}

	private static function check_count( string $what, int $count, ?int $expected, array $skipped ): void {
		if ( null !== $expected && $count !== $expected ) {
			throw new Refusal( sprintf( '%1$s was found %2$d times where it can be replaced, not %3$d, so nothing was changed.', $what, $count, $expected ) . self::left_alone( $skipped ) );
		}
	}

	private static function left_alone( array $skipped ): string {
		$places = array();
		foreach ( array_slice( $skipped, 0, 5 ) as $place ) {
			$places[] = sprintf( 'element %1$s, %2$s: %3$s', $place['address'], $place['field'], $place['reason'] );
		}
		return array() === $places ? '' : sprintf( ' Found but left alone (%1$d): %2$s', count( $skipped ), implode( ' ', $places ) );
	}
}

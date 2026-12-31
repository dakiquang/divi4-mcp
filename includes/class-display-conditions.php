<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Divi's display conditions, which an element stores as a base64 JSON list.
 *
 * Divi reads most settings without checking that they are there, and a date it cannot read stops the
 * public page. So every condition written here has all the settings the builder gives it, checked first.
 */
final class Display_Conditions {

	const ATTRIBUTE = 'display_conditions';

	const VISITS_OPTION = 'et_display_conditions_tracking_post_ids';

	const IS = array( 'is', 'isNot' );

	const TAGS = array( 'post_tag', 'project_tag', 'product_tag' );

	const BROWSERS = array( 'chrome', 'firefox', 'safari', 'edge', 'ie', 'opera', 'maxthon', 'ucbrowser' );

	const SYSTEMS = array( 'windows', 'macos', 'linux', 'android', 'iphone', 'ipad', 'ipod', 'appletv', 'playstation', 'xbox', 'nintendo', 'webos' );

	const DAYS = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );

	/** Types whose outcome differs between visitors or over time, so a cached copy of the page may show the wrong one. */
	const NOT_FOR_CACHES = array( 'loggedInStatus', 'userRole', 'dateTime', 'pageVisit', 'postVisit', 'productPurchase', 'cartContents', 'productStock', 'numberOfViews', 'urlParameter', 'browser', 'operatingSystem', 'cookie' );

	/** Type => label the builder gives it, rules, and the key under which it keeps its list of values. */
	const TYPES = array(
		'loggedInStatus'  => array( 'Logged In Status', array( 'loggedIn', 'loggedOut' ), null ),
		'userRole'        => array( 'User Role', self::IS, 'userRoles' ),
		'dateTime'        => array( 'Date & Time', array( 'isAfter', 'isBefore', 'isOnSpecificDate', 'isNotOnSpecificDate', 'isOnSpecificDays', 'isFirstDayOfMonth', 'isLastDayOfMonth' ), null ),
		'postType'        => array( 'Post Type', self::IS, 'postTypes' ),
		'author'          => array( 'Author', self::IS, 'authors' ),
		'categories'      => array( 'Post Category', self::IS, 'categories' ),
		'tags'            => array( 'Post Tag', self::IS, 'tags' ),
		'categoryPage'    => array( 'Category Page', self::IS, 'categories' ),
		'tagPage'         => array( 'Tag Page', self::IS, 'tags' ),
		'dateArchive'     => array( 'Date Archive', array( 'isAfter', 'isBefore' ), null ),
		'searchResults'   => array( 'Search Results', array( 'specificSearchQueries', 'excludedSearchQueries' ), null ),
		'customField'     => array( 'Custom Field', array( 'is', 'isNot', 'contains', 'doesNotContain', 'isAnyValue', 'hasNoValue', 'isGreaterThan', 'isLessThan' ), null ),
		'pageVisit'       => array( 'Page Visit', array( 'hasVisitedSpecificPage', 'hasNotVisitedSpecificPage' ), 'pages' ),
		'postVisit'       => array( 'Post Visit', array( 'hasVisitedSpecificPage', 'hasNotVisitedSpecificPage' ), 'pages' ),
		'productPurchase' => array( 'Product Purchase', array( 'hasBoughtProduct', 'hasNotBoughtProduct', 'hasBoughtSpecificProduct', 'hasNotBoughtSpecificProduct' ), 'products' ),
		'cartContents'    => array( 'Cart Contents', array( 'hasProducts', 'isEmpty', 'hasSpecificProduct', 'doesNotHaveSpecificProduct' ), 'products' ),
		'productStock'    => array( 'Product Stock', array( 'isInStock', 'isOutOfStock' ), 'products' ),
		'numberOfViews'   => array( 'Number of Views', array(), null ),
		'urlParameter'    => array( 'URL Parameter', array( 'equals', 'exist', 'doesNotExist', 'doesNotEqual', 'contains', 'doesNotContain' ), null ),
		'browser'         => array( 'Browser', self::IS, null ),
		'operatingSystem' => array( 'Operating System', self::IS, null ),
		'cookie'          => array( 'Cookie', array( 'cookieExists', 'cookieDoesNotExist', 'cookieValueEquals', 'cookieValueDoesNotEqual' ), null ),
	);

	/** Rules that compare with nothing. */
	const WITHOUT_VALUE = array( 'isAnyValue', 'hasNoValue', 'exist', 'doesNotExist', 'cookieExists', 'cookieDoesNotExist' );

	const WITHOUT_PRODUCTS = array( 'hasBoughtProduct', 'hasNotBoughtProduct', 'hasProducts', 'isEmpty' );

	/** What a caller may send for one condition. */
	public static function properties(): array {
		$text = array(
			'type'      => 'string',
			'maxLength' => 500,
		);
		$date = array(
			'type'        => 'string',
			'pattern'     => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
			'description' => 'Such as 2027-01-31, in the time zone of the site.',
		);
		$time = array(
			'type'    => 'string',
			'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
		);
		return array(
			'id'           => array(
				'type'        => 'string',
				'description' => 'ID of a present condition. Alone it keeps that condition; with a type it replaces its settings. Leave out for a new one.',
			),
			'type'         => array(
				'type'        => 'string',
				'pattern'     => '^[A-Za-z0-9_-]+$',
				'description' => implode( ', ', array_keys( self::TYPES ) ) . ', or the name of a post type such as page to test for certain posts of it.',
			),
			'rule'         => array(
				'type'        => 'string',
				'description' => 'Such as is or isNot. A wrong rule is refused with the ones the type has.',
			),
			'values'       => array(
				'type'        => 'array',
				'maxItems'    => 100,
				'items'       => array( 'type' => 'string' ),
				'description' => 'Role names, post types, IDs of authors, posts, products or terms ("all_category" for every category), search texts, browsers, operating systems, or days such as monday.',
			),
			'user_ids'     => array(
				'type'        => 'array',
				'maxItems'    => 100,
				'items'       => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'description' => 'Single users for userRole, next to or instead of roles.',
			),
			'name'         => $text + array( 'description' => 'Name of the custom field, cookie or URL parameter. Left out, urlParameter looks at every parameter.' ),
			'value'        => $text + array( 'description' => 'What it is compared with.' ),
			'date'         => $date,
			'time'         => $time + array( 'description' => 'For isAfter and isBefore. Default 00:00.' ),
			'from_time'    => $time + array( 'description' => 'With until_time: only during these hours of the day.' ),
			'until_time'   => $time,
			'repeat'       => array(
				'type'        => 'string',
				'enum'        => array( 'monthly', 'annually' ),
				'description' => 'For isOnSpecificDate.',
			),
			'repeat_until' => $date,
			'repeat_times' => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 10,
			),
			'views'        => array(
				'type'        => 'integer',
				'minimum'     => 1,
				'description' => 'For numberOfViews: how often a visitor sees the element.',
			),
			'again_after'  => array(
				'type'        => 'integer',
				'minimum'     => 1,
				'description' => 'For numberOfViews: start counting again after so many again_unit.',
			),
			'again_unit'   => array(
				'type' => 'string',
				'enum' => array( 'days', 'hours', 'minutes' ),
			),
			'label'        => $text + array( 'description' => 'Shown in the builder.' ),
			'enabled'      => array(
				'type'        => 'boolean',
				'description' => 'false keeps the condition without using it.',
			),
		);
	}

	/** The stored list as objects, or null when it cannot be read. */
	public static function decode( string $stored ): ?array {
		if ( '' === $stored ) {
			return array();
		}
		$list = json_decode( (string) base64_decode( $stored, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores it.
		if ( ! is_array( $list ) ) {
			return null;
		}
		foreach ( $list as $entry ) {
			if ( ! is_object( $entry ) || ! is_string( $entry->condition ?? null ) || ! is_string( $entry->id ?? null ) || ! is_object( $entry->conditionSettings ?? null ) ) {
				return null;
			}
		}
		return $list;
	}

	/** Why this account may not bring in stored conditions, or null. Reads as leniently as Divi, which takes the field name from three places. */
	public static function field_refusal( string $stored ): ?string {
		// Divi reads damaged forms, too, so only the form that it writes is sure.
		$read = static function ( $text ): ?array {
			$list = is_string( $text ) && preg_match( '~^[A-Za-z0-9+/]+=*$~', $text ) ? json_decode( (string) base64_decode( $text, true ), true ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores it.
			return is_array( $list ) ? $list : null;
		};
		$unsure = 'is in a form that cannot be checked. Open and save it in the Visual Builder of the other site, and export it again.';
		$list   = $read( $stored );
		if ( null === $list ) {
			return $unsure;
		}
		foreach ( $list as $entry ) {
			if ( ! is_array( $entry ) ) {
				return $unsure;
			}
			if ( 'customField' !== ( $entry['condition'] ?? '' ) ) {
				continue;
			}
			$coded = $entry['conditionSettings']['selectConditionalMetaField'] ?? '';
			$field = '' === $coded ? array() : $read( $coded );
			if ( null === $field ) {
				return $unsure;
			}
			foreach ( array( 'customFieldName', 'selectedFieldName', 'selectedFieldValue' ) as $place ) {
				$name = $field[ $place ] ?? '';
				if ( is_string( $name ) && ! in_array( $name, array( '', 'manualCustomFieldName', 'manualCustomFieldValue' ), true ) ) {
					$refusal = Dynamic_Content::name_refusal( $name );
					if ( null !== $refusal ) {
						return $refusal;
					}
				}
			}
		}
		return null;
	}

	/** The way the builder encodes it. */
	public static function encode( array $list ): string {
		return base64_encode( self::json( $list ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- how Divi stores it.
	}

	private static function json( $data ): string {
		return (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	public static function match( array $list ): string {
		return array() !== $list && 'AND' === ( $list[0]->operator ?? 'OR' ) ? 'all' : 'any';
	}

	/** The new list: conditions named by ID alone stay the same objects. */
	public static function planned( array $before, array $wanted, ?string $match ): array {
		$present  = array();
		$list     = array();
		$sent     = array();
		$operator = 'all' === ( $match ?? self::match( $before ) ) ? 'AND' : 'OR';
		foreach ( $before as $entry ) {
			$present[ $entry->id ] = $entry;
		}
		foreach ( array_values( $wanted ) as $index => $condition ) {
			$id = (string) ( $condition['id'] ?? '' );
			if ( '' !== $id && ! isset( $present[ $id ] ) ) {
				throw new Refusal( sprintf( 'Condition %1$d: the element has no condition with the ID "%2$s", or it is listed twice.', $index, $id ) );
			}
			if ( '' !== $id && array( 'id' ) === array_keys( $condition ) ) {
				$list[] = $present[ $id ];
			} else {
				if ( '' !== $id && ! self::is_known( $present[ $id ]->condition ) ) {
					throw new Refusal( sprintf( 'Condition "%1$s" (%2$s) is not one this tool can change. Send its id alone to keep it, or change it in the Divi Builder.', $id, $present[ $id ]->condition ) );
				}
				if ( ! isset( $condition['type'] ) ) {
					throw new Refusal( sprintf( 'Condition %d needs a type. To keep a present condition send its id alone.', $index ) );
				}
				try {
					$settings = self::settings( $condition );
				} catch ( Refusal $e ) {
					throw new Refusal( sprintf( 'Condition %1$d (%2$s): %3$s', $index, $condition['type'], $e->getMessage() ) );
				}
				$sent[] = count( $list );
				$list[] = (object) array(
					'id'                => '' === $id ? wp_generate_uuid4() : $id,
					'condition'         => (string) $condition['type'],
					'conditionSettings' => (object) $settings,
					'operator'          => $operator,
				);
			}
			if ( '' !== $id ) {
				unset( $present[ $id ] );
			}
		}
		foreach ( $present as $id => $entry ) {
			if ( ! self::is_known( $entry->condition ) ) {
				throw new Refusal( sprintf( 'Condition "%1$s" (%2$s) is not one this tool can write again. Send its id to keep it, or remove it in the Divi Builder.', $id, $entry->condition ) );
			}
		}
		foreach ( $list as $index => $entry ) {
			if ( $operator !== ( $entry->operator ?? 'OR' ) ) {
				if ( ! self::is_known( $entry->condition ) ) {
					throw new Refusal( sprintf( 'With another match, condition "%1$s" (%2$s) would change, which this tool cannot write. Keep the present match, or change it in the Divi Builder.', $entry->id, $entry->condition ) );
				}
				$list[ $index ]           = clone $entry;
				$list[ $index ]->operator = $operator;
			}
		}
		if ( 'OR' === $operator ) {
			// A new match changes how Divi reads the conditions that stay, too.
			self::refuse_ignored( $list, self::match( $before ) === ( 'AND' === $operator ? 'all' : 'any' ) ? $sent : array_keys( $list ) );
		}
		return $list;
	}

	/** Whether this site has the type; others come from add-ons, or from a post type that is gone. */
	private static function is_known( string $type ): bool {
		try {
			return isset( self::TYPES[ $type ] ) || self::post_type( $type );
		} catch ( Refusal $e ) {
			return false;
		}
	}

	/** With "any", Divi uses only the last condition of most types and ignores the others. */
	private static function refuse_ignored( array $list, array $sent ): void {
		foreach ( $list as $index => $entry ) {
			foreach ( array_slice( $list, $index + 1, null, true ) as $later => $other ) {
				$same = $entry->condition === $other->condition && ! in_array( $entry->condition, array( 'dateTime', 'customField', 'urlParameter' ), true );
				$used = 'off' !== ( $entry->conditionSettings->enableCondition ?? 'on' ) && 'off' !== ( $other->conditionSettings->enableCondition ?? 'on' );
				if ( $same && $used && array() !== array_intersect( array( $index, $later ), $sent ) ) {
					throw new Refusal( sprintf( 'With match any, Divi uses one condition of the type %s and ignores the others. Put all values into one condition, or use match all.', $entry->condition ) );
				}
			}
		}
	}

	/** All settings Divi reads for a condition, in the order the builder stores them. */
	private static function settings( array $given ): array {
		$type     = (string) $given['type'];
		$posts_of = isset( self::TYPES[ $type ] ) ? null : self::post_type( $type );
		$rules    = null === $posts_of ? self::TYPES[ $type ][1] : self::IS;
		$rule     = (string) ( $given['rule'] ?? '' );
		if ( array() !== $rules && ! in_array( $rule, $rules, true ) ) {
			throw new Refusal( sprintf( 'the rule is one of: %s.', implode( ', ', $rules ) ) );
		}
		if ( in_array( $type, array( 'productPurchase', 'cartContents', 'productStock' ), true ) && ! class_exists( 'WooCommerce' ) ) {
			throw new Refusal( 'it needs WooCommerce, which is not active on this site.' );
		}
		self::only( $given, $type, $rule, $posts_of );

		$values   = array_values( array_unique( array_map( 'strval', $given['values'] ?? array() ) ) );
		$settings = array( 'displayRule' => $rule );
		$name     = trim( (string) ( $given['name'] ?? '' ) );
		$value    = (string) ( $given['value'] ?? '' );
		if ( in_array( $type, array( 'customField', 'cookie', 'urlParameter' ), true ) && ! in_array( $rule, self::WITHOUT_VALUE, true ) && '' === $value ) {
			throw new Refusal( sprintf( 'the rule %s needs a value.', $rule ) );
		}
		switch ( null === $posts_of ? $type : 'posts' ) {
			case 'loggedInStatus':
				break;
			case 'posts':
				$settings['dynamicPosts']  = self::posts( $values, array( $posts_of->name ) );
				$settings['postTypeLabel'] = $posts_of->label;
				break;
			case 'userRole':
				$ids = array_map( 'intval', $given['user_ids'] ?? array() );
				if ( array() === $values && array() === $ids ) {
					throw new Refusal( 'send values with role names, or user_ids.' );
				}
				$settings['userRoles'] = self::named( $values, array_map( 'translate_user_role', wp_roles()->role_names ), 'role' );
				$settings['userIds']   = implode( ',', $ids );
				break;
			case 'postType':
				$types = array();
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $object ) {
					$types[ $object->name ] = $object->label;
				}
				$settings['postTypes'] = self::named( self::some( $values ), $types, 'post type' );
				break;
			case 'author':
				$settings['authors'] = array();
				foreach ( self::some( $values ) as $id ) {
					$user = ctype_digit( $id ) ? get_userdata( (int) $id ) : false;
					if ( ! $user || ! is_user_member_of_blog( $user->ID ) ) {
						throw new Refusal( sprintf( '"%s" is not the ID of a user of this site.', $id ) );
					}
					$settings['authors'][] = array(
						'label' => $user->display_name,
						'value' => (string) $user->ID,
					);
				}
				break;
			case 'categories':
			case 'categoryPage':
			case 'tags':
			case 'tagPage':
				$settings[ self::TYPES[ $type ][2] ] = array_map(
					static function ( string $id ) use ( $type ): array {
						return self::term( $id, 'tags' === self::TYPES[ $type ][2] );
					},
					self::some( $values )
				);
				break;
			case 'pageVisit':
				$settings['pages'] = self::posts( $values, array( 'page' ) );
				break;
			case 'postVisit':
				$settings['pages'] = self::posts( $values, array_diff( get_post_types( array( 'public' => true ) ), array( 'page', 'attachment' ) ) );
				break;
			case 'productPurchase':
			case 'cartContents':
			case 'productStock':
				$settings['products'] = in_array( $rule, self::WITHOUT_PRODUCTS, true ) ? array() : self::posts( $values, array( 'product' ) );
				break;
			case 'dateArchive':
				$settings['dateArchive'] = self::date( (string) ( $given['date'] ?? '' ) );
				break;
			case 'searchResults':
				foreach ( self::some( $values ) as $query ) {
					if ( '' === trim( $query ) || false !== strpos( $query, ',' ) ) {
						throw new Refusal( 'a search text is not empty and holds no comma.' );
					}
				}
				$settings['specificSearchQueries'] = '';
				$settings['excludedSearchQueries'] = '';
				$settings[ $rule ]                 = implode( ',', $values );
				break;
			case 'dateTime':
				$settings += self::date_time( $given, $rule, $values );
				break;
			case 'numberOfViews':
				if ( ! isset( $given['views'] ) || isset( $given['again_after'] ) !== isset( $given['again_unit'] ) ) {
					throw new Refusal( 'send views, and again_after and again_unit together or not at all.' );
				}
				$settings = array(
					'numberOfViews'         => (int) $given['views'],
					'resetAfterDuration'    => isset( $given['again_after'] ) ? 'on' : 'off',
					'displayAgainAfter'     => (string) ( $given['again_after'] ?? '' ),
					'displayAgainAfterUnit' => (string) ( $given['again_unit'] ?? 'days' ),
				);
				break;
			case 'customField':
				$settings = array( 'selectConditionalMetaField' => self::custom_field( $rule, $name, $value ) );
				break;
			case 'urlParameter':
				$settings = array(
					'selectUrlParameter' => '' === $name ? 'anyUrlParameter' : 'specificUrlParameter',
					'urlParameterName'   => $name,
					'displayRule'        => $rule,
					'urlParameterValue'  => $value,
				);
				break;
			case 'browser':
				$settings['browsers'] = self::ticked( $values, self::BROWSERS );
				break;
			case 'operatingSystem':
				$settings['operatingSystems'] = self::ticked( $values, self::SYSTEMS );
				break;
			case 'cookie':
				if ( '' === $name ) {
					throw new Refusal( 'send the name of the cookie.' );
				}
				$settings['cookieName']  = $name;
				$settings['cookieValue'] = $value;
				break;
		}
		$label                       = trim( sanitize_text_field( (string) ( $given['label'] ?? '' ) ) );
		$settings['adminLabel']      = '' !== $label ? $label : ( null === $posts_of ? self::TYPES[ $type ][0] : $posts_of->label );
		$settings['enableCondition'] = false === ( $given['enabled'] ?? true ) ? 'off' : 'on';
		return $settings;
	}

	/** Refuses parts that this type and rule do not use, instead of dropping them. */
	private static function only( array $given, string $type, string $rule, ?object $posts_of ): void {
		$hours = array( 'from_time', 'until_time' );
		$uses  = array(
			'loggedInStatus' => array(),
			'userRole'       => array( 'values', 'user_ids' ),
			'dateArchive'    => array( 'date' ),
			'numberOfViews'  => array( 'views', 'again_after', 'again_unit' ),
			'customField'    => array( 'name', 'value' ),
			'urlParameter'   => array( 'name', 'value' ),
			'cookie'         => array( 'name', 'value' ),
		);
		$dates = array(
			'isAfter'             => array( 'date', 'time' ),
			'isBefore'            => array( 'date', 'time' ),
			'isOnSpecificDate'    => array_merge( array( 'date', 'repeat', 'repeat_until', 'repeat_times' ), $hours ),
			'isNotOnSpecificDate' => array_merge( array( 'date' ), $hours ),
			'isOnSpecificDays'    => array_merge( array( 'values' ), $hours ),
			'isFirstDayOfMonth'   => $hours,
			'isLastDayOfMonth'    => $hours,
		);
		$may   = 'dateTime' === $type ? $dates[ $rule ] : ( $uses[ $type ] ?? array( 'values' ) );
		if ( null === $posts_of && in_array( $rule, self::WITHOUT_VALUE, true ) ) {
			$may = array_diff( $may, array( 'value' ) );
		}
		if ( null === $posts_of && in_array( $rule, self::WITHOUT_PRODUCTS, true ) ) {
			$may = array();
		}
		$more = array_diff( array_keys( $given ), $may, array( 'id', 'type', 'label', 'enabled' ), 'numberOfViews' === $type ? array() : array( 'rule' ) );
		if ( array() !== $more ) {
			throw new Refusal( sprintf( 'it does not use %1$s here. It uses: %2$s.', implode( ', ', $more ), array() === $may ? 'nothing else' : implode( ', ', $may ) ) );
		}
	}

	private static function some( array $values ): array {
		if ( array() === $values ) {
			throw new Refusal( 'send values.' );
		}
		return $values;
	}

	private static function post_type( string $name ): object {
		$object = get_post_type_object( $name );
		if ( null === $object || ! is_post_type_viewable( $object ) || Bridge::is_divi_type( $name ) ) {
			throw new Refusal( sprintf( 'there is no such type. Use one of: %s, or the name of a public post type.', implode( ', ', array_keys( self::TYPES ) ) ) );
		}
		return $object;
	}

	private static function named( array $values, array $names, string $what ): array {
		$list = array();
		foreach ( $values as $value ) {
			if ( ! isset( $names[ $value ] ) ) {
				throw new Refusal( sprintf( 'there is no %1$s "%2$s" on this site. There are: %3$s.', $what, $value, implode( ', ', array_keys( $names ) ) ) );
			}
			$list[] = array(
				'label' => $names[ $value ],
				'value' => $value,
			);
		}
		return $list;
	}

	private static function posts( array $values, array $types ): array {
		$list = array();
		foreach ( self::some( $values ) as $id ) {
			$post = ctype_digit( $id ) ? get_post( (int) $id ) : null;
			if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, $types, true ) || ! current_user_can( 'read_post', $post->ID ) ) {
				throw new Refusal( sprintf( '"%1$s" is not the ID of a %2$s this account can read.', $id, implode( ' or ', $types ) ) );
			}
			$list[] = array(
				'label' => $post->post_title,
				'value' => (string) $post->ID,
			);
		}
		return $list;
	}

	/** One term, or every term of a taxonomy ("all_category"). */
	private static function term( string $id, bool $tags ): array {
		$all      = 0 === strpos( $id, 'all_' );
		$term     = ! $all && ctype_digit( $id ) ? get_term( (int) $id ) : null;
		$name     = $all ? substr( $id, 4 ) : ( $term instanceof \WP_Term ? $term->taxonomy : '' );
		$taxonomy = get_taxonomy( $name );
		if ( ! $taxonomy || ! is_taxonomy_viewable( $taxonomy ) || in_array( $name, self::TAGS, true ) !== $tags ) {
			throw new Refusal( sprintf( '"%1$s" is not the ID of a %2$s, nor "all_" with the name of its taxonomy.', $id, $tags ? 'tag' : 'category' ) );
		}
		return array(
			'label'      => $all ? 'All ' . $taxonomy->label : $term->name,
			'value'      => $id,
			'group'      => $taxonomy->label,
			'groupSlug'  => $name,
			'isCatchAll' => $all,
		);
	}

	/** Ticked boxes the way the builder stores them: each at its own place between bars. */
	private static function ticked( array $values, array $options ): string {
		$unknown = array_diff( self::some( $values ), $options );
		if ( array() !== $unknown ) {
			throw new Refusal( sprintf( '"%1$s" is not one of: %2$s.', reset( $unknown ), implode( ', ', $options ) ) );
		}
		return implode(
			'|',
			array_map(
				static function ( string $option ) use ( $values ): string {
					return in_array( $option, $values, true ) ? $option : '';
				},
				$options
			)
		);
	}

	private static function date( string $date ): string {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $part ) || ! checkdate( (int) $part[2], (int) $part[3], (int) $part[1] ) ) {
			throw new Refusal( 'send a date that exists, such as 2027-01-31.' );
		}
		return $date;
	}

	private static function date_time( array $given, string $rule, array $days ): array {
		$from  = $given['from_time'] ?? null;
		$until = $given['until_time'] ?? null;
		$today = current_datetime()->format( 'Y-m-d' );
		if ( ( null === $from ) !== ( null === $until ) || ( null !== $from && $from >= $until ) ) {
			throw new Refusal( 'send from_time and a later until_time together.' );
		}
		if ( isset( $given['repeat_until'], $given['repeat_times'] ) || ( ! isset( $given['repeat'] ) && ( isset( $given['repeat_until'] ) || isset( $given['repeat_times'] ) ) ) ) {
			throw new Refusal( 'repeat_until or repeat_times goes with repeat, one of them at a time.' );
		}
		$end = isset( $given['repeat_until'] ) ? 'untilDate' : ( isset( $given['repeat_times'] ) ? 'afterNumberOfTimes' : 'never' );
		return array(
			'date'                        => in_array( $rule, array( 'isOnSpecificDays', 'isFirstDayOfMonth', 'isLastDayOfMonth' ), true ) ? $today : self::date( (string) ( $given['date'] ?? '' ) ),
			'time'                        => (string) ( $given['time'] ?? '00:00' ),
			'weekdays'                    => 'isOnSpecificDays' === $rule ? self::ticked( $days, self::DAYS ) : '|',
			'allDay'                      => null === $from ? 'on' : 'off',
			'fromTime'                    => (string) ( $from ?? '00:00' ),
			'untilTime'                   => (string) ( $until ?? '00:00' ),
			'repeat'                      => isset( $given['repeat'] ) ? 'on' : 'off',
			'repeatFrequency'             => (string) ( $given['repeat'] ?? 'monthly' ),
			'repeatFrequencySpecificDays' => 'weekly',
			'repeatEnd'                   => $end,
			'repeatUntilDate'             => isset( $given['repeat_until'] ) ? self::date( (string) $given['repeat_until'] ) : $today,
			'repeatTimes'                 => (string) ( $given['repeat_times'] ?? 3 ),
		);
	}

	private static function custom_field( string $rule, string $name, string $value ): string {
		if ( ! Dynamic_Content::sees_custom_fields() ) {
			throw new Refusal( 'Divi\'s Role Editor does not let this account use custom fields ("Dynamic Content Custom Fields").' );
		}
		if ( '' === $name || Dynamic_Content::is_hidden( $name ) ) {
			throw new Refusal( 'send the name of a custom field that WordPress does not keep hidden.' );
		}
		$json = self::json(
			array(
				'displayRule'        => $rule,
				'selectedFieldName'  => 'manualCustomFieldName',
				'customFieldName'    => $name,
				'selectedFieldValue' => 'manualCustomFieldValue',
				'customFieldValue'   => $value,
			)
		);
		return base64_encode( $json ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- how Divi stores it.
	}

	/** A stored condition in the form callers send it, or with Divi's own settings when there is no such form. */
	public static function describe( object $entry ): array {
		$type  = $entry->condition;
		$data  = json_decode( self::json( $entry->conditionSettings ), true );
		$reply = array(
			'id'      => $entry->id,
			'type'    => $type,
			'label'   => (string) ( $data['adminLabel'] ?? '' ),
			'enabled' => 'off' !== ( $data['enableCondition'] ?? 'on' ),
		);
		if ( 'customField' === $type ) {
			if ( ! Dynamic_Content::sees_custom_fields() ) {
				return $reply + array( 'name' => Dynamic_Content::HIDDEN );
			}
			$field = (array) json_decode( (string) base64_decode( (string) ( $data['selectConditionalMetaField'] ?? '' ), true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores it.
			if ( 'manualCustomFieldName' === ( $field['selectedFieldName'] ?? '' ) && 'manualCustomFieldValue' === ( $field['selectedFieldValue'] ?? '' ) ) {
				return $reply + self::filled(
					array(
						'rule'  => $field['displayRule'] ?? '',
						'name'  => $field['customFieldName'] ?? '',
						'value' => in_array( $field['displayRule'] ?? '', self::WITHOUT_VALUE, true ) ? '' : ( $field['customFieldValue'] ?? '' ),
					)
				);
			}
			return $reply + array( 'divi_settings' => array( 'selectConditionalMetaField' => $field ) );
		}
		$known = isset( self::TYPES[ $type ] ) ? self::TYPES[ $type ] : ( isset( $data['dynamicPosts'] ) ? array( '', self::IS, 'dynamicPosts' ) : null );
		$rule  = (string) ( $data['displayRule'] ?? '' );
		if ( null === $known || ( array() !== $known[1] && ! in_array( $rule, $known[1], true ) ) ) {
			return $reply + array( 'divi_settings' => (object) $data );
		}
		$parts = array( 'rule' => $rule );
		if ( null !== $known[2] ) {
			$parts['values'] = array_map( 'strval', array_column( (array) ( $data[ $known[2] ] ?? array() ), 'value' ) );
			$parts['names']  = array_map( 'strval', array_column( (array) ( $data[ $known[2] ] ?? array() ), 'label' ) );
		}
		switch ( $type ) {
			case 'userRole':
				$parts['user_ids'] = array_values( array_filter( array_map( 'intval', explode( ',', (string) ( $data['userIds'] ?? '' ) ) ) ) );
				break;
			case 'dateArchive':
				$parts['date'] = $data['dateArchive'] ?? '';
				break;
			case 'searchResults':
				$parts['values'] = explode( ',', (string) ( $data[ $rule ] ?? '' ) );
				break;
			case 'browser':
			case 'operatingSystem':
				$parts['values'] = array_values( array_filter( explode( '|', (string) ( $data[ $type . 's' ] ?? '' ) ) ) );
				break;
			case 'cookie':
				$parts['name']  = $data['cookieName'] ?? '';
				$parts['value'] = in_array( $rule, self::WITHOUT_VALUE, true ) ? '' : ( $data['cookieValue'] ?? '' );
				break;
			case 'urlParameter':
				$parts['name']  = 'anyUrlParameter' === ( $data['selectUrlParameter'] ?? '' ) ? '' : ( $data['urlParameterName'] ?? '' );
				$parts['value'] = in_array( $rule, self::WITHOUT_VALUE, true ) ? '' : ( $data['urlParameterValue'] ?? '' );
				break;
			case 'numberOfViews':
				$parts = array( 'views' => (int) ( $data['numberOfViews'] ?? 0 ) );
				if ( 'on' === ( $data['resetAfterDuration'] ?? '' ) ) {
					$parts['again_after'] = (int) ( $data['displayAgainAfter'] ?? 0 );
					$parts['again_unit']  = $data['displayAgainAfterUnit'] ?? '';
				}
				break;
			case 'dateTime':
				$parts += self::described_date( $data, $rule );
				if ( isset( $parts['repeat'] ) && 'isOnSpecificDays' === $rule ) {
					return $reply + array( 'divi_settings' => (object) $data );
				}
				break;
		}
		return $reply + self::filled( $parts );
	}

	private static function described_date( array $data, string $rule ): array {
		$parts = array();
		if ( 'isOnSpecificDays' === $rule ) {
			$parts['values'] = array_values( array_filter( explode( '|', (string) ( $data['weekdays'] ?? '' ) ) ) );
			if ( 'weekly' !== ( $data['repeatFrequencySpecificDays'] ?? 'weekly' ) ) {
				$parts['repeat'] = $data['repeatFrequencySpecificDays'];
			}
		} elseif ( ! in_array( $rule, array( 'isFirstDayOfMonth', 'isLastDayOfMonth' ), true ) ) {
			$parts['date'] = $data['date'] ?? '';
		}
		if ( in_array( $rule, array( 'isAfter', 'isBefore' ), true ) ) {
			$parts['time'] = $data['time'] ?? '';
		} elseif ( 'off' === ( $data['allDay'] ?? 'on' ) ) {
			$parts['from_time']  = $data['fromTime'] ?? '';
			$parts['until_time'] = $data['untilTime'] ?? '';
		}
		if ( 'isOnSpecificDate' === $rule && 'on' === ( $data['repeat'] ?? 'off' ) ) {
			$parts['repeat'] = $data['repeatFrequency'] ?? '';
			if ( 'untilDate' === ( $data['repeatEnd'] ?? '' ) ) {
				$parts['repeat_until'] = $data['repeatUntilDate'] ?? '';
			} elseif ( 'afterNumberOfTimes' === ( $data['repeatEnd'] ?? '' ) ) {
				$parts['repeat_times'] = (int) ( $data['repeatTimes'] ?? 0 );
			}
		}
		return $parts;
	}

	private static function filled( array $parts ): array {
		return array_filter(
			$parts,
			static function ( $part ): bool {
				return '' !== $part && array() !== $part;
			}
		);
	}

	/** What the caller should know about these conditions, given as describe() returns them. */
	public static function warnings( array $conditions ): array {
		$types = array_unique( array_intersect( array_column( $conditions, 'type' ), self::NOT_FOR_CACHES ) );
		return array() === $types ? array() : array( sprintf( 'The outcome of %s changes between visitors or over time. Leave this page out of every page cache, or visitors may see a copy made for someone else.', implode( ', ', $types ) ) );
	}

	/**
	 * Tells Divi which visits to remember. Divi does this itself only when its own builder saves a page,
	 * and without it a pageVisit or postVisit condition never sees a visit.
	 */
	public static function track_visits( int $post_id ): void {
		$ids = array();
		preg_match_all( '/\sdisplay_conditions="([^"]*)"/', (string) get_post_field( 'post_content', $post_id, 'raw' ), $found );
		foreach ( $found[1] as $stored ) {
			foreach ( (array) self::decode( $stored ) as $entry ) {
				if ( in_array( $entry->condition, array( 'pageVisit', 'postVisit' ), true ) ) {
					$ids = array_merge( $ids, array_map( 'intval', array_column( json_decode( self::json( $entry->conditionSettings->pages ?? array() ), true ), 'value' ) ) );
				}
			}
		}
		$ids     = array_values( array_unique( array_filter( $ids ) ) );
		$tracked = get_option( self::VISITS_OPTION, array() );
		$tracked = is_array( $tracked ) ? $tracked : array();
		if ( array() === $ids ) {
			if ( ! isset( $tracked[ $post_id ] ) ) {
				return;
			}
			unset( $tracked[ $post_id ] );
		} else {
			$tracked[ $post_id ] = $ids;
		}
		update_option( self::VISITS_OPTION, $tracked );
	}
}

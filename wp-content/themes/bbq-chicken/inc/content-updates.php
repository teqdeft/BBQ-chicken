<?php
/**
 * One-off content updates for sites whose content is already in ACF (page sections, card posts).
 * Each update runs once, in order (option bbq_content_version), right after the card posts are set up, and only
 * changes what still holds the old design text or image, so anything edited in the admin stays as it is.
 *
 *   1  Menu follows the updated Figma menu: new sections "Meals and boxes" and "Something to drink", the sides
 *      before the sauces, burger and wrap as separate chicken cards, new card and side texts, British spelling
 *      in two sauces; Discover's ChiBBoQ text ends with "tenders" (no wings on the menu).
 *   2  Figma "Design v5": no "More brands coming soon" card; a "Real Korean Fried Chicken" food card; the three
 *      Madrid kitchens on the home map; the Madrid and London press releases as short news posts; BLT's restaurant
 *      renders for the franchise formats (Shop-in-shop second); new Discover food cut-outs; square meal photos
 *      (Felix's Choice and the Family Meal Box for real); the glazed Korean fried chicken on the Menu; confirmed
 *      spice levels for the sauces ("Not spicy"); the Monster drinks as their own group; a new portrait of
 *      Emma Heckel; the new inauguration photo on the Spain story.
 *   3  The cookie policy shows Cookiebot's list of cookies ([cookie_declaration]) at the end of section 4.
 *   4  BLT's feedback (25 Nov 2026): the social media links, ChiBBoQ's Instagram behind the "Follow ChiBBoQ"
 *      buttons, and the boneless photo for "Real Korean Fried Chicken" (food card and Menu).
 *   5  BLT's structure and UX feedback (30 Nov 2026): own pages for Markets and for ChiBBoQ and friends; Markets
 *      leaves the top level of the header menu and sits under both "Discover bb.q" and "Franchise"; menu links to
 *      #markets and #chibboq point at the new pages; the Markets section's second button opens the world map
 *      pop-up ("Where is bb.q Chicken?"); Discover's "See the European markets" goes to the Markets page.
 *   6  Footer credit: "Studio Ubique" links to studioubique.com.
 *   7  BLT's Spanish copy (brief of 30 Nov 2026): inc/translations-es.php as human-reviewed TranslatePress
 *      translations. Runs again on a later admin visit if TranslatePress or Spanish wasn't ready yet.
 *   8  The Spanish copy again, corrected: where the brief wants another wording in one place (footer menu,
 *      home food cards, Menu chicken card, franchise moving band, Real estate hero/criteria/form) the theme now
 *      prints it there (inc/translations-es-places.php); the benefit title "La cadena de suministro"; the cookie
 *      policy's "Technical" back to its own translation.
 *   9  BLT's review of the Spanish site (4 Dec 2026): ten Spanish texts (inc/translations-es.php, last group), and
 *      no more Just Eat in Spain: removed from the order menu's platforms and the home page's ordering links,
 *      their notes and the Madrid opening article.
 *  10  Careers: the three head-office roles from BLT's "New Positions needed" (Development Manager Iberia,
 *      Design & Construction Lead, Franchise Development Lead) after the vacancies already on the page.
 *  11  Cookie policy (BLT's lawyers, December 2026): the paragraph on international data transfers in section 4,
 *      and the Spanish site shows the policy's own Spanish text instead of the machine translation.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Re-number a page's stored sections. $order lists, per new position, an old section index (int) or the name
 * of a new layout (string, added without content: it shows its design defaults). Unlisted sections are removed.
 */
function bbq_sections_reorder( $post_id, $order ) {
	global $wpdb;
	$old = bbq_stored_sections( $post_id );
	if ( null === $old ) {
		return false;
	}
	$map     = array();
	$layouts = array();
	foreach ( array_values( $order ) as $pos => $item ) {
		if ( is_int( $item ) ) {
			if ( ! isset( $old[ $item ] ) ) {
				return false;
			}
			$map[ $item ] = $pos;
			$layouts[]    = $old[ $item ];
		} else {
			$layouts[] = (string) $item;
		}
	}
	// rename the meta keys in place (by meta id), so every value stays exactly as stored
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key REGEXP %s", $post_id, '^_?sections_[0-9]+_' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $rows as $r ) {
		if ( ! preg_match( '/^(_?)sections_(\d+)_(.+)$/', $r->meta_key, $m ) ) {
			continue;
		}
		$i = (int) $m[2];
		if ( ! isset( $map[ $i ] ) ) {
			$wpdb->delete( $wpdb->postmeta, array( 'meta_id' => $r->meta_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} elseif ( $map[ $i ] !== $i ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $m[1] . 'sections_' . $map[ $i ] . '_' . $m[3] ), array( 'meta_id' => $r->meta_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
		}
	}
	wp_cache_delete( $post_id, 'post_meta' );
	update_post_meta( $post_id, 'sections', $layouts );
	return true;
}

/** Re-order the rows of a stored repeater ($name, e.g. sections_3_sides): $order lists the old row indexes. */
function bbq_rows_reorder( $post_id, $name, $order ) {
	global $wpdb;
	$to   = array_flip( array_map( 'intval', array_values( $order ) ) );
	$like = $wpdb->esc_like( $name . '_' ) . '%';
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key FROM {$wpdb->postmeta} WHERE post_id = %d AND ( meta_key LIKE %s OR meta_key LIKE %s )", $post_id, $like, '\_' . $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $rows as $r ) {
		if ( ! preg_match( '/^(_?)' . preg_quote( $name, '/' ) . '_(\d+)_(.+)$/', $r->meta_key, $m ) || ! isset( $to[ (int) $m[2] ] ) || $to[ (int) $m[2] ] === (int) $m[2] ) {
			continue;
		}
		$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $m[1] . $name . '_' . $to[ (int) $m[2] ] . '_' . $m[3] ), array( 'meta_id' => $r->meta_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
	}
	wp_cache_delete( $post_id, 'post_meta' );
}

/** Save a stored section's fields with the design defaults (section $i of the page, 0-based). */
function bbq_section_fill( $post_id, $i, $layout ) {
	if ( false === $i || ! function_exists( 'update_sub_field' ) ) {
		return;
	}
	$schema = array_filter(
		bbq_layout_schema( $layout, $post_id ),
		function ( $f ) {
			return 'message' !== $f['type']; // notes for editors store nothing
		}
	);
	foreach ( bbq_acf_values( $schema, array(), 'field_' . $layout . '_' ) as $key => $value ) {
		update_sub_field( array( 'field_bbq_page_sections', $i + 1, $key ), $value, $post_id );
	}
}

/** The index of a page's first stored section with this layout, or false. */
function bbq_section_index( $post_id, $layout ) {
	$i = array_search( $layout, (array) bbq_stored_sections( $post_id ), true );
	return false === $i ? false : (int) $i;
}

/** Set a stored field (meta key) to $new if it still holds $old. Returns 1 when changed. */
function bbq_meta_swap( $post_id, $key, $old, $new ) {
	if ( ! metadata_exists( 'post', $post_id, $key ) || (string) get_post_meta( $post_id, $key, true ) !== (string) $old ) {
		return 0;
	}
	update_post_meta( $post_id, $key, $new );
	return 1;
}

/**
 * Update the card post titled $title: each field => array( old, new ) changes only while it holds the old value
 * (images: theme file names, matched through the Media Library imports). $new_title renames the post.
 */
function bbq_card_update( $type, $title, $fields, $new_title = '' ) {
	$t     = bbq_card_types()[ $type ];
	$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'title' => $title, 'numberposts' => 1 ) );
	if ( ! $posts ) {
		return 0;
	}
	$id = $posts[0]->ID;
	$n  = 0;
	foreach ( $fields as $field => $pair ) {
		list( $old, $new ) = $pair;
		$cur = get_post_meta( $id, $t['prefix'] . '_' . $field, true );
		if ( 'image' === $t['fields'][ $field ][0] ) {
			$media = (array) get_option( 'bbq_asset_media', array() );
			if ( empty( $media[ $old ] ) || (int) $cur !== (int) $media[ $old ] ) {
				continue;
			}
			$new = bbq_acf_import_asset( $new );
			if ( ! $new ) {
				continue;
			}
		} elseif ( (string) $cur !== (string) $old ) {
			continue;
		}
		update_field( 'field_' . $t['prefix'] . '_' . $field, $new, $id );
		$n++;
	}
	if ( '' !== $new_title && $new_title !== $title ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => $new_title ) );
		$n++;
	}
	return $n;
}

/** 1 · The menu as in the updated Figma design (see the top of this file). */
function bbq_content_update_1() {
	$log  = array();
	$menu = bbq_find_page( 'menu' );
	if ( $menu && null !== bbq_stored_sections( $menu->ID ) ) {
		$id  = $menu->ID;
		$old = bbq_stored_sections( $id );
		if ( ! in_array( 'menu_meals', $old, true ) && ! in_array( 'menu_drinks', $old, true ) ) {
			$order = array_keys( $old );
			$pos   = function ( $layout ) use ( &$order, $old ) {
				foreach ( $order as $k => $v ) {
					if ( is_int( $v ) && $old[ $v ] === $layout ) {
						return $k;
					}
				}
				return false;
			};
			// the sides move up, before the sauces
			$s = $pos( 'menu_sides' );
			$c = $pos( 'menu_sauces' );
			if ( false !== $s && false !== $c && $s > $c ) {
				$item = $order[ $s ];
				array_splice( $order, $s, 1 );
				array_splice( $order, $c, 0, array( $item ) );
			}
			// meals and boxes before the chicken (else after the hero)
			$k = $pos( 'menu_the_chicken' );
			if ( false === $k ) {
				$h = $pos( 'menu_hero' );
				$k = false === $h ? 0 : $h + 1;
			}
			array_splice( $order, $k, 0, array( 'menu_meals' ) );
			// something to drink after the sauces (else before the closing call to action)
			$c = $pos( 'menu_sauces' );
			if ( false === $c ) {
				$z = $pos( 'menu_closing_call_to_action' );
				$k = false === $z ? count( $order ) : $z;
			} else {
				$k = $c + 1;
			}
			array_splice( $order, $k, 0, array( 'menu_drinks' ) );
			if ( bbq_sections_reorder( $id, $order ) ) {
				// fill the new sections with the design content, as the move into ACF did for every section
				foreach ( array( 'menu_meals', 'menu_drinks' ) as $layout ) {
					bbq_section_fill( $id, bbq_section_index( $id, $layout ), $layout );
				}
				$log[] = 'Menu: sections "Meals and boxes" and "Something to drink" added, the sides now come before the sauces.';
			}
		}
		// the sides: coleslaw before tteokbokki, shorter texts, no drinks line in the intro
		$i = bbq_section_index( $id, 'menu_sides' );
		if ( false !== $i ) {
			$rows   = 'sections_' . $i . '_sides';
			$count  = (int) get_post_meta( $id, $rows, true );
			$titles = array();
			for ( $r = 0; $r < $count; $r++ ) {
				$titles[] = (string) get_post_meta( $id, $rows . '_' . $r . '_title', true );
			}
			$t = array_search( 'Tteokbokki', $titles, true );
			if ( false !== $t && isset( $titles[ $t + 1 ] ) && 'Coleslaw' === $titles[ $t + 1 ] ) {
				$order = range( 0, $count - 1 );
				$order[ $t ] = $t + 1;
				$order[ $t + 1 ] = $t;
				bbq_rows_reorder( $id, $rows, $order );
			}
			$n = bbq_meta_swap( $id, 'sections_' . $i . '_sides_lead', 'To drink: water, Coca-Cola, Fanta, Sprite, Fuze Tea, Aquarius and Monster. Allergen and nutrition information per market will be published here.', 'Allergen and nutrition information per market will be published here.' );
			for ( $r = 0; $r < $count; $r++ ) {
				$n += bbq_meta_swap( $id, $rows . '_' . $r . '_text', 'Golden, crispy fries with our signature spiced cheese seasoning.', 'Golden, crispy fries with our signature spiced cheese touch.' );
				$n += bbq_meta_swap( $id, $rows . '_' . $r . '_text', 'Korean rice cakes slow-cooked in our traditional spicy sauce (Classic Spicy), or the creamier Rose, with cream and a touch of heat.', 'Korean rice cakes, Classic Spicy or creamy Rose.' );
			}
			if ( $n || false !== $t ) {
				$log[] = 'Menu: sides updated.';
			}
		}
	}
	// chicken cards: the burger and the wrap get their own cards, shorter texts
	$n  = bbq_card_update( 'chicken_card', 'Real Korean Fried Chicken', array( 'text' => array( '2, 4 or 8 crispy, juicy pieces of our authentic Korean fried chicken, made to the original recipe.', 'Crispy, juicy pieces made to the original recipe. 2, 4 or 8 pieces.' ) ) );
	$n += bbq_card_update( 'chicken_card', 'Real Crispy Tenders', array( 'text' => array( '3, 6 or 12 original crispy chicken strips, with 1, 2 or 4 sauces.', 'Original crispy chicken strips. 3, 6 or 12 pieces, with 1, 2 or 4 sauces.' ) ) );
	$n += bbq_card_update(
		'chicken_card',
		'Meals and meal boxes',
		array(
			'text'  => array( 'Any favourite with fries and a drink: tenders, Korean fried chicken, a burger, a wrap or a bowl. Also as a Meal Box for 2 or a Family Meal Box.', 'Crispy golden chicken with fresh vegetables and sauce in a soft bun.' ),
			'image' => array( 'cut-fries.png', 'cut-burger.png' ),
			'alt'   => array( 'Fries in a bb.q fries box', 'A crispy chicken burger' ),
		),
		'Crispy Chicken Burger'
	);
	$n += bbq_card_update(
		'chicken_card',
		'Burgers and wraps',
		array(
			'text'  => array( 'A crispy chicken burger with fresh vegetables and sauce in a soft bun, or crispy chicken strips in a wrap with fresh vegetables.', 'Crispy, juicy chicken strips in a wrap with fresh vegetables.' ),
			'image' => array( 'cut-burger.png', 'cut-wrap.png' ),
			'alt'   => array( 'A crispy chicken burger', 'A crispy chicken wrap' ),
		),
		'Crispy Chicken Wrap'
	);
	$n += bbq_card_update( 'chicken_card', 'Rice and salad bowls', array( 'text' => array( 'Crispy chicken strips on white rice or on lettuce and mixed vegetables, with fresh vegetables and our special sauce.', 'Crispy chicken strips with fresh vegetables and our special sauce, on rice or salad.' ) ) );
	$n += bbq_card_update( 'chicken_card', 'Mega Party Bucket', array( 'text' => array( '24 crispy tenders, 16 pieces of Korean fried chicken or a combo of both, each with a 1.25 kg bucket of fries.', '24 tenders, 16 pieces, or 12 tenders with 8 pieces, each with 1.25 kg of fries.' ) ) );
	if ( $n ) {
		$log[] = 'Chicken cards updated (' . $n . ' changes).';
	}
	// sauces: British spelling
	$n  = bbq_card_update( 'menu_sauce', 'Galbi Mayo Sauce', array( 'text' => array( 'Creamy mayonnaise infused with sweet and savory Galbi BBQ flavor.', 'Creamy mayonnaise infused with sweet and savoury Galbi BBQ flavour.' ) ) );
	$n += bbq_card_update( 'menu_sauce', 'Cheesling Sauce', array( 'text' => array( 'Irresistible cheddar cheese seasoning with a sweet and savory twist.', 'Irresistible cheddar cheese seasoning with a sweet and savoury twist.' ) ) );
	if ( $n ) {
		$log[] = 'Sauces updated (' . $n . ' changes).';
	}
	// Discover: no wings on the menu
	$discover = bbq_find_page( 'discover' );
	$i        = $discover ? bbq_section_index( $discover->ID, 'discover_chibboq' ) : false;
	if ( false !== $i ) {
		$text = 'ChiBBoQ, Ollie and Chiky are the softest residents of Genesis Village. They live on our boxes and bags, pop up in restaurants now and then, and keep the youngest guests busy while the grown-ups finish the ';
		if ( bbq_meta_swap( $discover->ID, 'sections_' . $i . '_mascot_text', $text . 'wings.', $text . 'tenders.' ) ) {
			$log[] = 'Discover: ChiBBoQ text ends with "tenders".';
		}
	}
	return $log;
}

/** A theme image in the Media Library (imported once), with an alt text when it has none yet. 0 if missing. */
function bbq_media_with_alt( $file, $alt ) {
	$id = bbq_acf_import_asset( $file );
	if ( $id && '' !== $alt && '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return $id;
}

/** Point a stored image field (meta key) at theme image $new while it still holds theme image $old. Returns 1 when changed. */
function bbq_image_swap( $post_id, $key, $old, $new, $alt = '' ) {
	$media = (array) get_option( 'bbq_asset_media', array() );
	if ( empty( $media[ $old ] ) || (int) get_post_meta( $post_id, $key, true ) !== (int) $media[ $old ] ) {
		return 0;
	}
	$id = bbq_media_with_alt( $new, $alt );
	if ( ! $id ) {
		return 0;
	}
	update_post_meta( $post_id, $key, $id );
	return 1;
}

/** Set a stored option (ACF "Website settings") to $new if it still holds $old. Returns 1 when changed. */
function bbq_option_swap( $name, $old, $new ) {
	if ( (string) get_option( 'options_' . $name, '' ) !== (string) $old ) {
		return 0;
	}
	update_option( 'options_' . $name, $new );
	return 1;
}

/** 2 · Figma "Design v5" (see the top of this file). */
function bbq_content_update_2() {
	$log  = array();
	$home = (int) get_option( 'page_on_front' );
	$nl   = function ( $s ) {
		return str_replace( "\r\n", "\n", (string) $s );
	};

	if ( $home && null !== bbq_stored_sections( $home ) ) {
		// intro: one brand card, no "More brands coming soon"
		$i = bbq_section_index( $home, 'home_intro' );
		if ( false !== $i && bbq_meta_swap( $home, 'sections_' . $i . '_brands_soon_show', '1', '0' ) ) {
			$log[] = 'Home: the "More brands coming soon" card is switched off.';
		}
		// find bb.q near you: the card on the map lists the three kitchens
		$i = bbq_section_index( $home, 'home_find_bb_q_near_you' );
		if ( false !== $i ) {
			$n   = bbq_meta_swap( $home, 'sections_' . $i . '_kitchen_name', 'Opening hours', 'bb.q Madrid · 3 kitchens' );
			$key = 'sections_' . $i . '_kitchen_info';
			if ( metadata_exists( 'post', $home, $key ) && "Sunday to Thursday: 12:00 to 23:00\nFriday and Saturday: 12:00 to midnight" === $nl( get_post_meta( $home, $key, true ) ) ) {
				update_post_meta( $home, $key, "Calle Zabaleta 1, Calle Felipe Fraile 5 and Calle José Calvo 10\nDelivery only\nSunday to Thursday: 12:00 to 23:00\nFriday and Saturday: 12:00 to midnight" );
				$n++;
			}
			if ( $n ) {
				$log[] = 'Home: the map card lists the three Madrid kitchens.';
			}
		}
	}

	// the map: centred between the three kitchens, one delivery area around them
	$old = array( 'map_lat' => '40.4168', 'map_lng' => '-3.7038', 'map_zoom' => '13', 'map_radius' => '2400' );
	$new = array( 'map_lat' => '40.4319', 'map_lng' => '-3.6831', 'map_zoom' => '12', 'map_radius' => '4600' );
	$same = true;
	foreach ( $old as $k => $v ) {
		$same = $same && (string) get_option( 'options_' . $k, $v ) === $v;
	}
	if ( $same ) {
		$n = 0;
		foreach ( $new as $k => $v ) {
			$n += bbq_option_swap( $k, $old[ $k ], $v );
		}
		if ( $n ) {
			$log[] = 'Delivery map: centred on the three Madrid kitchens.';
		}
	}

	// food card "Real Korean Fried Chicken", after the tenders
	if ( post_type_exists( 'food_card' ) && get_posts( array( 'post_type' => 'food_card', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) )
		&& ! get_posts( array( 'post_type' => 'food_card', 'post_status' => 'any', 'title' => 'Real Korean Fried Chicken', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
		$cards   = get_posts( array( 'post_type' => 'food_card', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		$tenders = 0;
		$order   = count( $cards );
		foreach ( $cards as $c ) {
			if ( 'Real Crispy Tenders' === $c->post_title ) {
				$tenders = $c->ID;
				$order   = (int) $c->menu_order + 1;
			}
		}
		foreach ( $cards as $c ) {
			if ( (int) $c->menu_order >= $order ) {
				wp_update_post( array( 'ID' => $c->ID, 'menu_order' => (int) $c->menu_order + 1 ) );
			}
		}
		$id = wp_insert_post( array( 'post_type' => 'food_card', 'post_status' => 'publish', 'post_title' => 'Real Korean Fried Chicken', 'menu_order' => $order ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_field( 'field_food_text', 'Crispy, juicy pieces made to the original recipe. 2, 4 or 8 pieces.', $id );
			update_field( 'field_food_tag', '3 sizes', $id );
			update_field( 'field_food_style', 'dark', $id );
			update_field( 'field_food_desktop_only', 0, $id );
			$img = bbq_media_with_alt( 'cut-korean-fried-chicken.png', 'Korean fried chicken glazed in Secret Sauce, on a plate' );
			if ( $img ) {
				update_field( 'field_food_photo', $img, $id );
			}
			// a slider with picked cards gets it after the tenders too
			$i = $home ? bbq_section_index( $home, 'home_the_food' ) : false;
			if ( false !== $i ) {
				$key  = 'sections_' . $i . '_food_cards_pick';
				$pick = array_map( 'strval', (array) get_post_meta( $home, $key, true ) );
				$at   = array_search( (string) $tenders, $pick, true );
				if ( $pick && false !== $at ) {
					array_splice( $pick, $at + 1, 0, array( (string) $id ) );
					update_post_meta( $home, $key, $pick );
				}
			}
			$log[] = 'Food cards: "Real Korean Fried Chicken" added after the tenders.';
		}
	}

	// news: the Madrid and London press releases (23 Nov 2026) replace the two placeholder posts, as short
	// articles (the photos follow; until then the cards show the logo)
	$p_ = function ( $text ) {
		return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->";
	};
	$madrid = 'bb.q Chicken now delivers across Madrid from three kitchens, at Calle Zabaleta, Calle Felipe Fraile and Calle José Calvo. Order through Uber Eats, Glovo or Just Eat.';
	$london = 'bb.q Chicken opens in London in early December.';
	$news   = array(
		array(
			'old'     => '[Madrid openings article, supplied by BLT]',
			'title'   => 'Three bb.q kitchens now open in Madrid',
			'date'    => '2026-11-23 09:00:00',
			'card'    => '23 Nov 2026 · Madrid',
			'line'    => '23 November 2026 · Madrid',
			'label'   => 'Press / Madrid',
			'stub'    => '[Article on the three Madrid kitchens, supplied by BLT.]',
			'excerpt' => $madrid,
			'content' => $p_( $madrid ) . "\n\n" . $p_( 'The kitchens are delivery only and open Sunday to Thursday from 12:00 to 23:00, and Friday and Saturday from 12:00 to midnight. <a href="' . esc_url( home_url( '/#find' ) ) . '">Enter your postcode</a> to see if we deliver to you.' ),
		),
		array(
			'old'     => '[UK openings article, supplied by BLT]',
			'title'   => 'bb.q Chicken opens in London in early December',
			'date'    => '2026-11-23 08:00:00',
			'card'    => '23 Nov 2026 · United Kingdom',
			'line'    => '23 November 2026 · United Kingdom',
			'label'   => 'Press / United Kingdom',
			'stub'    => '[Article on the UK openings, supplied by BLT.]',
			'excerpt' => $london,
			'content' => $p_( $london ) . "\n\n" . $p_( 'We will share the details and how to order here as soon as it opens.' ),
		),
	);
	foreach ( $news as $n ) {
		$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => $n['old'], 'numberposts' => 1 ) );
		if ( ! $posts ) {
			$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => $n['title'], 'numberposts' => 1 ) );
		}
		if ( ! $posts ) {
			continue;
		}
		$p    = $posts[0];
		$data = array( 'ID' => $p->ID );
		if ( $n['old'] === $p->post_title ) {
			$data += array( 'post_title' => $n['title'], 'post_date' => $n['date'], 'post_date_gmt' => get_gmt_from_date( $n['date'] ) );
		}
		if ( '' === trim( (string) $p->post_excerpt ) ) {
			$data['post_excerpt'] = $n['excerpt'];
		}
		// the article text replaces the placeholder text only; the card stops being a placeholder with it
		$stub = $n['stub'] === trim( wp_strip_all_tags( (string) $p->post_content ) );
		if ( $stub ) {
			$data['post_content'] = $n['content'];
		}
		if ( count( $data ) > 1 ) {
			wp_update_post( wp_slash( $data ) );
		}
		bbq_meta_swap( $p->ID, 'news_card_meta', '[Date]' . strstr( $n['card'], ' · ' ), $n['card'] ); // "[Date] · Madrid" → "23 Nov 2026 · Madrid"
		bbq_meta_swap( $p->ID, 'news_date_line', '', $n['line'] );
		bbq_meta_swap( $p->ID, 'news_label', '', $n['label'] );
		if ( $stub ) {
			bbq_meta_swap( $p->ID, 'news_placeholder', '1', '0' );
		}
		if ( count( $data ) > 1 ) {
			$log[] = 'News: "' . $n['title'] . '" (23 Nov 2026) published.';
		}
	}
	// the Spain story: the new inauguration photo (card, featured image and the photo in the article)
	$spain_story = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => "Spain is bb.q's door to Europe", 'numberposts' => 1 ) );
	if ( $spain_story ) {
		$sp    = $spain_story[0];
		$media = (array) get_option( 'bbq_asset_media', array() );
		$old   = ! empty( $media['news-europe-hq.jpg'] ) ? (int) $media['news-europe-hq.jpg'] : 0;
		$thumb = (int) get_post_thumbnail_id( $sp );
		if ( ! $old && $thumb && 'news-europe-hq.jpg' === basename( (string) get_post_meta( $thumb, '_wp_attached_file', true ) ) ) {
			$old = $thumb; // imported with the news posts, not through the theme's image list
		}
		if ( $old && ( $thumb === $old || false !== strpos( $sp->post_content, 'wp-image-' . $old . '"' ) ) ) {
			$new = bbq_media_with_alt( 'news-europe-hq-ceremony.jpg', 'Officials from Genesis BBQ Group and BLT Global Brands at the inauguration of the bb.q Europe headquarters' );
			if ( $new ) {
				if ( $thumb === $old ) {
					set_post_thumbnail( $sp->ID, $new );
				}
				$content = str_replace(
					array( '"id":' . $old . ',', 'wp-image-' . $old . '"', (string) wp_get_attachment_url( $old ) ),
					array( '"id":' . $new . ',', 'wp-image-' . $new . '"', (string) wp_get_attachment_url( $new ) ),
					$sp->post_content
				);
				if ( $content !== $sp->post_content ) {
					wp_update_post( wp_slash( array( 'ID' => $sp->ID, 'post_content' => $content ) ) );
				}
				$log[] = 'News: new inauguration photo on "Spain is bb.q\'s door to Europe".';
			}
		}
	}

	// the setup pinned the Spain story while the newer posts were placeholders; with the Madrid story
	// published, the latest story is featured again (as in Figma v5)
	$madrid_post = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'title' => 'Three bb.q kitchens now open in Madrid', 'numberposts' => 1, 'fields' => 'ids' ) );
	$spain_post  = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'title' => "Spain is bb.q's door to Europe", 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $madrid_post && $spain_post && 'placeholder' !== bbq_news_card_type( $madrid_post[0] )
		&& array( (int) $spain_post[0] ) === array_values( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) ) ) {
		unstick_post( $spain_post[0] );
		$log[] = 'News: the latest story is featured again (Spain no longer pinned).';
	}

	// franchise formats: BLT's restaurant renders, Shop-in-shop before the traditional restaurant
	$franchise = bbq_find_page( 'franchise' );
	$i         = $franchise ? bbq_section_index( $franchise->ID, 'franchise_formats' ) : false;
	if ( false !== $i ) {
		$id    = $franchise->ID;
		$rows  = 'sections_' . $i . '_formats';
		$count = (int) get_post_meta( $id, $rows, true );
		$n     = 0;
		$files = array( 'format-flagship.jpg' => 'format-flagship-render.jpg', 'format-traditional.jpg' => 'format-traditional-render.jpg', 'format-shop-in-shop.jpg' => 'format-shop-in-shop-render.jpg' );
		for ( $r = 0; $r < $count; $r++ ) {
			foreach ( $files as $old_file => $new_file ) {
				$n += bbq_image_swap( $id, $rows . '_' . $r . '_img', $old_file, $new_file );
			}
		}
		$titles = array();
		for ( $r = 0; $r < $count; $r++ ) {
			$titles[] = (string) get_post_meta( $id, $rows . '_' . $r . '_title', true );
		}
		if ( array( 'Flagship', 'Traditional restaurant', 'Shop-in-shop' ) === $titles ) {
			bbq_rows_reorder( $id, $rows, array( 0, 2, 1 ) );
			$n++;
		}
		if ( $n ) {
			$log[] = 'Franchise: the formats show BLT\'s restaurant designs (Flagship, Shop-in-shop, Traditional restaurant).';
		}
	}

	// discover: the food cards' cut-outs
	$discover = bbq_find_page( 'discover' );
	$i        = $discover ? bbq_section_index( $discover->ID, 'discover_the_food' ) : false;
	if ( false !== $i ) {
		$id    = $discover->ID;
		$rows  = 'sections_' . $i . '_formats';
		$count = (int) get_post_meta( $id, $rows, true );
		$n     = 0;
		for ( $r = 0; $r < $count; $r++ ) {
			if ( bbq_image_swap( $id, $rows . '_' . $r . '_img', 'cut-4pcs-cheesling.png', 'cut-2pcs-secret-sauce.png' ) ) {
				bbq_meta_swap( $id, $rows . '_' . $r . '_alt', 'Four pieces of Cheesling chicken', 'Two pieces of chicken glazed in Secret Sauce' );
				$n++;
			}
			if ( bbq_image_swap( $id, $rows . '_' . $r . '_img', 'cut-8pcs-secret-sauce-bucket.png', 'cut-8pcs-fried-bucket.png' ) ) {
				bbq_meta_swap( $id, $rows . '_' . $r . '_alt', 'A sharing bucket of chicken glazed in Secret Sauce', 'A sharing bucket of fried chicken' );
				$n++;
			}
		}
		if ( $n ) {
			$log[] = 'Discover: new cut-outs in the food cards.';
		}
	}

	// menu: square meal photos, the glazed Korean fried chicken
	$meals = array(
		"Felix's Choice"  => array( 'food-3pcs-strips.jpg', 'meal-felixs-choice.jpg', 'Crispy tenders with fries, a drink and a dip, with a photo of Felix' ),
		'Best Sellers'    => array( 'food-combo-meal.jpg', 'meal-best-sellers.jpg', 'Two pieces of fried chicken with fries and a drink' ),
		'Meal Box for 2'  => array( 'meal-box-for-2.jpg', 'meal-box-for-2-square.jpg', 'Crispy tenders with fries, two drinks, two dips and sweet rice bites' ),
		'Family Meal Box' => array( 'food-party-bucket.jpg', 'meal-family-meal-box.jpg', 'Tenders spilling from a bucket, with fries, drinks, sweet rice bites and four dips' ),
	);
	$n = 0;
	foreach ( $meals as $title => $m ) {
		bbq_media_with_alt( $m[1], $m[2] );
		$n += bbq_card_update( 'meal_card', $title, array( 'photo' => array( $m[0], $m[1] ) ) );
	}
	if ( $n ) {
		$log[] = 'Meals: new square photos (' . $n . ').';
	}
	bbq_media_with_alt( 'cut-korean-fried-chicken.png', 'Korean fried chicken glazed in Secret Sauce, on a plate' );
	if ( bbq_card_update(
		'chicken_card',
		'Real Korean Fried Chicken',
		array(
			'image' => array( 'cut-2pcs-fried.png', 'cut-korean-fried-chicken.png' ),
			'alt'   => array( 'Two pieces of golden fried chicken', 'Korean fried chicken glazed in Secret Sauce, on a plate' ),
		)
	) ) {
		$log[] = 'Chicken cards: the glazed Korean fried chicken.';
	}

	// drinks: the Monster drinks get their own group (rows without a group are soft drinks)
	$menu = bbq_find_page( 'menu' );
	$i    = $menu ? bbq_section_index( $menu->ID, 'menu_drinks' ) : false;
	if ( false !== $i ) {
		$rows  = 'sections_' . $i . '_drinks';
		$count = (int) get_post_meta( $menu->ID, $rows, true );
		$n     = 0;
		for ( $r = 0; $r < $count; $r++ ) {
			$key = $rows . '_' . $r . '_group';
			if ( 0 === stripos( (string) get_post_meta( $menu->ID, $rows . '_' . $r . '_name', true ), 'Monster' ) && '' === (string) get_post_meta( $menu->ID, $key, true ) ) {
				update_post_meta( $menu->ID, $key, 'monster' );
				update_post_meta( $menu->ID, '_' . $key, 'field_menu_drinks_drinks__group' );
				$n++;
			}
		}
		if ( $n ) {
			$log[] = 'Menu: the Monster drinks are a group of their own (' . $n . ').';
		}
	}

	// sauces: confirmed spice levels (BLT sauce sheet, 23 Nov); no chillies = "Not spicy"
	$levels = array( 'Garlic Mayo Sauce' => '0', 'Jamaica Mayo Sauce' => '1', 'Red Chak Chak Sauce' => '2' );
	$n      = 0;
	foreach ( get_posts( array( 'post_type' => 'menu_sauce', 'post_status' => 'any', 'numberposts' => -1 ) ) as $s ) {
		if ( isset( $levels[ $s->post_title ] ) ) {
			$n += bbq_card_update( 'menu_sauce', $s->post_title, array( 'spice' => array( 'tbc', $levels[ $s->post_title ] ) ) );
		}
		if ( '0' === (string) get_post_meta( $s->ID, 'sauce_spice', true ) && '' === trim( (string) get_post_meta( $s->ID, 'sauce_note', true ) ) ) {
			update_field( 'field_sauce_note', 'Not spicy', $s->ID );
			$n++;
		}
	}
	if ( $n ) {
		$log[] = 'Sauces: confirmed spice levels (' . $n . ' changes).';
	}

	// about: Emma Heckel's new portrait
	bbq_media_with_alt( 'team-emma-heckel-portrait.jpg', 'Portrait of Emma Heckel' );
	if ( bbq_card_update( 'team_member', 'Emma Heckel', array( 'photo' => array( 'team-emma-heckel.jpg', 'team-emma-heckel-portrait.jpg' ) ) ) ) {
		$log[] = 'Team: new portrait of Emma Heckel.';
	}
	return $log;
}

/**
 * Update 3: Cookiebot's list of cookies ([cookie_declaration]) in the cookie policy, at the end of section 4
 * "Who uses cookies?" (as in inc/import/legal/cookie-policy.html). Only on a page that has no list yet and
 * still holds section 5's heading; without a Cookiebot ID the shortcode prints nothing.
 */
function bbq_content_update_3() {
	$log  = array();
	$page = get_page_by_path( 'cookie-policy' );
	if ( ! $page || has_shortcode( $page->post_content, 'cookie_declaration' ) ) {
		return $log;
	}
	$text = str_replace( "\r\n", "\n", $page->post_content );
	$at   = strpos( $text, "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">5. Managing Cookies</h2>" );
	if ( false === $at ) {
		return $log;
	}
	$text = substr_replace( $text, "<!-- wp:shortcode -->\n[cookie_declaration]\n<!-- /wp:shortcode -->\n\n", $at, 0 );
	wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $text ) ) );
	$log[] = 'Cookie policy: Cookiebot\'s list of cookies added to section 4.';
	return $log;
}

/** Point a stored button (ACF link field, meta key) at $new while its address is still "#" or empty. Returns 1 when changed. */
function bbq_link_fill( $post_id, $key, $new ) {
	$link = get_post_meta( $post_id, $key, true );
	if ( ! is_array( $link ) || ! in_array( trim( (string) ( isset( $link['url'] ) ? $link['url'] : '' ) ), array( '', '#' ), true ) ) {
		return 0;
	}
	$link['url']    = $new;
	$link['target'] = '_blank';
	update_post_meta( $post_id, $key, $link );
	return 1;
}

/** 4 · BLT's feedback of 25 November 2026 (see the top of this file). */
function bbq_content_update_4() {
	$log = array();

	// footer: social media links
	$n  = bbq_option_swap( 'social_instagram', '#', 'https://www.instagram.com/bbqchicken.es/' );
	$n += bbq_option_swap( 'social_linkedin', '#', 'https://www.linkedin.com/company/blt-global-brands-europe/' );
	if ( $n ) {
		$log[] = 'Footer: social media links (' . $n . ').';
	}

	// "Follow ChiBBoQ on Instagram" on the home and Discover pages
	$n        = 0;
	$home     = (int) get_option( 'page_on_front' );
	$discover = bbq_find_page( 'discover' );
	foreach ( array( array( $home, 'home_mascot', 'mascot_btn' ), array( $discover ? $discover->ID : 0, 'discover_chibboq', 'mascot_cta' ) ) as $b ) {
		$i = $b[0] ? bbq_section_index( $b[0], $b[1] ) : false;
		if ( false !== $i ) {
			$n += bbq_link_fill( $b[0], 'sections_' . $i . '_' . $b[2], 'https://www.instagram.com/chibboq_official/' );
		}
	}
	if ( $n ) {
		$log[] = 'ChiBBoQ: Instagram link (' . $n . ').';
	}

	// Real Korean Fried Chicken: the boneless photo (food card) and its cut-out (Menu)
	$alt = 'Pieces of glazed boneless Korean fried chicken with chopped nuts';
	bbq_media_with_alt( 'food-boneless-fried-chicken.jpg', $alt );
	bbq_media_with_alt( 'cut-boneless-fried-chicken.png', $alt );
	$n = bbq_card_update( 'food_card', 'Real Korean Fried Chicken', array( 'photo' => array( 'cut-korean-fried-chicken.png', 'food-boneless-fried-chicken.jpg' ) ) );
	$n += bbq_card_update(
		'chicken_card',
		'Real Korean Fried Chicken',
		array(
			'image' => array( 'cut-korean-fried-chicken.png', 'cut-boneless-fried-chicken.png' ),
			'alt'   => array( 'Korean fried chicken glazed in Secret Sauce, on a plate', $alt ),
		)
	);
	if ( $n ) {
		$log[] = 'Real Korean Fried Chicken: boneless photo (food card and Menu).';
	}
	return $log;
}

/** A page using page-templates/<key>.php, created (with its sections in ACF) when there is none yet. Returns its id. */
function bbq_ensure_page( $key, &$log ) {
	$page = bbq_find_page( $key );
	if ( ! $page ) {
		$t  = bbq_templates()[ $key ];
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $t['title'],
				'post_name'   => $t['slug'],
				'meta_input'  => array( '_wp_page_template' => 'page-templates/' . $key . '.php' ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		$log[] = 'Page created: ' . $t['title'] . '.';
		$page  = get_post( $id );
	}
	if ( null === bbq_stored_sections( $page->ID ) && bbq_acf_ready() ) {
		bbq_acf_migrate_page( $page->ID );
	}
	return (int) $page->ID;
}

/** Turn a menu item into a link to a page (keeps its title, place and classes). */
function bbq_menu_item_to_page( $menu_id, $item, $page_id ) {
	return wp_update_nav_menu_item(
		$menu_id,
		$item->ID,
		array(
			'menu-item-title'     => $item->title,
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => (int) $item->menu_item_parent,
			'menu-item-position'  => (int) $item->menu_order,
			'menu-item-classes'   => implode( ' ', array_filter( (array) $item->classes ) ),
			'menu-item-target'    => $item->target,
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => (int) $page_id,
		)
	);
}

/** Is this menu item a custom link to #<hash> on the given page? */
function bbq_menu_item_links_to( $item, $page_url, $hash ) {
	if ( 'custom' !== $item->type ) {
		return false;
	}
	$parts = explode( '#', (string) $item->url, 2 );
	return 2 === count( $parts ) && $hash === $parts[1] && untrailingslashit( $parts[0] ) === untrailingslashit( $page_url );
}

/** 5 · BLT's structure and UX feedback of 30 November 2026 (see the top of this file). */
function bbq_content_update_5() {
	$log      = array();
	$markets  = bbq_ensure_page( 'markets', $log );
	$chibboq  = bbq_ensure_page( 'chibboq', $log );
	$discover = bbq_find_page( 'discover' );
	if ( ! $markets || ! $chibboq ) {
		return $log;
	}
	$home_url     = bbq_page_url( 'home' );
	$discover_url = $discover ? get_permalink( $discover ) : '';

	// Menus: #markets and #chibboq links → the new pages; Markets off the top level, under Discover bb.q too
	$locations = get_nav_menu_locations();
	foreach ( array( 'primary', 'footer' ) as $location ) {
		if ( empty( $locations[ $location ] ) ) {
			continue;
		}
		$menu_id = (int) $locations[ $location ];
		$items   = (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );
		$n       = 0;
		foreach ( $items as $item ) {
			if ( bbq_menu_item_links_to( $item, $home_url, 'markets' ) ) {
				if ( 'primary' === $location && ! (int) $item->menu_item_parent ) {
					wp_delete_post( $item->ID, true );
				} else {
					bbq_menu_item_to_page( $menu_id, $item, $markets );
				}
				$n++;
			} elseif ( $discover_url && bbq_menu_item_links_to( $item, $discover_url, 'chibboq' ) ) {
				bbq_menu_item_to_page( $menu_id, $item, $chibboq );
				$n++;
			}
		}
		if ( 'primary' === $location && $discover ) {
			$n += bbq_menu_add_markets_to_discover( $menu_id, (int) $discover->ID, $markets, $chibboq );
		}
		if ( $n ) {
			$log[] = ( 'primary' === $location ? 'Header' : 'Footer' ) . ' menu: Markets and ChiBBoQ and friends link to their own pages (' . $n . ').';
		}
	}

	// Markets section on the home page: the second button opens the world map pop-up
	$home = (int) get_option( 'page_on_front' );
	$i    = $home ? bbq_section_index( $home, 'home_markets' ) : false;
	if ( false !== $i ) {
		$key  = 'sections_' . $i . '_markets_btn2';
		$link = get_post_meta( $home, $key, true );
		if ( is_array( $link ) && isset( $link['title'] ) && 'See all markets' === trim( (string) $link['title'] ) ) {
			update_post_meta( $home, $key, array( 'title' => 'Where is bb.q Chicken?', 'url' => '#world-map', 'target' => '' ) );
			$log[] = 'Home, Markets: "Where is bb.q Chicken?" opens the world map pop-up.';
		}
	}

	// Discover, "bb.q in Europe": "See the European markets" → the Markets page
	$i = $discover ? bbq_section_index( $discover->ID, 'discover_bb_q_in_europe' ) : false;
	if ( false !== $i ) {
		$key  = 'sections_' . $i . '_presence_cta';
		$link = get_post_meta( $discover->ID, $key, true );
		$url  = is_array( $link ) && isset( $link['url'] ) ? (string) $link['url'] : '';
		$at   = explode( '#', $url, 2 );
		if ( 2 === count( $at ) && 'markets' === $at[1] && untrailingslashit( $at[0] ) === untrailingslashit( $home_url ) ) {
			$link['url'] = get_permalink( $markets );
			update_post_meta( $discover->ID, $key, $link );
			$log[] = 'Discover: "See the European markets" goes to the Markets page.';
		}
	}
	return $log;
}

/** Add Markets under "Discover bb.q" in the header menu (after ChiBBoQ and friends), unless it is there already. Returns 1 when added. */
function bbq_menu_add_markets_to_discover( $menu_id, $discover_id, $markets_id, $chibboq_id ) {
	global $wpdb;
	$items  = (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) );
	$parent = null;
	foreach ( $items as $item ) {
		if ( ! (int) $item->menu_item_parent && 'post_type' === $item->type && (int) $item->object_id === $discover_id ) {
			$parent = $item;
			break;
		}
	}
	if ( ! $parent ) {
		return 0;
	}
	$after = (int) $parent->menu_order;
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent !== (int) $parent->ID ) {
			continue;
		}
		if ( 'post_type' === $item->type && (int) $item->object_id === $markets_id ) {
			return 0; // already there
		}
		if ( 'post_type' === $item->type && (int) $item->object_id === $chibboq_id ) {
			$after = (int) $item->menu_order;
		}
	}
	if ( $after === (int) $parent->menu_order ) {
		// no ChiBBoQ item: after the last item of the dropdown
		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent === (int) $parent->ID ) {
				$after = max( $after, (int) $item->menu_order );
			}
		}
	}
	// make room: every item after that position moves down one
	foreach ( $items as $item ) {
		if ( (int) $item->menu_order > $after ) {
			$wpdb->update( $wpdb->posts, array( 'menu_order' => (int) $item->menu_order + 1 ), array( 'ID' => $item->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $item->ID );
		}
	}
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => 'Markets',
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => (int) $parent->ID,
			'menu-item-position'  => $after + 1,
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $markets_id,
		)
	);
	return $id && ! is_wp_error( $id ) ? 1 : 0;
}

/** 6 · Footer credit: "Studio Ubique" links to studioubique.com (while the credit line is still the design's text). */
function bbq_content_update_6() {
	$n = bbq_option_swap(
		'footer_love',
		'Made with love {heart} by Studio Ubique',
		'Made with love {heart} by <a href="https://www.studioubique.com/" target="_blank" rel="noopener">Studio Ubique</a>'
	);
	return $n ? array( 'Footer: "Studio Ubique" links to studioubique.com.' ) : array();
}

/**
 * Save translations as human-reviewed TranslatePress entries ($pairs: English text as TranslatePress stores it =>
 * translation). Texts the dictionary doesn't have yet are added first. Returns the number saved, or false when
 * TranslatePress or the language isn't available.
 */
function bbq_trp_save_translations( $pairs, $language, $status = null ) {
	global $wpdb;
	if ( ! class_exists( 'TRP_Translate_Press' ) || ! $pairs ) {
		return false;
	}
	$trp      = TRP_Translate_Press::get_trp_instance();
	$settings = $trp->get_component( 'settings' )->get_settings();
	$query    = $trp->get_component( 'query' );
	if ( ! $query || empty( $settings['translation-languages'] ) || ! in_array( $language, (array) $settings['translation-languages'], true ) || $language === $settings['default-language'] ) {
		return false;
	}
	$table = $query->get_table_name( $language );
	$find  = function ( $originals ) use ( $wpdb, $table ) {
		$rows = array();
		foreach ( array_chunk( $originals, 100 ) as $chunk ) {
			$sql = "SELECT id, original, block_type, original_id FROM `$table` WHERE original IN (" . implode( ',', array_fill( 0, count( $chunk ), '%s' ) ) . ') ORDER BY id';
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( $sql, $chunk ) ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
				// the table's collation ignores case and accents: keep exact matches only. Every exact row gets the
				// translation (TranslatePress can hold duplicates of an original).
				if ( in_array( $row->original, $chunk, true ) ) {
					$rows[] = $row;
				}
			}
		}
		return $rows;
	};
	$originals = array_map( 'strval', array_keys( $pairs ) );
	$rows      = $find( $originals );
	$have      = array();
	foreach ( $rows as $row ) {
		$have[ $row->original ] = true;
	}
	$missing = array_values( array_diff( $originals, array_keys( $have ) ) );
	if ( $missing ) {
		$query->insert_strings( $missing, $language );
		$rows = $find( $originals );
	}
	$update = array();
	foreach ( $rows as $row ) {
		if ( ! isset( $pairs[ $row->original ] ) ) {
			continue;
		}
		$update[] = array(
			'id'          => (int) $row->id,
			'original'    => $row->original,
			'translated'  => (string) $pairs[ $row->original ],
			'status'      => null === $status ? $query->get_constant_human_reviewed() : (int) $status,
			'block_type'  => (int) $row->block_type,
			'original_id' => (int) $row->original_id,
		);
	}
	foreach ( array_chunk( $update, 100 ) as $chunk ) {
		$query->update_strings( $chunk, $language );
	}
	return count( $update );
}

/** 7 · BLT's Spanish copy (brief of 30 November 2026): inc/translations-es.php into TranslatePress. */
function bbq_content_update_7() {
	$n = bbq_trp_save_translations( include BBQ_DIR . '/inc/translations-es.php', 'es_ES' );
	if ( false === $n ) {
		return false; // TranslatePress or Spanish not ready: try again on a later visit
	}
	return array( 'Spanish: ' . $n . ' texts from BLT\'s copy brief (human-reviewed in TranslatePress).' );
}

/** 8 · The Spanish copy again with the corrections of 30 November 2026 (see the top of this file). */
function bbq_content_update_8() {
	global $wpdb;
	$n = bbq_trp_save_translations( include BBQ_DIR . '/inc/translations-es.php', 'es_ES' );
	if ( false === $n ) {
		return false;
	}
	$log = array( 'Spanish: ' . $n . ' texts from BLT\'s copy brief, corrected.' );
	// update 7 gave "Technical" the Real estate wording; the cookie policy uses it too: back to its machine translation
	$table = TRP_Translate_Press::get_trp_instance()->get_component( 'query' )->get_table_name( 'es_ES' );
	if ( 'Requisitos técnicos' === $wpdb->get_var( $wpdb->prepare( "SELECT translated FROM `$table` WHERE original = %s LIMIT 1", 'Technical' ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		bbq_trp_save_translations( array( 'Technical' => 'Técnico' ), 'es_ES', 1 );
		$log[] = 'Spanish: the cookie policy\'s "Technical" has its own translation again.';
	}
	return $log;
}

/** The rows of a stored repeater without the ordering link to Just Eat ($link_of: the link URL of a row). */
function bbq_without_just_eat( $rows, $link_of ) {
	return array_values(
		array_filter(
			(array) $rows,
			function ( $row ) use ( $link_of ) {
				return false === stripos( (string) $link_of( $row ), 'just-eat.' );
			}
		)
	);
}

/** 9 · BLT's review of the Spanish site (4 December 2026, see the top of this file). */
function bbq_content_update_9() {
	$log = array();

	// Spanish: only the texts this review changed (so nothing edited in TranslatePress since is overwritten)
	$all   = (array) include BBQ_DIR . '/inc/translations-es.php';
	$texts = array_intersect_key(
		$all,
		array_flip(
			array(
				'Crispy chicken strips in 3, 6 or 12 pieces, easy to share and easier to eat on the go.',
				'Hungry already?',
				'Order from our first kitchens in Madrid, or find the bb.q nearest to you.',
				'Order bb.q from a kitchen near you, or find your nearest restaurant.',
				'Follow ChiBBoQ',
				'Catch ChiBBoQ online',
				'New drawings, short videos and surprise visits from Genesis Village. Follow ChiBBoQ on Instagram, and dance along with bb.q Chicken USA on TikTok.',
				'Want to bring bb.q to your city?',
				'We&#039;re looking for experienced operators right across Europe. Tell us who you are and where you&#039;d like to grow.',
				'Spain: Glovo, Uber Eats. UK: Uber Eats, Just Eat, Deliveroo.',
			)
		)
	);
	$n = bbq_trp_save_translations( $texts, 'es_ES' );
	if ( false === $n ) {
		return false; // TranslatePress or Spanish not ready: try again on a later visit
	}
	$log[] = 'Spanish: ' . $n . ' texts from BLT\'s review of 4 December.';

	// No more Just Eat in Spain: the order menu (Website settings) and the home page's ordering links
	$old_note = 'Spain: Glovo, Uber Eats, Just Eat. UK: Uber Eats, Just Eat, Deliveroo.';
	$new_note = 'Spain: Glovo, Uber Eats. UK: Uber Eats, Just Eat, Deliveroo.';
	$n        = 0;
	$count    = (int) get_option( 'options_platforms', 0 );
	if ( $count > 0 ) {
		$rows = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$rows[] = array(
				'field_site_platforms__name' => (string) get_option( 'options_platforms_' . $i . '_name', '' ),
				'field_site_platforms__url'  => (string) get_option( 'options_platforms_' . $i . '_url', '' ),
			);
		}
		$kept = bbq_without_just_eat(
			$rows,
			function ( $row ) {
				return $row['field_site_platforms__url'];
			}
		);
		if ( count( $kept ) < count( $rows ) ) {
			update_field( 'field_site_platforms', $kept, 'option' );
			$n++;
		}
	}
	$n += bbq_option_swap( 'order_note', $old_note, $new_note );
	$home = (int) get_option( 'page_on_front' );
	$i    = $home ? bbq_section_index( $home, 'home_find_bb_q_near_you' ) : false;
	if ( false !== $i ) {
		$prefix = 'sections_' . $i . '_';
		$count  = (int) get_post_meta( $home, $prefix . 'platforms', true );
		$rows   = array();
		for ( $r = 0; $r < $count; $r++ ) {
			$rows[] = array( 'field_home_find_bb_q_near_you_platforms__link' => get_post_meta( $home, $prefix . 'platforms_' . $r . '_link', true ) );
		}
		$kept = bbq_without_just_eat(
			$rows,
			function ( $row ) {
				$link = $row['field_home_find_bb_q_near_you_platforms__link'];
				return is_array( $link ) && isset( $link['url'] ) ? $link['url'] : '';
			}
		);
		if ( $count > 0 && count( $kept ) < count( $rows ) ) {
			// rewrite the rows in place (by meta key), so the other sections' fields are left exactly as they are
			for ( $r = 0; $r < $count; $r++ ) {
				delete_post_meta( $home, $prefix . 'platforms_' . $r . '_link' );
				delete_post_meta( $home, '_' . $prefix . 'platforms_' . $r . '_link' );
			}
			foreach ( $kept as $r => $row ) {
				update_post_meta( $home, $prefix . 'platforms_' . $r . '_link', $row['field_home_find_bb_q_near_you_platforms__link'] );
				update_post_meta( $home, '_' . $prefix . 'platforms_' . $r . '_link', 'field_home_find_bb_q_near_you_platforms__link' );
			}
			update_post_meta( $home, $prefix . 'platforms', count( $kept ) );
			$n++;
		}
		$n += bbq_meta_swap( $home, $prefix . 'find_note', $old_note, $new_note );
	}
	if ( $n ) {
		$log[] = 'Ordering links: Just Eat removed for Spain (' . $n . ').';
	}

	// The Madrid opening article: order through Uber Eats or Glovo
	$post = get_page_by_path( 'madrid-openings', OBJECT, 'post' );
	if ( $post ) {
		$from = 'Order through Uber Eats, Glovo or Just Eat.';
		$to   = 'Order through Uber Eats or Glovo.';
		if ( false !== strpos( $post->post_content, $from ) || false !== strpos( $post->post_excerpt, $from ) ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => str_replace( $from, $to, $post->post_content ),
						'post_excerpt' => str_replace( $from, $to, $post->post_excerpt ),
					)
				)
			);
			$log[] = 'News, Madrid openings: Just Eat removed.';
		}
	}
	return $log;
}

/** 10 · Careers: BLT's three head-office roles (December 2026) after the vacancies already on the page. */
function bbq_content_update_10() {
	$page = bbq_find_page( 'careers' );
	$i    = $page ? bbq_section_index( $page->ID, 'careers_open_positions' ) : false;
	if ( false === $i ) {
		return array();
	}
	$rows = 'sections_' . $i . '_vacancies';
	if ( ! metadata_exists( 'post', $page->ID, $rows ) ) {
		return array(); // the section shows its defaults, which have the roles
	}
	$count  = (int) get_post_meta( $page->ID, $rows, true );
	$titles = array();
	for ( $r = 0; $r < $count; $r++ ) {
		$titles[] = trim( (string) get_post_meta( $page->ID, $rows . '_' . $r . '_title', true ) );
	}
	$added = array();
	foreach ( bbq_careers_head_office_roles() as $role ) { // inc/parts/careers.php
		if ( in_array( $role['title'], $titles, true ) ) {
			continue;
		}
		$r = $count + count( $added );
		foreach ( array( 'title', 'lang', 'meta', 'reports', 'purpose', 'duties', 'profile', 'measures', 'area', 'link' ) as $sub ) {
			$value = 'link' === $sub ? array( 'title' => $role['link']['label'], 'url' => $role['link']['url'], 'target' => '' ) : (string) $role[ $sub ];
			update_post_meta( $page->ID, $rows . '_' . $r . '_' . $sub, wp_slash( $value ) );
			update_post_meta( $page->ID, '_' . $rows . '_' . $r . '_' . $sub, 'field_careers_open_positions_vacancies__' . $sub );
		}
		$added[] = $role['title'];
	}
	if ( ! $added ) {
		return array();
	}
	update_post_meta( $page->ID, $rows, $count + count( $added ) );
	return array( 'Careers: ' . implode( ', ', $added ) . ' added to the vacancies.' );
}

/**
 * 11 · Cookie policy, after review by BLT's lawyers (December 2026): section 4 gets their paragraph on
 * international data transfers (as in inc/import/legal/cookie-policy.html), and the Spanish site shows the
 * policy's own Spanish text (inc/import/legal/cookie-policy-es.html, in the "Spanish version" field of the
 * "On this page" section) instead of TranslatePress's machine translation. Only where that text is not there yet.
 */
function bbq_content_update_11() {
	$log  = array();
	$page = get_page_by_path( 'cookie-policy' );
	if ( ! $page ) {
		return $log;
	}

	$text = str_replace( "\r\n", "\n", $page->post_content );
	if ( false === strpos( $text, 'International data transfers' ) ) {
		$file  = str_replace( "\r\n", "\n", (string) file_get_contents( BBQ_DIR . '/inc/import/legal/cookie-policy.html' ) );
		$block = preg_match( '#<!-- wp:paragraph -->\n<p><strong>International data transfers\.</strong>.*?<!-- /wp:paragraph -->\n\n#s', $file, $m ) ? $m[0] : '';
		$after = "in relation to user behaviour.</p>\n<!-- /wp:paragraph -->\n\n";
		$at    = strpos( $text, $after );
		$at    = false !== $at ? $at + strlen( $after ) : strpos( $text, "<!-- wp:shortcode -->\n[cookie_declaration]" );
		if ( '' !== $block && false !== $at ) {
			wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => substr_replace( $text, $block, $at, 0 ) ) ) );
			$log[] = 'Cookie policy: the paragraph "International data transfers" added to section 4.';
		} else {
			$log[] = 'Cookie policy: section 4 was changed here, please add the paragraph "International data transfers" by hand.';
		}
	}

	$i = bbq_section_index( $page->ID, 'legal_on_this_page' );
	if ( false === $i ) {
		$log[] = 'Cookie policy: the page has no "On this page" section, so the Spanish text was not added.';
		return $log;
	}
	$key = 'sections_' . $i . '_text_es';
	if ( '' === trim( (string) get_post_meta( $page->ID, $key, true ) ) ) {
		update_post_meta( $page->ID, $key, wp_slash( (string) file_get_contents( BBQ_DIR . '/inc/import/legal/cookie-policy-es.html' ) ) );
		update_post_meta( $page->ID, '_' . $key, 'field_legal_on_this_page_text_es' );
		$log[] = 'Cookie policy: the Spanish site now shows the policy\'s own Spanish text (On this page → Spanish version of the page text).';
	}
	return $log;
}

/** Run the updates this site has not had yet. An update that returns false is tried again on the next visit. */
function bbq_content_updates() {
	$done    = (int) get_option( 'bbq_content_version', 0 );
	$updates = array( 1 => 'bbq_content_update_1', 2 => 'bbq_content_update_2', 3 => 'bbq_content_update_3', 4 => 'bbq_content_update_4', 5 => 'bbq_content_update_5', 6 => 'bbq_content_update_6', 7 => 'bbq_content_update_7', 8 => 'bbq_content_update_8', 9 => 'bbq_content_update_9', 10 => 'bbq_content_update_10', 11 => 'bbq_content_update_11' );
	$log     = array();
	foreach ( $updates as $version => $fn ) {
		if ( $version <= $done ) {
			continue;
		}
		$result = call_user_func( $fn );
		if ( false === $result ) {
			break;
		}
		$log = array_merge( $log, (array) $result );
		update_option( 'bbq_content_version', $version, false );
	}
	return $log;
}

/* After the card posts are set up (inc/card-types.php, admin_init priority 10). */
add_action(
	'admin_init',
	function () {
		if ( ! current_user_can( 'edit_posts' ) || ! bbq_acf_ready() || ! bbq_acf_migrated() ) {
			return;
		}
		$log = bbq_content_updates();
		if ( $log ) {
			set_transient( 'bbq_content_update_log', $log, DAY_IN_SECONDS );
		}
	},
	20
);

/* Once, after updates ran: what they changed (Dashboard notice for whoever opened the admin). */
add_action(
	'admin_notices',
	function () {
		$log = get_transient( 'bbq_content_update_log' );
		if ( ! $log || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		delete_transient( 'bbq_content_update_log' );
		echo '<div class="notice notice-success is-dismissible"><p><strong>bb.q theme updates applied:</strong></p><ul style="list-style:disc;padding-left:20px"><li>' . implode( '</li><li>', array_map( 'esc_html', (array) $log ) ) . '</li></ul></div>';
	}
);

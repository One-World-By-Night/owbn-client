<?php
/**
 * Archivist-side OAT helpers shared by the AJAX layer (local mode) and the gateway handlers (remote sites).
 *
 * Everything here runs where OAT itself is installed, so user ids are archivist account ids.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'owc_oat_section_key_allowed' ) ) :
	/**
	 * Whether the current user may open a registry section: 'mine', or a section key that
	 * OAT_Registry::get_registry_sections() offers them.
	 *
	 * @param string $section_key e.g. 'mine', 'chronicle-hartford', 'coordinator-vampire'.
	 * @return bool
	 */
	function owc_oat_section_key_allowed( $section_key ) {
		$section_key = (string) $section_key;
		if ( 'mine' === $section_key ) {
			return true;
		}

		$user_id = get_current_user_id();
		if ( ! $user_id || ! class_exists( 'OAT_Registry' ) ) {
			return false;
		}

		if ( 0 === strpos( $section_key, 'chronicle-' ) ) {
			$scopes = array( 'chronicles', 'decommissioned' );
		} elseif ( 0 === strpos( $section_key, 'coordinator-' ) ) {
			$scopes = array( 'coordinators' );
		} else {
			return false;
		}

		foreach ( $scopes as $scope ) {
			foreach ( OAT_Registry::get_registry_sections( $user_id, $scope ) as $section ) {
				if ( isset( $section['key'] ) && $section['key'] === $section_key ) {
					return true;
				}
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'owc_oat_linked_user_label' ) ) :
	/**
	 * "Display Name (email)" for the account a character is linked to, or '' when it has none.
	 *
	 * @param int $wp_user_id Archivist account id.
	 * @return string
	 */
	function owc_oat_linked_user_label( $wp_user_id ) {
		$wp_user_id = (int) $wp_user_id;
		if ( ! $wp_user_id ) {
			return '';
		}
		$user = get_userdata( $wp_user_id );
		if ( ! $user ) {
			/* translators: %d: account id */
			return sprintf( __( 'Account #%d (not found)', 'owbn-archivist' ), $wp_user_id );
		}
		return $user->display_name . ' (' . $user->user_email . ')';
	}
endif;

if ( ! function_exists( 'owc_oat_search_users_by_role_prefix' ) ) :
	/**
	 * Accounts whose cached AccessSchema roles start with a prefix, e.g. "coordinator/tremere"
	 * matches "coordinator/tremere/coordinator" and "coordinator/tremere/sub-coordinator".
	 *
	 * @param string $prefix Role path prefix.
	 * @return array Arrays with user_id, display_name, role_path.
	 */
	function owc_oat_search_users_by_role_prefix( $prefix ) {
		if ( ! defined( 'OWC_ASC_CACHE_KEY' ) ) {
			return array();
		}

		global $wpdb;
		$prefix = sanitize_text_field( $prefix );
		$like   = '%' . $wpdb->esc_like( $prefix ) . '%';

		$user_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
			OWC_ASC_CACHE_KEY,
			$like
		) );

		if ( empty( $user_ids ) ) {
			return array();
		}

		$results    = array();
		$prefix_low = strtolower( $prefix );

		foreach ( $user_ids as $uid ) {
			$cached_roles = get_user_meta( (int) $uid, OWC_ASC_CACHE_KEY, true );
			if ( ! is_array( $cached_roles ) ) {
				continue;
			}
			foreach ( $cached_roles as $cached_path ) {
				if ( strpos( strtolower( $cached_path ), $prefix_low ) === 0 ) {
					$user = get_user_by( 'id', (int) $uid );
					if ( $user ) {
						$results[] = array(
							'user_id'      => $user->ID,
							'display_name' => $user->display_name,
							'role_path'    => $cached_path,
						);
					}
					break;
				}
			}
		}

		return $results;
	}
endif;

if ( ! function_exists( 'owc_oat_user_search_allowed' ) ) :
	/**
	 * Whether the current user may search accounts: site admins, and anyone OAT treats as staff,
	 * a coordinator or the Archivist. Plain players may not.
	 *
	 * @return bool
	 */
	function owc_oat_user_search_allowed() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! class_exists( 'OAT_Authorization' ) ) {
			return false;
		}
		$roles = OAT_Authorization::get_character_search_roles();
		return isset( $roles[0] ) && 'player' !== $roles[0];
	}
endif;

if ( ! function_exists( 'owc_oat_search_link_users' ) ) :
	/**
	 * Archivist accounts for the account pickers (character link, reassign, delegate, user fields on forms): the one
	 * account with an email address searched in full, or accounts whose name or login holds the term, or holders of a
	 * role path.
	 *
	 * An account's email comes back only to a search for that exact address. A name or login that is itself an email
	 * address is neither matched by part nor shown.
	 *
	 * Role holders from AccessSchema carry AccessSchema ids, so they are matched to archivist
	 * accounts by email, then by login.
	 *
	 * @param string $term At least two characters.
	 * @return array Arrays with id, label, value, type, display_name, email.
	 */
	function owc_oat_search_link_users( $term ) {
		$term = trim( (string) $term );
		if ( strlen( $term ) < 2 || ! owc_oat_user_search_allowed() ) {
			return array();
		}

		$exact   = is_email( $term ) ? strtolower( $term ) : '';
		$results = array();
		$seen    = array();
		$add     = function ( $user, $type, $via = '' ) use ( &$results, &$seen, $exact ) {
			if ( ! $user || isset( $seen[ $user->ID ] ) ) {
				return;
			}
			$seen[ $user->ID ] = true;
			$is_match = '' !== $exact && strtolower( (string) $user->user_email ) === $exact;
			/* translators: %d: account id */
			$name      = ( ! $is_match && is_email( $user->display_name ) ) ? sprintf( __( 'Account #%d', 'owbn-archivist' ), (int) $user->ID ) : $user->display_name;
			$handle    = is_email( $user->user_login ) ? '#' . (int) $user->ID : $user->user_login;
			$results[] = array(
				'id'           => (int) $user->ID,
				'label'        => $name . ' (' . ( '' !== $via ? 'via ' . $via : $handle ) . ')',
				'value'        => $name,
				'type'         => $type,
				'display_name' => $name,
				'email'        => $is_match ? $user->user_email : '',
			);
		};

		if ( '' !== $exact ) {
			$add( get_user_by( 'email', $exact ), 'user' );
		} else {
			$users = get_users( array(
				'search'         => '*' . $term . '*',
				'search_columns' => array( 'user_login', 'display_name' ),
				'number'         => 15,
				'orderby'        => 'display_name',
			) );
			foreach ( $users as $user ) {
				$by_name  = ! is_email( $user->display_name ) && false !== stripos( (string) $user->display_name, $term );
				$by_login = ! is_email( $user->user_login ) && false !== stripos( (string) $user->user_login, $term );
				if ( $by_name || $by_login ) {
					$add( $user, 'user' );
				}
			}
		}

		if ( false !== strpos( $term, '/' ) ) {
			$holders = function_exists( 'owc_asc_get_users_by_role' ) ? owc_asc_get_users_by_role( 'oat', $term ) : array();
			if ( is_array( $holders ) && ! empty( $holders ) ) {
				foreach ( $holders as $holder ) {
					$holder = (array) $holder;
					$user   = ! empty( $holder['email'] ) ? get_user_by( 'email', $holder['email'] ) : false;
					$add( $user, 'role', $term );
				}
			} else {
				foreach ( owc_oat_search_users_by_role_prefix( $term ) as $match ) {
					$add( get_userdata( (int) $match['user_id'] ), 'role', $match['role_path'] );
				}
			}
		}

		return $results;
	}
endif;

if ( ! function_exists( 'owc_oat_cancel_refused_submission' ) ) :
	/**
	 * Keeps a request the submit step refused as cancelled, with the reason on its timeline, instead of open at
	 * Submission with no fields. A request the step moved on, or one already closed, is left as it is.
	 *
	 * @param int      $entry_id Request id.
	 * @param int      $user_id  The filer.
	 * @param WP_Error $error    Why the submit step refused it.
	 * @return void
	 */
	function owc_oat_cancel_refused_submission( $entry_id, $user_id, $error ) {
		if ( ! class_exists( 'OAT_Entry' ) || ! class_exists( 'OAT_Constants' ) || ! is_wp_error( $error ) ) {
			return;
		}
		$entry = OAT_Entry::find( (int) $entry_id );
		if ( ! $entry || 'submit' !== (string) $entry->current_step || OAT_Constants::is_terminal_status( $entry->status ) ) {
			return;
		}
		OAT_Entry::update_status( (int) $entry_id, OAT_Constants::STATUS_CANCELLED, 'submit' );
		if ( class_exists( 'OAT_Timeline' ) ) {
			OAT_Timeline::append( array(
				'entry_id'        => (int) $entry_id,
				'action_type'     => OAT_Constants::ACTION_CANCEL,
				'actor_id'        => (int) $user_id,
				'step'            => 'submit',
				'visibility_tier' => OAT_Constants::TIER_STAFF,
				'note'            => 'Not accepted at submission: ' . $error->get_error_message(),
			) );
		}
	}
endif;

if ( ! function_exists( 'owc_oat_user_is_player' ) ) :
	/**
	 * Whether a user is a player: they hold player/approved, or a Player role in any chronicle.
	 *
	 * @param int $user_id User id; 0 is the current user.
	 * @return bool
	 */
	function owc_oat_user_is_player( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		if ( ! $user_id ) {
			return false;
		}
		$roles = function_exists( 'owc_oat_get_user_asc_roles' ) ? owc_oat_get_user_asc_roles( $user_id ) : array();
		foreach ( (array) $roles as $role ) {
			$role = strtolower( (string) $role );
			if ( 'player/approved' === $role || preg_match( '#^chronicle/[^/]+/player$#', $role ) ) {
				return true;
			}
		}
		return false;
	}
endif;

if ( ! function_exists( 'owc_oat_npc_kind' ) ) :
	/**
	 * Which kind of NPC a character record is: 'coordinator' (a Coordinator office's), 'chronicle' (a chronicle's), or '' when
	 * it belongs to nobody yet. Records carry the standard types coordinator and chronicle and the older coord_owned and
	 * chronicle_owned. A record with no type is a chronicle's when it has a chronicle and no office. Any other type, and an
	 * untyped record with both an office and a chronicle, belongs to nobody until it is decided.
	 *
	 * @param array|object $character The character record.
	 * @return string 'coordinator', 'chronicle' or ''.
	 */
	function owc_oat_npc_kind( $character ) {
		$c    = (array) $character;
		$type = strtolower( trim( (string) ( $c['npc_type'] ?? '' ) ) );
		if ( in_array( $type, array( 'coordinator', 'coord_owned' ), true ) ) {
			return 'coordinator';
		}
		if ( in_array( $type, array( 'chronicle', 'chronicle_owned' ), true ) ) {
			return 'chronicle';
		}
		if ( '' !== $type ) {
			return '';
		}
		$office    = strtolower( trim( (string) ( $c['npc_coordinator'] ?? '' ) ) );
		$chronicle = strtolower( trim( (string) ( $c['chronicle_slug'] ?? '' ) ) );
		return ( '' !== $chronicle && '' === $office ) ? 'chronicle' : '';
	}
endif;

if ( ! function_exists( 'owc_oat_user_is_newcomer' ) ) :
	/**
	 * Whether a user is a newcomer: signed in, but a player nowhere and holding no office. A newcomer may create their own
	 * character in any running chronicle and file a Registration for it; when the chronicle's staff accept it they are a
	 * player there.
	 *
	 * @param int $user_id User id; 0 is the current user.
	 * @return bool
	 */
	function owc_oat_user_is_newcomer( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		if ( ! $user_id || ( function_exists( 'owc_oat_is_super_user' ) && owc_oat_is_super_user( $user_id ) ) ) {
			return false;
		}
		$roles = function_exists( 'owc_oat_get_user_asc_roles' ) ? owc_oat_get_user_asc_roles( $user_id ) : array();
		if ( owc_oat_roles_make_a_member( $roles ) ) {
			return false;
		}
		// The cached copy shows no such role. Only a current copy may say they hold none: a missing or old one is asked
		// for once, and when no answer comes the person is not known to be a newcomer.
		if ( ! owc_oat_asc_cache_is_current( $user_id ) ) {
			$roles = owc_oat_refreshed_asc_roles( $user_id );
			if ( null === $roles || owc_oat_roles_make_a_member( $roles ) ) {
				return false;
			}
		}
		return true;
	}
endif;

if ( ! function_exists( 'owc_oat_roles_make_a_member' ) ) :
	/**
	 * Whether any of these role paths makes someone a player, chronicle staff or an office holder.
	 *
	 * @param array $roles Role paths.
	 * @return bool
	 */
	function owc_oat_roles_make_a_member( $roles ) {
		foreach ( (array) $roles as $role ) {
			if ( preg_match( '#^(player/approved|chronicle/[^/]+/(player|hst|cm|staff|st|ast)|exec/[^/]+/coordinator|coordinator/[^/]+/(coordinator|sub-coordinator))$#', strtolower( (string) $role ) ) ) {
				return true;
			}
		}
		return false;
	}
endif;

if ( ! function_exists( 'owc_oat_asc_cache_is_current' ) ) :
	/**
	 * Whether this site holds an answer about a user's roles that is still inside the cache's lifetime. An empty list
	 * counts: it is what the accessSchema server answers for an account that holds no role.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	function owc_oat_asc_cache_is_current( $user_id ) {
		if ( ! defined( 'OWC_ASC_CACHE_KEY' ) || ! defined( 'OWC_ASC_CACHE_TS_KEY' ) ) {
			return false;
		}
		if ( ! is_array( get_user_meta( $user_id, OWC_ASC_CACHE_KEY, true ) ) ) {
			return false;
		}
		$stamp = (int) get_user_meta( $user_id, OWC_ASC_CACHE_TS_KEY, true );
		$ttl   = ( function_exists( 'owc_option_name' ) && defined( 'OWC_ASC_CACHE_TTL' ) ) ? (int) get_option( owc_option_name( 'asc_cache_ttl' ), OWC_ASC_CACHE_TTL ) : 86400;
		return $stamp > 0 && ( $ttl <= 0 || ( time() - $stamp ) <= $ttl );
	}
endif;

if ( ! function_exists( 'owc_oat_refreshed_asc_roles' ) ) :
	/**
	 * Asks the accessSchema server for a user's roles; owbn-core keeps the answer for the next look.
	 *
	 * @param int $user_id User id.
	 * @return string[]|null The role paths, or null when no usable answer came.
	 */
	function owc_oat_refreshed_asc_roles( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user || ! $user->user_email || ! function_exists( 'owc_asc_get_user_roles' ) ) {
			return null;
		}
		$response = owc_asc_get_user_roles( 'owc', $user->user_email );
		if ( ! is_array( $response ) || ! isset( $response['roles'] ) || ! is_array( $response['roles'] ) ) {
			return null;
		}
		$paths = array();
		foreach ( $response['roles'] as $role ) {
			if ( is_string( $role ) ) {
				$paths[] = $role;
			} elseif ( is_array( $role ) && isset( $role['role_path'] ) ) {
				$paths[] = (string) $role['role_path'];
			} elseif ( is_object( $role ) && isset( $role->role_path ) ) {
				$paths[] = (string) $role->role_path;
			}
		}
		return $paths;
	}
endif;

if ( ! function_exists( 'owc_oat_domains_for_user' ) ) :
	/**
	 * The kinds of request offered to the current user: all of them, but a newcomer is offered only Character Lifecycle,
	 * where the Registration is.
	 *
	 * @param array[] $domains Each: slug, label.
	 * @return array[]
	 */
	function owc_oat_domains_for_user( array $domains ) {
		if ( ! owc_oat_user_is_newcomer() ) {
			return $domains;
		}
		return array_values( array_filter( $domains, function ( $d ) {
			return isset( $d['slug'] ) && 'character_lifecycle' === $d['slug'];
		} ) );
	}
endif;

if ( ! function_exists( 'owc_oat_chronicle_is_active' ) ) :
	/**
	 * Whether a slug is a chronicle that is still running: one of the chronicles and not decommissioned.
	 *
	 * @param string $slug Chronicle slug.
	 * @return bool
	 */
	function owc_oat_chronicle_is_active( $slug ) {
		$slug = (string) $slug;
		if ( '' === $slug || ! function_exists( 'owc_get_chronicles' ) ) {
			return false;
		}
		$chronicles = owc_get_chronicles();
		foreach ( is_array( $chronicles ) ? $chronicles : array() as $c ) {
			if ( isset( $c['slug'] ) && (string) $c['slug'] === $slug ) {
				return 'decommissioned' !== ( $c['status'] ?? '' );
			}
		}
		return false;
	}
endif;

if ( ! function_exists( 'owc_oat_create_scope' ) ) :
	/**
	 * How far the current user may create characters in a chronicle: 'any' for site admins, exec offices and
	 * Coordinators; 'staff' for the chronicle's HST, CM, staff or AST; 'player' for a player there, and for any other
	 * player in a chronicle that is still running, who registers their own PC for its staff to approve (their own PC
	 * only); 'newcomer' for a signed-in account that is a player nowhere, on the same terms in a running chronicle;
	 * '' for anyone else.
	 *
	 * @param string $chronicle_slug Chronicle slug.
	 * @return string
	 */
	function owc_oat_create_scope( $chronicle_slug ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return '';
		}
		if ( function_exists( 'owc_oat_is_super_user' ) && owc_oat_is_super_user( $user_id ) ) {
			return 'any';
		}
		$slug  = strtolower( (string) $chronicle_slug );
		$scope = '';
		$roles = function_exists( 'owc_oat_get_user_asc_roles' ) ? owc_oat_get_user_asc_roles( $user_id ) : array();
		foreach ( (array) $roles as $role ) {
			$role = strtolower( (string) $role );
			if ( preg_match( '#^exec/[^/]+/coordinator$#', $role ) || preg_match( '#^coordinator/[^/]+/(coordinator|sub-coordinator)$#', $role ) ) {
				return 'any';
			}
			if ( preg_match( '#^chronicle/([^/]+)/(hst|cm|staff|st|ast)$#', $role, $m ) && $m[1] === $slug ) {
				$scope = 'staff';
			} elseif ( '' === $scope && 'chronicle/' . $slug . '/player' === $role ) {
				$scope = 'player';
			}
		}
		if ( '' === $scope && '' !== $slug && owc_oat_user_is_player( $user_id ) && owc_oat_chronicle_is_active( $slug ) ) {
			$scope = 'player';
		}
		if ( '' === $scope && '' !== $slug && owc_oat_user_is_newcomer( $user_id ) && owc_oat_chronicle_is_active( $slug ) ) {
			$scope = 'newcomer';
		}
		return $scope;
	}
endif;

if ( ! function_exists( 'owc_oat_creates_own_pc_only' ) ) :
	/**
	 * Whether the current user may only create their own PC: they hold no staff, exec or Coordinator role and aren't
	 * a site admin.
	 *
	 * @return bool
	 */
	function owc_oat_creates_own_pc_only() {
		$user_id = get_current_user_id();
		if ( ! $user_id || ( function_exists( 'owc_oat_is_super_user' ) && owc_oat_is_super_user( $user_id ) ) ) {
			return false;
		}
		$roles = function_exists( 'owc_oat_get_user_asc_roles' ) ? owc_oat_get_user_asc_roles( $user_id ) : array();
		foreach ( (array) $roles as $role ) {
			if ( preg_match( '#^(exec/[^/]+/coordinator|coordinator/[^/]+/(coordinator|sub-coordinator)|chronicle/[^/]+/(hst|cm|staff|st|ast))$#', strtolower( (string) $role ) ) ) {
				return false;
			}
		}
		return true;
	}
endif;

if ( ! function_exists( 'owc_oat_create_chronicle_choices' ) ) :
	/**
	 * The chronicles the create panel searches for the current user: every chronicle for site admins, exec offices and
	 * Coordinators; every chronicle still running for players; and the chronicles where they hold HST, CM, staff, ST,
	 * AST or player (the roles owc_oat_create_scope() accepts). The chosen chronicle is checked again when the
	 * character is created.
	 *
	 * @return array[] Each: value (chronicle slug), label (title).
	 */
	function owc_oat_create_chronicle_choices() {
		$titles = array();
		$is_any = 'any' === owc_oat_create_scope( '' );
		if ( $is_any || owc_oat_user_is_player() || owc_oat_user_is_newcomer() ) {
			$chronicles = function_exists( 'owc_get_chronicles' ) ? owc_get_chronicles() : array();
			foreach ( is_array( $chronicles ) ? $chronicles : array() as $c ) {
				$slug = isset( $c['slug'] ) ? (string) $c['slug'] : '';
				if ( '' === $slug || ( ! $is_any && 'decommissioned' === ( $c['status'] ?? '' ) ) ) {
					continue;
				}
				$titles[ $slug ] = ! empty( $c['title'] ) ? (string) $c['title'] : $slug;
			}
		}
		if ( ! $is_any && function_exists( '_owc_asc_get_user_entity_entries' ) ) {
			foreach ( _owc_asc_get_user_entity_entries( 'chronicle', array( 'HST', 'CM', 'Staff', 'ST', 'AST', 'Player' ) ) as $e ) {
				$titles[ $e['slug'] ] = ! empty( $e['title'] ) ? (string) $e['title'] : (string) $e['slug'];
			}
		}
		asort( $titles, SORT_NATURAL | SORT_FLAG_CASE );
		$choices = array();
		foreach ( $titles as $slug => $title ) {
			$choices[] = array( 'value' => (string) $slug, 'label' => $title );
		}
		return $choices;
	}
endif;

if ( ! function_exists( 'owc_oat_create_character_record' ) ) :
	/**
	 * Creates a character for the current user from the create panel's fields.
	 *
	 * A PC needs its player's name and email; it is linked to the archivist account with that
	 * email when one exists and left unlinked otherwise. An NPC has no player. A Coordinator
	 * office NPC needs the user to hold that office. A chronicle character needs the user to
	 * belong to that chronicle or to be a player (owc_oat_create_scope()); a player creates only
	 * their own PC, under their own name and email, and the chronicle's staff approve it.
	 *
	 * @param array $input character_name, chronicle_slug, pc_npc, npc_coordinator, player_name,
	 *                     player_email, creature_genre, creature_sub_type, creature_type, creature_variant.
	 * @return array|WP_Error uuid, character_name, chronicle_slug, pc_npc, linked.
	 */
	function owc_oat_create_character_record( array $input ) {
		if ( ! class_exists( 'OAT_Character' ) ) {
			return new WP_Error( 'oat_missing', __( 'OAT is not active on this site.', 'owbn-archivist' ) );
		}
		if ( ! get_current_user_id() ) {
			return new WP_Error( 'forbidden', __( 'You must be logged in.', 'owbn-archivist' ) );
		}

		// Loads the user's roles into the cache that the permission checks below read.
		if ( class_exists( 'OAT_Authorization' ) ) {
			OAT_Authorization::get_user_roles();
		}
		if ( ! function_exists( 'owc_oat_can_create_character' ) || ! owc_oat_can_create_character() ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to create characters.', 'owbn-archivist' ) );
		}

		$name = sanitize_text_field( (string) ( $input['character_name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'invalid', __( 'Character name is required.', 'owbn-archivist' ) );
		}

		$pc_npc          = ( 'npc' === ( $input['pc_npc'] ?? 'pc' ) ) ? 'npc' : 'pc';
		$chronicle_slug  = strtolower( sanitize_text_field( (string) ( $input['chronicle_slug'] ?? '' ) ) );
		$npc_coordinator = strtolower( sanitize_text_field( (string) ( $input['npc_coordinator'] ?? '' ) ) );

		$data = array(
			'character_name' => $name,
			'player_name'    => '',
			'player_email'   => '',
		);

		if ( '' !== $npc_coordinator ) {
			$offices = function_exists( 'owc_oat_current_user_coordinator_offices' ) ? owc_oat_current_user_coordinator_offices() : array();
			if ( ! isset( $offices[ $npc_coordinator ] ) ) {
				return new WP_Error( 'forbidden', __( 'You are not authorized to create NPCs for that Coordinator office.', 'owbn-archivist' ) );
			}
			$pc_npc                  = 'npc';
			$data['npc_coordinator'] = $npc_coordinator;
			$data['npc_type']        = 'coordinator';
		} elseif ( '' === $chronicle_slug ) {
			return new WP_Error( 'invalid', __( 'Choose a Home Chronicle, or a Coordinator office for an office NPC.', 'owbn-archivist' ) );
		} else {
			$scope = owc_oat_create_scope( $chronicle_slug );
			if ( '' === $scope ) {
				return new WP_Error( 'forbidden', __( 'You can only create characters in a chronicle you belong to.', 'owbn-archivist' ) );
			}
			if ( 'player' === $scope || 'newcomer' === $scope ) {
				if ( 'npc' === $pc_npc ) {
					return new WP_Error( 'forbidden', __( 'Only staff can create NPCs.', 'owbn-archivist' ) );
				}
				$me                    = wp_get_current_user();
				$input['player_name']  = $me->display_name;
				$input['player_email'] = $me->user_email;
			}
			$data['chronicle_slug'] = $chronicle_slug;
			if ( 'npc' === $pc_npc ) {
				$data['npc_type'] = 'chronicle';
			}
		}
		$data['pc_npc'] = $pc_npc;

		if ( 'pc' === $pc_npc ) {
			$player_name  = sanitize_text_field( (string) ( $input['player_name'] ?? '' ) );
			$player_email = sanitize_email( (string) ( $input['player_email'] ?? '' ) );
			if ( '' === $player_name || '' === trim( (string) ( $input['player_email'] ?? '' ) ) ) {
				return new WP_Error( 'invalid', __( "A PC needs its player's name and email.", 'owbn-archivist' ) );
			}
			if ( ! is_email( $player_email ) ) {
				return new WP_Error( 'invalid', __( "That player email doesn't look right.", 'owbn-archivist' ) );
			}
			$data['player_name']  = $player_name;
			$data['player_email'] = $player_email;
			$account              = get_user_by( 'email', $player_email );
			if ( $account ) {
				$data['wp_user_id'] = (int) $account->ID;
			}
		}

		foreach ( array( 'creature_genre', 'creature_sub_type', 'creature_type', 'creature_variant' ) as $field ) {
			$value = sanitize_text_field( (string) ( $input[ $field ] ?? '' ) );
			if ( '' !== $value ) {
				$data[ $field ] = $value;
			}
		}

		$id = OAT_Character::create( $data );
		if ( ! $id ) {
			return new WP_Error( 'create_failed', __( 'Failed to create character.', 'owbn-archivist' ) );
		}

		$character = OAT_Character::find( $id );
		if ( ! $character ) {
			return new WP_Error( 'create_failed', __( 'Character created but could not be retrieved.', 'owbn-archivist' ) );
		}

		return array(
			'uuid'           => $character->uuid,
			'character_name' => $character->character_name,
			'chronicle_slug' => $character->chronicle_slug ? $character->chronicle_slug : '',
			'pc_npc'         => $character->pc_npc ? $character->pc_npc : 'pc',
			'linked'         => ! empty( $character->wp_user_id ),
		);
	}
endif;

if ( ! function_exists( 'owc_oat_link_characters_to_new_account' ) ) :
	/**
	 * Links unlinked PCs whose player email is a new account's email to that account, so a PC
	 * registered for someone without an account yet becomes theirs when they first sign in.
	 *
	 * @param int $user_id New account id.
	 * @return void
	 */
	function owc_oat_link_characters_to_new_account( $user_id ) {
		if ( ! class_exists( 'OAT_Character' ) ) {
			return;
		}
		$user = get_userdata( (int) $user_id );
		if ( ! $user || ! is_email( $user->user_email ) ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->prefix}oat_characters SET wp_user_id = %d, updated_at = %d WHERE merged_into_id IS NULL AND pc_npc = 'pc' AND player_email = %s AND ( wp_user_id IS NULL OR wp_user_id = 0 )",
			(int) $user->ID,
			time(),
			$user->user_email
		) );
	}
	add_action( 'user_register', 'owc_oat_link_characters_to_new_account', 20 );
endif;

if ( ! function_exists( 'owc_oat_timeline_actor_id' ) ) :
	/**
	 * The user who took a timeline action, whichever name the row carries it under.
	 *
	 * @param object $row Timeline row.
	 * @return int WordPress user id, or 0.
	 */
	function owc_oat_timeline_actor_id( $row ) {
		if ( isset( $row->user_id ) ) {
			return (int) $row->user_id;
		}
		return isset( $row->actor_id ) ? (int) $row->actor_id : 0;
	}
endif;

if ( ! function_exists( 'owc_oat_linked_rule_row' ) ) :
	/**
	 * One regulation rule linked to a request, in the shape the request's page shows it.
	 *
	 * @param object $rule A regulation rule row, or an entry-rule row carrying rule_id.
	 * @return array rule_id, genre, category, subcategory, condition, section_ref, pc_level, npc_level, coordinator, elevation.
	 */
	function owc_oat_linked_rule_row( $rule ) {
		if ( ! isset( $rule->condition_name ) && isset( $rule->rule_id ) && class_exists( 'OAT_Regulation_Rule' ) ) {
			$found = OAT_Regulation_Rule::find( (int) $rule->rule_id );
			$rule  = $found ? $found : $rule;
		}
		return array(
			'rule_id'     => (int) ( $rule->rule_id ?? $rule->id ?? 0 ),
			'genre'       => (string) ( $rule->genre ?? '' ),
			'category'    => (string) ( $rule->category ?? '' ),
			'subcategory' => (string) ( $rule->subcategory ?? '' ),
			'condition'   => (string) ( $rule->condition_name ?? '' ),
			'section_ref' => (string) ( $rule->section_ref ?? '' ),
			'pc_level'    => (string) ( $rule->pc_level ?? '' ),
			'npc_level'   => (string) ( $rule->npc_level ?? '' ),
			'coordinator' => (string) ( $rule->controlling_coordinator ?? '' ),
			'elevation'   => (int) ( $rule->elevation ?? 0 ),
		);
	}
endif;

if ( ! function_exists( 'owc_oat_entry_character' ) ) :
	/**
	 * The character a request is about, with the player's name, for the summary at the top of its page.
	 *
	 * @param object $entry The request row.
	 * @param array  $meta  The request's fields, key => value.
	 * @return array|null id, uuid, name, player_name, chronicle_slug, pc_npc, status, creature_type; null when none is linked.
	 */
	function owc_oat_entry_character( $entry, $meta ) {
		if ( ! class_exists( 'OAT_Character' ) ) {
			return null;
		}
		$character = ! empty( $entry->character_id ) ? OAT_Character::find( (int) $entry->character_id ) : null;
		if ( ! $character ) {
			foreach ( array( 'character_name', 'character' ) as $key ) {
				$uuid = isset( $meta[ $key ] ) ? trim( (string) $meta[ $key ] ) : '';
				if ( '' !== $uuid ) {
					$character = OAT_Character::find_by_uuid( $uuid );
					if ( $character ) {
						break;
					}
				}
			}
		}
		if ( ! $character ) {
			return null;
		}
		return array(
			'id'             => (int) $character->id,
			'uuid'           => (string) ( $character->uuid ?? '' ),
			'name'           => (string) $character->character_name,
			'player_name'    => (string) ( $character->player_name ?? '' ),
			'chronicle_slug' => (string) ( $character->chronicle_slug ?? '' ),
			'pc_npc'         => (string) ( $character->pc_npc ?? '' ),
			'status'         => (string) ( $character->status ?? '' ),
			'creature_type'  => (string) ( $character->creature_type ?? '' ),
		);
	}
endif;

if ( ! function_exists( 'owc_oat_entry_list_title' ) ) :
	/**
	 * The title a list gives a request: "Domain - Form: Character", the one its emails use. A request given only by its
	 * number is looked up. Where the toolkit is not installed it is the request's own stored title, or ''.
	 *
	 * @param object|int $entry The request row, or its number.
	 * @return string
	 */
	function owc_oat_entry_list_title( $entry ) {
		if ( is_numeric( $entry ) && class_exists( 'OAT_Entry' ) ) {
			$entry = OAT_Entry::find( (int) $entry );
		}
		if ( ! is_object( $entry ) ) {
			return '';
		}
		if ( class_exists( 'OAT_Request_Title' ) ) {
			$title = OAT_Request_Title::for_entry( $entry );
			if ( '' !== $title ) {
				return $title;
			}
		}
		return class_exists( 'OAT_Entry_Meta' ) && ! empty( $entry->id ) ? (string) OAT_Entry_Meta::get( (int) $entry->id, 'title' ) : '';
	}
endif;

if ( ! function_exists( 'owc_oat_entry_character_map' ) ) :
	/**
	 * The characters a request's fields name, by uuid, so a site without OAT can show their names.
	 *
	 * @param array $meta The request's fields, key => value.
	 * @return array<string,array> uuid => id, name, chronicle_slug.
	 */
	function owc_oat_entry_character_map( $meta ) {
		$map = array();
		if ( ! class_exists( 'OAT_Character' ) ) {
			return $map;
		}
		foreach ( (array) $meta as $value ) {
			if ( ! is_string( $value ) || ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value ) || isset( $map[ $value ] ) ) {
				continue;
			}
			$character = OAT_Character::find_by_uuid( $value );
			if ( $character ) {
				$map[ $value ] = array(
					'id'             => (int) $character->id,
					'name'           => (string) $character->character_name,
					'chronicle_slug' => (string) $character->chronicle_slug,
				);
			}
		}
		return $map;
	}
endif;

if ( ! function_exists( 'owc_oat_search_characters_for_user' ) ) :
	/**
	 * The characters whose name matches a term, within what the current user may search: their own as a player,
	 * their chronicles' and their own as staff, everyone's as a Coordinator or the Archivist.
	 *
	 * @param string $term           At least two characters of the name.
	 * @param string $scope          The scope asked for; capped to the scopes the user holds.
	 * @param string $chronicle_slug For staff, the chronicle to narrow to when it is one of theirs.
	 * @return array[] uuid, character_name, chronicle_slug, chronicle_title, player_name, pc_npc.
	 */
	function owc_oat_search_characters_for_user( $term, $scope = '', $chronicle_slug = '' ) {
		if ( ! class_exists( 'OAT_Character' ) || strlen( (string) $term ) < 2 ) {
			return array();
		}
		global $wpdb;
		$table          = $wpdb->prefix . 'oat_characters';
		$like           = '%' . $wpdb->esc_like( (string) $term ) . '%';
		$scope          = (string) $scope;
		$chronicle_slug = strtolower( (string) $chronicle_slug );
		$where_extra    = '';
		$prepare_args   = array( $like );

		// Role-based scope filtering, capped to the roles the user actually holds.
		if ( class_exists( 'OAT_Authorization' ) ) {
			$allowed_scopes = OAT_Authorization::get_character_search_roles();
			if ( ! in_array( $scope, $allowed_scopes, true ) ) {
				$scope = $allowed_scopes[0];
			}
		} else {
			$scope = 'player';
		}

		// Staff: the requested chronicle when it is one of theirs, otherwise all of their chronicles.
		if ( 'staff' === $scope ) {
			$staff_slugs = array();
			foreach ( (array) OAT_Authorization::get_user_roles() as $role ) {
				if ( preg_match( '#^chronicle/([^/]+)/(hst|staff|cm|ast|sug|st(?=$|/))#i', (string) $role, $m ) ) {
					$staff_slugs[] = strtolower( $m[1] );
				}
			}
			$staff_slugs = array_values( array_unique( $staff_slugs ) );
			$narrowed = '' !== $chronicle_slug && in_array( $chronicle_slug, $staff_slugs, true );
			if ( $narrowed ) {
				$staff_slugs = array( $chronicle_slug );
			}
			if ( $staff_slugs ) {
				$in_chronicles = 'chronicle_slug IN (' . implode( ',', array_fill( 0, count( $staff_slugs ), '%s' ) ) . ')';
				$prepare_args  = array_merge( $prepare_args, $staff_slugs );
				$me            = wp_get_current_user();
				if ( ! $narrowed && $me && $me->ID && $me->user_email ) {
					// Their own characters too, in whatever chronicle they are.
					$where_extra    = ' AND ( ' . $in_chronicles . ' OR player_email = %s OR wp_user_id = %d )';
					$prepare_args[] = $me->user_email;
					$prepare_args[] = $me->ID;
				} else {
					$where_extra = ' AND ' . $in_chronicles;
				}
			} else {
				$scope = 'player';
			}
		}

		// Player: characters carrying their email or linked to their account.
		if ( 'player' === $scope ) {
			$user = wp_get_current_user();
			if ( ! $user || ! $user->ID || ! $user->user_email ) {
				return array();
			}
			$where_extra  = ' AND ( player_email = %s OR wp_user_id = %d )';
			$prepare_args = array( $like, $user->user_email, $user->ID );
		}
		// 'coordinator' and 'archivist' scopes have no filter — all characters.

		$sql  = "SELECT uuid, character_name, chronicle_slug, player_name, pc_npc FROM {$table} WHERE merged_into_id IS NULL AND character_name LIKE %s{$where_extra} ORDER BY character_name ASC LIMIT 15";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $prepare_args ) );

		$results = array();
		foreach ( $rows as $row ) {
			$chron_title = '';
			if ( $row->chronicle_slug && function_exists( 'owc_entity_get_title' ) ) {
				$chron_title = owc_entity_get_title( 'chronicle', $row->chronicle_slug );
			}
			$results[] = array(
				'uuid'            => $row->uuid,
				'character_name'  => $row->character_name,
				'chronicle_slug'  => $row->chronicle_slug ? $row->chronicle_slug : '',
				'chronicle_title' => $chron_title ? $chron_title : ( $row->chronicle_slug ? $row->chronicle_slug : '' ),
				'player_name'     => $row->player_name,
				'pc_npc'          => isset( $row->pc_npc ) ? $row->pc_npc : 'pc',
			);
		}
		return $results;
	}
endif;

if ( ! function_exists( 'owc_oat_entries_waiting_on' ) ) :
	/**
	 * The open requests waiting on a user: first those at a step they are assigned to, then those at a step their
	 * roles let them act on. Assigned to Me and the Dashboard's Pending Actions both show this set.
	 *
	 * @param int    $user_id       WordPress user id.
	 * @param string $domain_filter Domain slug, or '' for every domain.
	 * @return object[] Entry rows, each request once.
	 */
	function owc_oat_entries_waiting_on( $user_id, $domain_filter = '' ) {
		if ( ! class_exists( 'OAT_Assignee' ) || ! class_exists( 'OAT_Entry' ) ) {
			return array();
		}
		$entries = array();
		foreach ( OAT_Assignee::inbox( (int) $user_id ) as $assignment ) {
			$entry_id = (int) $assignment->entry_id;
			if ( isset( $entries[ $entry_id ] ) || (string) $assignment->step !== (string) $assignment->current_step ) {
				continue;
			}
			if ( '' !== $domain_filter && $assignment->domain !== $domain_filter ) {
				continue;
			}
			$entry = OAT_Entry::find( $entry_id );
			if ( $entry ) {
				$entries[ $entry_id ] = $entry;
			}
		}
		if ( function_exists( 'owc_oat_capability_inbox_entries' ) ) {
			foreach ( owc_oat_capability_inbox_entries( (int) $user_id, $domain_filter ) as $entry ) {
				if ( ! isset( $entries[ (int) $entry->id ] ) ) {
					$entries[ (int) $entry->id ] = $entry;
				}
			}
		}
		return array_values( $entries );
	}
endif;

if ( ! function_exists( 'owc_oat_player_self_statuses' ) ) :
	/**
	 * The statuses the player who owns a PC may set on it.
	 *
	 * @return string[]
	 */
	function owc_oat_player_self_statuses() {
		return array( 'inactive', 'shelved' );
	}
endif;

if ( ! function_exists( 'owc_oat_player_status_refused_message' ) ) :
	/**
	 * Why a player's own status change was refused.
	 *
	 * @return string
	 */
	function owc_oat_player_status_refused_message() {
		return __( 'Players can only mark their own character as inactive or shelved. Ask an HST to make it active again or to mark it dead.', 'owbn-archivist' );
	}
endif;

if ( ! function_exists( 'owc_oat_dead_refused_message' ) ) :
	/**
	 * Why setting a character to Dead was refused.
	 *
	 * @return string
	 */
	function owc_oat_dead_refused_message() {
		return __( "Only the chronicle's HST, the office's Coordinator for an office NPC, or the Archivist can mark a character dead.", 'owbn-archivist' );
	}
endif;

if ( ! function_exists( 'owc_oat_update_marks_dead' ) ) :
	/**
	 * Whether a change sets a character to Dead that is not Dead already.
	 *
	 * @param array|object $character The character as stored.
	 * @param array        $update    Fields about to be saved.
	 * @return bool
	 */
	function owc_oat_update_marks_dead( $character, array $update ) {
		if ( ! isset( $update['status'] ) || 'dead' !== strtolower( trim( (string) $update['status'] ) ) ) {
			return false;
		}
		$c = (array) $character;
		return 'dead' !== strtolower( trim( (string) ( $c['status'] ?? '' ) ) );
	}
endif;

if ( ! function_exists( 'owc_oat_current_user_asc_roles' ) ) :
	/**
	 * The current user's AccessSchema role paths, read once per request.
	 *
	 * @return string[]
	 */
	function owc_oat_current_user_asc_roles() {
		static $cache = array();
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID || ! function_exists( 'owc_asc_get_user_roles' ) ) {
			return array();
		}
		if ( ! isset( $cache[ $user->ID ] ) ) {
			$resp                = owc_asc_get_user_roles( 'oat', $user->user_email );
			$cache[ $user->ID ] = ( ! is_wp_error( $resp ) && isset( $resp['roles'] ) && is_array( $resp['roles'] ) ) ? $resp['roles'] : array();
		}
		return $cache[ $user->ID ];
	}
endif;

if ( ! function_exists( 'owc_oat_can_mark_dead' ) ) :
	/**
	 * Whether the current user may set a character to Dead: site admins, the Archivist, AHCs and Web, the HST of the
	 * chronicle a PC or chronicle NPC belongs to, and the Coordinator or Sub-Coordinator of an office NPC's office.
	 * Other chronicle staff and the player do not. On archivist the toolkit's rule decides.
	 *
	 * @param array|object $character The character as stored.
	 * @return bool
	 */
	function owc_oat_can_mark_dead( $character ) {
		if ( class_exists( 'OAT_Authorization' ) && method_exists( 'OAT_Authorization', 'can_mark_dead' ) ) {
			return OAT_Authorization::can_mark_dead( $character );
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$c         = (array) $character;
		$is_pc     = 'pc' === strtolower( trim( (string) ( $c['pc_npc'] ?? '' ) ) );
		$kind      = $is_pc ? 'chronicle' : owc_oat_npc_kind( $c );
		$chronicle = strtolower( trim( (string) ( $c['chronicle_slug'] ?? '' ) ) );
		$office    = strtolower( trim( (string) ( $c['npc_coordinator'] ?? '' ) ) );
		foreach ( owc_oat_current_user_asc_roles() as $role ) {
			$role = strtolower( trim( (string) $role ) );
			if ( preg_match( '#^exec/(archivist|ahc1|ahc2|web)/coordinator$#', $role ) ) {
				return true;
			}
			if ( 'chronicle' === $kind && '' !== $chronicle && 'chronicle/' . $chronicle . '/hst' === $role ) {
				return true;
			}
			if ( 'coordinator' === $kind && '' !== $office
				&& ( 'coordinator/' . $office . '/coordinator' === $role || 'coordinator/' . $office . '/sub-coordinator' === $role )
			) {
				return true;
			}
		}
		return false;
	}
endif;

if ( ! function_exists( 'owc_oat_registry_account_flags' ) ) :
	/**
	 * Adds to each registry row: account_linked (connected to an account that exists here), can_link (the current user
	 * has full edit rights on the character, so may choose its account) and account_name (the connected account's name,
	 * given only to those who may choose it).
	 *
	 * @param array $rows Character rows as arrays.
	 * @return array
	 */
	function owc_oat_registry_account_flags( array $rows ) {
		global $wpdb;
		if ( ! $rows ) {
			return $rows;
		}
		if ( ! function_exists( 'owc_oat_get_character_edit_mode' ) ) {
			require_once __DIR__ . '/oat/pages/registry-character.php';
		}
		$ids = array();
		foreach ( $rows as $row ) {
			$uid = (int) ( ( (array) $row )['wp_user_id'] ?? 0 );
			if ( $uid > 0 ) {
				$ids[ $uid ] = true;
			}
		}
		$names = array();
		if ( $ids ) {
			$list = implode( ',', array_map( 'intval', array_keys( $ids ) ) );
			foreach ( (array) $wpdb->get_results( "SELECT ID, display_name FROM {$wpdb->users} WHERE ID IN ({$list})" ) as $u ) {
				$names[ (int) $u->ID ] = (string) $u->display_name;
			}
		}
		$roles = owc_oat_current_user_asc_roles();
		foreach ( $rows as $i => $row ) {
			$row    = (array) $row;
			$uid    = (int) ( $row['wp_user_id'] ?? 0 );
			$linked = $uid > 0 && isset( $names[ $uid ] );
			$can    = 'full' === owc_oat_get_character_edit_mode( $row, $roles );
			$row['account_linked'] = $linked;
			$row['can_link']       = $can;
			$row['account_name']   = ( $can && $linked ) ? $names[ $uid ] : '';
			$rows[ $i ]            = $row;
		}
		return $rows;
	}
endif;

if ( ! function_exists( 'owc_oat_unconnected_email_matches' ) ) :
	/**
	 * The other PCs that carry this PC's Player Email and are not connected to an account here (none, or one that no
	 * longer exists). Empty for an NPC or a PC with no Player Email.
	 *
	 * @param array|object $character The character as stored.
	 * @return int[] Character ids.
	 */
	function owc_oat_unconnected_email_matches( $character ) {
		global $wpdb;
		$c     = (array) $character;
		$email = strtolower( trim( (string) ( $c['player_email'] ?? '' ) ) );
		if ( 'pc' !== strtolower( trim( (string) ( $c['pc_npc'] ?? '' ) ) ) || '' === $email ) {
			return array();
		}
		$t = $wpdb->prefix . 'oat_characters';
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
			"SELECT c.id FROM {$t} c
			  WHERE c.id <> %d AND c.merged_into_id IS NULL AND LOWER(TRIM(c.pc_npc)) = 'pc' AND LOWER(TRIM(c.player_email)) = %s
			    AND ( c.wp_user_id IS NULL OR c.wp_user_id = 0
			          OR NOT EXISTS ( SELECT 1 FROM {$wpdb->users} u WHERE u.ID = c.wp_user_id ) )
			  ORDER BY c.id",
			(int) ( $c['id'] ?? 0 ),
			$email
		) ) );
	}
endif;

if ( ! function_exists( 'owc_oat_link_character_account_here' ) ) :
	/**
	 * Connects a character to an account here, or reports what that would do.
	 *
	 * A character that is not connected (no account, or one that no longer exists) is connected together with the other
	 * unconnected PCs that carry the same Player Email (owc_oat_unconnected_email_matches). A connected character moves to
	 * the new account alone. Only someone with full edit rights on the character may do either. Each link is added to the
	 * option owc_oat_registry_links (ids only, newest last, 500 kept).
	 *
	 * @param int  $character_id Character id.
	 * @param int  $user_id      Account id here; unused for a preview.
	 * @param bool $preview      True to report without changing anything.
	 * @return array|WP_Error Preview: connected, account_name, player_email, others. Link: linked (ids), account_id, account_name.
	 */
	function owc_oat_link_character_account_here( $character_id, $user_id, $preview = false ) {
		if ( ! class_exists( 'OAT_Character' ) ) {
			return new WP_Error( 'oat_disabled', __( 'The registry is not available.', 'owbn-archivist' ), array( 'status' => 503 ) );
		}
		$character = OAT_Character::find( (int) $character_id );
		if ( ! $character ) {
			return new WP_Error( 'not_found', __( 'Character not found.', 'owbn-archivist' ), array( 'status' => 404 ) );
		}
		if ( ! function_exists( 'owc_oat_get_character_edit_mode' ) ) {
			require_once __DIR__ . '/oat/pages/registry-character.php';
		}
		if ( 'full' !== owc_oat_get_character_edit_mode( (array) $character ) ) {
			return new WP_Error( 'forbidden', __( "You can't change the account for this character.", 'owbn-archivist' ), array( 'status' => 403 ) );
		}

		$current_id = (int) $character->wp_user_id;
		$current    = $current_id > 0 ? get_userdata( $current_id ) : false;
		$others     = $current ? array() : owc_oat_unconnected_email_matches( $character );

		if ( $preview ) {
			return array(
				'connected'    => (bool) $current,
				'account_name' => $current ? (string) $current->display_name : '',
				'player_email' => $current ? '' : (string) $character->player_email,
				'others'       => count( $others ),
			);
		}

		$user_id = (int) $user_id;
		if ( 1 === $user_id ) {
			return new WP_Error( 'invalid_account', __( "Account #1 is the site's own account. Characters aren't connected to it.", 'owbn-archivist' ), array( 'status' => 400 ) );
		}
		$account = $user_id > 1 ? get_userdata( $user_id ) : false;
		if ( ! $account ) {
			return new WP_Error( 'invalid_account', __( 'Choose an account from the list.', 'owbn-archivist' ), array( 'status' => 400 ) );
		}
		if ( $current && (int) $current->ID === $user_id ) {
			return array( 'linked' => array(), 'account_id' => $user_id, 'account_name' => (string) $account->display_name );
		}

		$by     = get_current_user_id();
		$now    = time();
		$linked = array();
		$log    = array();
		if ( OAT_Character::update( (int) $character->id, array( 'wp_user_id' => $user_id ) ) ) {
			$linked[] = (int) $character->id;
			$log[]    = array( 'at' => $now, 'character_id' => (int) $character->id, 'user_id' => $user_id, 'from' => $current_id, 'by' => $by );
		}
		$email = strtolower( trim( (string) $character->player_email ) );
		foreach ( $others as $other_id ) {
			$other = OAT_Character::find( $other_id );
			if ( ! $other || strtolower( trim( (string) $other->player_email ) ) !== $email ) {
				continue;
			}
			$other_uid = (int) $other->wp_user_id;
			if ( $other_uid > 0 && get_userdata( $other_uid ) ) {
				continue;
			}
			if ( OAT_Character::update( $other_id, array( 'wp_user_id' => $user_id ) ) ) {
				$linked[] = $other_id;
				$log[]    = array( 'at' => $now, 'character_id' => $other_id, 'user_id' => $user_id, 'from' => $other_uid, 'by' => $by );
			}
		}
		if ( $log ) {
			$all = array_merge( (array) get_option( 'owc_oat_registry_links', array() ), $log );
			update_option( 'owc_oat_registry_links', array_slice( $all, -500 ), false );
		}

		return array( 'linked' => $linked, 'account_id' => $user_id, 'account_name' => (string) $account->display_name );
	}
endif;

if ( ! function_exists( 'owc_oat_account_mark_html' ) ) :
	/**
	 * The ✓/✗ in front of a player's name: green when the character is connected to an account, red when not. A button
	 * that opens the account window for someone who may choose the account (can_link), plain text for anyone else.
	 * Empty when the row carries no account flags (owc_oat_registry_account_flags()).
	 *
	 * @param array $row Character row with id, character_name, account_linked and can_link.
	 * @return string HTML.
	 */
	function owc_oat_account_mark_html( array $row ) {
		if ( ! array_key_exists( 'account_linked', $row ) ) {
			return '';
		}
		$on    = ! empty( $row['account_linked'] );
		$tip   = $on ? __( 'Connected to an account', 'owbn-archivist' ) : __( 'Not connected to an account', 'owbn-archivist' );
		$class = 'oat-acct ' . ( $on ? 'oat-acct-on' : 'oat-acct-off' );
		$glyph = $on ? '&#10003;' : '&#10007;';
		$id    = (int) ( $row['id'] ?? 0 );
		if ( ! empty( $row['can_link'] ) ) {
			return sprintf(
				'<button type="button" class="%1$s" data-char-id="%2$d" data-char-name="%3$s" title="%4$s" aria-label="%4$s">%5$s</button>',
				esc_attr( $class ),
				$id,
				esc_attr( (string) ( $row['character_name'] ?? '' ) ),
				esc_attr( $tip ),
				$glyph
			);
		}
		return sprintf( '<span class="%1$s" role="img" data-char-id="%2$d" title="%3$s" aria-label="%3$s">%4$s</span>', esc_attr( $class ), $id, esc_attr( $tip ), $glyph );
	}
endif;

if ( ! function_exists( 'owc_oat_enqueue_account_modal' ) ) :
	/**
	 * Loads the account window (assets/js/oat-account-modal.js) with its strings and styles, and the ✓/✗ styles, on the
	 * current page. Any button.oat-acct[data-char-id] on the page opens it.
	 *
	 * @return void
	 */
	function owc_oat_enqueue_account_modal() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done    = true;
		$js_url  = defined( 'OWC_ARCHIVIST_URL' ) ? OWC_ARCHIVIST_URL . 'includes/oat/assets/js/' : '';
		$version = defined( 'OWC_ARCHIVIST_VERSION' ) ? OWC_ARCHIVIST_VERSION : '1.0.0';

		wp_enqueue_script( 'owc-oat-account-modal', $js_url . 'oat-account-modal.js', array(), $version, true );
		wp_add_inline_script( 'owc-oat-account-modal', 'window.oatAccountConfig = ' . wp_json_encode( array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'owc_oat_nonce' ),
			'i18n'    => array(
				'loading'       => __( 'Loading...', 'owbn-archivist' ),
				'connected'     => __( 'Connected to an account', 'owbn-archivist' ),
				'notConnected'  => __( 'Not connected to an account', 'owbn-archivist' ),
				/* translators: %s: character name */
				'acctTitle'     => __( 'Account for %s', 'owbn-archivist' ),
				/* translators: %s: account name */
				'acctCurrent'   => __( 'Connected to %s.', 'owbn-archivist' ),
				'acctNone'      => __( 'Not connected to an account.', 'owbn-archivist' ),
				'acctMoveOne'   => __( 'Only this character moves to the account you choose.', 'owbn-archivist' ),
				/* translators: %s: player email */
				'acctOtherOne'  => __( '1 other character carries the same Player Email (%s) and is not connected. It is connected to the same account.', 'owbn-archivist' ),
				/* translators: 1: number of characters, 2: player email */
				'acctOtherMany' => __( '%1$d other characters carry the same Player Email (%2$s) and are not connected. They are connected to the same account.', 'owbn-archivist' ),
				'acctFind'      => __( 'Find an account', 'owbn-archivist' ),
				'acctFindHint'  => __( 'Name, login or the whole email address', 'owbn-archivist' ),
				'acctNoMatch'   => __( 'No account matches that.', 'owbn-archivist' ),
				/* translators: %s: account name */
				'acctConnectTo' => __( 'Connect to %s', 'owbn-archivist' ),
				'acctClose'     => __( 'Close', 'owbn-archivist' ),
				'acctSaving'    => __( 'Saving...', 'owbn-archivist' ),
				'acctSame'      => __( 'It is already connected to that account.', 'owbn-archivist' ),
				/* translators: %s: account name */
				'acctDoneOne'   => __( 'Connected to %s.', 'owbn-archivist' ),
				/* translators: 1: number of characters, 2: account name */
				'acctDoneMany'  => __( '%1$d characters connected to %2$s.', 'owbn-archivist' ),
				'acctFailed'    => __( 'Something went wrong. Try again in a moment.', 'owbn-archivist' ),
			),
		) ) . ';', 'before' );

		wp_register_style( 'owc-oat-account-modal', false, array(), $version );
		wp_enqueue_style( 'owc-oat-account-modal' );
		wp_add_inline_style( 'owc-oat-account-modal', implode( "\n", array(
			'.oat-acct { display: inline-block; min-width: 1.2em; margin-right: 6px; font-weight: 700; line-height: 1; }',
			'.oat-acct-on { color: #1a7f37; }',
			'.oat-acct-off { color: #b32d2e; }',
			'button.oat-acct { border: 0; background: none; padding: 2px; cursor: pointer; font-size: inherit; border-radius: 3px; }',
			'button.oat-acct:hover, button.oat-acct:focus-visible { outline: 1px solid currentColor; }',
			'.oat-acct-dialog { width: min(520px, calc(100vw - 32px)); box-sizing: border-box; padding: 16px 20px; border: 1px solid #c3c4c7; border-radius: 6px; background: #fff; color: #1d2327; }',
			'.oat-acct-dialog::backdrop { background: rgba(0, 0, 0, 0.45); }',
			'.oat-acct-dialog [hidden] { display: none !important; }',
			'.oat-acct-dialog h3 { margin: 0 0 8px; font-size: 1.1em; }',
			'.oat-acct-dialog p { margin: 6px 0; overflow-wrap: anywhere; }',
			'.oat-acct-dialog label { display: block; }',
			'.oat-acct-dialog input[type="text"] { width: 100%; max-width: none; box-sizing: border-box; margin-top: 4px; }',
			'.oat-acct-results { list-style: none; margin: 8px 0; padding: 0; max-height: 40vh; overflow-y: auto; }',
			'.oat-acct-results li { margin: 0; }',
			'.oat-acct-results button { display: block; width: 100%; text-align: left; padding: 6px 8px; border: 0; border-bottom: 1px solid #eee; background: none; color: inherit; cursor: pointer; overflow-wrap: anywhere; }',
			'.oat-acct-results button:hover, .oat-acct-results button[aria-pressed="true"] { background: #f0f6fc; }',
			'.oat-acct-msg.oat-acct-error { color: #b32d2e; }',
			'.oat-acct-msg.oat-acct-ok { color: #1a7f37; }',
			'.oat-acct-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; margin-top: 12px; }',
		) ) );
	}
endif;

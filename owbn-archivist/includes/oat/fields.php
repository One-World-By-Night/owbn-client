<?php
/**
 * OAT Form Field Renderer.
 *
 * Renders form fields from field definition arrays (DB-driven or legacy).
 * Handles rendering, sanitization, and validation for all 19 field types.
 *
 */

defined( 'ABSPATH' ) || exit;


/**
 * The Coordinator offices the current user actually holds, as slug => label.
 * Lets a coordinator register an NPC owned by their office (no chronicle). The
 * slug is stored in oat_characters.npc_coordinator and matched by the registry's
 * coordinator scoping, so a viewer only ever sees office NPCs for their own office.
 *
 * @return array<string,string> slug => display label
 */
function owc_oat_current_user_coordinator_offices() {
	if ( ! is_user_logged_in() || ! function_exists( 'owc_oat_get_user_asc_roles' ) ) {
		return array();
	}
	$offices = array();
	foreach ( (array) owc_oat_get_user_asc_roles( get_current_user_id() ) as $role ) {
		if ( preg_match( '#^coordinator/([^/]+)/#i', (string) $role, $m ) ) {
			$slug             = strtolower( $m[1] );
			$offices[ $slug ] = ucwords( str_replace( '-', ' ', $slug ) ) . ' Coordinator';
		} elseif ( preg_match( '#^exec/([^/]+)/#i', (string) $role, $m ) ) {
			$slug             = strtolower( $m[1] );
			$offices[ $slug ] = ucwords( str_replace( '-', ' ', $slug ) ) . ' (Admin Coord)';
		}
	}
	ksort( $offices );
	return $offices;
}


/**
 * Render all fields for a form.
 *
 * @param array $fields Array of field definition arrays.
 * @param array $values Key => value map of current values.
 * @return void Outputs HTML directly.
 */
function owc_oat_render_fields( $fields, $values = array() ) {
	if ( empty( $fields ) ) {
		return;
	}

	// Collect hidden fields to render outside the table.
	$hidden_fields = array();

	echo '<div class="oat-form-fields">';
	foreach ( $fields as $field ) {
		$key  = isset( $field['key'] ) ? $field['key'] : '';
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		if ( 'hidden' === $type || 'auto_prop' === $type ) {
			$hidden_fields[] = $field;
			continue;
		}

		$value = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $field['default'] ) ? $field['default'] : '' );
		owc_oat_render_field( $field, $value );
	}
	echo '</div>';

	// Render hidden/auto_prop fields after the form.
	foreach ( $hidden_fields as $field ) {
		$key   = isset( $field['key'] ) ? $field['key'] : '';
		$value = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $field['default'] ) ? $field['default'] : '' );
		owc_oat_render_field( $field, $value );
	}
}

/**
 * The "Add another character" area of the R&U form: a list for the blocks added so far, the button, and a template of one block
 * (its character, status and rules, rendered by the real field renderers under keys x999_<field>; the page script swaps 999
 * for the block's number). The first character stays the form's own fields.
 *
 * @param array $fields The form's field definitions.
 * @return void Outputs HTML directly.
 */
function owc_oat_render_extra_characters_area( $fields ) {
	$defs = array();
	foreach ( (array) $fields as $f ) {
		if ( isset( $f['key'] ) && in_array( $f['key'], array( 'character_name', 'ru_sub_status', 'regulation_rules' ), true ) ) {
			$defs[ $f['key'] ] = $f;
		}
	}
	if ( empty( $defs['character_name'] ) ) {
		return;
	}
	ob_start();
	echo '<div class="oat-extra-character" data-block="999">';
	echo '<div class="oat-extra-character-head"><strong class="oat-extra-character-title">' . esc_html__( 'Another character', 'owbn-archivist' ) . '</strong> ';
	echo '<button type="button" class="button-link oat-extra-remove">' . esc_html__( 'Remove', 'owbn-archivist' ) . '</button></div>';
	foreach ( array( 'character_name', 'ru_sub_status', 'regulation_rules' ) as $k ) {
		if ( empty( $defs[ $k ] ) ) {
			continue;
		}
		$f        = $defs[ $k ];
		$f['key'] = 'x999_' . $k;
		if ( 'character_name' === $k ) {
			// Picking the character fills this block's own chronicle, never the form's.
			$f['attributes']                    = isset( $f['attributes'] ) && is_array( $f['attributes'] ) ? $f['attributes'] : array();
			$f['attributes']['fill_chronicle']  = 0;
		}
		owc_oat_render_field( $f, '' );
	}
	echo '<input type="hidden" class="oat-extra-chronicle" name="oat_meta_x999_chronicle_slug" value="" />';
	echo '</div>';
	$block = ob_get_clean();

	echo '<div class="oat-extra-characters" data-max="9" data-next="1">';
	echo '<div class="oat-extra-list"></div>';
	echo '<p class="oat-extra-add-row"><button type="button" class="button button-secondary oat-extra-add">' . esc_html__( 'Add another character', 'owbn-archivist' ) . '</button> ';
	echo '<span class="description">' . esc_html__( 'File the same kind of request for another character in the same go.', 'owbn-archivist' ) . '</span></p>';
	echo '<script type="text/html" class="oat-extra-template">' . $block . '</script>';
	echo '</div>';
}

/**
 * Render a single field in form mode.
 *
 * @param array  $field Field definition array.
 * @param string $value Current value.
 * @return void Outputs HTML directly.
 */
function owc_oat_render_field( $field, $value = '' ) {
	$key         = isset( $field['key'] ) ? $field['key'] : '';
	$type        = isset( $field['type'] ) ? $field['type'] : 'text';
	$label       = isset( $field['label'] ) ? $field['label'] : '';
	$required    = ! empty( $field['required'] );
	$placeholder = isset( $field['placeholder'] ) ? esc_attr( $field['placeholder'] ) : '';
	$help_text   = isset( $field['help_text'] ) ? $field['help_text'] : '';
	$options     = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
	$attrs       = isset( $field['attributes'] ) && is_array( $field['attributes'] ) ? $field['attributes'] : array();
	$condition   = isset( $field['condition'] ) && is_array( $field['condition'] ) ? $field['condition'] : null;

	$name     = 'oat_meta_' . esc_attr( $key );
	$id       = 'oat_meta_' . esc_attr( $key );
	$req_attr = $required ? ' required="required"' : '';
	$req_star = $required ? ' <span class="required">*</span>' : '';

	// Condition data attributes.
	$cond_attrs = '';
	if ( $condition && isset( $condition['field_key'] ) && isset( $condition['value'] ) ) {
		$operator  = isset( $condition['operator'] ) ? $condition['operator'] : '=';
		$cond_val  = is_array( $condition['value'] ) ? wp_json_encode( $condition['value'] ) : $condition['value'];
		$cond_attrs = sprintf(
			' data-condition-field="%s" data-condition-value="%s" data-condition-operator="%s"',
			esc_attr( $condition['field_key'] ),
			esc_attr( $cond_val ),
			esc_attr( $operator )
		);
	}

	// Extra HTML attributes string.
	$extra_attrs = '';
	$attr_skip = array( 'rows', 'media', 'source', 'roles', 'auto_props' );
	foreach ( $attrs as $attr_key => $attr_val ) {
		if ( in_array( $attr_key, $attr_skip, true ) ) {
			continue;
		}
		$extra_attrs .= sprintf( ' %s="%s"', esc_attr( $attr_key ), esc_attr( $attr_val ) );
	}

	switch ( $type ) {
		case 'heading':
			echo '<div class="oat-field oat-field-heading"' . $cond_attrs . '>';
			echo '<h3>' . esc_html( $label ) . '</h3>';
			if ( $help_text ) {
				echo '<p>' . esc_html( $help_text ) . '</p>';
			}
			echo '</div>';
			return;

		case 'hidden':
			printf(
				'<input type="hidden" name="%s" id="%s" value="%s" />',
				$name, $id, esc_attr( $value )
			);
			return;

		case 'auto_prop':
			$source     = isset( $attrs['source'] ) ? $attrs['source'] : '';
			$auto_value = _owc_oat_resolve_auto_prop( $source );
			printf(
				'<input type="hidden" name="%s" id="%s" value="%s" />',
				$name, $id, esc_attr( $auto_value )
			);
			return;

		case 'text':
		case 'email':
		case 'url':
		case 'number':
		case 'date':
		case 'time':
		case 'datetime':
			$input_type = ( 'datetime' === $type ) ? 'datetime-local' : $type;
			if ( in_array( $type, array( 'date', 'time', 'datetime' ), true ) ) {
				$value = owc_oat_date_input_value( $type, $value );
			}
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			printf(
				'<input type="%s" id="%s" name="%s" value="%s" placeholder="%s"%s%s%s />',
				esc_attr( $input_type ), $id, $name, esc_attr( $value ),
				$placeholder, $req_attr, $extra_attrs, ''
			);
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'textarea':
			$rows = isset( $attrs['rows'] ) ? (int) $attrs['rows'] : 4;
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			printf(
				'<textarea id="%s" name="%s" rows="%d" placeholder="%s"%s>%s</textarea>',
				$id, $name, $rows, $placeholder, $req_attr, esc_textarea( $value )
			);
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'htmlarea':
			$rows  = isset( $attrs['rows'] ) ? (int) $attrs['rows'] : 6;
			$media = isset( $attrs['media'] ) ? (bool) $attrs['media'] : false;
			echo '<div class="oat-field oat-field-htmlarea"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label>' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			wp_editor( $value, $id, array(
				'textarea_name' => $name,
				'textarea_rows' => $rows,
				'media_buttons' => $media,
				'teeny'         => false,
				'quicktags'     => true,
			) );
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'select':
			// Role-filter: remove options the current user isn't qualified for.
			$role_filter = isset( $attrs['role_filter'] ) ? $attrs['role_filter'] : array();
			if ( ! empty( $role_filter ) && function_exists( 'owc_asc_get_user_roles' ) ) {
				$cur_user = wp_get_current_user();
				$user_roles = array();
				if ( $cur_user && $cur_user->ID ) {
					$asc_resp = owc_asc_get_user_roles( 'OAT', $cur_user->user_email );
					if ( ! is_wp_error( $asc_resp ) && isset( $asc_resp['roles'] ) ) {
						$user_roles = $asc_resp['roles'];
					}
				}
				foreach ( $role_filter as $opt_key => $patterns ) {
					if ( ! isset( $options[ $opt_key ] ) ) {
						continue;
					}
					$pat_list = is_array( $patterns ) ? $patterns : explode( '|', $patterns );
					$has_match = false;
					foreach ( $user_roles as $ur ) {
						$role_path = is_array( $ur ) && isset( $ur['role_path'] ) ? $ur['role_path'] : ( is_string( $ur ) ? $ur : '' );
						foreach ( $pat_list as $pat ) {
							if ( fnmatch( $pat, $role_path, FNM_CASEFOLD ) ) {
								$has_match = true;
								break 2;
							}
						}
					}
					if ( ! $has_match ) {
						unset( $options[ $opt_key ] );
					}
				}
			}
			$cascading_from = isset( $attrs['cascading_from'] ) ? $attrs['cascading_from'] : '';
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';

			if ( $cascading_from ) {
				// D1: Cascading select — options_json is hierarchical: {parent: {group: [item, ...]}}.
				echo '<select id="' . $id . '" name="' . $name . '" data-cascading-from="' . esc_attr( $cascading_from ) . '"' . $req_attr . '>';
				echo '<option value="">-- Select --</option>';
				foreach ( $options as $parent_val => $groups ) {
					if ( ! is_array( $groups ) ) {
						printf( '<option value="%s"%s>%s</option>', esc_attr( $parent_val ), selected( $value, (string) $parent_val, false ), esc_html( $groups ) );
						continue;
					}
					foreach ( $groups as $group_label => $items ) {
						if ( is_array( $items ) ) {
							printf( '<optgroup label="%s" data-cascade-parent="%s">', esc_attr( $group_label ), esc_attr( $parent_val ) );
							foreach ( $items as $item ) {
								printf( '<option value="%s"%s>%s</option>', esc_attr( $item ), selected( $value, (string) $item, false ), esc_html( $item ) );
							}
							echo '</optgroup>';
						} else {
							printf( '<option value="%s" data-cascade-parent="%s"%s>%s</option>', esc_attr( $group_label ), esc_attr( $parent_val ), selected( $value, (string) $group_label, false ), esc_html( $items ) );
						}
					}
				}
				echo '</select>';
			} else {
				echo '<select id="' . $id . '" name="' . $name . '"' . $req_attr . '>';
				echo '<option value="">-- Select --</option>';
				foreach ( $options as $opt_val => $opt_label ) {
					printf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $opt_val ),
						selected( $value, (string) $opt_val, false ),
						esc_html( is_array( $opt_label ) ? (string) $opt_val : $opt_label )
					);
				}
				echo '</select>';
			}

			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'radio':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . $req_star . '</div>';
			echo '<div class="oat-field-content"><fieldset>';
			foreach ( $options as $opt_val => $opt_label ) {
				printf(
					'<label><input type="radio" name="%s" value="%s"%s /> %s</label><br>',
					$name, esc_attr( $opt_val ),
					checked( $value, (string) $opt_val, false ),
					esc_html( $opt_label )
				);
			}
			echo '</fieldset>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'checkbox':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . '</div>';
			echo '<div class="oat-field-content"><label>';
			printf(
				'<input type="checkbox" name="%s" value="1"%s /> %s',
				$name, checked( $value, '1', false ),
				esc_html( $help_text ? $help_text : $label )
			);
			echo '</label></div></div>';
			return;

		case 'checkboxes':
			$selected = is_array( $value ) ? $value : ( is_string( $value ) ? json_decode( $value, true ) : array() );
			if ( ! is_array( $selected ) ) {
				$selected = array();
			}
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . $req_star . '</div>';
			echo '<div class="oat-field-content"><fieldset>';
			foreach ( $options as $opt_val => $opt_label ) {
				printf(
					'<label><input type="checkbox" name="%s[]" value="%s"%s /> %s</label><br>',
					$name, esc_attr( $opt_val ),
					in_array( (string) $opt_val, $selected, true ) ? ' checked="checked"' : '',
					esc_html( $opt_label )
				);
			}
			echo '</fieldset></div></div>';
			return;

		case 'coordinator_checkboxes':
			// Multi-select of coordinators; options sourced live from owc_get_coordinators().
			$selected = is_array( $value ) ? $value : ( is_string( $value ) ? json_decode( $value, true ) : array() );
			if ( ! is_array( $selected ) ) {
				$selected = array();
			}
			$coord_opts = array();
			if ( function_exists( 'owc_get_coordinators' ) ) {
				$coords = owc_get_coordinators();
				if ( ! is_wp_error( $coords ) && is_array( $coords ) ) {
					foreach ( $coords as $c ) {
						$c  = is_object( $c ) ? (array) $c : $c;
						$cs = isset( $c['slug'] ) ? (string) $c['slug'] : '';
						if ( '' === $cs ) {
							continue;
						}
						$coord_opts[ $cs ] = isset( $c['title'] ) && $c['title'] ? (string) $c['title'] : ( isset( $c['coordinator_title'] ) ? (string) $c['coordinator_title'] : $cs );
					}
					asort( $coord_opts );
				}
			}
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . $req_star . '</div>';
			echo '<div class="oat-field-content">';
			if ( empty( $coord_opts ) ) {
				echo '<em>' . esc_html__( 'Coordinator list is unavailable right now.', 'owbn-archivist' ) . '</em>';
			} else {
				echo '<fieldset style="max-height:220px;overflow:auto;border:1px solid #ccd0d4;padding:8px;border-radius:4px;">';
				foreach ( $coord_opts as $opt_val => $opt_label ) {
					printf(
						'<label style="display:block;padding:2px 0;"><input type="checkbox" name="%s[]" value="%s"%s /> %s</label>',
						$name, esc_attr( $opt_val ),
						in_array( (string) $opt_val, $selected, true ) ? ' checked="checked"' : '',
						esc_html( $opt_label )
					);
				}
				echo '</fieldset>';
			}
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'chronicle_picker':
			$filter_by_chron   = isset( $attrs['filter_by'] ) ? $attrs['filter_by'] : '';
			$role_scopes_chron = isset( $attrs['role_scopes'] ) ? $attrs['role_scopes'] : array();
			$chron_roles       = isset( $attrs['roles'] ) ? $attrs['roles'] : array();
			// A storyteller is offered the chronicles an assistant storyteller is.
			$chron_roles_lc = array_map( 'strtolower', (array) $chron_roles );
			if ( in_array( 'ast', $chron_roles_lc, true ) && ! in_array( 'st', $chron_roles_lc, true ) ) {
				$chron_roles[] = 'ST';
			}

			// Super users see all chronicles and don't need required (character picker auto-fills).
			$is_super_chron = function_exists( 'owc_oat_is_super_user' ) && owc_oat_is_super_user( get_current_user_id() );
			if ( $is_super_chron ) {
				$chron_roles = array( '*' );
				$required    = false;
				$req_star    = '';
			}

			// When filter_by is set, always render with all chronicles (*) so JS can filter.
			if ( $filter_by_chron && ! empty( $role_scopes_chron ) ) {
				$chron_roles = array( '*' );
			}

			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			if ( $filter_by_chron ) {
				echo '<div class="oat-chronicle-filter-wrap" data-filter-by="' . esc_attr( $filter_by_chron ) . '" data-role-scopes="' . esc_attr( wp_json_encode( $role_scopes_chron ) ) . '">';
			}
			if ( $is_super_chron ) {
				echo '<p class="description"><em>Auto-filled from selected character.</em></p>';
			}
			if ( function_exists( 'owc_asc_render_chronicle_picker' ) ) {
				// Get user's restricted entries for non-wildcard scopes.
				if ( $filter_by_chron && function_exists( '_owc_asc_get_user_entity_entries' ) ) {
					$user_entries = _owc_asc_get_user_entity_entries( 'chronicle', array( 'HST', 'Staff', 'CM', 'Player', 'AST', 'ST' ) );
					$user_slugs   = array();
					foreach ( $user_entries as $ue ) {
						$user_slugs[] = $ue['slug'];
					}
					// Output as hidden data element for JS to read.
					printf(
						'<script type="application/json" class="oat-user-chronicle-slugs">%s</script>',
						wp_json_encode( $user_slugs )
					);
				}
				owc_asc_render_chronicle_picker( array(
					'name'       => $name,
					'id'         => $id,
					'value'      => $value,
					'roles'      => $chron_roles,
					'auto_props' => isset( $attrs['auto_props'] ) ? $attrs['auto_props'] : array(),
					'filter'     => isset( $attrs['filter'] ) ? $attrs['filter'] : array(),
					'required'   => $required,
				) );
			} else {
				// Fallback: plain text input.
				printf(
					'<input type="text" id="%s" name="%s" value="%s" placeholder="Chronicle slug"%s />',
					$id, $name, esc_attr( $value ), $req_attr
				);
			}
			if ( $filter_by_chron ) {
				echo '</div>';
			}
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'satellite_picker':
			$depends_on = isset( $attrs['depends_on'] ) ? $attrs['depends_on'] : '';
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			if ( function_exists( 'owc_render_satellite_picker' ) ) {
				owc_render_satellite_picker( array(
					'name'       => $name,
					'id'         => $id,
					'value'      => $value,
					'depends_on' => $depends_on,
					'required'   => $required,
				) );
			} else {
				printf(
					'<input type="text" id="%s" name="%s" value="%s" placeholder="Satellite chronicle slug"%s />',
					$id, $name, esc_attr( $value ), $req_attr
				);
			}
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'coordinator_picker':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			if ( function_exists( 'owc_asc_render_coordinator_picker' ) ) {
				owc_asc_render_coordinator_picker( array(
					'name'     => $name,
					'id'       => $id,
					'value'    => $value,
					'roles'    => isset( $attrs['roles'] ) ? $attrs['roles'] : array(),
					'required' => $required,
				) );
			} else {
				printf(
					'<input type="text" id="%s" name="%s" value="%s" placeholder="Coordinator genre"%s />',
					$id, $name, esc_attr( $value ), $req_attr
				);
			}
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'entity_picker':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			if ( function_exists( 'owc_asc_render_entity_picker' ) ) {
				owc_asc_render_entity_picker( array(
					'name'              => $name,
					'id'                => $id,
					'value'             => $value,
					'chronicle_roles'   => isset( $attrs['chronicle_roles'] ) ? $attrs['chronicle_roles'] : array( '*' ),
					'coordinator_roles' => isset( $attrs['coordinator_roles'] ) ? $attrs['coordinator_roles'] : array( '*' ),
					'auto_props'        => isset( $attrs['auto_props'] ) ? $attrs['auto_props'] : array(),
					'filter'            => isset( $attrs['filter'] ) ? $attrs['filter'] : array(),
					'show_role'         => ! empty( $attrs['show_role'] ),
					'required'          => $required,
				) );
			} else {
				printf(
					'<input type="text" id="%s" name="%s" value="%s" placeholder="chronicle/slug or coordinator/slug"%s />',
					$id, $name, esc_attr( $value ), $req_attr
				);
			}
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'cchub_picker':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			echo '<div class="oat-cchub-picker-wrap">';
			printf(
				'<input type="text" id="%s_search" class="oat-cchub-search regular-text" placeholder="%s" autocomplete="off" />',
				$id,
				esc_attr__( 'Search custom content by name...', 'owbn-archivist' )
			);
			echo '<div id="' . $id . '_selected" class="oat-cchub-selected"></div>';
			// Hidden input: stores JSON with entry_id and label.
			$cc_val = is_string( $value ) ? $value : wp_json_encode( $value ?: '' );
			printf( '<input type="hidden" name="%s" id="%s" value="%s" class="oat-cchub-value" />', $name, $id, esc_attr( $cc_val ) );
			echo '</div>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'rule_picker':
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			// The R&U rules (also each extra character's): a rule may be picked more than once, each line saying which one.
			$line_details = (bool) preg_match( '/^(x\d+_)?regulation_rules$/', (string) $key );
			echo '<div class="oat-rule-picker-wrap"' . ( $line_details ? ' data-line-details="1"' : '' ) . '>';
			echo '<input type="text" id="' . $id . '_search" class="oat-rule-search" placeholder="Search regulation rules..." autocomplete="off" />';
			echo '<div id="' . $id . '_selected" class="oat-rule-selected"></div>';
			// Hidden input holds JSON array of selected rule IDs.
			$rule_val = is_array( $value ) ? wp_json_encode( $value ) : ( is_string( $value ) ? $value : '[]' );
			printf( '<input type="hidden" name="%s" id="%s" value="%s" />', $name, $id, esc_attr( $rule_val ) );
			echo '</div>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'signature':
			// Composite field: name (pre-filled, read-only) + agree checkbox + hidden timestamp/user_id.
			// BA-001: signed_by_role attribute controls step-aware enable/disable.
			$signed_by_role = isset( $attrs['signed_by_role'] ) ? $attrs['signed_by_role'] : '';
			$for_steps      = isset( $attrs['for_steps'] ) && is_array( $attrs['for_steps'] ) ? $attrs['for_steps'] : array();
			$sig_data = is_string( $value ) ? json_decode( $value, true ) : ( is_array( $value ) ? $value : array() );
			if ( ! is_array( $sig_data ) ) {
				$sig_data = array();
			}
			$user         = wp_get_current_user();
			// Only pre-fill from saved data — JS handles populating the active sig's name on role change.
			$sig_name     = isset( $sig_data['name'] ) ? $sig_data['name'] : '';
			$sig_agreed   = ! empty( $sig_data['agreed'] );
			$sig_ts       = isset( $sig_data['timestamp'] ) ? $sig_data['timestamp'] : '';
			$sig_uid      = isset( $sig_data['user_id'] ) ? (int) $sig_data['user_id'] : 0;

			$role_attr  = $signed_by_role ? ' data-signed-by-role="' . esc_attr( $signed_by_role ) . '"' : '';
			$steps_attr = ! empty( $for_steps ) ? ' data-for-steps="' . esc_attr( wp_json_encode( $for_steps ) ) . '"' : '';

			echo '<div class="oat-field oat-field-signature"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . $req_star . '</div>';
			echo '<div class="oat-field-content">';
			echo '<div class="oat-signature-wrap"' . $role_attr . $steps_attr . '>';
			printf( '<input type="text" value="%s" class="regular-text oat-sig-name" readonly="readonly" tabindex="-1" />', esc_attr( $sig_name ) );
			echo '<label style="display:block;margin-top:4px;">';
			printf(
				'<input type="checkbox" class="oat-sig-agree" data-sig-name="%s"%s /> I agree and sign',
				esc_attr( $name ),
				$sig_agreed ? ' checked="checked"' : ''
			);
			echo '</label>';
			// Hidden input holds the composite JSON value.
			printf( '<input type="hidden" name="%s" id="%s" value="%s" />', $name, $id, esc_attr( wp_json_encode( array(
				'name'      => $sig_name,
				'agreed'    => $sig_agreed,
				'timestamp' => $sig_ts,
				'user_id'   => $sig_uid,
			) ) ) );
			echo '</div>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'character_picker':
			// Composite: autocomplete search + create-new panel (D-056).
			// Options hold creature taxonomy JSON (D-057).
			$taxonomy_json = ! empty( $options ) ? wp_json_encode( $options ) : '{}';
			echo '<div class="oat-field oat-field-character-picker"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '_search">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			$filter_by = isset( $attrs['filter_by'] ) ? $attrs['filter_by'] : '';
			$create_choices = ( ! function_exists( 'owc_oat_can_create_character' ) || owc_oat_can_create_character() ) && function_exists( 'owc_oat_create_chronicle_choices' )
				? owc_oat_create_chronicle_choices()
				: array();
			// The teacher on Learn Custom Content never sets the form's own Chronicle; every other picker fills it from the character picked.
			$fill_chronicle = 'teacher_name' !== $key && ( ! array_key_exists( 'fill_chronicle', $attrs ) || ! empty( $attrs['fill_chronicle'] ) );
			echo '<div class="oat-character-picker-wrap" data-field-id="' . esc_attr( $id ) . '" data-taxonomy="' . esc_attr( $taxonomy_json ) . '"' . ( $fill_chronicle ? '' : ' data-fill-chronicle="0"' ) . ( $filter_by ? ' data-filter-by="' . esc_attr( $filter_by ) . '"' : '' ) . ( $create_choices ? ' data-create-chronicles="' . esc_attr( wp_json_encode( $create_choices ) ) . '"' : '' ) . '>';
			// Search input.
			printf(
				'<input type="text" id="%s_search" class="oat-character-search regular-text" placeholder="%s" autocomplete="off" />',
				$id,
				esc_attr__( 'Search characters by name...', 'owbn-archivist' )
			);
			echo '<div id="' . $id . '_results" class="oat-character-results"></div>';
			// Selected character display.
			echo '<div id="' . $id . '_selected" class="oat-character-selected" style="display:none;">';
			echo '<span class="oat-character-selected-name"></span>';
			echo ' <button type="button" class="button-link oat-character-clear">(' . esc_html__( 'clear', 'owbn-archivist' ) . ')</button>';
			echo '</div>';
			// Hidden input: stores character UUID.
			printf( '<input type="hidden" name="%s" id="%s" value="%s" class="oat-character-uuid" />', $name, $id, esc_attr( $value ) );
			// Create-new toggle (only if user has character creation permission).
			$can_create = function_exists( 'owc_oat_can_create_character' ) ? owc_oat_can_create_character() : true;
			if ( $can_create ) :
			echo '<p style="margin-top:6px;">';
			echo '<button type="button" class="button button-secondary oat-character-create-toggle">';
			echo esc_html__( 'Create New Character', 'owbn-archivist' );
			echo '</button></p>';
			// Create-new panel (hidden by default).
			echo '<div class="oat-character-create-panel" style="display:none;border:1px solid #ccd0d4;padding:12px;margin-top:8px;background:#f9f9f9;">';
			echo '<p><label>' . esc_html__( 'Character Name', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<input type="text" class="oat-cc-name regular-text" /></label></p>';
			echo '<p><label>' . esc_html__( 'Home Chronicle', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<input type="text" class="oat-cc-chronicle regular-text" placeholder="' . esc_attr__( 'Search chronicles...', 'owbn-archivist' ) . '" autocomplete="off" /></label>';
			echo '<span class="description">' . esc_html__( 'Required for a chronicle character. Leave blank and choose a Coordinator office below to register an office NPC.', 'owbn-archivist' ) . '</span></p>';
			echo '<input type="hidden" class="oat-cc-chronicle-slug" />';
			// Coordinator office owner (office NPCs). Only shown to users who actually
			// hold a coordinator office; picking one registers an NPC owned by that office.
			$cc_offices = function_exists( 'owc_oat_current_user_coordinator_offices' ) ? owc_oat_current_user_coordinator_offices() : array();
			if ( ! empty( $cc_offices ) ) {
				echo '<p><label>' . esc_html__( 'Coordinator Office (owns this NPC)', 'owbn-archivist' ) . '<br>';
				echo '<select class="oat-cc-npc-coordinator" style="width:100%;">';
				echo '<option value="">' . esc_html__( '— none (chronicle character) —', 'owbn-archivist' ) . '</option>';
				foreach ( $cc_offices as $cc_slug => $cc_olabel ) {
					echo '<option value="' . esc_attr( $cc_slug ) . '">' . esc_html( $cc_olabel ) . '</option>';
				}
				echo '</select></label>';
				echo '<span class="description">' . esc_html__( 'Registers an NPC owned by your Coordinator office — no chronicle needed.', 'owbn-archivist' ) . '</span></p>';
			}
			// Creature picker — 4-level cascading selects (Genre > Faction > Type > Variant).
			echo '<div class="oat-cc-creature-picker" data-creature-picker>';
			echo '<p><label>' . esc_html__( 'Genre', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<select name="creature_genre" class="oat-cc-genre" style="width:100%;"></select></label></p>';
			echo '<p><label>' . esc_html__( 'Faction', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<select name="creature_sub_type" class="oat-cc-faction" style="width:100%;"></select></label></p>';
			echo '<p><label>' . esc_html__( 'Creature Type', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<select name="creature_type" class="oat-cc-creature-type" style="width:100%;"></select></label></p>';
			echo '<p class="oat-creature-variant-wrap"><label>' . esc_html__( 'Variant', 'owbn-archivist' ) . '<br>';
			echo '<select name="creature_variant" class="oat-cc-variant" style="width:100%;"></select></label></p>';
			echo '</div>';
			// PC / NPC designation (D-056, required for regulation level matching). A player creates only their own PC.
			$own_only = function_exists( 'owc_oat_creates_own_pc_only' ) && owc_oat_creates_own_pc_only();
			if ( $own_only ) {
				$me = wp_get_current_user();
				echo '<input type="hidden" class="oat-cc-pc-npc" value="pc" />';
				echo '<p class="description">' . esc_html__( 'This creates your own PC, under your name and email.', 'owbn-archivist' ) . '</p>';
			} else {
				echo '<p><label>' . esc_html__( 'PC / NPC', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
				echo '<select class="oat-cc-pc-npc">';
				echo '<option value="">' . esc_html__( '-- Select --', 'owbn-archivist' ) . '</option>';
				echo '<option value="pc">' . esc_html__( 'PC (Player Character)', 'owbn-archivist' ) . '</option>';
				echo '<option value="npc">' . esc_html__( 'NPC (Non-Player Character)', 'owbn-archivist' ) . '</option>';
				echo '</select></label></p>';
			}
			// Player of a PC: name and email; the PC links to the account with that email. A player's own are filled in.
			echo '<div class="oat-cc-player-fields" style="display:none;">';
			echo '<p><label>' . esc_html__( 'Player Name', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<input type="text" class="oat-cc-player-name regular-text" autocomplete="off" value="' . ( $own_only ? esc_attr( $me->display_name ) : '' ) . '" /></label></p>';
			echo '<p><label>' . esc_html__( 'Player Email', 'owbn-archivist' ) . ' <span class="required">*</span><br>';
			echo '<input type="email" class="oat-cc-player-email regular-text" autocomplete="off" value="' . ( $own_only ? esc_attr( $me->user_email ) : '' ) . '" /></label><br>';
			echo '<span class="description">' . esc_html__( 'The email the player uses for their OWbN account. The character is linked to that account now, or the first time they sign in with that email.', 'owbn-archivist' ) . '</span></p>';
			echo '<p><label><input type="checkbox" class="oat-cc-player-mine" /> ' . esc_html__( 'This is my character', 'owbn-archivist' ) . '</label></p>';
			echo '</div>';
			// Hidden inputs for storing values as entry meta. An extra character's block (field x<n>_character_name) has its own.
			$block_prefix = preg_match( '/^(x\d+_)character_name$/', (string) $key, $bm ) ? $bm[1] : '';
			echo '<input type="hidden" name="oat_meta_' . $block_prefix . 'creature_genre" class="oat-cc-genre-val" />';
			echo '<input type="hidden" name="oat_meta_' . $block_prefix . 'creature_type" class="oat-cc-creature-type-val" />';
			echo '<input type="hidden" name="oat_meta_' . $block_prefix . 'creature_sub_type" class="oat-cc-sub-type-val" />';
			echo '<input type="hidden" name="oat_meta_' . $block_prefix . 'creature_variant" class="oat-cc-variant-val" />';
			echo '<input type="hidden" name="oat_meta_' . $block_prefix . 'pc_npc" class="oat-cc-pc-npc-val" />';
			echo '<p><button type="button" class="button button-primary oat-character-create-save">' . esc_html__( 'Create Character', 'owbn-archivist' ) . '</button>';
			echo ' <button type="button" class="button oat-character-create-cancel">' . esc_html__( 'Cancel', 'owbn-archivist' ) . '</button></p>';
			echo '</div>'; // .oat-character-create-panel
			endif; // can_create
			echo '</div>'; // .oat-character-picker-wrap
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'user_picker':
			// Autocomplete search against WP users, with free-text fallback.
			$store_id_in = isset( $attrs['store_id_in'] ) ? $attrs['store_id_in'] : '';
			$fallback    = isset( $attrs['fallback'] ) ? $attrs['fallback'] : 'free_text';
			echo '<div class="oat-field oat-field-user-picker"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '_search">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			echo '<div class="oat-user-picker" data-field-id="' . esc_attr( $id ) . '" data-store-id-in="' . esc_attr( $store_id_in ) . '" data-fallback="' . esc_attr( $fallback ) . '">';
			// Search input.
			printf(
				'<input type="text" id="%s_search" class="oat-user-search regular-text" placeholder="%s" autocomplete="off" />',
				$id,
				esc_attr__( 'Search users by name or email...', 'owbn-archivist' )
			);
			// Selected user display.
			echo '<div class="oat-user-picked" style="display:none;">';
			echo '<span class="oat-user-tag"></span>';
			echo '</div>';
			// Hidden input: stores display name or matched text.
			printf( '<input type="hidden" name="%s" id="%s" value="%s" class="oat-user-picker-value" />', $name, $id, esc_attr( $value ) );
			// Hidden input for user ID (stored in store_id_in field).
			if ( $store_id_in ) {
				$uid_name = 'oat_meta_' . esc_attr( $store_id_in );
				printf( '<input type="hidden" name="%s" id="oat_meta_%s" value="" class="oat-user-picker-uid" />', $uid_name, esc_attr( $store_id_in ) );
			}
			// Free-text fallback: email field shown when no user selected.
			if ( 'free_text' === $fallback ) {
				echo '<div class="oat-user-freetext" style="display:none;margin-top:6px;">';
				echo '<p class="description">' . esc_html__( 'User not found in system. Enter their email:', 'owbn-archivist' ) . '</p>';
				printf(
					'<input type="email" class="oat-user-freetext-email regular-text" placeholder="%s" />',
					esc_attr__( 'player@example.com', 'owbn-archivist' )
				);
				echo '</div>';
			}
			echo '</div>'; // .oat-user-picker
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'coordinator_display':
			// Read-only display of coordinator(s) derived from selected regulation rules.
			echo '<div class="oat-field oat-field-coordinator-display"' . $cond_attrs . '>';
			echo '<div class="oat-field-label">' . esc_html( $label ) . '</div>';
			echo '<div class="oat-field-content">';
			echo '<div class="oat-coordinator-display" data-field-id="' . esc_attr( $id ) . '">';
			echo '<span class="oat-coordinator-names">';
			if ( $value ) {
				echo esc_html( $value );
			} else {
				echo '<em>' . esc_html__( 'Select regulation rules to see coordinators.', 'owbn-archivist' ) . '</em>';
			}
			echo '</span>';
			printf( '<input type="hidden" name="%s" id="%s" value="%s" />', $name, $id, esc_attr( $value ) );
			echo '</div>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'template_selector':
			// Dropdown of pre-canned templates that populate a target htmlarea.
			$target_field = isset( $attrs['target_field'] ) ? $attrs['target_field'] : '';
			echo '<div class="oat-field oat-field-template-selector"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			echo '<select id="' . $id . '" name="' . $name . '" class="oat-template-selector" data-target-field="' . esc_attr( $target_field ) . '"' . $req_attr . '>';
			echo '<option value="">' . esc_html__( '-- Select Template --', 'owbn-archivist' ) . '</option>';
			foreach ( $options as $opt_val => $opt_label_or_content ) {
				// Options can be simple (label only) or complex (label with template content).
				// If the value is a JSON string containing template HTML, use the key as label.
				if ( is_array( $opt_label_or_content ) ) {
					$tpl_label   = isset( $opt_label_or_content['label'] ) ? $opt_label_or_content['label'] : $opt_val;
					$tpl_content = isset( $opt_label_or_content['content'] ) ? $opt_label_or_content['content'] : '';
				} else {
					$tpl_label   = $opt_val;
					$tpl_content = $opt_label_or_content;
				}
				printf(
					'<option value="%s" data-template="%s"%s>%s</option>',
					esc_attr( $opt_val ),
					esc_attr( $tpl_content ),
					selected( $value, (string) $opt_val, false ),
					esc_html( $tpl_label )
				);
			}
			echo '</select>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		case 'dependent_lookup':
			// Text field that auto-populates via AJAX when a dependency field changes (D-058).
			// attributes: depends_on, lookup, role_path, fallback.
			$depends_on = isset( $attrs['depends_on'] ) ? $attrs['depends_on'] : '';
			$lookup     = isset( $attrs['lookup'] ) ? $attrs['lookup'] : '';
			$role_path  = isset( $attrs['role_path'] ) ? $attrs['role_path'] : '';
			$fallback   = isset( $attrs['fallback'] ) ? $attrs['fallback'] : 'editable';
			echo '<div class="oat-field oat-field-dependent-lookup"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			printf(
				'<div class="oat-dependent-lookup-wrap" data-depends-on="%s" data-lookup="%s" data-role-path="%s" data-fallback="%s">',
				esc_attr( $depends_on ),
				esc_attr( $lookup ),
				esc_attr( $role_path ),
				esc_attr( $fallback )
			);
			printf(
				'<input type="text" id="%s" name="%s" value="%s" placeholder="%s"%s%s />',
				$id, $name, esc_attr( $value ), $placeholder, $req_attr, $extra_attrs
			);
			echo '<span class="oat-dependent-lookup-status spinner" style="float:none;"></span>';
			echo '</div>';
			if ( $help_text ) {
				echo '<p class="description">' . esc_html( $help_text ) . '</p>';
			}
			echo '</div></div>';
			return;

		default:
			// Unknown type — render as text.
			echo '<div class="oat-field"' . $cond_attrs . '>';
			echo '<div class="oat-field-label"><label for="' . $id . '">' . esc_html( $label ) . $req_star . '</label></div>';
			echo '<div class="oat-field-content">';
			printf(
				'<input type="text" id="%s" name="%s" value="%s" placeholder="%s"%s />',
				$id, $name, esc_attr( $value ), $placeholder, $req_attr
			);
			echo '</div></div>';
			return;
	}
}


/**
 * Render all fields in read-only mode.
 *
 * @param array $fields Field definitions.
 * @param array $values Key => value map.
 * @return void
 */
function owc_oat_render_fields_readonly( $fields, $values = array() ) {
	if ( empty( $fields ) ) {
		return;
	}

	// Pre-scan: determine which headings have visible (non-empty) fields after them.
	$visible = array();
	$current_heading_idx = -1;
	foreach ( $fields as $idx => $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		if ( 'heading' === $type ) {
			$current_heading_idx = $idx;
			continue;
		}
		if ( 'hidden' === $type || 'auto_prop' === $type ) {
			continue;
		}
		$key   = isset( $field['key'] ) ? $field['key'] : '';
		$value = isset( $values[ $key ] ) ? $values[ $key ] : '';
		if ( '' !== $value && null !== $value ) {
			$visible[ $idx ] = true;
			if ( $current_heading_idx >= 0 ) {
				$visible[ $current_heading_idx ] = true;
			}
		}
	}

	echo '<div class="oat-fields-readonly">';
	foreach ( $fields as $idx => $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		if ( 'hidden' === $type || 'auto_prop' === $type ) {
			continue;
		}
		if ( ! isset( $visible[ $idx ] ) ) {
			continue;
		}

		$key   = isset( $field['key'] ) ? $field['key'] : '';
		$value = isset( $values[ $key ] ) ? $values[ $key ] : '';
		// Pass hydrated character_id for linking.
		if ( 'character_name' === $key && ! empty( $values['_hydrated_character_id'] ) ) {
			$field['_character_id'] = (int) $values['_hydrated_character_id'];
		}
		owc_oat_render_field_readonly( $field, $value );
	}
	echo '</div>';
}

/**
 * Render a single field in read-only mode.
 *
 * @param array  $field Field definition.
 * @param string $value Current value.
 * @return void
 */
function owc_oat_render_field_readonly( $field, $value = '' ) {
	$type    = isset( $field['type'] ) ? $field['type'] : 'text';
	// A request filed while the teacher was picked from the character search holds a character id: show that character.
	if ( 'text' === $type && 'teacher_name' === ( isset( $field['key'] ) ? $field['key'] : '' ) && is_string( $value ) && preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value ) ) {
		$type = 'character_picker';
	}
	$label   = isset( $field['label'] ) ? $field['label'] : '';
	$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();

	if ( 'heading' === $type ) {
		echo '<div class="oat-ro-heading"><h3>' . esc_html( $label ) . '</h3></div>';
		return;
	}

	if ( 'hidden' === $type ) {
		return;
	}

	$help = isset( $field['help_text'] ) && $field['help_text'] ? $field['help_text'] : '';

	echo '<div class="oat-ro-field">';
	echo '<div class="oat-ro-label">' . esc_html( $label );
	if ( $help ) {
		echo '<span class="oat-ro-help">' . esc_html( $help ) . '</span>';
	}
	echo '</div>';
	echo '<div class="oat-ro-value">';

	switch ( $type ) {
		case 'htmlarea':
			// Blank lines become paragraphs and single line breaks stay, beside any HTML the editor saved (lists, headings).
			echo wp_kses_post( wpautop( (string) $value ) );
			break;

		case 'textarea':
			echo nl2br( esc_html( $value ) );
			break;

		case 'select':
		case 'radio':
			$display = isset( $options[ $value ] ) ? $options[ $value ] : $value;
			echo esc_html( $display );
			break;

		case 'checkbox':
			echo $value ? 'Yes' : 'No';
			break;

		case 'checkboxes':
			$selected = is_array( $value ) ? $value : ( is_string( $value ) ? json_decode( $value, true ) : array() );
			if ( ! is_array( $selected ) ) {
				$selected = array();
			}
			$labels = array();
			foreach ( $selected as $v ) {
				$labels[] = isset( $options[ $v ] ) ? $options[ $v ] : $v;
			}
			echo esc_html( implode( ', ', $labels ) );
			break;

		case 'coordinator_checkboxes':
			$selected = is_array( $value ) ? $value : ( is_string( $value ) ? json_decode( $value, true ) : array() );
			if ( ! is_array( $selected ) ) {
				$selected = array();
			}
			$map = array();
			if ( function_exists( 'owc_get_coordinators' ) ) {
				$coords = owc_get_coordinators();
				if ( ! is_wp_error( $coords ) && is_array( $coords ) ) {
					foreach ( $coords as $c ) {
						$c = is_object( $c ) ? (array) $c : $c;
						if ( ! empty( $c['slug'] ) ) {
							$map[ (string) $c['slug'] ] = isset( $c['title'] ) && $c['title'] ? (string) $c['title'] : (string) $c['slug'];
						}
					}
				}
			}
			$names = array();
			foreach ( $selected as $v ) {
				$names[] = isset( $map[ $v ] ) ? $map[ $v ] : $v;
			}
			echo esc_html( implode( ', ', $names ) );
			break;

		case 'chronicle_picker':
			if ( function_exists( 'owc_entity_get_title' ) && $value ) {
				$title = owc_entity_get_title( 'chronicle', $value );
				$display = $title ? $title : $value;
				$base = function_exists( 'owc_oat_localize_url' ) ? owc_oat_localize_url( '/chronicle-detail/' ) : '/chronicle-detail/';
				$url = $base . '?slug=' . rawurlencode( $value );
				echo '<a href="' . esc_url( $url ) . '" target="_blank" style="text-decoration:underline;">' . esc_html( $display ) . ' &#x29C9;</a>';
			} else {
				echo esc_html( $value );
			}
			break;

		case 'coordinator_picker':
			if ( function_exists( 'owc_entity_get_title' ) && $value ) {
				$title = owc_entity_get_title( 'coordinator', $value );
				$display = $title ? $title : $value;
				$base = function_exists( 'owc_oat_localize_url' ) ? owc_oat_localize_url( '/coordinator-detail/' ) : '/coordinator-detail/';
				$url = $base . '?slug=' . rawurlencode( $value );
				echo '<a href="' . esc_url( $url ) . '" target="_blank" style="text-decoration:underline;">' . esc_html( $display ) . ' &#x29C9;</a>';
			} else {
				echo esc_html( $value );
			}
			break;

		case 'entity_picker':
			if ( $value && function_exists( 'owc_entity_get_title' ) ) {
				$parts = explode( '/', $value, 2 );
				if ( count( $parts ) === 2 ) {
					$title = owc_entity_get_title( $parts[0], $parts[1] );
					echo esc_html( $title ? $title . ' (' . $value . ')' : $value );
				} else {
					echo esc_html( $value );
				}
			} else {
				echo esc_html( $value );
			}
			break;

		case 'cchub_picker':
			$cc_data = is_string( $value ) ? json_decode( $value, true ) : ( is_array( $value ) ? $value : null );
			if ( $cc_data && ! empty( $cc_data['label'] ) ) {
				$cc_link = ! empty( $cc_data['entry_id'] ) ? esc_url( '/oat-entry/?oat_entry=' . (int) $cc_data['entry_id'] ) : '';
				if ( $cc_link ) {
					echo '<a href="' . $cc_link . '" target="_blank">' . esc_html( $cc_data['label'] ) . ' &#x29C9;</a>';
				} else {
					echo esc_html( $cc_data['label'] );
				}
			} else {
				echo esc_html( $value ?: '—' );
			}
			break;

		case 'rule_picker':
			$rule_items = is_array( $value ) ? $value : ( is_string( $value ) ? json_decode( $value, true ) : array() );
			if ( is_array( $rule_items ) && ! empty( $rule_items ) ) {
				echo '<ul class="oat-rule-list">';
				foreach ( $rule_items as $item ) {
					if ( is_array( $item ) && isset( $item['text'] ) ) {
						// Free-text rule entry — same style as linked rules.
						echo '<li>' . esc_html( $item['text'] ) . '</li>';
					} elseif ( class_exists( 'OAT_Regulation_Rule' ) ) {
						$rule = OAT_Regulation_Rule::find( (int) $item );
						if ( $rule ) {
							$rlabel = sprintf( '%s — %s', $rule->genre, $rule->category );
							if ( $rule->condition_name ) {
								$rlabel .= ' — ' . $rule->condition_name;
							}
							echo '<li>' . esc_html( $rlabel ) . '</li>';
						}
					} elseif ( function_exists( 'owc_oat_readonly_lookups' ) ) {
						$known_rules = owc_oat_readonly_lookups()['rules'];
						if ( isset( $known_rules[ (int) $item ] ) ) {
							echo '<li>' . esc_html( $known_rules[ (int) $item ] ) . '</li>';
						}
					}
				}
				echo '</ul>';
			} else {
				echo esc_html( is_array( $rule_items ) ? implode( ', ', $rule_items ) : $value );
			}
			break;

		case 'signature':
			$sig_data = is_string( $value ) ? json_decode( $value, true ) : ( is_array( $value ) ? $value : array() );
			if ( ! is_array( $sig_data ) ) {
				$sig_data = array();
			}
			if ( ! empty( $sig_data['agreed'] ) && ! empty( $sig_data['name'] ) ) {
				$ts = ! empty( $sig_data['timestamp'] ) ? $sig_data['timestamp'] : '';
				printf(
					'Signed by %s%s',
					esc_html( $sig_data['name'] ),
					$ts ? ' on ' . esc_html( $ts ) : ''
				);
			} else {
				echo '<em>Not signed</em>';
			}
			break;

		case 'character_picker':
			$char_display = '';
			$char_link_id = isset( $field['_character_id'] ) ? (int) $field['_character_id'] : 0;
			$known_characters = function_exists( 'owc_oat_readonly_lookups' ) ? owc_oat_readonly_lookups()['characters'] : array();
			if ( $value && ! class_exists( 'OAT_Character' ) && isset( $known_characters[ $value ] ) ) {
				$known        = $known_characters[ $value ];
				$char_display = (string) ( $known['name'] ?? '' );
				$char_link_id = (int) ( $known['id'] ?? 0 );
				if ( ! empty( $known['chronicle_slug'] ) ) {
					$chron_title   = function_exists( 'owc_entity_get_title' ) ? owc_entity_get_title( 'chronicle', $known['chronicle_slug'] ) : '';
					$char_display .= ' (' . ( $chron_title ? $chron_title : $known['chronicle_slug'] ) . ')';
				}
			}
			if ( $value && class_exists( 'OAT_Character' ) ) {
				$char = OAT_Character::find_by_uuid( $value );
				if ( $char ) {
					$char_display = $char->character_name;
					$char_link_id = (int) $char->id;
					if ( $char->chronicle_slug ) {
						$chron_title = function_exists( 'owc_entity_get_title' )
							? owc_entity_get_title( 'chronicle', $char->chronicle_slug )
							: '';
						$char_display .= ' (' . ( $chron_title ? $chron_title : $char->chronicle_slug ) . ')';
					}
				}
			}
			if ( ! $char_display ) {
				$char_display = $value;
			}
			if ( $char_link_id ) {
				$url = function_exists( 'owc_oat_localize_url' )
					? owc_oat_localize_url( '/oat-registry-detail/' ) . '?character_id=' . $char_link_id
					: '/oat-registry-detail/?character_id=' . $char_link_id;
				echo '<a href="' . esc_url( $url ) . '" target="_blank" style="text-decoration:underline;">' . esc_html( $char_display ) . ' &#x29C9;</a>';
			} else {
				echo esc_html( $char_display );
			}
			break;

		case 'dependent_lookup':
			echo esc_html( $value );
			break;

		case 'user_picker':
			// Show display name. If a user_id is stored, could also show email.
			echo esc_html( $value ? $value : '-' );
			break;

		case 'coordinator_display':
			echo esc_html( $value ? $value : '-' );
			break;

		case 'template_selector':
			$display = isset( $options[ $value ] ) ? ( is_array( $options[ $value ] ) ? $options[ $value ]['label'] : $value ) : $value;
			echo esc_html( $display ? $display : '-' );
			break;

		default:
			echo nl2br( esc_html( (string) $value ) );
			break;
	}

	echo '</div></div>';
}


/**
 * Sanitize all submitted field values.
 *
 * @param array $fields     Field definitions.
 * @param array $raw_values Key => raw value map (from $_POST).
 * @return array Key => sanitized value map.
 */
function owc_oat_sanitize_fields( $fields, $raw_values ) {
	$clean = array();
	foreach ( $fields as $field ) {
		$key  = isset( $field['key'] ) ? $field['key'] : '';
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		if ( '' === $key || 'heading' === $type ) {
			continue;
		}

		$raw_key = 'oat_meta_' . $key;
		$raw     = isset( $raw_values[ $raw_key ] ) ? $raw_values[ $raw_key ] : '';

		$clean[ $key ] = owc_oat_sanitize_field( $field, $raw );
	}
	return $clean;
}

/**
 * A stored date, time or date-time in the form its browser input shows (date YYYY-MM-DD, time HH:MM, date-time
 * YYYY-MM-DDTHH:MM). A stored value in another form, such as an imported 2025-05-13T19:43:36, is cut to that form; one that
 * cannot be read gives ''.
 *
 * @param string $type  date, time or datetime.
 * @param mixed  $value The stored value.
 * @return string
 */
function owc_oat_date_input_value( $type, $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( 'date' === $type ) {
		return preg_match( '/^(\d{4}-\d{2}-\d{2})/', $value, $m ) ? $m[1] : '';
	}
	if ( 'datetime' === $type ) {
		return preg_match( '/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/', $value, $m ) ? $m[1] . 'T' . $m[2] : '';
	}
	if ( 'time' === $type ) {
		return preg_match( '/^(\d{2}:\d{2})/', $value, $m ) ? $m[1] : '';
	}
	return $value;
}

/**
 * Sanitize a single field value.
 *
 * @param array $field     Field definition.
 * @param mixed $raw_value Raw submitted value.
 * @return mixed Sanitized value.
 */
function owc_oat_sanitize_field( $field, $raw_value ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';

	switch ( $type ) {
		case 'email':
			return sanitize_email( $raw_value );

		case 'url':
			return esc_url_raw( $raw_value );

		case 'number':
			return is_numeric( $raw_value ) ? floatval( $raw_value ) : 0;

		case 'textarea':
			return sanitize_textarea_field( $raw_value );

		case 'htmlarea':
			return wp_kses_post( $raw_value );

		case 'checkbox':
			return $raw_value ? '1' : '';

		case 'checkboxes':
		case 'coordinator_checkboxes':
			if ( is_array( $raw_value ) ) {
				return wp_json_encode( array_map( 'sanitize_text_field', $raw_value ) );
			}
			return '[]';

		case 'cchub_picker':
			// Stores JSON: { entry_id: int, label: string }
			if ( is_string( $raw_value ) ) {
				$decoded = json_decode( $raw_value, true );
				if ( is_array( $decoded ) && isset( $decoded['entry_id'] ) ) {
					return wp_json_encode( array(
						'entry_id' => absint( $decoded['entry_id'] ),
						'label'    => sanitize_text_field( $decoded['label'] ?? '' ),
					) );
				}
			}
			return sanitize_text_field( $raw_value );

		case 'rule_picker':
			if ( is_string( $raw_value ) ) {
				$decoded = json_decode( $raw_value, true );
				if ( is_array( $decoded ) ) {
					$raw_value = $decoded;
				}
			}
			if ( is_array( $raw_value ) ) {
				$sanitized = array();
				foreach ( $raw_value as $item ) {
					if ( is_array( $item ) && isset( $item['text'] ) ) {
						// Free-text rule (super user): sanitize the text.
						$sanitized[] = array( 'text' => sanitize_text_field( $item['text'] ) );
					} else {
						// Numeric rule ID.
						$sanitized[] = absint( $item );
					}
				}
				return wp_json_encode( $sanitized );
			}
			return '[]';

		case 'auto_prop':
			$attrs  = isset( $field['attributes'] ) && is_array( $field['attributes'] ) ? $field['attributes'] : array();
			$source = isset( $attrs['source'] ) ? $attrs['source'] : '';
			return sanitize_text_field( _owc_oat_resolve_auto_prop( $source ) );

		case 'signature':
			$sig = is_string( $raw_value ) ? json_decode( $raw_value, true ) : ( is_array( $raw_value ) ? $raw_value : array() );
			if ( ! is_array( $sig ) ) {
				$sig = array();
			}
			$user = wp_get_current_user();
			return wp_json_encode( array(
				'name'      => isset( $sig['name'] ) ? sanitize_text_field( $sig['name'] ) : ( $user && $user->ID ? $user->display_name : '' ),
				'agreed'    => ! empty( $sig['agreed'] ),
				'timestamp' => ! empty( $sig['agreed'] ) ? current_time( 'mysql' ) : '',
				'user_id'   => $user && $user->ID ? $user->ID : 0,
			) );

		case 'character_picker':
			// Stored value is a UUID string (char 36).
			$uuid = sanitize_text_field( $raw_value );
			if ( $uuid && ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid ) ) {
				return '';
			}
			return $uuid;

		case 'entity_picker':
		case 'dependent_lookup':
		case 'user_picker':
		case 'coordinator_display':
		case 'template_selector':
			return sanitize_text_field( $raw_value );

		default:
			// Any other value keeps its line breaks; a one-line input has none.
			return sanitize_textarea_field( $raw_value );
	}
}


/**
 * Validate all submitted field values.
 *
 * @param array $fields Field definitions.
 * @param array $values Key => sanitized value map.
 * @return true|WP_Error True if valid, WP_Error on first failure.
 */
function owc_oat_validate_fields( $fields, $values ) {
	foreach ( $fields as $field ) {
		$key  = isset( $field['key'] ) ? $field['key'] : '';
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		if ( '' === $key || 'heading' === $type || 'hidden' === $type ) {
			continue;
		}

		$value  = isset( $values[ $key ] ) ? $values[ $key ] : '';
		$result = owc_oat_validate_field( $field, $value );

		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}
	return true;
}

/**
 * Validate a single field value.
 *
 * @param array $field Field definition.
 * @param mixed $value Sanitized value.
 * @return true|WP_Error
 */
function owc_oat_validate_field( $field, $value ) {
	$type     = isset( $field['type'] ) ? $field['type'] : 'text';
	$label    = isset( $field['label'] ) ? $field['label'] : $field['key'];
	$required = ! empty( $field['required'] );
	$options  = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
	$rules    = isset( $field['validation'] ) && is_array( $field['validation'] ) ? $field['validation'] : array();

	// Required check.
	if ( $required && ( '' === $value || null === $value ) ) {
		return new WP_Error( 'oat_field_required', sprintf( '%s is required.', $label ) );
	}

	// Skip further validation if empty and not required.
	if ( '' === $value || null === $value ) {
		return true;
	}

	switch ( $type ) {
		case 'email':
			if ( ! is_email( $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid email address.', $label ) );
			}
			break;

		case 'url':
			if ( ! wp_http_validate_url( $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid URL.', $label ) );
			}
			break;

		case 'number':
			if ( isset( $rules['min'] ) && $value < $rules['min'] ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be at least %s.', $label, $rules['min'] ) );
			}
			if ( isset( $rules['max'] ) && $value > $rules['max'] ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be at most %s.', $label, $rules['max'] ) );
			}
			break;

		case 'date':
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid date (YYYY-MM-DD).', $label ) );
			}
			break;

		case 'time':
			if ( ! preg_match( '/^\d{2}:\d{2}$/', $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid time (HH:MM).', $label ) );
			}
			break;

		case 'datetime':
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid datetime.', $label ) );
			}
			break;

		case 'select':
		case 'radio':
			if ( ! empty( $options ) && ! array_key_exists( $value, $options ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s has an invalid selection.', $label ) );
			}
			break;

		case 'checkboxes':
			$decoded = is_string( $value ) ? json_decode( $value, true ) : $value;
			if ( is_array( $decoded ) && ! empty( $options ) ) {
				foreach ( $decoded as $v ) {
					if ( ! array_key_exists( $v, $options ) ) {
						return new WP_Error( 'oat_field_invalid', sprintf( '%s contains an invalid selection.', $label ) );
					}
				}
			}
			break;

		case 'signature':
			if ( $required ) {
				$sig = is_string( $value ) ? json_decode( $value, true ) : $value;
				if ( ! is_array( $sig ) || empty( $sig['agreed'] ) ) {
					return new WP_Error( 'oat_field_required', sprintf( '%s must be signed.', $label ) );
				}
			}
			break;

		case 'character_picker':
			if ( $value && ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s must be a valid character UUID.', $label ) );
			}
			break;

		case 'user_picker':
			// Value is display name (text) — no special format to validate.
			break;

		case 'coordinator_display':
			// Read-only, no validation needed.
			break;

		case 'template_selector':
			if ( ! empty( $options ) && $value && ! array_key_exists( $value, $options ) ) {
				return new WP_Error( 'oat_field_invalid', sprintf( '%s has an invalid selection.', $label ) );
			}
			break;
	}

	// Generic validation rules.
	if ( isset( $rules['max_length'] ) && is_string( $value ) && strlen( $value ) > (int) $rules['max_length'] ) {
		return new WP_Error( 'oat_field_invalid', sprintf( '%s must be at most %d characters.', $label, $rules['max_length'] ) );
	}
	if ( isset( $rules['pattern'] ) && ! preg_match( '/' . $rules['pattern'] . '/', $value ) ) {
		return new WP_Error( 'oat_field_invalid', sprintf( '%s has an invalid format.', $label ) );
	}

	return true;
}


/**
 * Resolve an auto_prop source to a value.
 *
 * @param string $source Source key: 'user_name', 'user_email', 'player_id'.
 * @return string Resolved value.
 */
function _owc_oat_resolve_auto_prop( $source ) {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->ID ) {
		return '';
	}

	switch ( $source ) {
		case 'user_name':
			return $user->display_name;
		case 'user_email':
			return $user->user_email;
		case 'user_id':
			return (string) $user->ID;
		case 'player_id':
			if ( defined( 'OWC_PLAYER_ID_META_KEY' ) ) {
				return (string) get_user_meta( $user->ID, OWC_PLAYER_ID_META_KEY, true );
			}
			return '';
		default:
			return '';
	}
}

/**
 * Fills a copy of an entry's meta with what older and imported entries keep on the entry row or in related records
 * (chronicle, character, character status, linked rules and coordinators), so read-only rendering finds it.
 *
 * @param array $meta  Entry meta key/value map.
 * @param array $entry Entry data.
 * @param array $rules Linked regulation rules.
 * @return array Meta with the entry-level values added.
 */
function owc_oat_hydrate_meta_from_entry( $meta, $entry, $rules = array() ) {
	// Chronicle slug — entry row → meta.
	if ( empty( $meta['chronicle_slug'] ) && ! empty( $entry['chronicle_slug'] ) ) {
		$meta['chronicle_slug'] = $entry['chronicle_slug'];
	}

	// Character name — resolve from character_id if not already in meta.
	if ( empty( $meta['character_name'] ) && ! empty( $entry['character_id'] ) ) {
		$char_id = (int) $entry['character_id'];
		if ( $char_id > 0 && class_exists( 'OAT_Character' ) ) {
			$char = OAT_Character::find( $char_id );
			if ( $char ) {
				$meta['character_name'] = $char->character_name;
				// Store character_id for linking.
				$meta['_hydrated_character_id'] = $char_id;
			}
		} elseif ( $char_id > 0 && function_exists( 'owc_oat_get_character_registry' ) ) {
			$char_data = owc_oat_get_character_registry( $char_id );
			if ( ! is_wp_error( $char_data ) && ! empty( $char_data['character'] ) ) {
				$c = $char_data['character'];
				$meta['character_name'] = is_array( $c ) ? ( $c['character_name'] ?? '' ) : ( $c->character_name ?? '' );
				$meta['_hydrated_character_id'] = $char_id;
			}
		}
	}

	// Character status — resolve from character record.
	if ( empty( $meta['ru_sub_status'] ) && ! empty( $entry['character_id'] ) ) {
		$char_id = (int) $entry['character_id'];
		if ( $char_id > 0 && class_exists( 'OAT_Character' ) ) {
			$char = isset( $char ) ? $char : OAT_Character::find( $char_id );
			if ( $char && ! empty( $char->status ) ) {
				$meta['ru_sub_status'] = $char->status;
			}
		}
	}

	// Regulation rules — form field expects JSON array of rule IDs.
	if ( empty( $meta['regulation_rules'] ) && ! empty( $rules ) ) {
		$rule_ids = array();
		foreach ( $rules as $r ) {
			$rid = is_array( $r ) ? ( $r['rule_id'] ?? $r['id'] ?? 0 ) : ( $r->rule_id ?? $r->id ?? 0 );
			if ( $rid ) {
				$rule_ids[] = (int) $rid;
			}
		}
		if ( $rule_ids ) {
			$meta['regulation_rules'] = wp_json_encode( $rule_ids );
		}
	}

	// Coordinator display — derive from linked rules.
	if ( empty( $meta['coordinator_display'] ) && ! empty( $rules ) ) {
		$coordinators = array();
		foreach ( $rules as $r ) {
			$coord = is_array( $r ) ? ( $r['controlling_coordinator'] ?? $r['coordinator'] ?? '' ) : ( $r->controlling_coordinator ?? $r->coordinator ?? '' );
			if ( $coord && ! in_array( $coord, $coordinators, true ) ) {
				$coordinators[] = $coord;
			}
		}
		if ( $coordinators ) {
			$meta['coordinator_display'] = implode( ', ', $coordinators );
		}
	}

	// Coordinator genre from entry row.
	if ( empty( $meta['coordinator_display'] ) && ! empty( $entry['coordinator_genre'] ) ) {
		$meta['coordinator_display'] = ucfirst( $entry['coordinator_genre'] );
	}

	// Title fallback from item_description (migrated R&U entries).
	if ( empty( $meta['title'] ) && ! empty( $meta['item_description'] ) ) {
		$meta['title'] = $meta['item_description'];
	}

	// R&U status — normalize to human-readable.
	if ( ! empty( $meta['ru_status'] ) ) {
		$meta['ru_status'] = ucfirst( $meta['ru_status'] );
	}

	return $meta;
}

/**
 * Meta keys never listed among an entry's extra details: shown elsewhere on the page, or kept for the import.
 *
 * @return string[]
 */
function owc_oat_extra_meta_hidden_keys() {
	return array(
		'title', 'description', 'drupal_ru_id', 'drupal_subtype_id',
		'drupal_cc_id', '_oat_record_snapshot', 'action_type',
		'regulation_level', 'requires_coord', 'character_id',
	);
}

/**
 * Renders, labelled, the meta values an entry holds beyond the given form fields: what older and imported entries
 * keep that today's form has no field for. With no fields, renders every value. Hidden keys, the page's own working
 * keys (starting `_oat_` or `_hydrated_`) and empty values are left out.
 *
 * @param array $meta          Entry meta key/value map.
 * @param array $domain_fields Form field definitions already rendered.
 * @return void
 */
function owc_oat_render_extra_meta( $meta, $domain_fields = array() ) {
	$labels = array(
		'item_description'     => 'Item Description',
		'ru_status'            => 'R&U Status',
		'regulation_level'     => 'Regulation Level',
		'action_type'          => 'Action Type',
		'content_name'         => 'Content Name',
		'content_type'         => 'Content Type',
		'xp_cost'              => 'XP Cost',
		'blood_magic_category' => 'Blood Magic Category',
		'met_rules'            => 'MET Mechanics',
		'archival_date'        => 'Archival Date',
		'source_hst'           => 'Source HST',
		'new_or_existing'      => 'New or Existing',
		'pc_npc'               => 'Character Type',
	);
	$hidden    = owc_oat_extra_meta_hidden_keys();
	$form_keys = array();
	foreach ( (array) $domain_fields as $field ) {
		if ( isset( $field['key'] ) ) {
			$form_keys[] = $field['key'];
		}
	}

	$extra = array();
	foreach ( (array) $meta as $key => $value ) {
		$key = (string) $key;
		if ( in_array( $key, $form_keys, true ) || in_array( $key, $hidden, true ) || 0 === strpos( $key, '_oat_' ) || 0 === strpos( $key, '_hydrated_' ) ) {
			continue;
		}
		if ( '' === $value || null === $value ) {
			continue;
		}
		$extra[ $key ] = $value;
	}
	if ( ! $extra ) {
		return;
	}

	echo '<div class="oat-fields-readonly">';
	foreach ( $extra as $key => $value ) {
		if ( is_array( $value ) ) {
			$value = implode( ', ', $value );
		} elseif ( 'pc_npc' === $key && in_array( strtolower( trim( (string) $value ) ), array( 'pc', 'npc' ), true ) ) {
			$value = strtoupper( trim( (string) $value ) );
		}
		$label = isset( $labels[ $key ] ) ? $labels[ $key ] : ucwords( str_replace( '_', ' ', $key ) );
		echo '<div class="oat-ro-field">';
		echo '<div class="oat-ro-label">' . esc_html( $label ) . '</div>';
		echo '<div class="oat-ro-value">' . nl2br( esc_html( (string) $value ) ) . '</div>';
		echo '</div>';
	}
	echo '</div>';
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Database layer for NudoSign Core (Free).
 */
class NudoSign_DB {

	public static function table_proposals() {
		global $wpdb;
		return $wpdb->prefix . 'nudosign_proposals';
	}

	public static function table_templates() {
		global $wpdb;
		return $wpdb->prefix . 'nudosign_templates';
	}

	public static function table_events() {
		global $wpdb;
		return $wpdb->prefix . 'nudosign_events';
	}

	public static function activate() {
		self::install();
		NudoSign_Router::register_rewrite_rules();
		flush_rewrite_rules();
		if ( ! get_option( 'nudosign_wizard_completed' ) ) {
			set_transient( 'nudosign_activation_redirect', 1, 60 );
		}
	}

	public static function deactivate() {
		do_action( 'nudosign_deactivate' );
		flush_rewrite_rules();
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$t_prop  = self::table_proposals();
		$t_tpl   = self::table_templates();
		$t_evt   = self::table_events();

		$sql_prop = "CREATE TABLE {$t_prop} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			code VARCHAR(40) NOT NULL,
			token VARCHAR(120) NOT NULL,
			title VARCHAR(255) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'draft',
			client_name VARCHAR(180) NOT NULL DEFAULT '',
			client_company VARCHAR(180) NOT NULL DEFAULT '',
			client_email VARCHAR(180) NOT NULL DEFAULT '',
			client_phone VARCHAR(60) NOT NULL DEFAULT '',
			client_document VARCHAR(40) NOT NULL DEFAULT '',
			intro_text LONGTEXT NULL,
			scope_text LONGTEXT NULL,
			items_json LONGTEXT NULL,
			discount_type VARCHAR(15) NOT NULL DEFAULT 'fixed',
			discount_value DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			payment_terms TEXT NULL,
			delivery_time VARCHAR(180) NOT NULL DEFAULT '',
			terms_text LONGTEXT NULL,
			valid_until DATE NULL,
			meta_json LONGTEXT NULL,
			views_count INT(11) UNSIGNED NOT NULL DEFAULT 0,
			first_viewed_at DATETIME NULL,
			last_viewed_at DATETIME NULL,
			sent_at DATETIME NULL,
			signed_at DATETIME NULL,
			signed_at_utc DATETIME NULL,
			signer_name VARCHAR(180) NULL,
			signer_document VARCHAR(40) NULL,
			signer_email VARCHAR(180) NULL,
			signer_role VARCHAR(120) NULL,
			signer_ip VARCHAR(64) NULL,
			signer_user_agent VARCHAR(255) NULL,
			signature_type VARCHAR(20) NULL,
			signature_data LONGTEXT NULL,
			document_hash VARCHAR(64) NULL,
			signature_hash VARCHAR(64) NULL,
			client_feedback TEXT NULL,
			created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY status (status),
			KEY code (code),
			KEY created_by (created_by),
			KEY document_hash (document_hash)
		) {$charset};";

		$sql_tpl = "CREATE TABLE {$t_tpl} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(180) NOT NULL,
			category VARCHAR(100) NOT NULL DEFAULT 'Geral',
			intro_text LONGTEXT NULL,
			scope_text LONGTEXT NULL,
			items_json LONGTEXT NULL,
			payment_terms TEXT NULL,
			delivery_time VARCHAR(180) NOT NULL DEFAULT '',
			terms_text LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) {$charset};";

		$sql_evt = "CREATE TABLE {$t_evt} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			proposal_id BIGINT(20) UNSIGNED NOT NULL,
			event_type VARCHAR(30) NOT NULL,
			description VARCHAR(255) NOT NULL DEFAULT '',
			ip_address VARCHAR(64) NOT NULL DEFAULT '',
			user_agent VARCHAR(255) NOT NULL DEFAULT '',
			meta_json TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY proposal_id (proposal_id)
		) {$charset};";

		dbDelta( $sql_prop );
		dbDelta( $sql_tpl );
		dbDelta( $sql_evt );

		update_option( 'nudosign_db_version', NUDOSIGN_VERSION );
		NudoSign_Router::register_rewrite_rules();
		flush_rewrite_rules( false );

		do_action( 'nudosign_after_install' );
	}

	public static function get_proposal_meta( $proposal ) {
		if ( ! $proposal || empty( $proposal->meta_json ) ) {
			return array();
		}
		$decoded = json_decode( (string) $proposal->meta_json, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	public static function generate_code() {
		global $wpdb;
		$year   = gmdate( 'Y' );
		$prefix = 'PROP-' . $year . '-';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$last   = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT code FROM {$wpdb->prefix}nudosign_proposals WHERE code LIKE %s ORDER BY id DESC LIMIT 1",
				$prefix . '%'
			)
		);

		$next = 1;
		if ( $last ) {
			$parts = explode( '-', $last );
			$next  = ( (int) end( $parts ) ) + 1;
		}
		return $prefix . str_pad( (string) $next, 4, '0', STR_PAD_LEFT );
	}

	public static function generate_token( $label = '' ) {
		$slug = sanitize_title( $label );
		if ( strlen( $slug ) > 32 ) {
			$slug = substr( $slug, 0, 32 );
		}
		try {
			$rand = bin2hex( random_bytes( 6 ) );
		} catch ( Exception $e ) {
			$rand = substr( md5( uniqid( wp_rand(), true ) ), 0, 12 );
		}
		return $slug ? $slug . '-' . $rand : 'proposta-' . $rand;
	}

	public static function calculate_totals( $items, $discount_type = 'fixed', $discount_value = 0 ) {
		$subtotal = 0.0;
		if ( is_array( $items ) ) {
			foreach ( $items as $item ) {
				$type     = isset( $item['item_type'] ) ? $item['item_type'] : 'required';
				$selected = isset( $item['selected'] ) ? (int) $item['selected'] : 1;
				if ( 'required' !== $type && 1 !== $selected ) {
					continue;
				}
				$qty       = isset( $item['qty'] ) ? max( 0, (float) $item['qty'] ) : 1;
				$price     = isset( $item['unit_price'] ) ? max( 0, (float) $item['unit_price'] ) : 0;
				$subtotal += ( $qty * $price );
			}
		}

		$discount_value = max( 0, (float) $discount_value );
		if ( 'percent' === $discount_type ) {
			$discount_amount = $subtotal * ( min( 100, $discount_value ) / 100 );
		} else {
			$discount_amount = min( $subtotal, $discount_value );
		}

		return array(
			'subtotal'        => round( $subtotal, 2 ),
			'discount_amount' => round( $discount_amount, 2 ),
			'total'           => round( max( 0, $subtotal - $discount_amount ), 2 ),
		);
	}

	public static function compute_document_hash( $proposal ) {
		$payload = array(
			'code'           => (string) $proposal->code,
			'title'          => (string) $proposal->title,
			'client_name'    => (string) $proposal->client_name,
			'client_company' => (string) $proposal->client_company,
			'client_email'   => (string) $proposal->client_email,
			'intro_text'     => (string) $proposal->intro_text,
			'scope_text'     => (string) $proposal->scope_text,
			'items_json'     => (string) $proposal->items_json,
			'discount_type'  => (string) $proposal->discount_type,
			'discount_value' => number_format( (float) $proposal->discount_value, 2, '.', '' ),
			'total'          => number_format( (float) $proposal->total, 2, '.', '' ),
			'payment_terms'  => (string) $proposal->payment_terms,
			'delivery_time'  => (string) $proposal->delivery_time,
			'terms_text'     => (string) $proposal->terms_text,
			'valid_until'    => (string) $proposal->valid_until,
		);
		return hash( 'sha256', wp_json_encode( $payload ) );
	}

	public static function get_proposal( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}nudosign_proposals WHERE id = %d", (int) $id ) );
	}

	public static function get_proposal_by_token( $token ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}nudosign_proposals WHERE token = %s", sanitize_text_field( $token ) ) );
	}

	public static function get_proposal_by_hash( $hash ) {
		global $wpdb;
		$clean  = strtolower( preg_replace( '/[^a-fA-F0-9]/', '', (string) $hash ) );
		if ( 64 !== strlen( $clean ) ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}nudosign_proposals WHERE document_hash = %s OR signature_hash = %s LIMIT 1", $clean, $clean ) );
	}

	public static function list_proposals( $args = array() ) {
		global $wpdb;
		$t_prop = self::table_proposals();

		$status     = ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) ? sanitize_text_field( $args['status'] ) : '';
		$created_by = ! empty( $args['created_by'] ) ? (int) $args['created_by'] : 0;
		$search     = ! empty( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$like       = '' !== $search ? '%' . $wpdb->esc_like( $search ) . '%' : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}nudosign_proposals
				WHERE ( %s = '' OR status = %s )
				AND ( %d = 0 OR created_by = %d )
				AND ( %s = '' OR title LIKE %s OR client_name LIKE %s OR client_company LIKE %s OR code LIKE %s OR client_email LIKE %s )
				ORDER BY id DESC",
				$status,
				$status,
				$created_by,
				$created_by,
				$search,
				$like,
				$like,
				$like,
				$like,
				$like
			)
		);
	}

	public static function get_dashboard_stats( $seller_id = 0 ) {
		global $wpdb;

		if ( $seller_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT status, COUNT(*) AS qty, SUM(total) AS sum_total FROM {$wpdb->prefix}nudosign_proposals WHERE created_by = %d GROUP BY status",
					(int) $seller_id
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS qty, SUM(total) AS sum_total FROM {$wpdb->prefix}nudosign_proposals GROUP BY status" );
		}

		$stats = array(
			'total_count'    => 0,
			'open_count'     => 0,
			'signed_count'   => 0,
			'declined_count' => 0,
			'open_value'     => 0.0,
			'signed_value'   => 0.0,
			'conversion'     => 0.0,
		);

		$sent_or_final = 0;
		foreach ( $rows as $row ) {
			$qty = (int) $row->qty;
			$sum = (float) $row->sum_total;
			$stats['total_count'] += $qty;

			if ( in_array( $row->status, array( 'sent', 'viewed', 'revision', 'partially_signed' ), true ) ) {
				$stats['open_count'] += $qty;
				$stats['open_value'] += $sum;
				$sent_or_final       += $qty;
			} elseif ( 'signed' === $row->status ) {
				$stats['signed_count'] += $qty;
				$stats['signed_value'] += $sum;
				$sent_or_final         += $qty;
			} elseif ( in_array( $row->status, array( 'declined', 'expired' ), true ) ) {
				$stats['declined_count'] += $qty;
				$sent_or_final           += $qty;
			}
		}

		if ( $sent_or_final > 0 ) {
			$stats['conversion'] = round( ( $stats['signed_count'] / $sent_or_final ) * 100, 1 );
		}
		return $stats;
	}

	public static function save_proposal( $data, $id = 0 ) {
		global $wpdb;
		$t_prop = self::table_proposals();
		$now    = current_time( 'mysql' );

		$items       = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
		$clean_items = array();
		$has_pkg_sel = false;

		foreach ( $items as $item ) {
			$name = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$itype = ( isset( $item['item_type'] ) && in_array( $item['item_type'], array( 'required', 'optional', 'package' ), true ) )
				? $item['item_type']
				: 'required';
			$sel = ( 'required' === $itype ) ? 1 : ( ! empty( $item['selected'] ) ? 1 : 0 );
			if ( 'package' === $itype && 1 === $sel ) {
				if ( $has_pkg_sel ) {
					$sel = 0;
				} else {
					$has_pkg_sel = true;
				}
			}

			$clean_items[] = array(
				'name'        => $name,
				'description' => isset( $item['description'] ) ? sanitize_textarea_field( $item['description'] ) : '',
				'qty'         => isset( $item['qty'] ) ? max( 0.01, (float) str_replace( ',', '.', $item['qty'] ) ) : 1,
				'unit_price'  => isset( $item['unit_price'] ) ? max( 0, (float) str_replace( ',', '.', $item['unit_price'] ) ) : 0,
				'item_type'   => $itype,
				'selected'    => $sel,
			);
		}

		if ( ! $has_pkg_sel ) {
			foreach ( $clean_items as $k => $ci ) {
				if ( 'package' === $ci['item_type'] ) {
					$clean_items[ $k ]['selected'] = 1;
					break;
				}
			}
		}

		$discount_type  = ( isset( $data['discount_type'] ) && 'percent' === $data['discount_type'] ) ? 'percent' : 'fixed';
		$discount_value = isset( $data['discount_value'] ) ? max( 0, (float) str_replace( ',', '.', $data['discount_value'] ) ) : 0;
		$totals         = self::calculate_totals( $clean_items, $discount_type, $discount_value );

		$existing = $id > 0 ? self::get_proposal( $id ) : null;
		$meta     = $existing ? self::get_proposal_meta( $existing ) : array();
		$meta     = apply_filters( 'nudosign_sanitize_proposal_meta', $meta, $data, $existing );

		$fields = array(
			'title'           => sanitize_text_field( $data['title'] ?? 'Proposta Comercial' ),
			'client_name'     => sanitize_text_field( $data['client_name'] ?? '' ),
			'client_company'  => sanitize_text_field( $data['client_company'] ?? '' ),
			'client_email'    => sanitize_email( $data['client_email'] ?? '' ),
			'client_phone'    => sanitize_text_field( $data['client_phone'] ?? '' ),
			'client_document' => sanitize_text_field( $data['client_document'] ?? '' ),
			'intro_text'      => wp_kses_post( $data['intro_text'] ?? '' ),
			'scope_text'      => wp_kses_post( $data['scope_text'] ?? '' ),
			'items_json'      => wp_json_encode( $clean_items ),
			'discount_type'   => $discount_type,
			'discount_value'  => $discount_value,
			'subtotal'        => $totals['subtotal'],
			'total'           => $totals['total'],
			'payment_terms'   => sanitize_textarea_field( $data['payment_terms'] ?? '' ),
			'delivery_time'   => sanitize_text_field( $data['delivery_time'] ?? '' ),
			'terms_text'      => sanitize_textarea_field( $data['terms_text'] ?? '' ),
			'valid_until'     => ! empty( $data['valid_until'] ) ? sanitize_text_field( $data['valid_until'] ) : null,
			'meta_json'       => wp_json_encode( $meta ),
			'updated_at'      => $now,
		);

		if ( $id > 0 ) {
			if ( ! $existing ) {
				return new WP_Error( 'not_found', __( 'Proposta não encontrada.', 'nudosign' ) );
			}
			if ( ! NudoSign::is_manager() && (int) $existing->created_by !== get_current_user_id() ) {
				return new WP_Error( 'forbidden', __( 'Você só pode editar suas próprias propostas.', 'nudosign' ) );
			}
			if ( in_array( $existing->status, array( 'signed', 'partially_signed' ), true ) ) {
				return new WP_Error( 'locked', __( 'Propostas que já possuem assinatura não podem ser editadas.', 'nudosign' ) );
			}
			if ( ! empty( $data['status'] ) && in_array( $data['status'], array( 'draft', 'sent', 'viewed', 'revision', 'declined', 'expired' ), true ) ) {
				$fields['status'] = $data['status'];
			}

			$wpdb->update( $t_prop, $fields, array( 'id' => $id ) );
			self::log_event( $id, 'updated', 'Proposta atualizada no painel.' );
			return $id;
		}

		$fields['code']       = self::generate_code();
		$fields['token']      = self::generate_token( $fields['client_company'] ?: $fields['client_name'] ?: $fields['title'] );
		$fields['status']     = ! empty( $data['status'] ) && in_array( $data['status'], array( 'draft', 'sent' ), true ) ? $data['status'] : 'draft';
		$fields['created_by'] = get_current_user_id();
		$fields['created_at'] = $now;

		$wpdb->insert( $t_prop, $fields );
		$new_id = (int) $wpdb->insert_id;

		if ( $new_id > 0 ) {
			self::log_event( $new_id, 'created', 'Proposta criada (' . $fields['code'] . ').' );
		}
		return $new_id;
	}

	public static function delete_proposal( $id ) {
		global $wpdb;
		$existing = self::get_proposal( $id );
		if ( ! $existing ) {
			return false;
		}
		if ( ! NudoSign::is_manager() && (int) $existing->created_by !== get_current_user_id() ) {
			return false;
		}
		do_action( 'nudosign_before_delete_proposal', (int) $id );
		$wpdb->delete( self::table_events(), array( 'proposal_id' => (int) $id ) );
		return (bool) $wpdb->delete( self::table_proposals(), array( 'id' => (int) $id ) );
	}

	public static function clone_proposal( $id ) {
		$orig = self::get_proposal( $id );
		if ( ! $orig ) {
			return false;
		}
		if ( ! NudoSign::is_manager() && (int) $orig->created_by !== get_current_user_id() ) {
			return false;
		}

		$clone_data = array(
			'title'           => $orig->title . ' (Cópia)',
			'client_name'     => $orig->client_name,
			'client_company'  => $orig->client_company,
			'client_email'    => $orig->client_email,
			'client_phone'    => $orig->client_phone,
			'client_document' => $orig->client_document,
			'intro_text'      => $orig->intro_text,
			'scope_text'      => $orig->scope_text,
			'items'           => json_decode( (string) $orig->items_json, true ) ?: array(),
			'discount_type'   => $orig->discount_type,
			'discount_value'  => $orig->discount_value,
			'payment_terms'   => $orig->payment_terms,
			'delivery_time'   => $orig->delivery_time,
			'terms_text'      => $orig->terms_text,
			'valid_until'     => gmdate( 'Y-m-d', strtotime( '+' . (int) NudoSign::get_settings()['default_validity'] . ' days' ) ),
			'status'          => 'draft',
		);

		$clone_data = apply_filters( 'nudosign_clone_proposal_data', $clone_data, $orig );
		return self::save_proposal( $clone_data );
	}

	public static function log_event( $proposal_id, $event_type, $description = '', $meta = array() ) {
		global $wpdb;
		$wpdb->insert(
			self::table_events(),
			array(
				'proposal_id' => (int) $proposal_id,
				'event_type'  => sanitize_key( $event_type ),
				'description' => sanitize_text_field( $description ),
				'ip_address'  => self::get_client_ip(),
				'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 250 ) : '',
				'meta_json'   => ! empty( $meta ) ? wp_json_encode( $meta ) : null,
				'created_at'  => current_time( 'mysql' ),
			)
		);
	}

	public static function get_events( $proposal_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}nudosign_events WHERE proposal_id = %d ORDER BY id DESC",
				(int) $proposal_id
			)
		);
	}

	public static function list_templates() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}nudosign_templates ORDER BY id DESC" );
	}

	public static function get_template( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}nudosign_templates WHERE id = %d", (int) $id ) );
	}

	public static function save_template( $data, $id = 0 ) {
		global $wpdb;
		$t_tpl = self::table_templates();
		$now   = current_time( 'mysql' );

		$items       = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
		$clean_items = array();
		foreach ( $items as $item ) {
			$name = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$clean_items[] = array(
				'name'        => $name,
				'description' => isset( $item['description'] ) ? sanitize_textarea_field( $item['description'] ) : '',
				'qty'         => isset( $item['qty'] ) ? max( 0.01, (float) str_replace( ',', '.', $item['qty'] ) ) : 1,
				'unit_price'  => isset( $item['unit_price'] ) ? max( 0, (float) str_replace( ',', '.', $item['unit_price'] ) ) : 0,
				'item_type'   => 'required',
				'selected'    => 1,
			);
		}

		$fields = array(
			'name'          => sanitize_text_field( $data['name'] ?? 'Novo Template' ),
			'category'      => sanitize_text_field( $data['category'] ?? 'Geral' ),
			'intro_text'    => wp_kses_post( $data['intro_text'] ?? '' ),
			'scope_text'    => wp_kses_post( $data['scope_text'] ?? '' ),
			'items_json'    => wp_json_encode( $clean_items ),
			'payment_terms' => sanitize_textarea_field( $data['payment_terms'] ?? '' ),
			'delivery_time' => sanitize_text_field( $data['delivery_time'] ?? '' ),
			'terms_text'    => sanitize_textarea_field( $data['terms_text'] ?? '' ),
			'updated_at'    => $now,
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_tpl, $fields, array( 'id' => (int) $id ) );
			return (int) $id;
		}
		$fields['created_at'] = $now;
		$wpdb->insert( $t_tpl, $fields );
		return (int) $wpdb->insert_id;
	}

	public static function delete_template( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table_templates(), array( 'id' => (int) $id ) );
	}

	public static function get_client_ip() {
		$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
		foreach ( $keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$raw = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				$ips = explode( ',', $raw );
				$ip  = trim( $ips[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '0.0.0.0';
	}
}

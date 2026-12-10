<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI for NudoSign Core (Free) with extension hooks for Pro add-on.
 */
class NudoSign_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'admin_footer_link' ) );
	}

	public static function admin_footer_link( $text ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, 'nudosign' ) ) {
			return $text;
		}
		$icon = '<img src="' . esc_url( NUDOSIGN_URL . 'assets/images/nudo-menu-icon.png' ) . '" alt="Nudo Agency" style="width:16px;height:16px;vertical-align:middle;border-radius:3px;margin-right:6px;">';
		return $icon . sprintf(
			/* translators: %s: developer website link */
			esc_html__( 'NudoSign por Nudo Agency — Feedback, sugestões ou suporte? Acesse %s', 'nudosign' ),
			'<a href="https://nudoagency.online/nudosign" target="_blank" rel="noopener noreferrer">nudoagency.online/nudosign</a>'
		);
	}

	public static function register_menus() {
		$menu_cap     = NudoSign::menu_capability();
		$settings_cap = NudoSign::settings_capability();

		add_menu_page(
			__( 'NudoSign — Propostas', 'nudosign' ),
			'NudoSign',
			$menu_cap,
			'nudosign',
			array( __CLASS__, 'render_dashboard' ),
			NUDOSIGN_URL . 'assets/images/nudo-menu-icon.png',
			26
		);

		add_submenu_page(
			'nudosign',
			__( 'Todas as Propostas', 'nudosign' ),
			__( 'Propostas', 'nudosign' ),
			$menu_cap,
			'nudosign',
			array( __CLASS__, 'render_dashboard' )
		);

		add_submenu_page(
			'nudosign',
			__( 'Nova Proposta', 'nudosign' ),
			__( 'Nova Proposta', 'nudosign' ),
			$menu_cap,
			'nudosign-editor',
			array( __CLASS__, 'render_editor' )
		);

		add_submenu_page(
			'nudosign',
			__( 'Templates', 'nudosign' ),
			__( 'Templates', 'nudosign' ),
			$menu_cap,
			'nudosign-templates',
			array( __CLASS__, 'render_templates' )
		);

		do_action( 'nudosign_register_submenus', $menu_cap, $settings_cap );

		add_submenu_page(
			'nudosign',
			__( 'Configurações', 'nudosign' ),
			__( 'Configurações', 'nudosign' ),
			$settings_cap,
			'nudosign-settings',
			array( __CLASS__, 'render_settings' )
		);

		// Página oculta do Assistente de Configuração Inicial (Setup Wizard).
		add_submenu_page(
			null,
			__( 'Assistente de Configuração — NudoSign', 'nudosign' ),
			__( 'Assistente', 'nudosign' ),
			$settings_cap,
			'nudosign-wizard',
			array( __CLASS__, 'render_wizard' )
		);
	}

	public static function enqueue_assets( $hook ) {
		wp_add_inline_style(
			'admin-menu',
			'#adminmenu .toplevel_page_nudosign .wp-menu-image img{width:20px;height:20px;padding:7px 0;border-radius:4px;opacity:.95;}'
		);

		if ( false === strpos( (string) $hook, 'nudosign' ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'nudosign-admin',
			NUDOSIGN_URL . 'assets/css/admin.css',
			array(),
			NUDOSIGN_VERSION
		);

		wp_enqueue_script(
			'nudosign-admin',
			NUDOSIGN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			NUDOSIGN_VERSION,
			true
		);

		$settings = NudoSign::get_settings();
		$js_data  = apply_filters(
			'nudosign_admin_js_data',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'nudosign_admin_nonce' ),
				'currencySymbol' => $settings['currency_symbol'],
			)
		);

		wp_localize_script( 'nudosign-admin', 'nudoSignAdmin', $js_data );
	}

	public static function handle_actions() {
		if ( ! NudoSign::can_use() ) {
			return;
		}

		// Redirecionamento único para o Setup Wizard após primeira ativação.
		if ( get_transient( 'nudosign_activation_redirect' ) && ! wp_doing_ajax() && ! isset( $_GET['activate-multi'] ) && NudoSign::is_manager() ) {
			delete_transient( 'nudosign_activation_redirect' );
			if ( ! get_option( 'nudosign_wizard_completed' ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=nudosign-wizard' ) );
				exit;
			}
		}

		// Pular Setup Wizard e ir direto para Configurações.
		if ( isset( $_GET['page'], $_GET['action'] ) && 'nudosign-wizard' === $_GET['page'] && 'skip_wizard' === $_GET['action'] ) {
			check_admin_referer( 'nudosign_skip_wizard' );
			update_option( 'nudosign_wizard_completed', '1' );
			wp_safe_redirect( admin_url( 'admin.php?page=nudosign-settings' ) );
			exit;
		}

		// Salvar Setup Wizard.
		if ( isset( $_POST['nudosign_action'] ) && 'save_wizard' === $_POST['nudosign_action'] ) {
			if ( ! NudoSign::is_manager() ) {
				wp_die( esc_html__( 'Permissão negada.', 'nudosign' ) );
			}
			check_admin_referer( 'nudosign_save_wizard' );
			$raw      = NudoSign::sanitize_recursive( wp_unslash( $_POST ) );
			$settings = NudoSign::get_settings();

			$settings['company_name']     = sanitize_text_field( $raw['company_name'] ?? $settings['company_name'] );
			$settings['company_document'] = sanitize_text_field( $raw['company_document'] ?? '' );
			$settings['company_email']    = sanitize_email( $raw['company_email'] ?? $settings['company_email'] );
			$settings['company_phone']    = sanitize_text_field( $raw['company_phone'] ?? '' );
			$settings['logo_url']         = esc_url_raw( $raw['logo_url'] ?? '' );
			$settings['primary_color']    = sanitize_hex_color( $raw['primary_color'] ?? '#0F172A' ) ?: '#0F172A';
			$settings['accent_color']     = sanitize_hex_color( $raw['accent_color'] ?? '#2563EB' ) ?: '#2563EB';
			$settings['currency_symbol']  = sanitize_text_field( $raw['currency_symbol'] ?? 'R$' );
			$settings['default_validity'] = max( 1, (int) ( $raw['default_validity'] ?? 15 ) );
			$settings['default_terms']    = sanitize_textarea_field( $raw['default_terms'] ?? $settings['default_terms'] );

			if ( isset( $raw['layout_theme'] ) ) {
				$settings['layout_theme'] = in_array( $raw['layout_theme'], array( 'editorial', 'saas', 'corporate' ), true ) ? $raw['layout_theme'] : 'editorial';
			}
			if ( isset( $raw['font_family'] ) ) {
				$settings['font_family'] = in_array( $raw['font_family'], array( 'Inter', 'Plus Jakarta Sans', 'Poppins', 'Merriweather' ), true ) ? $raw['font_family'] : 'Inter';
			}

			update_option( 'nudosign_settings', $settings );
			update_option( 'nudosign_wizard_completed', '1' );
			NudoSign_Router::register_rewrite_rules();
			flush_rewrite_rules( false );

			wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign', 'notice' => 'wizard_done' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		do_action( 'nudosign_handle_admin_actions' );

		// 1. Salvar Proposta.
		if ( isset( $_POST['nudosign_action'] ) && 'save_proposal' === $_POST['nudosign_action'] ) {
			check_admin_referer( 'nudosign_save_proposal' );
			$id           = isset( $_POST['proposal_id'] ) ? absint( $_POST['proposal_id'] ) : 0;
			$proposal_in  = NudoSign::sanitize_recursive( wp_unslash( $_POST ) );
			if ( isset( $_POST['intro_text'] ) ) {
				$proposal_in['intro_text'] = wp_kses_post( wp_unslash( $_POST['intro_text'] ) );
			}
			if ( isset( $_POST['scope_text'] ) ) {
				$proposal_in['scope_text'] = wp_kses_post( wp_unslash( $_POST['scope_text'] ) );
			}
			$result = NudoSign_DB::save_proposal( $proposal_in, $id );

			if ( is_wp_error( $result ) ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'   => 'nudosign-editor',
							'id'     => $id,
							'notice' => 'error',
							'msg'    => rawurlencode( $result->get_error_message() ),
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			if ( ! empty( $_POST['save_and_send'] ) ) {
				$proposal = NudoSign_DB::get_proposal( $result );
				$sent     = NudoSign_Mailer::send_proposal_to_client( $proposal );
				if ( ! is_wp_error( $sent ) ) {
					global $wpdb;
					$wpdb->update(
						NudoSign_DB::table_proposals(),
						array(
							'status'     => 'sent',
							'sent_at'    => current_time( 'mysql' ),
							'updated_at' => current_time( 'mysql' ),
						),
						array( 'id' => (int) $result )
					);
					NudoSign_DB::log_event( $result, 'sent', 'Proposta enviada por e-mail para ' . $proposal->client_email . '.' );
					$notice = 'sent';
				} else {
					$notice = 'saved_mail_error';
				}
			} else {
				$notice = 'saved';
			}

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'nudosign-editor',
						'id'     => (int) $result,
						'notice' => $notice,
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// 2. Clonar Proposta.
		if ( isset( $_GET['page'], $_GET['action'], $_GET['id'] ) && 'nudosign' === $_GET['page'] && 'clone' === $_GET['action'] ) {
			check_admin_referer( 'nudosign_clone_' . (int) $_GET['id'] );
			$new_id = NudoSign_DB::clone_proposal( (int) $_GET['id'] );
			if ( is_wp_error( $new_id ) ) {
				wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign', 'notice' => 'error', 'msg' => rawurlencode( $new_id->get_error_message() ) ), admin_url( 'admin.php' ) ) );
				exit;
			}
			if ( $new_id ) {
				wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign-editor', 'id' => (int) $new_id, 'notice' => 'cloned' ), admin_url( 'admin.php' ) ) );
				exit;
			}
		}

		// 3. Excluir Proposta.
		if ( isset( $_GET['page'], $_GET['action'], $_GET['id'] ) && 'nudosign' === $_GET['page'] && 'delete' === $_GET['action'] ) {
			check_admin_referer( 'nudosign_delete_' . (int) $_GET['id'] );
			NudoSign_DB::delete_proposal( (int) $_GET['id'] );
			wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign', 'notice' => 'deleted' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// 4. Salvar Template.
		if ( isset( $_POST['nudosign_action'] ) && 'save_template' === $_POST['nudosign_action'] ) {
			check_admin_referer( 'nudosign_save_template' );
			$tpl_id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
			$tpl_in = NudoSign::sanitize_recursive( wp_unslash( $_POST ) );
			if ( isset( $_POST['intro_text'] ) ) {
				$tpl_in['intro_text'] = wp_kses_post( wp_unslash( $_POST['intro_text'] ) );
			}
			if ( isset( $_POST['scope_text'] ) ) {
				$tpl_in['scope_text'] = wp_kses_post( wp_unslash( $_POST['scope_text'] ) );
			}
			$res = NudoSign_DB::save_template( $tpl_in, $tpl_id );

			if ( is_wp_error( $res ) ) {
				wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign-templates', 'notice' => 'error', 'msg' => rawurlencode( $res->get_error_message() ) ), admin_url( 'admin.php' ) ) );
				exit;
			}
			wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign-templates', 'notice' => 'tpl_saved' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// 5. Excluir Template.
		if ( isset( $_GET['page'], $_GET['action'], $_GET['id'] ) && 'nudosign-templates' === $_GET['page'] && 'delete_tpl' === $_GET['action'] ) {
			check_admin_referer( 'nudosign_delete_tpl_' . (int) $_GET['id'] );
			NudoSign_DB::delete_template( (int) $_GET['id'] );
			wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign-templates', 'notice' => 'tpl_deleted' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// 6. Salvar Configurações.
		if ( isset( $_POST['nudosign_action'] ) && 'save_settings' === $_POST['nudosign_action'] ) {
			if ( ! NudoSign::is_manager() ) {
				wp_die( esc_html__( 'Permissão negada.', 'nudosign' ) );
			}
			check_admin_referer( 'nudosign_save_settings' );
			$raw = NudoSign::sanitize_recursive( wp_unslash( $_POST ) );

			$clean = array(
				'company_name'      => sanitize_text_field( $raw['company_name'] ?? '' ),
				'company_document'  => sanitize_text_field( $raw['company_document'] ?? '' ),
				'company_email'     => sanitize_email( $raw['company_email'] ?? '' ),
				'company_phone'     => sanitize_text_field( $raw['company_phone'] ?? '' ),
				'company_address'   => sanitize_text_field( $raw['company_address'] ?? '' ),
				'company_website'   => esc_url_raw( $raw['company_website'] ?? '' ),
				'logo_url'          => esc_url_raw( $raw['logo_url'] ?? '' ),
				'primary_color'     => sanitize_hex_color( $raw['primary_color'] ?? '#0F172A' ) ?: '#0F172A',
				'accent_color'      => sanitize_hex_color( $raw['accent_color'] ?? '#2563EB' ) ?: '#2563EB',
				'currency_symbol'   => sanitize_text_field( $raw['currency_symbol'] ?? 'R$' ),
				'default_validity'  => max( 1, (int) ( $raw['default_validity'] ?? 15 ) ),
				'default_terms'     => sanitize_textarea_field( $raw['default_terms'] ?? '' ),
				'whatsapp_template' => sanitize_textarea_field( $raw['whatsapp_template'] ?? '' ),
				'email_subject'     => sanitize_text_field( $raw['email_subject'] ?? '' ),
				'notify_on_view'    => ! empty( $raw['notify_on_view'] ) ? '1' : '0',
				'notify_on_sign'    => ! empty( $raw['notify_on_sign'] ) ? '1' : '0',
			);

			$clean = (array) apply_filters( 'nudosign_sanitize_settings', $clean, $raw );
			update_option( 'nudosign_settings', $clean );
			do_action( 'nudosign_after_save_settings', $clean, $raw );

			NudoSign_Router::register_rewrite_rules();
			flush_rewrite_rules( false );

			wp_safe_redirect( add_query_arg( array( 'page' => 'nudosign-settings', 'notice' => 'settings_saved' ), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	public static function render_dashboard() {
		$is_manager = NudoSign::is_manager();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only dashboard filter parameters.
		$status     = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only dashboard search parameter.
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only dashboard seller filter.
		$seller_id  = $is_manager ? ( isset( $_GET['seller'] ) ? (int) $_GET['seller'] : 0 ) : get_current_user_id();

		$proposals = NudoSign_DB::list_proposals(
			array(
				'status'     => $status,
				'search'     => $search,
				'created_by' => $seller_id,
			)
		);
		$stats    = NudoSign_DB::get_dashboard_stats( $seller_id );
		$settings = NudoSign::get_settings();
		include NUDOSIGN_DIR . 'templates/admin/dashboard.php';
	}

	public static function render_editor() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only proposal ID for editor view.
		$id       = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$proposal = $id > 0 ? NudoSign_DB::get_proposal( $id ) : null;
		if ( $proposal && ! NudoSign::is_manager() && (int) $proposal->created_by !== get_current_user_id() ) {
			wp_die( esc_html__( 'Você não tem permissão para acessar propostas de outro vendedor.', 'nudosign' ) );
		}
		$meta      = $proposal ? NudoSign_DB::get_proposal_meta( $proposal ) : array();
		$templates = NudoSign_DB::list_templates();
		$events    = $proposal ? NudoSign_DB::get_events( $proposal->id ) : array();
		$settings  = NudoSign::get_settings();
		include NUDOSIGN_DIR . 'templates/admin/editor.php';
	}

	public static function render_templates() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only template ID for editor view.
		$edit_id   = isset( $_GET['edit_tpl'] ) ? (int) $_GET['edit_tpl'] : 0;
		$editing   = $edit_id > 0 ? NudoSign_DB::get_template( $edit_id ) : null;
		$templates = NudoSign_DB::list_templates();
		$settings  = NudoSign::get_settings();
		include NUDOSIGN_DIR . 'templates/admin/templates.php';
	}

	public static function render_settings() {
		$settings = NudoSign::get_settings();
		include NUDOSIGN_DIR . 'templates/admin/settings.php';
	}

	public static function render_wizard() {
		$settings = NudoSign::get_settings();
		include NUDOSIGN_DIR . 'templates/admin/wizard.php';
	}
}

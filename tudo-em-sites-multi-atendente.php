<?php
/**
 * Plugin Name:       Tudo em Sites Multi Atendente Chat
 * Plugin URI:        https://plugins.tudoemsites.com.br/
 * Description:       Floating chat button with multiple agents, automatic business hours, real-time status, verified badge, and contextual messages.
 * Version:           6.2.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Jonatas Vieira
 * Author URI:        https://www.tudoemsites.com.br/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tudo-em-sites-multi-atendente
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TUDOEMSI_VERSION', '6.2.3' );
define( 'TUDOEMSI_UPGRADE_URL', 'https://plugins.tudoemsites.com.br/' );
define( 'TUDOEMSI_PHONE', '5512991237900' );

if ( ! class_exists( 'TUDOEMSI_Multi_Agent_Plugin' ) ) {

	class TUDOEMSI_Multi_Agent_Plugin {

		public function __construct() {
			add_action( 'admin_menu', array( $this, 'register_menu' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'admin_init', array( $this, 'handle_dismiss_banner' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
			add_action( 'wp_footer', array( $this, 'render_frontend' ) );
		}

		public function register_menu() {
			add_menu_page(
				__( 'Multi Atendente Chat', 'tudo-em-sites-multi-atendente' ),
				__( 'Multi Atendente', 'tudo-em-sites-multi-atendente' ),
				'manage_options',
				'tudoemsi-settings',
				array( $this, 'render_settings_page' ),
				'dashicons-whatsapp',
				30
			);
		}

		public function sanitize_checkbox( $value ) {
			return ( '1' === (string) $value ) ? '1' : '0';
		}

		public function register_settings() {
			register_setting(
				'tudoemsi_group',
				'tudoemsi_agents',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'sanitize_agents' ),
					'default'           => array(),
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_enabled',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
					'default'           => '1',
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_credit',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
					'default'           => '0',
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_popup_title',
				array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'default'           => 'Escolha um atendente',
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_default_msg',
				array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
					'default'           => '',
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_away_msg',
				array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'default'           => 'Fora do horário · Responde em breve',
				)
			);
			register_setting(
				'tudoemsi_group',
				'tudoemsi_random_order',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
					'default'           => '0',
				)
			);
		}

		public function handle_dismiss_banner() {
			if ( ! isset( $_GET['tudoemsi_dismiss'], $_GET['page'], $_GET['_wpnonce'] ) ) {
				return;
			}

			if ( 'tudoemsi-settings' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
				return;
			}

			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
			if ( ! wp_verify_nonce( $nonce, 'tudoemsi_dismiss_banner_nonce' ) ) {
				wp_die( esc_html__( 'Falha na verificação de segurança.', 'tudo-em-sites-multi-atendente' ), 403 );
			}

			$position = sanitize_key( wp_unslash( $_GET['tudoemsi_dismiss'] ) );
			if ( in_array( $position, array( 'top', 'bottom' ), true ) ) {
				update_option( 'tudoemsi_banner_dismissed_' . $position, '1' );
				wp_safe_redirect( admin_url( 'admin.php?page=tudoemsi-settings' ) );
				exit;
			}
		}

		public function sanitize_agents( $posted_agents ) {
			$clean = array();
			$days  = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

			if ( ! is_array( $posted_agents ) ) {
				return $clean;
			}

			foreach ( $posted_agents as $agent ) {
				if ( ! is_array( $agent ) ) {
					continue;
				}

				$name  = isset( $agent['name'] ) ? sanitize_text_field( wp_unslash( $agent['name'] ) ) : '';
				$phone = isset( $agent['phone'] ) ? preg_replace( '/\D+/', '', wp_unslash( $agent['phone'] ) ) : '';

				if ( '' === $name || '' === $phone ) {
					continue;
				}

				$schedule     = array();
				$raw_schedule = isset( $agent['schedule'] ) && is_array( $agent['schedule'] ) ? $agent['schedule'] : array();

				foreach ( $days as $day ) {
					$day_data = isset( $raw_schedule[ $day ] ) && is_array( $raw_schedule[ $day ] ) ? $raw_schedule[ $day ] : array();
					$start    = isset( $day_data['start'] ) ? sanitize_text_field( wp_unslash( $day_data['start'] ) ) : '09:00';
					$end      = isset( $day_data['end'] ) ? sanitize_text_field( wp_unslash( $day_data['end'] ) ) : '18:00';

					if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $start ) ) {
						$start = '09:00';
					}
					if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $end ) ) {
						$end = '18:00';
					}

					$schedule[ $day ] = array(
						'active' => isset( $day_data['active'] ) ? '1' : '0',
						'start'  => $start,
						'end'    => $end,
					);
				}

				$clean[] = array(
					'name'      => $name,
					'phone'     => $phone,
					'role'      => isset( $agent['role'] ) ? sanitize_text_field( wp_unslash( $agent['role'] ) ) : '',
					'bio'       => isset( $agent['bio'] ) ? sanitize_text_field( wp_unslash( $agent['bio'] ) ) : '',
					'avatar_id' => isset( $agent['avatar_id'] ) ? absint( $agent['avatar_id'] ) : 0,
					'verified'  => ! empty( $agent['verified'] ) ? '1' : '0',
					'schedule'  => $schedule,
				);
			}

			return $clean;
		}

		public function enqueue_admin_assets( $hook ) {
			if ( 'toplevel_page_tudoemsi-settings' !== $hook ) {
				return;
			}

			wp_enqueue_media();

			wp_register_style( 'tudoemsi-admin-style', false, array(), TUDOEMSI_VERSION );
			wp_enqueue_style( 'tudoemsi-admin-style' );

			$admin_css = '
				.tudoemsi-banner { background: linear-gradient(135deg, #25D366 0%, #128C7E 100%); color: #fff; padding: 20px; border-radius: 10px; margin: 20px 0; position: relative; box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
				.tudoemsi-banner-close { position: absolute; top: 10px; right: 15px; color: #fff; text-decoration: none; font-size: 20px; font-weight: bold; opacity: 0.85; }
				.tudoemsi-banner h3 { margin: 0 0 8px; color: #fff; font-size: 18px; }
				.tudoemsi-banner p { margin: 0 0 12px; font-size: 14px; line-height: 1.5; }
				.tudoemsi-banner-btn { display: inline-block; background: #fff; color: #128C7E; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; }
				.tudoemsi-banner-support { margin: 12px 0 0; font-size: 12px; opacity: 0.9; }
				.tudoemsi-banner-support a { color: #fff; text-decoration: underline; }
				.tudoemsi-agent-row { border: 1px solid #ccd0d4; padding: 15px; margin: 0 0 15px; background: #fff; border-radius: 6px; }
				.tudoemsi-grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-top: 15px; }
				.tudoemsi-verified-wrap { display: flex; align-items: center; padding-top: 18px; }
				.tudoemsi-schedule-wrap { border-top: 1px solid #eee; padding-top: 12px; margin-top: 15px; }
				.tudoemsi-schedule-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px; margin-top: 8px; }
				.tudoemsi-schedule-day { padding: 8px; background: #f7f7f7; border-radius: 4px; }
				.tudoemsi-avatar-preview { display: inline-block; vertical-align: middle; margin-right: 10px; }
				.tudoemsi-avatar-preview img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }
				.tudoemsi-no-avatar { color: #777; }
				.tudoemsi-footer-box { margin-top: 30px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; text-align: center; }
				.tudoemsi-footer-wa { color: #25D366; font-weight: bold; }
			';
			wp_add_inline_style( 'tudoemsi-admin-style', $admin_css );

			wp_register_script( 'tudoemsi-admin-script', false, array(), TUDOEMSI_VERSION, true );
			wp_enqueue_script( 'tudoemsi-admin-script' );

			$agents = get_option( 'tudoemsi_agents', array() );
			$count  = ( is_array( $agents ) && ! empty( $agents ) ) ? count( $agents ) : 1;

			wp_localize_script(
				'tudoemsi-admin-script',
				'tudoemsiAdminData',
				array(
					'initialIndex' => (int) $count,
					'mediaTitle'   => __( 'Escolher foto do atendente', 'tudo-em-sites-multi-atendente' ),
					'mediaButton'  => __( 'Usar esta foto', 'tudo-em-sites-multi-atendente' ),
					'days'         => array(
						'mon' => 'Seg',
						'tue' => 'Ter',
						'wed' => 'Qua',
						'thu' => 'Qui',
						'fri' => 'Sex',
						'sat' => 'Sáb',
						'sun' => 'Dom',
					),
				)
			);

			$admin_js = <<<'EOD'
document.addEventListener('DOMContentLoaded', function() {
	var container = document.getElementById('tudoemsi-agents-container');
	var addBtn = document.getElementById('tudoemsi-add-agent');
	if (!container || !addBtn || typeof tudoemsiAdminData === 'undefined') {
		return;
	}

	var index = tudoemsiAdminData.initialIndex;
	var days = tudoemsiAdminData.days;

	function esc(v) {
		return String(v).replace(/[&<>"']/g, function(c) {
			return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
		});
	}

	addBtn.addEventListener('click', function() {
		var i = index++;
		var html = '<div class="tudoemsi-agent-row">' +
			'<p><strong>Foto do atendente</strong></p>' +
			'<input type="hidden" class="tudoemsi-avatar-id" name="agents[' + i + '][avatar_id]" value="0">' +
			'<span class="tudoemsi-avatar-preview"><span class="tudoemsi-no-avatar">Sem foto</span></span> ' +
			'<button type="button" class="button tudoemsi-select-avatar">Selecionar foto</button>' +
			'<div class="tudoemsi-grid-2">' +
				'<div><label>Nome:<input type="text" name="agents[' + i + '][name]" class="regular-text" style="width:100%;"></label></div>' +
				'<div><label>WhatsApp:<input type="text" name="agents[' + i + '][phone]" class="regular-text" style="width:100%;" placeholder="5512999999999"></label></div>' +
				'<div><label>Cargo:<input type="text" name="agents[' + i + '][role]" class="regular-text" style="width:100%;"></label></div>' +
				'<div><label>Bio curta:<input type="text" name="agents[' + i + '][bio]" class="regular-text" style="width:100%;" placeholder="Ex: Especialista em Vendas"></label></div>' +
				'<div class="tudoemsi-verified-wrap"><label><strong><input type="checkbox" name="agents[' + i + '][verified]" value="1"> Selo Verificado</strong></label></div>' +
			'</div>' +
			'<div class="tudoemsi-schedule-wrap"><strong>Horário de funcionamento (automático)</strong><div class="tudoemsi-schedule-grid">';

		Object.keys(days).forEach(function(day) {
			html += '<div class="tudoemsi-schedule-day"><strong>' + esc(days[day]) + '</strong><br>' +
				'<label><input type="checkbox" name="agents[' + i + '][schedule][' + day + '][active]" value="1"> Ativo</label> ' +
				'<input type="time" name="agents[' + i + '][schedule][' + day + '][start]" value="09:00"> até ' +
				'<input type="time" name="agents[' + i + '][schedule][' + day + '][end]" value="18:00"></div>';
		});

		html += '</div></div><p><button type="button" class="button-link-delete tudoemsi-remove-agent">Remover atendente</button></p></div>';
		container.insertAdjacentHTML('beforeend', html);
	});

	container.addEventListener('click', function(event) {
		if (event.target.classList.contains('tudoemsi-remove-agent')) {
			event.preventDefault();
			event.target.closest('.tudoemsi-agent-row').remove();
		}
		if (event.target.classList.contains('tudoemsi-select-avatar')) {
			event.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}
			var row = event.target.closest('.tudoemsi-agent-row');
			var frame = wp.media({
				title: tudoemsiAdminData.mediaTitle,
				button: { text: tudoemsiAdminData.mediaButton },
				multiple: false
			});
			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				row.querySelector('.tudoemsi-avatar-id').value = attachment.id;
				var url = (attachment.sizes && attachment.sizes.thumbnail) ? attachment.sizes.thumbnail.url : attachment.url;
				row.querySelector('.tudoemsi-avatar-preview').innerHTML = '<img src="' + esc(url) + '" alt="">';
			});
			frame.open();
		}
	});
});
EOD;

			wp_add_inline_script( 'tudoemsi-admin-script', $admin_js );
		}

		private function render_banner( $position = 'top' ) {
			$position  = in_array( $position, array( 'top', 'bottom' ), true ) ? $position : 'top';
			$dismissed = get_option( 'tudoemsi_banner_dismissed_' . $position, '0' );
			if ( '1' === $dismissed ) {
				return;
			}

			$dismiss_url = wp_nonce_url(
				admin_url( 'admin.php?page=tudoemsi-settings&tudoemsi_dismiss=' . $position ),
				'tudoemsi_dismiss_banner_nonce'
			);
			?>
			<div class="tudoemsi-banner">
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="tudoemsi-banner-close" title="<?php esc_attr_e( 'Fechar aviso', 'tudo-em-sites-multi-atendente' ); ?>">×</a>
				<h3><?php esc_html_e( 'Evolua para o Multi Atendente PRO', 'tudo-em-sites-multi-atendente' ); ?></h3>
				<p><?php esc_html_e( 'Desbloqueie integração com WooCommerce (produto, carrinho e checkout), pop-up de intenção de saída, formulário de captura de leads offline, estatísticas de cliques e rodízio sequencial.', 'tudo-em-sites-multi-atendente' ); ?></p>
				<a href="<?php echo esc_url( TUDOEMSI_UPGRADE_URL ); ?>" target="_blank" rel="noopener noreferrer" class="tudoemsi-banner-btn"><?php esc_html_e( 'Conhecer recursos PRO →', 'tudo-em-sites-multi-atendente' ); ?></a>
				<p class="tudoemsi-banner-support"><?php esc_html_e( 'Suporte direto:', 'tudo-em-sites-multi-atendente' ); ?> <a href="<?php echo esc_url( 'https://wa.me/' . TUDOEMSI_PHONE ); ?>" target="_blank" rel="noopener noreferrer">+55 12 99123-7900</a></p>
			</div>
			<?php
		}

		public function render_settings_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			if ( isset( $_POST['tudoemsi_save'] ) ) {
				check_admin_referer( 'tudoemsi_save_action' );

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively inside sanitize_agents().
				$raw_agents = isset( $_POST['agents'] ) && is_array( $_POST['agents'] ) ? wp_unslash( $_POST['agents'] ) : array();
				update_option( 'tudoemsi_agents', $this->sanitize_agents( $raw_agents ) );

				update_option( 'tudoemsi_enabled', isset( $_POST['enabled'] ) ? '1' : '0' );
				update_option( 'tudoemsi_credit', isset( $_POST['credit'] ) ? '1' : '0' );
				update_option( 'tudoemsi_random_order', isset( $_POST['random_order'] ) ? '1' : '0' );
				update_option( 'tudoemsi_popup_title', sanitize_text_field( wp_unslash( $_POST['popup_title'] ?? 'Escolha um atendente' ) ) );
				update_option( 'tudoemsi_away_msg', sanitize_text_field( wp_unslash( $_POST['away_msg'] ?? 'Fora do horário · Responde em breve' ) ) );
				update_option( 'tudoemsi_default_msg', sanitize_textarea_field( wp_unslash( $_POST['default_msg'] ?? '' ) ) );

				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Configurações salvas com sucesso!', 'tudo-em-sites-multi-atendente' ) . '</p></div>';
			}

			$agents       = get_option( 'tudoemsi_agents', array() );
			$enabled      = get_option( 'tudoemsi_enabled', '1' );
			$credit       = get_option( 'tudoemsi_credit', '0' );
			$random_order = get_option( 'tudoemsi_random_order', '0' );
			$popup_title  = get_option( 'tudoemsi_popup_title', 'Escolha um atendente' );
			$away_msg     = get_option( 'tudoemsi_away_msg', 'Fora do horário · Responde em breve' );
			$default_msg  = get_option( 'tudoemsi_default_msg', '' );
			$days         = array( 'mon' => 'Seg', 'tue' => 'Ter', 'wed' => 'Qua', 'thu' => 'Qui', 'fri' => 'Sex', 'sat' => 'Sáb', 'sun' => 'Dom' );
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'Tudo em Sites Multi Atendente Chat', 'tudo-em-sites-multi-atendente' ); ?></h1>

				<form method="post">
					<?php wp_nonce_field( 'tudoemsi_save_action' ); ?>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Ativar botão', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td><label><input type="checkbox" name="enabled" value="1" <?php checked( $enabled, '1' ); ?>> <?php esc_html_e( 'Exibir botão flutuante no site', 'tudo-em-sites-multi-atendente' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Título do cabeçalho', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td><input type="text" name="popup_title" value="<?php echo esc_attr( $popup_title ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mensagem inicial automática', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td>
								<textarea name="default_msg" class="large-text" rows="2" placeholder="Ex: Olá! Vim da página {pagina} ({url})"><?php echo esc_textarea( $default_msg ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Variáveis disponíveis: {pagina} e {url}', 'tudo-em-sites-multi-atendente' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Aviso fora do horário', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td>
								<input type="text" name="away_msg" value="<?php echo esc_attr( $away_msg ); ?>" class="regular-text">
								<p class="description"><?php esc_html_e( 'Exibido quando o atendente está fora do expediente configurado.', 'tudo-em-sites-multi-atendente' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Ordem aleatória', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td><label><input type="checkbox" name="random_order" value="1" <?php checked( $random_order, '1' ); ?>> <?php esc_html_e( 'Alternar aleatoriamente a ordem dos atendentes online', 'tudo-em-sites-multi-atendente' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Crédito opcional', 'tudo-em-sites-multi-atendente' ); ?></th>
							<td><label><input type="checkbox" name="credit" value="1" <?php checked( $credit, '1' ); ?>> <?php esc_html_e( 'Exibir "Plugin por Tudo em Sites" no rodapé da janela', 'tudo-em-sites-multi-atendente' ); ?></label></td>
						</tr>
					</table>

					<h2><?php esc_html_e( 'Atendentes', 'tudo-em-sites-multi-atendente' ); ?></h2>
					<div id="tudoemsi-agents-container">
					<?php
					if ( empty( $agents ) || ! is_array( $agents ) ) {
						$agents = array(
							array(
								'name'      => '',
								'phone'     => '',
								'role'      => '',
								'bio'       => '',
								'avatar_id' => 0,
								'verified'  => '0',
								'schedule'  => array(),
							),
						);
					}
					foreach ( $agents as $i => $agent ) :
						$schedule = isset( $agent['schedule'] ) && is_array( $agent['schedule'] ) ? $agent['schedule'] : array();
						?>
						<div class="tudoemsi-agent-row">
							<p><strong><?php esc_html_e( 'Foto do atendente', 'tudo-em-sites-multi-atendente' ); ?></strong></p>
							<input type="hidden" class="tudoemsi-avatar-id" name="agents[<?php echo esc_attr( $i ); ?>][avatar_id]" value="<?php echo esc_attr( isset( $agent['avatar_id'] ) ? $agent['avatar_id'] : 0 ); ?>">
							<span class="tudoemsi-avatar-preview">
								<?php $avatar_url = ! empty( $agent['avatar_id'] ) ? wp_get_attachment_image_url( absint( $agent['avatar_id'] ), 'thumbnail' ) : false; ?>
								<?php if ( $avatar_url ) : ?>
									<img src="<?php echo esc_url( $avatar_url ); ?>" alt="">
								<?php else : ?>
									<span class="tudoemsi-no-avatar"><?php esc_html_e( 'Sem foto', 'tudo-em-sites-multi-atendente' ); ?></span>
								<?php endif; ?>
							</span>
							<button type="button" class="button tudoemsi-select-avatar"><?php esc_html_e( 'Selecionar foto', 'tudo-em-sites-multi-atendente' ); ?></button>

							<div class="tudoemsi-grid-2">
								<div><label><?php esc_html_e( 'Nome:', 'tudo-em-sites-multi-atendente' ); ?> <input type="text" name="agents[<?php echo esc_attr( $i ); ?>][name]" value="<?php echo esc_attr( $agent['name'] ?? '' ); ?>" class="regular-text" style="width:100%;"></label></div>
								<div><label><?php esc_html_e( 'WhatsApp:', 'tudo-em-sites-multi-atendente' ); ?> <input type="text" name="agents[<?php echo esc_attr( $i ); ?>][phone]" value="<?php echo esc_attr( $agent['phone'] ?? '' ); ?>" class="regular-text" style="width:100%;" placeholder="5512999999999"></label></div>
								<div><label><?php esc_html_e( 'Cargo:', 'tudo-em-sites-multi-atendente' ); ?> <input type="text" name="agents[<?php echo esc_attr( $i ); ?>][role]" value="<?php echo esc_attr( $agent['role'] ?? '' ); ?>" class="regular-text" style="width:100%;"></label></div>
								<div><label><?php esc_html_e( 'Bio curta:', 'tudo-em-sites-multi-atendente' ); ?> <input type="text" name="agents[<?php echo esc_attr( $i ); ?>][bio]" value="<?php echo esc_attr( $agent['bio'] ?? '' ); ?>" class="regular-text" style="width:100%;" placeholder="Ex: Especialista em Orçamentos"></label></div>
								<div class="tudoemsi-verified-wrap">
									<label><strong><input type="checkbox" name="agents[<?php echo esc_attr( $i ); ?>][verified]" value="1" <?php checked( $agent['verified'] ?? '0', '1' ); ?>> <?php esc_html_e( 'Selo Verificado', 'tudo-em-sites-multi-atendente' ); ?></strong></label>
								</div>
							</div>

							<div class="tudoemsi-schedule-wrap">
								<strong><?php esc_html_e( 'Horário de funcionamento (automático)', 'tudo-em-sites-multi-atendente' ); ?></strong>
								<div class="tudoemsi-schedule-grid">
								<?php
								foreach ( $days as $day_key => $day_label ) :
									$day    = isset( $schedule[ $day_key ] ) && is_array( $schedule[ $day_key ] ) ? $schedule[ $day_key ] : array();
									$active = isset( $day['active'] ) ? $day['active'] : '1';
									$start  = isset( $day['start'] ) ? $day['start'] : '09:00';
									$end    = isset( $day['end'] ) ? $day['end'] : '18:00';
									?>
									<div class="tudoemsi-schedule-day">
										<strong><?php echo esc_html( $day_label ); ?></strong><br>
										<label><input type="checkbox" name="agents[<?php echo esc_attr( $i ); ?>][schedule][<?php echo esc_attr( $day_key ); ?>][active]" value="1" <?php checked( $active, '1' ); ?>> <?php esc_html_e( 'Ativo', 'tudo-em-sites-multi-atendente' ); ?></label>
										<input aria-label="<?php echo esc_attr( 'Início ' . $day_label ); ?>" type="time" name="agents[<?php echo esc_attr( $i ); ?>][schedule][<?php echo esc_attr( $day_key ); ?>][start]" value="<?php echo esc_attr( $start ); ?>">
										<?php esc_html_e( 'até', 'tudo-em-sites-multi-atendente' ); ?>
										<input aria-label="<?php echo esc_attr( 'Fim ' . $day_label ); ?>" type="time" name="agents[<?php echo esc_attr( $i ); ?>][schedule][<?php echo esc_attr( $day_key ); ?>][end]" value="<?php echo esc_attr( $end ); ?>">
									</div>
								<?php endforeach; ?>
								</div>
							</div>
							<p><button type="button" class="button-link-delete tudoemsi-remove-agent"><?php esc_html_e( 'Remover atendente', 'tudo-em-sites-multi-atendente' ); ?></button></p>
						</div>
					<?php endforeach; ?>
					</div>
					<p><button type="button" class="button" id="tudoemsi-add-agent"><?php esc_html_e( '+ Adicionar atendente', 'tudo-em-sites-multi-atendente' ); ?></button></p>
					<input type="hidden" name="tudoemsi_save" value="1">
					<?php submit_button( __( 'Salvar configurações', 'tudo-em-sites-multi-atendente' ) ); ?>
				</form>

				<?php $this->render_banner( 'bottom' ); ?>

				<div class="tudoemsi-footer-box">
					<p><strong>Jonatas Vieira</strong></p>
					<p><a href="https://plugins.tudoemsites.com.br/" target="_blank" rel="noopener noreferrer">plugins.tudoemsites.com.br</a></p>
					<p><?php esc_html_e( 'Suporte:', 'tudo-em-sites-multi-atendente' ); ?> <a href="<?php echo esc_url( 'https://wa.me/' . TUDOEMSI_PHONE ); ?>" target="_blank" rel="noopener noreferrer" class="tudoemsi-footer-wa">+55 12 99123-7900</a></p>
				</div>
			</div>
			<?php
		}

		private function is_agent_online( $agent ) {
			if ( empty( $agent['schedule'] ) || ! is_array( $agent['schedule'] ) ) {
				return true;
			}

			$day_map     = array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' );
			$now_ts      = current_time( 'timestamp' );
			$current_day = $day_map[ (int) wp_date( 'w', $now_ts ) ];
			$now_minutes = ( (int) wp_date( 'H', $now_ts ) * 60 ) + (int) wp_date( 'i', $now_ts );

			if ( empty( $agent['schedule'][ $current_day ] ) || '1' !== (string) ( $agent['schedule'][ $current_day ]['active'] ?? '0' ) ) {
				return false;
			}

			$start_parts = explode( ':', $agent['schedule'][ $current_day ]['start'] ?? '09:00' );
			$end_parts   = explode( ':', $agent['schedule'][ $current_day ]['end'] ?? '18:00' );
			$start_min   = ( (int) $start_parts[0] * 60 ) + (int) $start_parts[1];
			$end_min     = ( (int) $end_parts[0] * 60 ) + (int) $end_parts[1];

			return ( $now_minutes >= $start_min && $now_minutes <= $end_min );
		}

		private function get_contextual_message() {
			$msg = (string) get_option( 'tudoemsi_default_msg', '' );
			if ( '' === trim( $msg ) ) {
				return '';
			}

			$title = is_singular() ? wp_strip_all_tags( get_the_title() ) : wp_strip_all_tags( get_bloginfo( 'name' ) );
			$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );

			return str_replace( array( '{pagina}', '{url}' ), array( $title, $url ), $msg );
		}

		public function enqueue_frontend_assets() {
			if ( is_admin() || '1' !== (string) get_option( 'tudoemsi_enabled', '1' ) ) {
				return;
			}

			$agents = get_option( 'tudoemsi_agents', array() );
			if ( ! is_array( $agents ) || empty( $agents ) ) {
				return;
			}

			wp_register_style( 'tudoemsi-frontend-style', false, array(), TUDOEMSI_VERSION );
			wp_enqueue_style( 'tudoemsi-frontend-style' );

			$frontend_css = '
				#tudoemsi-btn { position: fixed; bottom: 25px; right: 25px; background: #25D366; color: #fff; padding: 14px 22px; border-radius: 50px; box-shadow: 0 6px 18px rgba(0,0,0,.25); cursor: pointer; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-weight: 700; font-size: 15px; z-index: 999999; display: flex; align-items: center; gap: 8px; transition: transform .2s ease; }
				#tudoemsi-btn:hover { transform: translateY(-2px); }
				#tudoemsi-popup { position: fixed; bottom: 90px; right: 25px; width: 325px; max-width: calc(100vw - 50px); background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.2); display: none; z-index: 999999; overflow: hidden; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
				.tudoemsi-popup-header { background: #25D366; color: #fff; padding: 15px; font-weight: 700; font-size: 15px; }
				.tudoemsi-popup-list { max-height: 400px; overflow-y: auto; }
				.tudoemsi-agent-item { display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-bottom: 1px solid #eee; text-decoration: none; color: #333; transition: background .15s ease; }
				.tudoemsi-agent-item:hover { background: #f8fafc; }
				.tudoemsi-avatar-wrap { position: relative; flex-shrink: 0; }
				.tudoemsi-avatar-img { width: 46px; height: 46px; border-radius: 50%; object-fit: cover; display: block; }
				.tudoemsi-avatar-fallback { width: 46px; height: 46px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #168746; font-size: 18px; }
				.tudoemsi-status-dot { position: absolute; bottom: 1px; right: 1px; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #fff; }
				.tudoemsi-dot-online { background: #22c55e; }
				.tudoemsi-dot-away { background: #f59e0b; }
				.tudoemsi-agent-name { font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 5px; color: #111; }
				.tudoemsi-verified-badge { background: #1d9bf0; color: #fff; border-radius: 50%; width: 14px; height: 14px; display: inline-flex; align-items: center; justify-content: center; font-size: 9px; }
				.tudoemsi-agent-meta { font-size: 12px; color: #666; margin-top: 2px; }
				.tudoemsi-agent-bio { font-size: 11px; color: #555; font-style: italic; margin-top: 3px; }
				.tudoemsi-credit-bar { padding: 9px; text-align: center; font-size: 11px; background: #fafafa; color: #666; }
			';
			wp_add_inline_style( 'tudoemsi-frontend-style', $frontend_css );

			wp_register_script( 'tudoemsi-frontend-script', false, array(), TUDOEMSI_VERSION, true );
			wp_enqueue_script( 'tudoemsi-frontend-script' );

			$frontend_js = <<<'EOD'
document.addEventListener('DOMContentLoaded', function() {
	var button = document.getElementById('tudoemsi-btn');
	var popup = document.getElementById('tudoemsi-popup');
	if (!button || !popup) {
		return;
	}
	function togglePopup(event) {
		if (event) {
			event.stopPropagation();
		}
		var isOpen = popup.style.display === 'block';
		popup.style.display = isOpen ? 'none' : 'block';
		button.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
	}
	button.addEventListener('click', togglePopup);
	button.addEventListener('keydown', function(event) {
		if (event.key === 'Enter' || event.key === ' ') {
			event.preventDefault();
			togglePopup(event);
		}
	});
	popup.addEventListener('click', function(event) {
		event.stopPropagation();
	});
	document.addEventListener('click', function() {
		popup.style.display = 'none';
		button.setAttribute('aria-expanded', 'false');
	});
});
EOD;

			wp_add_inline_script( 'tudoemsi-frontend-script', $frontend_js );
		}

		public function render_frontend() {
			if ( is_admin() || '1' !== (string) get_option( 'tudoemsi_enabled', '1' ) ) {
				return;
			}

			$agents = get_option( 'tudoemsi_agents', array() );
			if ( ! is_array( $agents ) || empty( $agents ) ) {
				return;
			}

			$online_agents = array();
			$away_agents   = array();

			foreach ( $agents as $agent ) {
				if ( ! is_array( $agent ) ) {
					continue;
				}
				$name  = isset( $agent['name'] ) ? trim( (string) $agent['name'] ) : '';
				$phone = isset( $agent['phone'] ) ? preg_replace( '/\D+/', '', (string) $agent['phone'] ) : '';
				if ( '' === $name || '' === $phone ) {
					continue;
				}
				if ( 0 !== strpos( $phone, '55' ) ) {
					$phone = '55' . $phone;
				}

				$agent['name']      = $name;
				$agent['phone']     = $phone;
				$agent['is_online'] = $this->is_agent_online( $agent );

				if ( $agent['is_online'] ) {
					$online_agents[] = $agent;
				} else {
					$away_agents[] = $agent;
				}
			}

			if ( '1' === (string) get_option( 'tudoemsi_random_order', '0' ) && count( $online_agents ) > 1 ) {
				shuffle( $online_agents );
			}

			$valid_agents = array_merge( $online_agents, $away_agents );
			if ( empty( $valid_agents ) ) {
				return;
			}

			$context_msg  = $this->get_contextual_message();
			$query_suffix = '' !== trim( $context_msg ) ? '?text=' . rawurlencode( $context_msg ) : '';
			$away_msg     = trim( (string) get_option( 'tudoemsi_away_msg', 'Fora do horário · Responde em breve' ) );
			$credit       = (string) get_option( 'tudoemsi_credit', '0' );
			?>
			<div id="tudoemsi-btn" role="button" tabindex="0" aria-expanded="false">
				<svg viewBox="0 0 32 32" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M16 0C7.2 0 0 7.2 0 16c0 2.8.8 5.5 2.1 7.9L0 32l8.3-2.1C10.6 31 13.2 32 16 32c8.8 0 16-7.2 16-16S24.8 0 16 0zm0 29.3c-2.4 0-4.7-.6-6.7-1.9l-.5-.3-5 1.3 1.3-4.9-.3-.5C3.3 21 2.7 18.5 2.7 16c0-7.3 6-13.3 13.3-13.3 7.3 0 13.3 6 13.3 13.3s-6 13.3-13.3 13.3z"/></svg>
				<?php esc_html_e( 'Fale conosco', 'tudo-em-sites-multi-atendente' ); ?>
			</div>
			<div id="tudoemsi-popup">
				<div class="tudoemsi-popup-header"><?php echo esc_html( get_option( 'tudoemsi_popup_title', 'Escolha um atendente' ) ); ?></div>
				<div class="tudoemsi-popup-list">
				<?php
				foreach ( $valid_agents as $agent ) :
					$avatar      = ! empty( $agent['avatar_id'] ) ? wp_get_attachment_image_url( absint( $agent['avatar_id'] ), 'thumbnail' ) : false;
					$status_text = $agent['is_online'] ? __( 'Online', 'tudo-em-sites-multi-atendente' ) : $away_msg;
					$role_prefix = ! empty( $agent['role'] ) ? $agent['role'] . ' · ' : '';
					$wa_url      = 'https://wa.me/' . $agent['phone'] . $query_suffix;
					?>
					<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="tudoemsi-agent-item">
						<div class="tudoemsi-avatar-wrap">
							<?php if ( $avatar ) : ?>
								<img src="<?php echo esc_url( $avatar ); ?>" alt="" class="tudoemsi-avatar-img">
							<?php else : ?>
								<div class="tudoemsi-avatar-fallback"><?php echo esc_html( mb_substr( $agent['name'], 0, 1 ) ); ?></div>
							<?php endif; ?>
							<span class="tudoemsi-status-dot <?php echo $agent['is_online'] ? 'tudoemsi-dot-online' : 'tudoemsi-dot-away'; ?>"></span>
						</div>
						<div>
							<div class="tudoemsi-agent-name">
								<?php echo esc_html( $agent['name'] ); ?>
								<?php if ( ! empty( $agent['verified'] ) ) : ?>
									<span class="tudoemsi-verified-badge" title="<?php esc_attr_e( 'Atendente Verificado', 'tudo-em-sites-multi-atendente' ); ?>">✓</span>
								<?php endif; ?>
							</div>
							<div class="tudoemsi-agent-meta"><?php echo esc_html( $role_prefix . $status_text ); ?></div>
							<?php if ( ! empty( $agent['bio'] ) ) : ?>
								<div class="tudoemsi-agent-bio">"<?php echo esc_html( $agent['bio'] ); ?>"</div>
							<?php endif; ?>
						</div>
					</a>
				<?php endforeach; ?>
				</div>
				<?php if ( '1' === $credit ) : ?>
					<div class="tudoemsi-credit-bar">Plugin por <a href="https://plugins.tudoemsites.com.br" target="_blank" rel="noopener noreferrer">Tudo em Sites</a></div>
				<?php endif; ?>
			</div>
			<?php
		}
	}

	new TUDOEMSI_Multi_Agent_Plugin();
}

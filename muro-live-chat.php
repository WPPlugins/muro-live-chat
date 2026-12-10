<?php
/**
 * Plugin Name:       muro Live Chat
 * Plugin URI:        https://muro.chat/docs/install/wordpress
 * Description:       Live chat for your site, answered from one inbox for all your sites. Paste your widget ID, or connect with a muro API key.
 * Version:           1.2.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            muro
 * Author URI:        https://muro.chat
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       muro-live-chat
 * Domain Path:       /languages
 *
 * @package MuroLiveChat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MURO_LIVE_CHAT_VERSION', '1.2.0' );
define( 'MURO_LIVE_CHAT_OPTION', 'muro_live_chat_widget_id' );
define( 'MURO_LIVE_CHAT_ENABLED_OPTION', 'muro_live_chat_enabled' );
define( 'MURO_LIVE_CHAT_SRC', 'https://muro.chat/widget.js' );
define( 'MURO_LIVE_CHAT_API', 'https://muro.chat/api/v1' );
define( 'MURO_LIVE_CHAT_INBOX_URL', 'https://muro.chat/app/inbox' );
define( 'MURO_LIVE_CHAT_SITES_URL', 'https://muro.chat/app/sites' );

/*
 * The copy downloaded from the muro dashboard ships a muro-config.php that
 * defines MURO_LIVE_CHAT_PRESET_ID, so the chat works as soon as the plugin is
 * activated. The wordpress.org copy has no such file.
 */
if ( file_exists( __DIR__ . '/muro-config.php' ) ) {
	require_once __DIR__ . '/muro-config.php';
}

/**
 * A widget ID looks like wgt_example_ab12cd. Anything else is rejected, so the
 * value printed into the page can only ever be a plain identifier.
 *
 * @param string $value Raw input.
 * @return string The ID, or an empty string when it is not valid.
 */
function muro_live_chat_clean_id( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^wgt_[A-Za-z0-9_-]{3,64}$/', $value ) ? $value : '';
}

/**
 * The widget ID in use: the saved setting, else the preset of a dashboard download.
 *
 * @return string
 */
function muro_live_chat_widget_id() {
	$saved = muro_live_chat_clean_id( get_option( MURO_LIVE_CHAT_OPTION, '' ) );
	if ( '' !== $saved ) {
		return $saved;
	}
	if ( defined( 'MURO_LIVE_CHAT_PRESET_ID' ) && ! get_option( 'muro_live_chat_cleared' ) ) {
		return muro_live_chat_clean_id( MURO_LIVE_CHAT_PRESET_ID );
	}
	return '';
}

/**
 * Whether the chat is switched on. On by default, so saving an ID is enough.
 *
 * @return bool
 */
function muro_live_chat_is_enabled() {
	return '0' !== (string) get_option( MURO_LIVE_CHAT_ENABLED_OPTION, '1' );
}

/**
 * On activation, a preset ID becomes the saved setting.
 */
function muro_live_chat_activate() {
	if ( defined( 'MURO_LIVE_CHAT_PRESET_ID' ) && '' === (string) get_option( MURO_LIVE_CHAT_OPTION, '' ) ) {
		$preset = muro_live_chat_clean_id( MURO_LIVE_CHAT_PRESET_ID );
		if ( '' !== $preset ) {
			update_option( MURO_LIVE_CHAT_OPTION, $preset );
		}
	}
}
register_activation_hook( __FILE__, 'muro_live_chat_activate' );

/**
 * Settings sanitize callback for the widget ID: keeps the previous value and
 * shows an error when the pasted ID is not a widget ID. An empty value removes
 * the chat, including a preset one.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function muro_live_chat_sanitize( $value ) {
	static $reported = false;
	$value           = is_scalar( $value ) ? (string) $value : '';
	if ( '' === trim( $value ) ) {
		update_option( 'muro_live_chat_cleared', 1 );
		return '';
	}
	$clean = muro_live_chat_clean_id( $value );
	if ( '' === $clean ) {
		// WordPress can run this callback twice on the first save: report once.
		// Outside the admin (WP-CLI, cron) there is no settings screen to report to.
		if ( ! $reported && function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				MURO_LIVE_CHAT_OPTION,
				'muro_live_chat_invalid',
				__( 'That does not look like a widget ID. It starts with wgt_ and is shown in your muro dashboard, under Sites.', 'muro-live-chat' )
			);
			$reported = true;
		}
		return (string) get_option( MURO_LIVE_CHAT_OPTION, '' );
	}
	delete_option( 'muro_live_chat_cleared' );
	return $clean;
}

/**
 * Settings sanitize callback for the on/off switch. An unchecked box is not
 * submitted at all, which arrives here as null and means off.
 *
 * @param mixed $value Submitted value.
 * @return string '1' or '0'.
 */
function muro_live_chat_sanitize_enabled( $value ) {
	return ( '1' === (string) $value || true === $value ) ? '1' : '0';
}

/**
 * Registers the two settings.
 */
function muro_live_chat_register_setting() {
	register_setting(
		'muro_live_chat',
		MURO_LIVE_CHAT_OPTION,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'muro_live_chat_sanitize',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
	register_setting(
		'muro_live_chat',
		MURO_LIVE_CHAT_ENABLED_OPTION,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'muro_live_chat_sanitize_enabled',
			'default'           => '1',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'muro_live_chat_register_setting' );

/**
 * Adds Settings > muro Live Chat.
 */
function muro_live_chat_menu() {
	add_options_page(
		__( 'muro Live Chat', 'muro-live-chat' ),
		__( 'muro Live Chat', 'muro-live-chat' ),
		'manage_options',
		'muro-live-chat',
		'muro_live_chat_settings_page'
	);
}
add_action( 'admin_menu', 'muro_live_chat_menu' );

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function muro_live_chat_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=muro-live-chat' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'muro-live-chat' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'muro_live_chat_action_links' );

/**
 * This site's host without "www.", lowercased, to match it against muro sites.
 *
 * @return string
 */
function muro_live_chat_site_host() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return preg_replace( '/^www\./', '', $host );
}

/**
 * The message shown for an error code of the "Connect with an API key" form.
 * Only codes travel in the redirect URL, never free text.
 *
 * @param string $code   Error code.
 * @param int    $status HTTP status muro answered with, when relevant.
 * @return string
 */
function muro_live_chat_error_message( $code, $status = 0 ) {
	switch ( $code ) {
		case 'empty_key':
			return __( 'Paste an API key first.', 'muro-live-chat' );
		case 'network':
			return __( 'Could not reach muro.chat. Check that your server can make outgoing HTTPS requests.', 'muro-live-chat' );
		case 'key':
			return __( 'muro did not accept this API key. Create one in your muro dashboard: Settings, API keys.', 'muro-live-chat' );
		case 'api_plan':
			return __( 'API keys need a paid muro plan. Paste the widget ID above instead: it works on every plan, Free included.', 'muro-live-chat' );
		case 'site_limit':
			return __( 'Your muro plan has no room for another site. Upgrade it, or remove a site, then connect again.', 'muro-live-chat' );
		case 'scope':
			return __( 'This site is not in your muro workspace and the key cannot add sites. Add the site in muro first, or use a key with write access.', 'muro-live-chat' );
		case 'no_id':
			return __( 'muro returned no widget ID.', 'muro-live-chat' );
		case 'http':
			return sprintf(
				/* translators: %d: HTTP status code */
				__( 'muro answered with an unexpected status (%d). Try again in a minute.', 'muro-live-chat' ),
				(int) $status
			);
	}
	return __( 'Something went wrong. Try again in a minute.', 'muro-live-chat' );
}

/**
 * Finds (or adds) this site in the muro workspace an API key belongs to and
 * returns its widget ID. The key is used for these two calls only and is
 * never stored.
 *
 * @param string $key A muro API key.
 * @return string|WP_Error The widget ID, or a WP_Error whose code is an error code
 *                         of muro_live_chat_error_message() and whose data is the HTTP status.
 */
function muro_live_chat_connect_with_key( $key ) {
	$headers = array(
		'Authorization' => 'Bearer ' . $key,
		'Accept'        => 'application/json',
	);
	$res     = wp_remote_get(
		MURO_LIVE_CHAT_API . '/sites',
		array(
			'headers' => $headers,
			'timeout' => 10,
		)
	);
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'network' );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 401 === $code || 403 === $code ) {
		return new WP_Error( 'key' );
	}
	if ( 402 === $code ) {
		return new WP_Error( 'api_plan' );
	}
	if ( 200 !== $code ) {
		return new WP_Error( 'http', '', $code );
	}
	$body  = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	$sites = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();
	$host  = muro_live_chat_site_host();
	foreach ( $sites as $site ) {
		$domain = isset( $site['domain'] ) ? preg_replace( '/^www\./', '', strtolower( (string) $site['domain'] ) ) : '';
		if ( $domain === $host && ! empty( $site['widget_id'] ) ) {
			return muro_live_chat_clean_id( $site['widget_id'] );
		}
	}
	// Not in the workspace yet: add it, the same way the dashboard does.
	$res = wp_remote_post(
		MURO_LIVE_CHAT_API . '/sites',
		array(
			'headers' => array_merge( $headers, array( 'Content-Type' => 'application/json' ) ),
			'body'    => wp_json_encode(
				array(
					'domain' => $host,
					'name'   => get_bloginfo( 'name' ),
				)
			),
			'timeout' => 10,
		)
	);
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'network' );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( ( 200 === $code || 201 === $code ) && ! empty( $body['widget_id'] ) ) {
		return muro_live_chat_clean_id( $body['widget_id'] );
	}
	if ( 402 === $code ) {
		return new WP_Error( 'site_limit' );
	}
	if ( 403 === $code ) {
		return new WP_Error( 'scope' );
	}
	return new WP_Error( 'http', '', $code );
}

/**
 * Handles the "Connect with an API key" form.
 */
function muro_live_chat_handle_connect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'muro-live-chat' ) );
	}
	check_admin_referer( 'muro_live_chat_connect' );
	$key  = isset( $_POST['muro_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['muro_api_key'] ) ) : '';
	$back = admin_url( 'options-general.php?page=muro-live-chat' );
	if ( '' === $key ) {
		wp_safe_redirect( add_query_arg( 'muro_error', 'empty_key', $back ) );
		exit;
	}
	$result = muro_live_chat_connect_with_key( $key );
	if ( is_wp_error( $result ) || '' === $result ) {
		$args = array( 'muro_error' => is_wp_error( $result ) ? $result->get_error_code() : 'no_id' );
		if ( is_wp_error( $result ) && is_int( $result->get_error_data() ) ) {
			$args['muro_status'] = $result->get_error_data();
		}
		wp_safe_redirect( add_query_arg( $args, $back ) );
		exit;
	}
	update_option( MURO_LIVE_CHAT_OPTION, $result );
	update_option( MURO_LIVE_CHAT_ENABLED_OPTION, '1' );
	delete_option( 'muro_live_chat_cleared' );
	wp_safe_redirect( add_query_arg( 'muro_connected', '1', $back ) );
	exit;
}
add_action( 'admin_post_muro_live_chat_connect', 'muro_live_chat_handle_connect' );

/**
 * The settings screen.
 */
function muro_live_chat_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$widget_id = muro_live_chat_widget_id();
	$enabled   = muro_live_chat_is_enabled();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only flags set by our own redirect.
	$error     = isset( $_GET['muro_error'] ) ? sanitize_key( wp_unslash( $_GET['muro_error'] ) ) : '';
	$status    = isset( $_GET['muro_status'] ) ? absint( wp_unslash( $_GET['muro_status'] ) ) : 0;
	$connected = isset( $_GET['muro_connected'] );
	// phpcs:enable
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'muro Live Chat', 'muro-live-chat' ); ?></h1>

		<?php if ( '' !== $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( muro_live_chat_error_message( $error, $status ) ); ?></p></div>
		<?php elseif ( $connected ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Connected. The chat is now on every page of this site.', 'muro-live-chat' ); ?></p></div>
		<?php endif; ?>

		<?php if ( '' !== $widget_id && $enabled ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: widget ID */
					esc_html__( 'The chat is live on every page, with widget %s. Open your site in a private window to see it; clear your page cache first if you use one.', 'muro-live-chat' ),
					'<code>' . esc_html( $widget_id ) . '</code>'
				);
				?>
			</p>
		<?php elseif ( '' !== $widget_id ) : ?>
			<p><?php esc_html_e( 'The chat is switched off: visitors do not see it. Tick "Show the chat" below and save to turn it back on.', 'muro-live-chat' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'The chat is not set up yet. Paste the widget ID of this site, or connect with a muro API key.', 'muro-live-chat' ); ?></p>
		<?php endif; ?>

		<p>
			<a class="button button-primary" href="<?php echo esc_url( MURO_LIVE_CHAT_INBOX_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open muro inbox', 'muro-live-chat' ); ?></a>
			<a class="button" href="<?php echo esc_url( MURO_LIVE_CHAT_SITES_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Check the install in muro', 'muro-live-chat' ); ?></a>
		</p>

		<h2><?php esc_html_e( 'Widget ID', 'muro-live-chat' ); ?></h2>
		<p><?php esc_html_e( 'In your muro dashboard: Sites, then this site, then Install. It starts with wgt_.', 'muro-live-chat' ); ?></p>
		<form action="options.php" method="post">
			<?php settings_fields( 'muro_live_chat' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="muro_live_chat_widget_id"><?php esc_html_e( 'Widget ID', 'muro-live-chat' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="muro_live_chat_widget_id"
							name="<?php echo esc_attr( MURO_LIVE_CHAT_OPTION ); ?>"
							value="<?php echo esc_attr( $widget_id ); ?>"
							class="regular-text code"
							placeholder="wgt_yoursite_ab12cd"
							autocomplete="off"
							spellcheck="false"
						/>
						<p class="description"><?php esc_html_e( 'Leave it empty and save to remove the chat from the site.', 'muro-live-chat' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Visibility', 'muro-live-chat' ); ?></th>
					<td>
						<label for="muro_live_chat_enabled">
							<input
								type="checkbox"
								id="muro_live_chat_enabled"
								name="<?php echo esc_attr( MURO_LIVE_CHAT_ENABLED_OPTION ); ?>"
								value="1"
								<?php checked( $enabled ); ?>
							/>
							<?php esc_html_e( 'Show the chat on the public pages of this site', 'muro-live-chat' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Untick to hide the chat for a while without losing the widget ID.', 'muro-live-chat' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Or connect with an API key', 'muro-live-chat' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: this site's domain */
				esc_html__( 'Paste a muro API key: the plugin finds %s in your workspace, or adds it, and saves its widget ID. The key itself is not stored.', 'muro-live-chat' ),
				'<strong>' . esc_html( muro_live_chat_site_host() ) . '</strong>'
			);
			?>
		</p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="muro_live_chat_connect" />
			<?php wp_nonce_field( 'muro_live_chat_connect' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="muro_api_key"><?php esc_html_e( 'API key', 'muro-live-chat' ); ?></label></th>
					<td>
						<input type="password" id="muro_api_key" name="muro_api_key" class="regular-text code" autocomplete="off" spellcheck="false" />
						<p class="description"><?php esc_html_e( 'Create one in muro: Settings, API keys. API keys come with the paid plans.', 'muro-live-chat' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Connect', 'muro-live-chat' ), 'secondary' ); ?>
		</form>

		<?php if ( '' === $widget_id ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: link to muro.chat */
					esc_html__( 'No muro account yet? Create one at %s and add this site. One site is free.', 'muro-live-chat' ),
					'<a href="https://muro.chat/signup" target="_blank" rel="noopener noreferrer">muro.chat</a>'
				);
				?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Loads the widget on the public site only, once a valid ID is set and the
 * chat is switched on. The small queue stub runs first so muro('init') is
 * recorded before the script arrives; the script itself loads async in the
 * footer.
 */
function muro_live_chat_enqueue() {
	if ( is_admin() || ! muro_live_chat_is_enabled() ) {
		return;
	}
	$widget_id = muro_live_chat_widget_id();
	if ( '' === $widget_id ) {
		return;
	}
	/**
	 * Filters whether the chat loads on the current page.
	 *
	 * Return false to keep the chat off some pages, for example a checkout.
	 *
	 * @since 1.2.0
	 *
	 * @param bool   $load      Whether to load the chat. Default true.
	 * @param string $widget_id The widget ID in use.
	 */
	if ( ! apply_filters( 'muro_live_chat_should_load', true, $widget_id ) ) {
		return;
	}
	wp_register_script(
		'muro-live-chat',
		MURO_LIVE_CHAT_SRC,
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The widget is versioned by muro.chat; a ?ver= would only bust its cache.
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
	$stub = sprintf(
		"window.MuroChat='muro';window.muro=window.muro||function(){(window.muro.q=window.muro.q||[]).push(arguments)};window.muro('init',{widgetId:%s});",
		wp_json_encode( $widget_id )
	);
	wp_add_inline_script( 'muro-live-chat', $stub, 'before' );
	wp_enqueue_script( 'muro-live-chat' );
}
add_action( 'wp_enqueue_scripts', 'muro_live_chat_enqueue' );

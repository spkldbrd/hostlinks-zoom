<?php
/**
 * Hostlinks Zoom admin screens.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLZ_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_head', array( __CLASS__, 'styles' ) );
		add_action( 'wp_ajax_hlz_send_batch', array( __CLASS__, 'ajax_send_batch' ) );
	}

	public static function register_menus(): void {
		add_menu_page(
			'Hostlinks Zoom',
			'Hostlinks Zoom',
			'manage_options',
			'hostlinks-zoom',
			array( __CLASS__, 'render_screen' ),
			'dashicons-video-alt2',
			59
		);
		add_submenu_page(
			'hostlinks-zoom',
			'Zoom Recordings',
			'Recordings',
			'manage_options',
			'hostlinks-zoom',
			array( __CLASS__, 'render_screen' )
		);
		add_submenu_page(
			'hostlinks-zoom',
			'Zoom Email Templates',
			'Templates',
			'manage_options',
			'hostlinks-zoom-templates',
			array( __CLASS__, 'render_templates' )
		);
		add_submenu_page(
			'hostlinks-zoom',
			'Zoom Settings',
			'Settings',
			'manage_options',
			'hostlinks-zoom-settings',
			array( __CLASS__, 'render_settings' )
		);
	}

	public static function styles(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! str_starts_with( $page, 'hostlinks-zoom' ) ) {
			return;
		}
		echo '<style>
			.hlz-wrap{color:#111827}
			.hlz-wrap>h1{font-size:26px;line-height:1.2;font-weight:700;color:#111827;padding:0;margin:8px 0 12px}
			.hlz-wrap .hlz-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:20px 20px 16px;margin:16px 0;box-shadow:0 1px 2px rgba(16,24,40,.04)}
			.hlz-wrap .hlz-card h2{margin:0 0 8px;font-size:18px;font-weight:700;color:#111827}
			.hlz-wrap .notice{border-radius:12px;border:1px solid #e5e7eb;box-shadow:none}
			.hlz-wrap .nav-tab-wrapper{border:0;padding:0;margin:0 0 4px}
			.hlz-wrap .nav-tab{background:#fff;border:1px solid #e5e7eb;border-radius:999px;margin:0 8px 0 0;padding:6px 14px;color:#374151;font-weight:600;font-size:13px}
			.hlz-wrap .nav-tab:hover{background:#f3f4f6;color:#111827}
			.hlz-wrap .nav-tab-active,.hlz-wrap .nav-tab-active:hover{background:#2563eb;border-color:#2563eb;color:#fff}
			.hlz-wrap .button,.hlz-wrap input[type=submit]{border-radius:8px!important;border:1px solid #d1d5db;background:#fff;color:#111827;font-weight:600;box-shadow:none;min-height:32px}
			.hlz-wrap .button:hover,.hlz-wrap input[type=submit]:hover{background:#f3f4f6;border-color:#d1d5db;color:#111827}
			.hlz-wrap .button-primary,.hlz-wrap .button-primary:focus{background:#2563eb;border-color:#2563eb;color:#fff}
			.hlz-wrap .button-primary:hover{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
			.hlz-wrap .button[disabled]{opacity:.55}
			.hlz-wrap select,.hlz-wrap input[type=email],.hlz-wrap input[type=text],.hlz-wrap input[type=password],.hlz-wrap input[type=number],.hlz-wrap textarea{border:1px solid #d1d5db;border-radius:8px;color:#111827;background:#fff;box-shadow:none}
			.hlz-wrap select,.hlz-wrap input[type=email],.hlz-wrap input[type=text],.hlz-wrap input[type=password],.hlz-wrap input[type=number]{min-height:36px}
			.hlz-wrap table.widefat{border:0;box-shadow:none;background:transparent;border-collapse:collapse}
			.hlz-wrap table.widefat thead th,.hlz-wrap table.widefat thead td{background:#fff;color:#6b7280;font-size:12px;font-weight:600;border:0;border-bottom:1px solid #e5e7eb;padding:10px 8px;vertical-align:middle}
			.hlz-wrap table.widefat tbody td,.hlz-wrap table.widefat tbody th{border:0;border-bottom:1px solid #f3f4f6;padding:8px;color:#111827;vertical-align:middle;background:transparent}
			.hlz-wrap table.widefat tbody tr,.hlz-wrap table.widefat.striped>tbody>:nth-child(odd){background:#fff}
			.hlz-wrap table.widefat.striped>tbody>:nth-child(even){background:#fafbfc}
			.hlz-wrap table.widefat tbody tr:hover{background:#f3f7fb}
			.hlz-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
			.hlz-actions form{margin:0}
			.hlz-preview-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.85fr);gap:16px;align-items:start;margin:16px 0}
			.hlz-preview-grid>.hlz-card,.hlz-preview-side>.hlz-card{margin:0}
			.hlz-preview-side{display:flex;flex-direction:column;gap:16px;min-width:0}
			.hlz-note-row{display:flex;gap:8px;align-items:flex-end;margin:0 0 10px}
			.hlz-note-row .hlz-note-field{flex:1;min-width:0;margin:0}
			.hlz-note-row .button{flex:0 0 auto;margin-bottom:1px}
			.hlz-send-progress{margin-top:12px}
			.hlz-send-bar{height:10px;background:#f3f4f6;border-radius:999px;overflow:hidden}
			.hlz-send-bar span{display:block;height:100%;width:0;background:#2563eb}
			.hlz-spin{display:inline-block;width:14px;height:14px;border:2px solid #e5e7eb;border-top-color:#2563eb;border-radius:50%;animation:hlz-spin .7s linear infinite;vertical-align:-2px;margin-right:6px}
			.hlz-spin[hidden]{display:none}
			@keyframes hlz-spin{to{transform:rotate(360deg)}}
			.hlz-title-card{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;flex-wrap:wrap}
			.hlz-title-main{flex:1;min-width:240px}
			.hlz-title-main h2{margin:0 0 4px;font-size:22px}
			.hlz-title-main p{margin:0}
			.hlz-title-main .hlz-muted{margin-top:6px}
			.hlz-title-share{flex:0 1 340px;text-align:right;font-size:13px;line-height:1.4}
			.hlz-title-share p{margin:0 0 6px}
			.hlz-title-share p:last-child{margin-bottom:0}
			.hlz-title-share .hlz-share-ok{color:#15803d}
			.hlz-title-share .hlz-share-warn{color:#b45309}
			.hlz-note{width:100%;min-height:56px}
			.hlz-mail-preview{max-width:100%;background:#fafbfc;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;font-family:Calibri,Arial,sans-serif;font-size:15px;line-height:1.4;color:#111827}
			.hlz-mail-preview p{margin:0 0 1em}
			.hlz-mail-preview p:last-child{margin-bottom:0}
			.hlz-mail-preview a{word-break:break-all;color:#1d4ed8}
			.hlz-attendees-scroll{max-height:520px;overflow:auto}
			.hlz-attendees-scroll table{font-size:13px}
			.hlz-recordings-card select{width:100%;max-width:100%}
			@media (max-width:1100px){.hlz-preview-grid{grid-template-columns:1fr}}
			.hlz-muted{color:#6b7280}
			.hlz-status{display:inline-block;padding:3px 10px;border-radius:999px;background:#e5e7eb;color:#374151;font-size:12px;font-weight:600;line-height:1.4}
			.hlz-status-shared,.hlz-status-matched{background:#dcfce7;color:#15803d}
			.hlz-status-prepared,.hlz-status-partial{background:#fef3c7;color:#b45309}
			.hlz-status-off,.hlz-status-unmatched{background:#fee2e2;color:#b91c1c}
			.hlz-wrap .hlz-tablenav{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:12px 0 0;color:#6b7280}
			.hlz-wrap .hlz-tablenav .pagination-links{display:flex;gap:4px;flex-wrap:wrap}
			.hlz-wrap .form-table th{color:#374151;font-weight:600}
			.hlz-wrap a{color:#1d4ed8}
		</style>';
	}

	public static function handle_post(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! str_starts_with( $page, 'hostlinks-zoom' ) ) {
			return;
		}
		if ( empty( $_POST['hlz_action'] ) ) {
			return;
		}

		$action       = sanitize_key( wp_unslash( $_POST['hlz_action'] ) );
		$nonce_action = $action;
		if ( $action === 'test_connection' ) {
			$nonce_action = 'save_settings';
		} elseif ( $action === 'resend_failures' || $action === 'update_preview' || $action === 'send_test' ) {
			$nonce_action = 'send';
		} elseif ( $action === 'replace_passcode' || $action === 'save_passcode' ) {
			$nonce_action = 'passcode';
		}
		check_admin_referer( 'hlz_' . $nonce_action );

		switch ( $action ) {
			case 'save_settings':
				self::post_save_settings( false );
				break;
			case 'test_connection':
				self::post_save_settings( true );
				break;
			case 'save_template':
				self::post_save_template();
				break;
			case 'match_all':
				self::post_match_all();
				break;
			case 'save_match':
				self::post_save_match();
				break;
			case 'save_passcode':
				self::post_save_passcode();
				break;
			case 'replace_passcode':
				self::post_replace_passcode();
				break;
			case 'prepare':
				self::post_prepare();
				break;
			case 'update_preview':
				self::post_update_preview();
				break;
			case 'send_test':
				self::post_send_test();
				break;
			case 'send':
				self::post_send( false );
				break;
			case 'resend_failures':
				self::post_send( true );
				break;
			case 'extend':
				self::post_share( 'extend' );
				break;
			case 'turn_off':
				self::post_share( 'turn_off' );
				break;
			case 'save_template_choice':
				self::post_template_choice();
				break;
		}
	}

	private static function post_save_settings( bool $test ): void {
		HLZ_Settings::update( wp_unslash( $_POST ) );
		if ( ! $test ) {
			self::redirect_settings( 'Settings saved.' );
		}
		$result = HLZ_Zoom::test_connection();
		self::redirect_settings( $result['message'], ! $result['ok'] );
	}

	private static function post_save_template(): void {
		$slug    = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
		$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
		$body    = wp_kses_post( wp_unslash( $_POST['body'] ?? '' ) );
		if ( $subject === '' || trim( wp_strip_all_tags( $body ) ) === '' ) {
			self::redirect_template( $slug, 'Subject and body are required.', true );
		}
		$days = HLZ_Templates::normalize_days( absint( $_POST['share_days'] ?? 30 ) );
		$ok   = HLZ_Templates::save( $slug, $subject, $body, $days );
		self::redirect_template( $slug, $ok ? 'Template saved.' : 'Template was not found.', ! $ok );
	}

	private static function post_match_all(): void {
		$days   = self::days_from_request();
		$since  = HLZ_Bridge::shift_date( wp_date( 'Y-m-d' ), -1 * $days );
		$events = HLZ_Bridge::past_zoom_events( $since );
		$result = HLZ_Matcher::sync_events( $events );
		if ( is_wp_error( $result ) ) {
			self::redirect_list( $days, $result->get_error_message(), true, 'past' );
		}
		$message = sprintf(
			'Matched %1$d, partial %2$d, still unmatched %3$d.',
			(int) $result['matched'],
			(int) $result['partial'],
			(int) $result['unmatched']
		);
		self::redirect_list( $days, $message, false, 'past' );
	}

	private static function post_save_match(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLZ_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			self::redirect_list( self::days_from_request(), 'Class not found.', true );
		}
		$window   = HLZ_Matcher::window( $event );
		$meetings = HLZ_Zoom::list_recordings( $window['from'], $window['to'] );
		if ( is_wp_error( $meetings ) ) {
			self::redirect_preview( $eve_id, $meetings->get_error_message(), true );
		}
		$chosen = array();
		foreach ( HLZ_Bridge::slots( $event ) as $slot ) {
			$day            = (int) $slot['day_index'];
			$chosen[ $day ] = sanitize_text_field( wp_unslash( $_POST[ 'meeting_' . $day ] ?? '' ) );
		}
		HLZ_Matcher::save_manual( $event, $chosen, $meetings );
		self::redirect_preview( $eve_id, 'Recording choice saved.' );
	}

	private static function post_prepare(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$result = HLZ_Shares::prepare_event( $eve_id );
		if ( is_wp_error( $result ) ) {
			self::redirect_preview( $eve_id, $result->get_error_message(), true );
		}
		$needs = ! empty( $result['needs_passcode'] );
		self::redirect_preview( $eve_id, self::prepare_message( $result ), $needs );
	}

	/**
	 * @param array{kept:int,created:int,needs_passcode:int} $result
	 */
	private static function prepare_message( array $result ): string {
		$parts = array();
		if ( ! empty( $result['kept'] ) ) {
			$parts[] = 'Zoom already had a share with a passcode, so that link was left unchanged.';
		}
		if ( ! empty( $result['created'] ) ) {
			$parts[] = 'A new share link was created.';
		}
		if ( ! empty( $result['needs_passcode'] ) ) {
			$parts[] = 'Zoom already shared a recording but did not return the passcode. Enter it below, or create a new one.';
		}
		if ( empty( $parts ) ) {
			return 'Share links are ready. The share clock starts when you send to the class.';
		}
		return implode( ' ', $parts );
	}

	private static function post_save_passcode(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$result = HLZ_Shares::save_known_passcode(
			absint( $_POST['recording_id'] ?? 0 ),
			sanitize_text_field( wp_unslash( $_POST['passcode'] ?? '' ) )
		);
		if ( is_wp_error( $result ) ) {
			self::redirect_preview( $eve_id, $result->get_error_message(), true );
		}
		self::redirect_preview( $eve_id, 'Existing passcode saved. Zoom was not changed.' );
	}

	private static function post_replace_passcode(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$row    = HLZ_Shares::get( absint( $_POST['recording_id'] ?? 0 ) );
		if ( ! $row ) {
			self::redirect_preview( $eve_id, 'Recording not found.', true );
		}
		$result = HLZ_Shares::prepare( $row, true );
		if ( is_wp_error( $result ) ) {
			self::redirect_preview( $eve_id, $result->get_error_message(), true );
		}
		self::redirect_preview( $eve_id, 'A new passcode was created. The previous Zoom passcode no longer works.' );
	}

	private static function post_update_preview(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		HLZ_Mailer::remember_note( $eve_id, self::note_from_post() );
		self::redirect_preview( $eve_id, 'Preview updated.' );
	}

	private static function post_send_test(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLZ_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			self::redirect_list( self::days_from_request(), 'Class not found.', true );
		}

		$note = self::note_for_send( $eve_id );

		$template = HLZ_Mailer::template_for_event( $event );
		if ( ! $template ) {
			self::redirect_preview( $eve_id, 'Choose an email template for this class before sending a test.', true );
		}

		$to     = sanitize_email( wp_unslash( $_POST['hlz_test_email'] ?? '' ) );
		$result = HLZ_Mailer::send_test( $event, $template, HLZ_Shares::for_event( $eve_id ), $note, $to );
		if ( is_wp_error( $result ) ) {
			self::redirect_preview( $eve_id, $result->get_error_message(), true );
		}
		self::redirect_preview( $eve_id, 'Test sent to ' . $to . '. The class was not emailed.' );
	}

	private static function post_send( bool $failures_only ): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLZ_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			self::redirect_list( self::days_from_request(), 'Class not found.', true );
		}

		$note = self::note_for_send( $eve_id );

		$template = HLZ_Mailer::template_for_event( $event );
		if ( ! $template ) {
			self::redirect_preview( $eve_id, 'Choose an email template for this class before sending.', true );
		}

		$prepared = HLZ_Shares::prepare_event( $eve_id );
		if ( is_wp_error( $prepared ) ) {
			$rows = HLZ_Shares::for_event( $eve_id );
			if ( ! self::links_ready( $event, $rows ) ) {
				self::redirect_preview( $eve_id, $prepared->get_error_message(), true );
			}
		}

		$rows = HLZ_Shares::for_event( $eve_id );
		if ( ! self::links_ready( $event, $rows ) ) {
			$needs_passcode = false;
			foreach ( $rows as $row ) {
				if ( in_array( (string) ( $row->share_origin ?? '' ), array( 'needs_passcode', 'needs_passcode_internal' ), true ) ) {
					$needs_passcode = true;
				}
			}
			self::redirect_preview(
				$eve_id,
				$needs_passcode
					? 'Enter the existing Zoom passcode before sending to the class.'
					: 'Each day of this class needs a share link before sending.',
				true
			);
		}

		$people = HLZ_Recipients::for_event( $event );
		if ( is_wp_error( $people ) ) {
			self::redirect_preview( $eve_id, $people->get_error_message(), true );
		}
		if ( empty( $people ) ) {
			self::redirect_preview( $eve_id, 'No active registrants with an email address.', true );
		}

		$result = HLZ_Mailer::send( $event, $template, $rows, $people, $note, $failures_only );
		$message = sprintf(
			'Sent %1$d, failed %2$d, skipped %3$d.',
			$result['sent'],
			$result['failed'],
			$result['skipped']
		);
		self::redirect_preview( $eve_id, $message, $result['failed'] > 0 && $result['sent'] === 0 );
	}

	private static function post_share( string $which ): void {
		$id     = absint( $_POST['recording_id'] ?? 0 );
		$length = HLZ_Templates::normalize_days( absint( $_POST['extend_days'] ?? 30 ) );
		$result = ( $which === 'extend' ) ? HLZ_Shares::extend( $id, $length ) : HLZ_Shares::turn_off( $id );
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$ok     = ! is_wp_error( $result );
		$text   = $ok
			? ( $which === 'extend' ? 'Share extended ' . $length . ' days from today. The passcode is unchanged.' : 'Share link turned off.' )
			: $result->get_error_message();
		if ( $eve_id > 0 && isset( $_POST['hlz_return'] ) && sanitize_key( wp_unslash( $_POST['hlz_return'] ) ) === 'preview' ) {
			self::redirect_preview( $eve_id, $text, ! $ok );
		}
		self::redirect_list( self::days_from_request(), $text, ! $ok, self::tab_from_request() );
	}

	private static function post_template_choice(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$slug   = sanitize_key( wp_unslash( $_POST['template_slug'] ?? '' ) );
		if ( $slug !== '' && ! HLZ_Templates::get( $slug ) ) {
			self::redirect_preview( $eve_id, 'That template does not exist.', true );
		}
		HLZ_Mailer::set_template_override( $eve_id, $slug );
		self::redirect_preview( $eve_id, 'Template choice saved.' );
	}

	public static function render_recordings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! HLZ_Bridge::is_hostlinks_active() ) {
			self::page_open( 'Hostlinks Zoom' );
			echo '<div class="notice notice-error"><p>Hostlinks Zoom needs the Hostlinks plugin to be active.</p></div>';
			self::page_close();
			return;
		}

		$tab  = self::tab_from_request();
		$days = self::days_from_request();

		self::page_open( 'Hostlinks Zoom' );
		self::render_flash();
		if ( ! HLZ_Settings::has_credentials() ) {
			echo '<div class="notice notice-warning"><p>Add the Zoom app credentials under <a href="' . esc_url( admin_url( 'admin.php?page=hostlinks-zoom-settings' ) ) . '">Settings</a> before matching recordings.</p></div>';
		}

		self::render_recordings_tabs( $tab, $days );

		if ( $tab === 'shared' ) {
			self::render_shared_tab();
		} else {
			self::render_past_tab( $days );
		}

		self::page_close();
	}

	private static function render_recordings_tabs( string $tab, int $days ): void {
		$base = admin_url( 'admin.php' );
		$shared_url = add_query_arg(
			array(
				'page' => 'hostlinks-zoom',
				'tab'  => 'shared',
			),
			$base
		);
		$past_url = add_query_arg(
			array(
				'page' => 'hostlinks-zoom',
				'tab'  => 'past',
				'days' => $days,
			),
			$base
		);
		echo '<nav class="nav-tab-wrapper" style="margin:12px 0 8px;">';
		echo '<a href="' . esc_url( $shared_url ) . '" class="nav-tab' . ( $tab === 'shared' ? ' nav-tab-active' : '' ) . '">Currently shared</a>';
		echo '<a href="' . esc_url( $past_url ) . '" class="nav-tab' . ( $tab === 'past' ? ' nav-tab-active' : '' ) . '">Past classes</a>';
		echo '</nav>';
	}

	private static function render_shared_tab(): void {
		$shared = HLZ_Shares::manageable();
		$total  = count( $shared );
		$page   = self::list_page_from_request();
		$slice  = self::page_slice( $shared, $page, $total );

		$shared_events = HLZ_Bridge::get_events_by_ids(
			array_map(
				static function ( $row ) {
					return (int) $row->eve_id;
				},
				$slice['rows']
			)
		);

		echo '<div class="hlz-card">';
		echo '<h2>Currently shared</h2>';
		echo '<p class="hlz-muted">Public links that were prepared or sent, plus links turned off in the last 120 days. Newest first. Extend keeps the same passcode and uses the number of days you confirm.</p>';
		self::render_shared_table( $slice['rows'], $shared_events, 0 );
		self::render_list_pagination( $total, $page, array( 'tab' => 'shared' ) );
		echo '</div>';
	}

	private static function render_past_tab( int $days ): void {
		$since  = HLZ_Bridge::shift_date( wp_date( 'Y-m-d' ), -1 * $days );
		$events = HLZ_Bridge::past_zoom_events( $since );
		$total  = count( $events );
		$page   = self::list_page_from_request();
		$slice  = self::page_slice( $events, $page, $total );
		$ids    = array_map(
			static function ( $event ) {
				return (int) $event['eve_id'];
			},
			$slice['rows']
		);
		$stored = HLZ_Shares::for_events( $ids );

		echo '<div class="hlz-card">';
		echo '<h2>Past Zoom classes</h2>';
		echo '<form method="get" class="hlz-actions" style="margin-bottom:12px">';
		echo '<input type="hidden" name="page" value="hostlinks-zoom">';
		echo '<input type="hidden" name="tab" value="past">';
		echo '<label for="hlz-days">Ended within</label> ';
		echo '<select id="hlz-days" name="days">';
		foreach ( array( 30, 90, 120, 180, 365 ) as $option ) {
			echo '<option value="' . esc_attr( (string) $option ) . '" ' . selected( $days, $option, false ) . '>' . esc_html( (string) $option ) . ' days</option>';
		}
		echo '</select> ';
		submit_button( 'Show', 'secondary', '', false );
		echo '</form>';

		echo '<form method="post" class="hlz-actions" style="margin-bottom:12px">';
		wp_nonce_field( 'hlz_match_all' );
		echo '<input type="hidden" name="hlz_action" value="match_all">';
		echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
		echo '<input type="hidden" name="tab" value="past">';
		submit_button( 'Match recordings', 'primary', 'submit', false );
		echo '<span class="hlz-muted">Matches by class date and title (Grant Writing, Grant Management, Subaward, Deep Dive Session 1–3). Match uses every class in this window, not just this page.</span>';
		echo '</form>';

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>Class</th><th>Dates</th><th>Recordings</th><th>Match</th><th>Share</th><th></th>';
		echo '</tr></thead><tbody>';
		if ( empty( $slice['rows'] ) ) {
			echo '<tr><td colspan="6">No past Zoom classes with a Cvent link in this window.</td></tr>';
		}
		foreach ( $slice['rows'] as $event ) {
			$eve_id = (int) $event['eve_id'];
			$rows   = $stored[ $eve_id ] ?? array();
			$state  = HLZ_Matcher::match_state( $event, $rows );
			$preview = add_query_arg(
				array(
					'page'   => 'hostlinks-zoom',
					'eve_id' => $eve_id,
				),
				admin_url( 'admin.php' )
			);
			echo '<tr>';
			echo '<td>' . esc_html( HLZ_Bridge::event_title( $event ) ) . '</td>';
			echo '<td>' . esc_html( HLZ_Bridge::format_date_range( (string) $event['eve_start'], (string) $event['eve_end'] ) ) . '</td>';
			echo '<td>' . esc_html( self::recording_count_label( $event ) ) . '</td>';
			echo '<td><span class="hlz-status hlz-status-' . esc_attr( $state ) . '">' . esc_html( self::state_label( $state ) ) . '</span></td>';
			echo '<td>' . esc_html( self::share_label( $rows ) ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( $preview ) . '">Preview</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		self::render_list_pagination(
			$total,
			$page,
			array(
				'tab'  => 'past',
				'days' => $days,
			)
		);
		echo '</div>';
	}

	public static function render_templates(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		HLZ_Templates::seed_missing();
		$templates = HLZ_Templates::all();
		$slug      = isset( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : '';
		$current   = $slug !== '' ? HLZ_Templates::get( $slug ) : null;
		if ( ! $current && ! empty( $templates ) ) {
			$current = $templates[0];
		}

		self::page_open( 'Email templates' );
		self::render_flash();
		echo '<div class="hlz-card"><p>One template per class type. Use the bold button for emphasis. <code>{zoom}</code> becomes the link and passcode. <code>{dates}</code> is the class date. <code>{days}</code> is the share length below. <code>{note}</code> is the one-off message from the preview, and is removed when that box is empty. Paste each class type’s materials URL over <code>PASTE MATERIALS URL HERE</code>.</p>';
		echo '<ul>';
		foreach ( $templates as $template ) {
			$url = add_query_arg(
				array(
					'page'     => 'hostlinks-zoom-templates',
					'template' => $template->slug,
				),
				admin_url( 'admin.php' )
			);
			$mark = ( $current && $current->slug === $template->slug ) ? ' <strong>(editing)</strong>' : '';
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $template->label ) . '</a>' . $mark . '</li>';
		}
		echo '</ul></div>';

		if ( $current ) {
			echo '<div class="hlz-card">';
			echo '<h2>' . esc_html( $current->label ) . '</h2>';
			echo '<p class="hlz-muted">Title match: ' . esc_html( $current->match_phrase ) . '</p>';
			echo '<form method="post">';
			wp_nonce_field( 'hlz_save_template' );
			echo '<input type="hidden" name="hlz_action" value="save_template">';
			echo '<input type="hidden" name="slug" value="' . esc_attr( $current->slug ) . '">';
			$share_days = HLZ_Templates::share_days( $current );
			echo '<p><label for="hlz-subject"><strong>Subject</strong></label><br>';
			echo '<input id="hlz-subject" name="subject" type="text" class="regular-text" style="width:100%;max-width:760px" value="' . esc_attr( $current->subject ) . '"></p>';
			echo '<p><label for="hlz-share-days"><strong>Share days</strong></label><br>';
			echo '<input id="hlz-share-days" name="share_days" type="number" min="1" max="365" value="' . esc_attr( (string) $share_days ) . '" style="width:80px"> ';
			echo '<span class="hlz-muted">Days the link stays on after Send. Deep Dive starts at 15. Other classes start at 30.</span></p>';
			echo '<p><strong>Body</strong></p>';
			wp_editor(
				HLZ_Mailer::body_for_editor( (string) $current->body ),
				'hlzbody',
				array(
					'textarea_name' => 'body',
					'textarea_rows' => 22,
					'media_buttons' => false,
					'teeny'         => false,
					'quicktags'     => true,
					'tinymce'       => array(
						'toolbar1'     => 'bold,italic,link,unlink,bullist,numlist,undo,redo',
						'toolbar2'     => '',
						'block_formats'=> 'Paragraph=p',
					),
				)
			);
			submit_button( 'Save template' );
			echo '</form></div>';
		}
		self::page_close();
	}

	public static function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = HLZ_Settings::get();
		self::page_open( 'Zoom settings' );
		self::render_flash();
		echo '<div class="hlz-card">';
		echo '<p>Create a Server-to-Server OAuth app in the Zoom App Marketplace. Give it these scopes:</p>';
		echo '<ul><li><code>cloud_recording:read:list_user_recordings:admin</code></li>';
		echo '<li><code>cloud_recording:read:list_recording_files:admin</code></li>';
		echo '<li><code>cloud_recording:read:recording_settings:admin</code></li>';
		echo '<li><code>cloud_recording:update:recording_settings:admin</code></li></ul>';
		echo '<p>The Zoom role also needs permission to view recording content. That permission lets the plugin read an existing passcode instead of replacing it. Viewers can see the chat is an account setting for newly generated recordings. Zoom’s per-recording API cannot turn that on. The “Set expiration date” checkbox also has no API; Hostlinks unpublishes the share after the number of days on that class template.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'hlz_save_settings' );
		echo '<input type="hidden" name="hlz_form" value="settings">';
		echo '<table class="form-table"><tbody>';
		self::text_row( 'account_id', 'Account ID', $settings['account_id'] );
		self::text_row( 'client_id', 'Client ID', $settings['client_id'] );
		echo '<tr><th scope="row"><label for="client_secret">Client Secret</label></th><td>';
		echo '<input name="client_secret" id="client_secret" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="' . esc_attr( $settings['client_secret'] !== '' ? 'Saved — leave blank to keep' : '' ) . '">';
		echo '</td></tr>';
		self::text_row( 'host_email', 'Zoom host email', $settings['host_email'] );
		self::text_row( 'from_name', 'From name', $settings['from_name'] );
		self::text_row( 'from_email', 'From email', $settings['from_email'] );
		self::text_row( 'cc_email', 'CC email', (string) ( $settings['cc_email'] ?? '' ) );
		echo '</tbody></table>';
		echo '<p class="hlz-muted">Mail is sent with WordPress <code>wp_mail</code> through the SMTP2GO plugin already on this site. CC receives a copy of each class email. A test does not include the CC. Leave CC blank to send no copy.</p>';
		echo '<button type="submit" class="button button-primary" name="hlz_action" value="save_settings">Save settings</button> ';
		echo '<button type="submit" class="button" name="hlz_action" value="test_connection">Save and test connection</button>';
		echo '</form></div>';
		self::page_close();
	}

	private static function render_preview( int $eve_id ): void {
		$event = HLZ_Bridge::get_event( $eve_id );
		self::page_open( 'Preview email' );
		self::render_flash();
		if ( ! $event ) {
			echo '<div class="notice notice-error"><p>Class not found.</p></div>';
			self::page_close();
			return;
		}

		$meetings = array();
		if ( HLZ_Settings::has_credentials() ) {
			$synced = HLZ_Matcher::sync_event( $event );
			if ( is_wp_error( $synced ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $synced->get_error_message() ) . '</p></div>';
			} else {
				$meetings = $synced;
			}
		}

		$rows = HLZ_Shares::for_event( $eve_id );
		if ( HLZ_Settings::has_credentials() && self::rows_have_meetings( $rows ) ) {
			$prepared = HLZ_Shares::prepare_event( $eve_id, is_array( $meetings ) ? $meetings : array() );
			if ( is_wp_error( $prepared ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $prepared->get_error_message() ) . '</p></div>';
			}
			$rows = HLZ_Shares::for_event( $eve_id );
		}

		$choices = HLZ_Matcher::dropdown_meetings( $event, $meetings );

		$title = HLZ_Bridge::event_title( $event );
		$dates = HLZ_Bridge::format_date_range( (string) $event['eve_start'], (string) $event['eve_end'] );
		$share = self::existing_share_flags( $rows );
		$past  = add_query_arg(
			array(
				'page' => 'hostlinks-zoom',
				'tab'  => 'past',
			),
			admin_url( 'admin.php' )
		);
		echo '<p><a href="' . esc_url( $past ) . '">&larr; Past classes</a></p>';
		echo '<div class="hlz-card hlz-title-card">';
		echo '<div class="hlz-title-main">';
		echo '<h2>' . esc_html( $title ) . '</h2>';
		echo '<p>' . esc_html( $dates ) . ' · ' . esc_html( self::recording_count_label( $event ) ) . '</p>';
		$share_days = HLZ_Templates::share_days_for_event( $event );
		echo '<p class="hlz-muted">Anyone with the link can watch (passcode required). We turn downloads off in Zoom. Zoom has no API for its expiration checkbox; we unpublish the share ' . (int) $share_days . ' days after Send, from this class template.</p>';
		echo '</div>';
		if ( $share['kept'] || $share['internal'] || $share['needs'] ) {
			echo '<div class="hlz-title-share">';
			if ( $share['kept'] ) {
				echo '<p class="hlz-share-ok"><strong>Zoom already shared this recording.</strong><br>The existing link and passcode were left unchanged.</p>';
			}
			if ( $share['internal'] ) {
				echo '<p class="hlz-share-warn">Share is limited to people in your Zoom account. Outside attendees may not get in.</p>';
			}
			if ( $share['needs'] ) {
				echo '<p class="hlz-share-warn">Passcode could not be read. Enter it below, or create a new one (that replaces the Zoom passcode).</p>';
			}
			echo '</div>';
		}
		echo '</div>';

		echo '<div class="hlz-preview-grid">';
		echo '<div class="hlz-card">';
		self::render_template_picker( $event );
		self::render_email_panel( $event, $rows );
		echo '</div>';
		echo '<div class="hlz-preview-side">';
		self::render_send_card( $event );
		self::render_attendees_panel( $event );
		echo '</div>';
		echo '</div>';

		self::render_match_form( $event, $rows, $choices );
		self::render_link_summary( $event, $rows );
		self::page_close();
	}

	/**
	 * @param array<int,object> $rows
	 */
	private static function render_email_panel( array $event, array $rows ): void {
		$eve_id   = (int) $event['eve_id'];
		$template = HLZ_Mailer::template_for_event( $event );
		$note     = HLZ_Mailer::remembered_note( $eve_id );

		echo '<h2>Email preview</h2>';
		if ( ! $template ) {
			echo '<p>No template matches this class or Zoom recording title. Choose one above.</p>';
			return;
		}

		$from = HLZ_Settings::get();
		$cc   = sanitize_email( (string) ( $from['cc_email'] ?? '' ) );
		echo '<p style="margin:0 0 8px"><strong>From:</strong> ' . esc_html( $from['from_name'] . ' <' . $from['from_email'] . '>' );
		if ( is_email( $cc ) ) {
			echo '<br><strong>CC:</strong> ' . esc_html( $cc );
		}
		echo '<br><strong>Subject:</strong> ' . esc_html( HLZ_Mailer::render_subject( $template, $event ) ) . '</p>';
		$preview = HLZ_Mailer::render( $template, $event, $rows, $note );
		echo '<form method="post">';
		wp_nonce_field( 'hlz_send' );
		echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
		echo '<div class="hlz-note-row">';
		echo '<p class="hlz-note-field"><label for="hlz-note"><strong>Special message</strong></label><br>';
		echo '<textarea id="hlz-note" name="hlz_note" class="hlz-note">' . esc_textarea( $note ) . '</textarea></p>';
		echo '<button type="submit" class="button" name="hlz_action" value="update_preview">Update preview</button>';
		echo '</div>';
		echo '<div class="hlz-mail-preview">' . wp_kses_post( $preview ) . '</div>';
		echo '</form>';
	}

	private static function render_send_card( array $event ): void {
		$eve_id   = (int) $event['eve_id'];
		$template = HLZ_Mailer::template_for_event( $event );
		$me       = wp_get_current_user();
		$ready    = 0;
		$failed   = 0;
		if ( $template ) {
			$people = HLZ_Recipients::for_event( $event );
			if ( ! is_wp_error( $people ) ) {
				$ready  = count( HLZ_Mailer::recipients_to_mail( $eve_id, $people, false ) );
				$failed = count( HLZ_Mailer::recipients_to_mail( $eve_id, $people, true ) );
			}
		}

		echo '<div class="hlz-card">';
		echo '<h2>Send</h2>';
		if ( ! $template ) {
			echo '<p>Choose a template before sending.</p></div>';
			return;
		}
		echo '<form method="post" id="hlz-send-form">';
		wp_nonce_field( 'hlz_send' );
		echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
		echo '<p class="hlz-actions" style="margin-top:0">';
		echo '<label for="hlz-test-email">Test</label> ';
		echo '<input id="hlz-test-email" name="hlz_test_email" type="email" class="regular-text" value="' . esc_attr( (string) $me->user_email ) . '" style="max-width:220px"> ';
		echo '<button type="submit" class="button" name="hlz_action" value="send_test" id="hlz-send-test">Send test</button>';
		echo '</p>';
		echo '<p class="hlz-muted" style="margin:0 0 10px">Test does not email the class and does not start the share clock.</p>';
		echo '<p class="hlz-actions">';
		echo '<button type="button" class="button button-primary" id="hlz-send-class" data-failures="0">Send</button> ';
		echo '<button type="button" class="button" id="hlz-resend-failures" data-failures="1"' . ( $failed > 0 ? '' : ' disabled' ) . '>Resend failures</button>';
		echo '</p>';
		echo '<p class="hlz-muted" style="margin:6px 0 0">' . (int) $ready . ' ready to send. Send skips anyone already emailed. Resend failures retries ' . (int) $failed . ' failed address' . ( $failed === 1 ? '' : 'es' ) . '.</p>';
		echo '<div id="hlz-send-progress" class="hlz-send-progress" hidden>';
		echo '<div class="hlz-send-bar"><span id="hlz-send-bar-fill"></span></div>';
		echo '<p class="hlz-muted" style="margin:8px 0 0"><span class="hlz-spin" id="hlz-send-spin" hidden></span><span id="hlz-send-status"></span></p>';
		echo '</div>';
		echo '</form></div>';
		self::render_send_script( $eve_id );
	}

	private static function render_attendees_panel( array $event ): void {
		$eve_id   = (int) $event['eve_id'];
		$people   = HLZ_Recipients::for_event( $event );
		$sends    = HLZ_Shares::sends_for_event( $eve_id );
		$by_email = array();
		foreach ( $sends as $send ) {
			$by_email[ strtolower( (string) $send->email ) ] = $send;
		}

		echo '<div class="hlz-card">';
		echo '<h2>Contacts</h2>';
		if ( is_wp_error( $people ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $people->get_error_message() ) . '</p></div>';
		} else {
			echo '<p class="hlz-muted" style="margin-top:0">' . (int) count( $people ) . ' active registrant' . ( count( $people ) === 1 ? '' : 's' ) . '. Canceled excluded.</p>';
			echo '<div class="hlz-attendees-scroll">';
			echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Send</th></tr></thead><tbody>';
			if ( empty( $people ) ) {
				echo '<tr><td colspan="3">No one to email.</td></tr>';
			}
			foreach ( $people as $person ) {
				$prior = $by_email[ strtolower( $person['email'] ) ] ?? null;
				echo '<tr>';
				echo '<td>' . esc_html( $person['name'] !== '' ? $person['name'] : '—' ) . '</td>';
				echo '<td>' . esc_html( $person['email'] ) . '</td>';
				echo '<td>' . esc_html( self::send_state_label( $prior ) ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '</div>';
	}

	/**
	 * @param array<int,object> $rows
	 * @param array<int,array<string,mixed>> $choices
	 */
	private static function render_match_form( array $event, array $rows, array $choices ): void {
		$eve_id = (int) $event['eve_id'];
		echo '<div class="hlz-card hlz-recordings-card"><h2>Recordings</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'hlz_save_match' );
		echo '<input type="hidden" name="hlz_action" value="save_match">';
		echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
		echo '<table class="widefat striped"><thead><tr><th style="width:180px">Day</th><th>Recording</th><th style="width:110px">Status</th></tr></thead><tbody>';
		foreach ( HLZ_Bridge::slots( $event ) as $slot ) {
			$day    = (int) $slot['day_index'];
			$row    = $rows[ $day ] ?? null;
			$locked = $row && (string) $row->status !== '';
			echo '<tr><td>';
			if ( $slot['date'] !== '' ) {
				echo esc_html( 'Day ' . $day . ' · ' . HLZ_Bridge::format_day( (string) $slot['date'] ) );
			} else {
				echo esc_html( 'Day ' . $day );
			}
			if ( ! $slot['auto'] ) {
				echo '<br><span class="hlz-muted">Manual</span>';
			}
			echo '</td><td>';
			if ( $locked ) {
				echo esc_html( (string) $row->topic !== '' ? $row->topic : (string) $row->meeting_id );
				echo ' <span class="hlz-muted">Turn the share off to change.</span>';
			} else {
				$selected = '';
				if ( $row ) {
					$selected = trim( (string) ( $row->meeting_uuid ?? '' ) );
					if ( $selected === '' ) {
						$selected = (string) $row->meeting_id;
					}
				}
				echo '<select name="meeting_' . esc_attr( (string) $day ) . '">';
				echo '<option value="">— Not matched —</option>';
				$seen = array();
				foreach ( $choices as $meeting ) {
					$id = trim( (string) ( $meeting['uuid'] ?? '' ) );
					if ( $id === '' ) {
						$id = trim( (string) ( $meeting['id'] ?? '' ) );
					}
					if ( $id === '' ) {
						continue;
					}
					$seen[ $id ] = true;
					echo '<option value="' . esc_attr( $id ) . '" ' . selected( $selected, $id, false ) . '>' . esc_html( self::meeting_label( $meeting ) ) . '</option>';
				}
				if ( $selected !== '' && empty( $seen[ $selected ] ) ) {
					$label = $row && (string) $row->topic !== '' ? (string) $row->topic : $selected;
					echo '<option value="' . esc_attr( $selected ) . '" selected>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
			}
			echo '</td><td>';
			if ( $row && (string) $row->status !== '' ) {
				echo '<span class="hlz-status hlz-status-' . esc_attr( (string) $row->status ) . '">' . esc_html( self::status_label( (string) $row->status ) ) . '</span>';
			} elseif ( $row && trim( (string) $row->meeting_id ) !== '' ) {
				echo '<span class="hlz-muted">Matched</span>';
			} else {
				echo '<span class="hlz-muted">—</span>';
			}
			if ( $row && (string) $row->last_error !== '' ) {
				echo '<br><span class="hlz-muted">' . esc_html( (string) $row->last_error ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="hlz-actions" style="margin:10px 0 0">';
		submit_button( 'Save recording choice', 'secondary', 'submit', false );
		echo '</p>';
		echo '</form>';
		self::render_passcode_forms( $rows );
		echo '</div>';
	}

	/**
	 * @param array<int,object> $rows
	 * @return array{kept:bool,internal:bool,needs:bool}
	 */
	private static function existing_share_flags( array $rows ): array {
		$kept     = false;
		$internal = false;
		$needs    = false;
		foreach ( $rows as $row ) {
			$origin = (string) ( $row->share_origin ?? '' );
			if ( $origin === 'existing' || $origin === 'existing_internal' ) {
				$kept = true;
			}
			if ( $origin === 'existing_internal' || $origin === 'needs_passcode_internal' ) {
				$internal = true;
			}
			if ( $origin === 'needs_passcode' || $origin === 'needs_passcode_internal' ) {
				$needs = true;
			}
		}
		return array(
			'kept'     => $kept,
			'internal' => $internal,
			'needs'    => $needs,
		);
	}

	/**
	 * @param array<int,object> $rows
	 */
	private static function render_passcode_forms( array $rows ): void {
		foreach ( $rows as $row ) {
			$origin = (string) ( $row->share_origin ?? '' );
			$needs  = $origin === 'needs_passcode' || $origin === 'needs_passcode_internal';
			if ( ! $needs && ! in_array( $origin, array( 'existing', 'existing_internal' ), true ) ) {
				continue;
			}
			echo '<div style="margin-top:12px">';
			echo '<strong>Day ' . (int) $row->day_index . '</strong>';
			if ( $needs ) {
				echo '<form method="post" class="hlz-actions" style="margin-top:6px">';
				wp_nonce_field( 'hlz_passcode' );
				echo '<input type="hidden" name="hlz_action" value="save_passcode">';
				echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) (int) $row->eve_id ) . '">';
				echo '<input type="hidden" name="recording_id" value="' . esc_attr( (string) (int) $row->id ) . '">';
				echo '<input type="text" name="passcode" placeholder="Existing passcode" autocomplete="off"> ';
				echo '<button type="submit" class="button">Use this passcode</button>';
				echo '</form>';
			}
			echo '<form method="post" style="margin-top:6px">';
			wp_nonce_field( 'hlz_passcode' );
			echo '<input type="hidden" name="hlz_action" value="replace_passcode">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) (int) $row->eve_id ) . '">';
			echo '<input type="hidden" name="recording_id" value="' . esc_attr( (string) (int) $row->id ) . '">';
			echo '<button type="submit" class="button" onclick="return confirm(\'This replaces the passcode already in Zoom. The old passcode will stop working.\');">Create a new passcode</button>';
			echo '</form></div>';
		}
	}

	/**
	 * @param array<int,object> $rows
	 */
	private static function render_link_summary( array $event, array $rows ): void {
		echo '<div class="hlz-card"><h2>Share links</h2>';
		echo '<form method="post" class="hlz-actions" style="margin:0 0 10px">';
		wp_nonce_field( 'hlz_prepare' );
		echo '<input type="hidden" name="hlz_action" value="prepare">';
		echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) (int) $event['eve_id'] ) . '">';
		submit_button( 'Prepare share links again', 'secondary', 'submit', false );
		echo '</form>';
		self::render_shared_table( array_values( $rows ), array( (int) $event['eve_id'] => $event ), (int) $event['eve_id'] );
		echo '</div>';
	}

	/**
	 * @param array<int,object> $rows
	 * @param array<int,array<string,mixed>> $events
	 */
	private static function render_shared_table( array $rows, array $events, int $return_eve ): void {
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>Class</th><th>Day</th><th>Topic</th><th>Status</th><th>Expires</th><th></th>';
		echo '</tr></thead><tbody>';
		$any = false;
		foreach ( $rows as $row ) {
			if ( trim( (string) $row->status ) === '' ) {
				continue;
			}
			$any = true;
			$event = $events[ (int) $row->eve_id ] ?? null;
			$title = $event ? HLZ_Bridge::event_title( $event ) : ( 'Event ' . (int) $row->eve_id );
			echo '<tr>';
			echo '<td>' . esc_html( $title ) . '</td>';
			echo '<td>' . esc_html( 'Day ' . (int) $row->day_index ) . '</td>';
			echo '<td>' . esc_html( (string) $row->topic ) . '</td>';
			echo '<td><span class="hlz-status hlz-status-' . esc_attr( (string) $row->status ) . '">' . esc_html( self::status_label( (string) $row->status ) ) . '</span></td>';
			echo '<td>' . esc_html( (string) $row->expires_at !== '' ? (string) $row->expires_at : 'Starts when sent' ) . '</td>';
			echo '<td class="hlz-actions">';
			$extend_days = self::extend_default_days( $row, $event );
			echo '<form method="post">';
			wp_nonce_field( 'hlz_extend' );
			echo '<input type="hidden" name="hlz_action" value="extend">';
			echo '<input type="hidden" name="recording_id" value="' . esc_attr( (string) $row->id ) . '">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) (int) $row->eve_id ) . '">';
			if ( $return_eve > 0 ) {
				echo '<input type="hidden" name="hlz_return" value="preview">';
			}
			echo '<input type="hidden" name="days" value="' . esc_attr( (string) self::days_from_request() ) . '">';
			echo '<input type="hidden" name="tab" value="' . esc_attr( self::tab_from_request() ) . '">';
			echo '<input type="number" name="extend_days" min="1" max="365" value="' . esc_attr( (string) $extend_days ) . '" style="width:70px" aria-label="Days to extend"> ';
			echo '<button type="submit" class="button" onclick="return confirm(\'Extend this share for \' + this.form.extend_days.value + \' days from today? The passcode stays the same.\');">Extend</button>';
			echo '</form>';
			if ( (string) $row->status !== 'off' ) {
				echo '<form method="post">';
				wp_nonce_field( 'hlz_turn_off' );
				echo '<input type="hidden" name="hlz_action" value="turn_off">';
				echo '<input type="hidden" name="recording_id" value="' . esc_attr( (string) $row->id ) . '">';
				echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) (int) $row->eve_id ) . '">';
				if ( $return_eve > 0 ) {
					echo '<input type="hidden" name="hlz_return" value="preview">';
				}
				echo '<input type="hidden" name="days" value="' . esc_attr( (string) self::days_from_request() ) . '">';
				echo '<input type="hidden" name="tab" value="' . esc_attr( self::tab_from_request() ) . '">';
				submit_button( 'Turn off', 'secondary', 'submit', false );
				echo '</form>';
			}
			echo '</td></tr>';
		}
		if ( ! $any ) {
			echo '<tr><td colspan="6">Nothing is shared right now.</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function render_template_picker( array $event ): void {
		$eve_id   = (int) $event['eve_id'];
		$map      = get_option( 'hlz_template_overrides', array() );
		$override = ( is_array( $map ) && ! empty( $map[ $eve_id ] ) ) ? (string) $map[ $eve_id ] : '';
		$detected = HLZ_Templates::detect_for_event( $event );
		echo '<form method="post" class="hlz-actions" style="margin:0 0 12px">';
		wp_nonce_field( 'hlz_save_template_choice' );
		echo '<input type="hidden" name="hlz_action" value="save_template_choice">';
		echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
		echo '<label for="hlz-template-slug"><strong>Template</strong></label> ';
		echo '<select id="hlz-template-slug" name="template_slug">';
		echo '<option value="" ' . selected( $override, '', false ) . '>Automatic (' . esc_html( HLZ_Templates::label_for( $detected ) ) . ')</option>';
		foreach ( HLZ_Templates::all() as $template ) {
			echo '<option value="' . esc_attr( $template->slug ) . '" ' . selected( $override, (string) $template->slug, false ) . '>' . esc_html( $template->label ) . '</option>';
		}
		echo '</select>';
		submit_button( 'Use this template', 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * @param array<int,object> $rows
	 */
	/**
	 * @param array<int,object> $rows
	 */
	private static function rows_have_meetings( array $rows ): bool {
		foreach ( $rows as $row ) {
			if ( HLZ_Shares::api_meeting_id( $row ) !== '' && (string) $row->status !== 'off' ) {
				return true;
			}
		}
		return false;
	}

	private static function should_prepare( array $event, array $rows ): bool {
		if ( ! HLZ_Settings::has_credentials() ) {
			return false;
		}
		$need = false;
		foreach ( HLZ_Bridge::slots( $event ) as $slot ) {
			if ( ! $slot['auto'] && ! HLZ_Bridge::expects_auto( $event ) ) {
				continue;
			}
			$row = $rows[ (int) $slot['day_index'] ] ?? null;
			if ( ! $row || trim( (string) $row->meeting_id ) === '' ) {
				return false;
			}
			if ( (string) $row->status === 'off' ) {
				return false;
			}
			if ( trim( (string) $row->share_url ) === '' ) {
				$need = true;
			}
		}
		if ( ! HLZ_Bridge::expects_auto( $event ) ) {
			$need = false;
			foreach ( $rows as $row ) {
				if ( trim( (string) $row->meeting_id ) === '' || (string) $row->status === 'off' ) {
					continue;
				}
				if ( trim( (string) $row->share_url ) === '' ) {
					$need = true;
				}
			}
		}
		return $need;
	}

	/**
	 * @param array<int,object> $rows
	 */
	private static function links_ready( array $event, array $rows ): bool {
		if ( HLZ_Bridge::expects_auto( $event ) ) {
			foreach ( HLZ_Bridge::slots( $event ) as $slot ) {
				$row = $rows[ (int) $slot['day_index'] ] ?? null;
				if ( ! $row || trim( (string) $row->share_url ) === '' || trim( (string) $row->passcode ) === '' || (string) $row->status === 'off' ) {
					return false;
				}
			}
			return true;
		}
		foreach ( $rows as $row ) {
			if ( trim( (string) $row->share_url ) !== '' && trim( (string) $row->passcode ) !== '' && (string) $row->status !== 'off' ) {
				return true;
			}
		}
		return false;
	}

	private static function recording_count_label( array $event ): string {
		$count = count( HLZ_Bridge::span_dates( $event ) );
		if ( $count === 1 ) {
			return '1 recording';
		}
		if ( $count === 2 ) {
			return 'Day 1 and Day 2';
		}
		return 'Choose manually';
	}

	private static function state_label( string $state ): string {
		if ( $state === 'matched' ) {
			return 'Matched';
		}
		if ( $state === 'partial' ) {
			return 'Partial';
		}
		return 'Needs match';
	}

	/**
	 * @param array<int,object> $rows
	 */
	private static function share_label( array $rows ): string {
		$expires = '';
		$shared  = false;
		$prepared = false;
		$off = false;
		foreach ( $rows as $row ) {
			if ( (string) $row->status === 'shared' ) {
				$shared = true;
				if ( (string) $row->expires_at !== '' ) {
					$expires = (string) $row->expires_at;
				}
			} elseif ( (string) $row->status === 'prepared' ) {
				$prepared = true;
			} elseif ( (string) $row->status === 'off' ) {
				$off = true;
			}
		}
		if ( $shared ) {
			return $expires !== '' ? 'Shared until ' . $expires : 'Shared';
		}
		if ( $prepared ) {
			return 'Prepared, not sent';
		}
		if ( $off ) {
			return 'Off';
		}
		return 'Not sent';
	}

	private static function status_label( string $status ): string {
		if ( $status === 'shared' ) {
			return 'Shared';
		}
		if ( $status === 'prepared' ) {
			return 'Prepared';
		}
		if ( $status === 'off' ) {
			return 'Off';
		}
		return 'Not prepared';
	}

	private static function send_state_label( ?object $prior ): string {
		if ( ! $prior ) {
			return 'Not sent';
		}
		if ( trim( (string) $prior->error ) !== '' ) {
			return 'Failed: ' . (string) $prior->error;
		}
		if ( trim( (string) $prior->sent_at ) !== '' ) {
			return 'Sent ' . (string) $prior->sent_at;
		}
		return 'Not sent';
	}

	/**
	 * @param array<string,mixed> $meeting
	 */
	private static function meeting_label( array $meeting ): string {
		$local = HLZ_Bridge::zoom_local_date( (string) ( $meeting['start_time'] ?? '' ) );
		$clock = '';
		try {
			$dt = new DateTime( (string) ( $meeting['start_time'] ?? '' ) );
			$dt->setTimezone( wp_timezone() );
			$clock = $dt->format( 'g:i a' );
		} catch ( Exception $e ) {
			$clock = '';
		}
		$when = trim( HLZ_Bridge::format_day( $local ) . ' ' . $clock );
		$topic = trim( (string) ( $meeting['topic'] ?? '' ) );
		return $when . ' — ' . $topic;
	}

	private static function text_row( string $name, string $label, string $value ): void {
		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<input name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" type="text" class="regular-text" value="' . esc_attr( $value ) . '">';
		echo '</td></tr>';
	}

	private static function render_send_script( int $eve_id ): void {
		$ajax = admin_url( 'admin-ajax.php' );
		echo '<script>
		(function () {
			var form = document.getElementById("hlz-send-form");
			var testBtn = document.getElementById("hlz-send-test");
			var sendBtn = document.getElementById("hlz-send-class");
			var retryBtn = document.getElementById("hlz-resend-failures");
			var box = document.getElementById("hlz-send-progress");
			var fill = document.getElementById("hlz-send-bar-fill");
			var spin = document.getElementById("hlz-send-spin");
			var status = document.getElementById("hlz-send-status");
			if (!form || !sendBtn) return;
			form.addEventListener("submit", function () {
				var note = document.getElementById("hlz-note");
				if (!note) return;
				var hidden = form.querySelector("input[name=hlz_note]");
				if (!hidden) {
					hidden = document.createElement("input");
					hidden.type = "hidden";
					hidden.name = "hlz_note";
					form.appendChild(hidden);
				}
				hidden.value = note.value;
			});
			if (testBtn) {
				testBtn.addEventListener("click", function () {
					testBtn.disabled = true;
					testBtn.textContent = "Sending test…";
				});
			}
			function setBusy(busy) {
				sendBtn.disabled = busy;
				if (retryBtn) retryBtn.disabled = busy || retryBtn.dataset.hadNone === "1";
				if (testBtn) testBtn.disabled = busy;
			}
			function showProgress(done, total, line, spinning) {
				box.hidden = false;
				if (spin) spin.hidden = !spinning;
				var pct = total > 0 ? Math.round((done / total) * 100) : 0;
				fill.style.width = pct + "%";
				status.textContent = line;
			}
			async function postStep(mode, failures) {
				var body = new FormData();
				body.append("action", "hlz_send_batch");
				body.append("_ajax_nonce", form.querySelector("[name=_wpnonce]").value);
				body.append("eve_id", "' . (int) $eve_id . '");
				body.append("mode", mode);
				body.append("failures_only", failures ? "1" : "0");
				var note = document.getElementById("hlz-note");
				if (note) body.append("hlz_note", note.value);
				var res = await fetch(' . wp_json_encode( $ajax ) . ', { method: "POST", body: body, credentials: "same-origin" });
				var data = await res.json();
				if (!data || !data.success) {
					throw new Error((data && data.data && data.data.message) ? data.data.message : "Send stopped.");
				}
				return data.data;
			}
			async function runSend(failures) {
				setBusy(true);
				showProgress(0, 1, "Preparing the list…", true);
				try {
					var start = await postStep("start", failures);
					var total = start.total || 0;
					if (total === 0) {
						showProgress(1, 1, start.message || "No one to email.", false);
						setBusy(false);
						return;
					}
					var done = 0;
					while (done < total) {
						var step = await postStep("step", failures);
						done = (step.sent || 0) + (step.failed || 0);
						var who = step.email ? " — " + step.email : "";
						showProgress(done, total, done + " of " + total + who, true);
						if (step.done) break;
					}
					window.location.reload();
				} catch (err) {
					showProgress(0, 1, err && err.message ? err.message : "Send stopped.", false);
					setBusy(false);
				}
			}
			sendBtn.addEventListener("click", function () { runSend(false); });
			if (retryBtn) {
				if (retryBtn.disabled) retryBtn.dataset.hadNone = "1";
				retryBtn.addEventListener("click", function () {
					if (retryBtn.dataset.hadNone === "1") return;
					runSend(true);
				});
			}
		})();
		</script>';
	}

	public static function ajax_send_batch(): void {
		check_ajax_referer( 'hlz_send' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'You cannot send from this account.' ), 403 );
		}
		$eve_id   = absint( $_POST['eve_id'] ?? 0 );
		$mode     = sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) );
		$failures = ! empty( $_POST['failures_only'] ) && (string) wp_unslash( $_POST['failures_only'] ) === '1';
		$event    = HLZ_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			wp_send_json_error( array( 'message' => 'Class not found.' ) );
		}
		if ( $mode === 'start' ) {
			self::ajax_send_start( $event, $failures );
		}
		if ( $mode === 'step' ) {
			self::ajax_send_step( $eve_id );
		}
		wp_send_json_error( array( 'message' => 'Unknown send step.' ) );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function ajax_send_start( array $event, bool $failures ): void {
		$eve_id = (int) $event['eve_id'];
		$note   = self::note_for_send( $eve_id );
		$template = HLZ_Mailer::template_for_event( $event );
		if ( ! $template ) {
			wp_send_json_error( array( 'message' => 'Choose an email template for this class before sending.' ) );
		}
		$prepared = HLZ_Shares::prepare_event( $eve_id );
		$rows     = HLZ_Shares::for_event( $eve_id );
		if ( is_wp_error( $prepared ) && ! self::links_ready( $event, $rows ) ) {
			wp_send_json_error( array( 'message' => $prepared->get_error_message() ) );
		}
		if ( ! self::links_ready( $event, $rows ) ) {
			$needs_passcode = false;
			foreach ( $rows as $row ) {
				if ( in_array( (string) ( $row->share_origin ?? '' ), array( 'needs_passcode', 'needs_passcode_internal' ), true ) ) {
					$needs_passcode = true;
				}
			}
			wp_send_json_error(
				array(
					'message' => $needs_passcode
						? 'Enter the existing Zoom passcode before sending to the class.'
						: 'Each day of this class needs a share link before sending.',
				)
			);
		}
		$people = HLZ_Recipients::for_event( $event );
		if ( is_wp_error( $people ) ) {
			wp_send_json_error( array( 'message' => $people->get_error_message() ) );
		}
		$queue = HLZ_Mailer::recipients_to_mail( $eve_id, $people, $failures );
		set_transient(
			self::send_queue_key( $eve_id ),
			array(
				'emails'  => array_values( $queue ),
				'note'    => $note,
				'sent'    => 0,
				'failed'  => 0,
				'index'   => 0,
			),
			30 * MINUTE_IN_SECONDS
		);
		if ( empty( $queue ) ) {
			wp_send_json_success(
				array(
					'total'   => 0,
					'message' => $failures ? 'No failed addresses to resend.' : 'No one left to email.',
				)
			);
		}
		wp_send_json_success(
			array(
				'total'  => count( $queue ),
				'sent'   => 0,
				'failed' => 0,
			)
		);
	}

	private static function ajax_send_step( int $eve_id ): void {
		$event = HLZ_Bridge::get_event( $eve_id );
		$key   = self::send_queue_key( $eve_id );
		$queue = get_transient( $key );
		if ( ! $event || ! is_array( $queue ) || empty( $queue['emails'] ) || ! is_array( $queue['emails'] ) ) {
			wp_send_json_error( array( 'message' => 'The send list expired. Reload the page and try again.' ) );
		}
		$template = HLZ_Mailer::template_for_event( $event );
		if ( ! $template ) {
			wp_send_json_error( array( 'message' => 'Choose an email template for this class before sending.' ) );
		}
		$index  = (int) ( $queue['index'] ?? 0 );
		$emails = $queue['emails'];
		$total  = count( $emails );
		if ( $index >= $total ) {
			delete_transient( $key );
			wp_send_json_success(
				array(
					'done'   => true,
					'total'  => $total,
					'sent'   => (int) ( $queue['sent'] ?? 0 ),
					'failed' => (int) ( $queue['failed'] ?? 0 ),
					'email'  => '',
				)
			);
		}
		$email = (string) $emails[ $index ];
		$rows  = HLZ_Shares::for_event( $eve_id );
		$ok    = HLZ_Mailer::send_one( $event, $template, $rows, (string) ( $queue['note'] ?? '' ), $email );
		if ( $ok ) {
			$queue['sent'] = (int) $queue['sent'] + 1;
		} else {
			$queue['failed'] = (int) $queue['failed'] + 1;
		}
		$queue['index'] = $index + 1;
		$done = $queue['index'] >= $total;
		if ( $done ) {
			if ( (int) $queue['sent'] > 0 ) {
				HLZ_Shares::mark_sent( $eve_id, HLZ_Templates::share_days( $template ) );
			}
			$sent   = (int) $queue['sent'];
			$failed = (int) $queue['failed'];
			self::flash(
				sprintf( 'Sent %1$d, failed %2$d.', $sent, $failed ),
				$sent === 0 && $failed > 0
			);
			delete_transient( $key );
		} else {
			set_transient( $key, $queue, 30 * MINUTE_IN_SECONDS );
		}
		wp_send_json_success(
			array(
				'done'   => $done,
				'total'  => $total,
				'sent'   => (int) $queue['sent'],
				'failed' => (int) $queue['failed'],
				'email'  => $email,
			)
		);
	}

	private static function send_queue_key( int $eve_id ): string {
		return 'hlz_send_queue_' . get_current_user_id() . '_' . $eve_id;
	}

	private static function note_for_send( int $eve_id ): string {
		if ( isset( $_POST['hlz_note'] ) ) {
			$note = self::note_from_post();
			HLZ_Mailer::remember_note( $eve_id, $note );
			return $note;
		}
		return HLZ_Mailer::remembered_note( $eve_id );
	}

	private static function note_from_post(): string {
		$note = sanitize_textarea_field( wp_unslash( $_POST['hlz_note'] ?? '' ) );
		if ( strlen( $note ) > 2000 ) {
			$note = substr( $note, 0, 2000 );
		}
		return $note;
	}

	private static function extend_default_days( object $row, ?array $event ): int {
		$stored = (int) ( $row->share_days ?? 0 );
		if ( $stored > 0 ) {
			return HLZ_Templates::normalize_days( $stored );
		}
		if ( is_array( $event ) ) {
			return HLZ_Templates::share_days_for_event( $event );
		}
		return 30;
	}

	private static function days_from_request(): int {
		$days = absint( $_REQUEST['days'] ?? 30 );
		if ( ! in_array( $days, array( 30, 90, 120, 180, 365 ), true ) ) {
			return 30;
		}
		return $days;
	}

	/**
	 * @return 'shared'|'past'
	 */
	private static function tab_from_request(): string {
		$tab = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : 'past';
		return $tab === 'shared' ? 'shared' : 'past';
	}

	private static function list_per_page(): int {
		return 25;
	}

	private static function list_page_from_request(): int {
		return max( 1, absint( $_GET['paged'] ?? 1 ) );
	}

	/**
	 * @param array<int,mixed> $items
	 * @return array{rows:array<int,mixed>,page:int}
	 */
	private static function page_slice( array $items, int $page, int $total ): array {
		$per  = self::list_per_page();
		$max  = max( 1, (int) ceil( max( 0, $total ) / $per ) );
		$page = min( $page, $max );
		$off  = ( $page - 1 ) * $per;
		return array(
			'rows' => array_slice( $items, $off, $per ),
			'page' => $page,
		);
	}

	/**
	 * @param array<string,scalar> $query
	 */
	private static function render_list_pagination( int $total, int $current, array $query ): void {
		$per = self::list_per_page();
		echo '<div class="hlz-tablenav">';
		echo '<span class="hlz-muted">Showing ' . esc_html( (string) $total ) . ' ' . esc_html( $total === 1 ? 'item' : 'items' ) . '.</span>';
		if ( $total > $per ) {
			$pages = (int) ceil( $total / $per );
			$base  = add_query_arg(
				array_merge(
					array(
						'page' => 'hostlinks-zoom',
					),
					$query
				),
				admin_url( 'admin.php' )
			);
			$links = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%', $base ),
					'format'    => '',
					'total'     => $pages,
					'current'   => min( $current, $pages ),
					'type'      => 'plain',
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				)
			);
			if ( is_string( $links ) && $links !== '' ) {
				echo '<span class="pagination-links">' . wp_kses_post( $links ) . '</span>';
			}
		}
		echo '</div>';
	}

	public static function render_screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		HLZ_Templates::seed_missing();
		$eve_id = absint( $_GET['eve_id'] ?? 0 );
		if ( $eve_id > 0 ) {
			self::render_preview( $eve_id );
			return;
		}
		self::render_recordings();
	}

	private static function page_open( string $title ): void {
		echo '<div class="wrap hlz-wrap">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
	}

	private static function page_close(): void {
		echo '</div>';
	}

	private static function render_flash(): void {
		$flash = get_transient( self::flash_key() );
		if ( ! is_array( $flash ) || empty( $flash['text'] ) ) {
			return;
		}
		delete_transient( self::flash_key() );
		$class = ! empty( $flash['error'] ) ? 'notice notice-error' : 'notice notice-success';
		echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( (string) $flash['text'] ) . '</p></div>';
	}

	private static function flash( string $text, bool $error ): void {
		set_transient(
			self::flash_key(),
			array(
				'text'  => $text,
				'error' => $error,
			),
			60
		);
	}

	private static function flash_key(): string {
		return 'hlz_flash_' . get_current_user_id();
	}

	private static function redirect_list( int $days, string $text, bool $error = false, string $tab = '' ): void {
		self::flash( $text, $error );
		if ( $tab !== 'shared' && $tab !== 'past' ) {
			$tab = self::tab_from_request();
		}
		$args = array(
			'page' => 'hostlinks-zoom',
			'tab'  => $tab,
		);
		if ( $tab === 'past' ) {
			$args['days'] = $days;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function redirect_preview( int $eve_id, string $text, bool $error = false ): void {
		self::flash( $text, $error );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'hostlinks-zoom',
					'eve_id' => $eve_id,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private static function redirect_settings( string $text, bool $error = false ): void {
		self::flash( $text, $error );
		wp_safe_redirect( admin_url( 'admin.php?page=hostlinks-zoom-settings' ) );
		exit;
	}

	private static function redirect_template( string $slug, string $text, bool $error = false ): void {
		self::flash( $text, $error );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'hostlinks-zoom-templates',
					'template' => $slug,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}

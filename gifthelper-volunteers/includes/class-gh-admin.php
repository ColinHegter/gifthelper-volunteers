<?php
/**
 * wp-admin screens: volunteer list, roster overview, settings, Excel export, delete.
 */

defined( 'ABSPATH' ) || exit;

class GH_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_gh_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_gh_export_schedule', array( __CLASS__, 'export_schedule' ) );
		add_action( 'admin_post_gh_roster_pdf', array( __CLASS__, 'roster_pdf' ) );
		add_action( 'admin_post_gh_delete', array( __CLASS__, 'delete_one' ) );
		add_action( 'admin_post_gh_delete_all', array( __CLASS__, 'delete_all' ) );
	}

	public static function menu() {
		add_menu_page( 'Gift-wrapping volunteers', 'Volunteers', GH_Config::CAP, 'gh-volunteers', array( __CLASS__, 'page_list' ), 'dashicons-groups', 26 );
		add_submenu_page( 'gh-volunteers', 'Gift-wrapping volunteers', 'All volunteers', GH_Config::CAP, 'gh-volunteers', array( __CLASS__, 'page_list' ) );
		add_submenu_page( 'gh-volunteers', 'Roster overview', 'Roster overview', GH_Config::CAP, 'gh-roster', array( __CLASS__, 'page_roster' ) );
		add_submenu_page( 'gh-volunteers', 'Volunteer settings', 'Settings', 'manage_options', 'gh-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		if ( false !== strpos( $hook, 'gh-' ) ) {
			wp_enqueue_style( 'gh-admin', GH_URL . 'assets/admin.css', array(), GH_VERSION );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	/** @return array All volunteer rows (oldest first), active and inactive, with shifts/dates split into arrays. */
	public static function all( $search = '', $date = '', $shift = '' ) {
		return GH_Data::query( array( 'search' => $search, 'date' => $date, 'shift' => $shift, 'status' => 'all' ) );
	}

	private static function action_url( $action, $extra = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $extra ), admin_url( 'admin-post.php' ) ), $action );
	}

	private static function guard( $action, $cap = null ) {
		if ( ! current_user_can( $cap ? $cap : GH_Config::CAP ) ) {
			wp_die( 'You do not have permission to do this.', 403 );
		}
		check_admin_referer( $action );
	}

	/* ------------------------------------------------------------------ */
	/* Screens                                                             */
	/* ------------------------------------------------------------------ */

	public static function page_list() {
		// phpcs:disable WordPress.Security.NonceVerification
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$date   = isset( $_GET['gh_date'] ) && in_array( $_GET['gh_date'], GH_Config::dates(), true ) ? $_GET['gh_date'] : '';
		$shift  = isset( $_GET['gh_shift'] ) && array_key_exists( $_GET['gh_shift'], GH_Config::shifts() ) ? $_GET['gh_shift'] : '';
		$notice = isset( $_GET['gh_msg'] ) ? sanitize_key( $_GET['gh_msg'] ) : '';
		// phpcs:enable
		$rows  = self::all( $search, $date, $shift );
		$total  = count( self::all() );
		$counts = GH_Data::counts();
		?>
		<div class="wrap gh-admin">
			<h1 class="wp-heading-inline">Gift-wrapping volunteers</h1>
			<a class="page-title-action gh-excel" href="<?php echo esc_url( self::action_url( 'gh_export' ) ); ?>">Download Excel</a>
			<hr class="wp-header-end">
			<p>Edit volunteers, deactivate them, confirm shifts and send confirmation emails in the coordinator area. Coordinator page (for Rotary members without WordPress experience): <a href="<?php echo esc_url( GH_Coordinators::url() ); ?>" target="_blank"><?php echo esc_html( GH_Coordinators::url() ); ?></a>. Give them a login with the <strong>Volunteer Coordinator</strong> role.</p>

			<?php if ( 'deleted' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p>Volunteer deleted.</p></div>
			<?php elseif ( 'deleted_all' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p>All volunteer records have been deleted.</p></div>
			<?php endif; ?>

			<p class="gh-count"><strong><?php echo (int) $total; ?></strong> volunteer<?php echo 1 === $total ? '' : 's'; ?> registered (<?php echo (int) $counts['active']; ?> active, <?php echo (int) $counts['inactive']; ?> inactive, <?php echo (int) $counts['confirmed']; ?> confirmed)<?php echo ( $search || $date || $shift ) ? ' · showing <strong>' . count( $rows ) . '</strong> matching your filter' : ''; ?>.</p>

			<form method="get" class="gh-filters">
				<input type="hidden" name="page" value="gh-volunteers">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Name, email or phone">
				<select name="gh_date">
					<option value="">All dates</option>
					<?php foreach ( GH_Config::dates() as $d ) : ?>
						<option value="<?php echo esc_attr( $d ); ?>" <?php selected( $date, $d ); ?>><?php echo esc_html( GH_Config::date_label( $d ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="gh_shift">
					<option value="">All shifts</option>
					<?php foreach ( GH_Config::shifts() as $k => $s ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $shift, $k ); ?>><?php echo esc_html( $s['label'] . ' ' . $s['time'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button">Filter</button>
				<?php if ( $search || $date || $shift ) : ?>
					<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=gh-volunteers' ) ); ?>">Clear</a>
				<?php endif; ?>
			</form>

			<table class="widefat striped gh-table">
				<thead><tr>
					<th>Registered</th><th>Name</th><th>Status</th><th>Age</th><th>Gender</th><th>Contact</th><th>Shifts</th><th>Dates</th><th>Notes</th><th></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="10">No volunteers yet.</td></tr>
				<?php endif; ?>
				<?php foreach ( array_reverse( $rows ) as $r ) : ?>
					<tr<?php echo 'inactive' === $r['status'] ? ' class="gh-inactive"' : ''; ?>>
						<td><?php echo esc_html( mysql2date( 'j M Y H:i', $r['created_at'] ) ); ?><?php echo $r['updated_at'] ? '<br><small>updated ' . esc_html( mysql2date( 'j M', $r['updated_at'] ) ) . '</small>' : ''; ?></td>
						<td><strong><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></strong><br><a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'edit', 'id' => $r['id'] ) ) ); ?>">Edit</a></td>
						<td><?php echo 'inactive' === $r['status'] ? '<strong>Inactive</strong>' : 'Active'; ?><br><small><?php echo esc_html( GH_Data::state_label( $r['confirm_state'] ) ); ?></small><?php echo $r['review_flag'] ? '<br><small class="gh-warn">Needs review</small>' : ''; ?></td>
						<td><?php echo esc_html( GH_Config::label( 'ages', $r['age_group'] ) ); ?><?php echo $r['guardian_ack'] ? '<br><small>Guardian agreed</small>' : ''; ?></td>
						<td><?php echo esc_html( GH_Config::label( 'genders', $r['gender'] ) ); ?></td>
						<td><a href="mailto:<?php echo esc_attr( $r['email'] ); ?>"><?php echo esc_html( $r['email'] ); ?></a><br><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $r['phone'] ) ); ?>"><?php echo esc_html( $r['phone'] ); ?></a>
							<?php echo $r['email_sent'] ? '' : '<br><small class="gh-warn">Thank-you email not sent</small>'; ?></td>
						<td><?php echo esc_html( implode( ', ', array_map( function ( $k ) { return GH_Config::shift_label( $k, false ); }, $r['shifts_a'] ) ) ); ?></td>
						<td class="gh-dates"><?php echo esc_html( implode( ', ', array_map( 'GH_Config::date_label', $r['dates_a'] ) ) ); ?></td>
						<td><?php echo esc_html( (string) $r['notes'] ); ?></td>
						<td><a class="gh-del" href="<?php echo esc_url( self::action_url( 'gh_delete', array( 'id' => $r['id'] ) ) ); ?>" onclick="return confirm('Delete <?php echo esc_js( $r['first_name'] . ' ' . $r['last_name'] ); ?>? This cannot be undone.');">Delete</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/** Date × shift grid of which active volunteers are available. */
	public static function roster() {
		$grid = array();
		foreach ( GH_Data::schedule() as $d => $cells ) {
			foreach ( $cells as $s => $c ) {
				$grid[ $d ][ $s ] = array_map(
					function ( $r ) {
						return $r['first_name'] . ' ' . $r['last_name'];
					},
					array_merge( $c['confirmed'], $c['available'] )
				);
			}
		}
		return $grid;
	}

	public static function page_roster() {
		$grid = self::roster();
		?>
		<div class="wrap gh-admin">
			<h1 class="wp-heading-inline">Roster overview</h1>
			<a class="page-title-action gh-excel" href="<?php echo esc_url( self::action_url( 'gh_export' ) ); ?>">Download Excel</a>
			<hr class="wp-header-end">
			<p>Who has said they are available for each date and shift (active volunteers only; confirmed volunteers are included). For the confirmed schedule, use the <a href="<?php echo esc_url( GH_Coordinators::url( array( 'view' => 'schedule' ) ) ); ?>">coordinator area</a>. Each volunteer picks dates and shifts separately, so check their notes before rostering. Cells with fewer than 2 people are highlighted.</p>
			<table class="widefat gh-roster">
				<thead><tr><th>Date</th>
					<?php foreach ( GH_Config::shifts() as $s ) : ?>
						<th><?php echo esc_html( $s['label'] ); ?><br><small><?php echo esc_html( $s['time'] ); ?></small></th>
					<?php endforeach; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $grid as $d => $shifts ) : ?>
					<tr><th scope="row"><?php echo esc_html( GH_Config::date_label( $d ) ); ?></th>
						<?php foreach ( $shifts as $names ) : ?>
							<td class="<?php echo count( $names ) < 2 ? 'gh-low' : 'gh-ok'; ?>">
								<span class="gh-num"><?php echo count( $names ); ?></span>
								<?php if ( $names ) : ?><div class="gh-names"><?php echo esc_html( implode( ', ', $names ) ); ?></div><?php endif; ?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	public static function register_settings() {
		register_setting(
			'gh_settings_group',
			'gh_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = GH_Config::defaults();
		return array(
			'from_email'   => is_email( $in['from_email'] ?? '' ) ? sanitize_email( $in['from_email'] ) : $d['from_email'],
			'from_name'    => sanitize_text_field( $in['from_name'] ?? '' ) ?: $d['from_name'],
			'notify_email' => sanitize_email( $in['notify_email'] ?? '' ),
			'venue'        => sanitize_text_field( $in['venue'] ?? '' ) ?: $d['venue'],
			'form_open'    => empty( $in['form_open'] ) ? 0 : 1,
			'page_id'      => absint( $in['page_id'] ?? 0 ),
		) + self::sanitize_contact( $in );
	}

	/** Coordinator contact details shown in confirmation emails. */
	public static function sanitize_contact( $in ) {
		return array(
			'contact_name'  => mb_substr( sanitize_text_field( $in['contact_name'] ?? '' ), 0, 100 ),
			'contact_phone' => mb_substr( sanitize_text_field( $in['contact_phone'] ?? '' ), 0, 40 ),
			'contact_email' => is_email( $in['contact_email'] ?? '' ) ? sanitize_email( $in['contact_email'] ) : '',
			'target'        => max( 1, min( 50, absint( $in['target'] ?? 4 ) ) ),
		);
	}

	public static function page_settings() {
		$o = array_merge( GH_Config::defaults(), (array) get_option( 'gh_settings', array() ) );
		?>
		<div class="wrap gh-admin">
			<h1>Volunteer settings</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'gh_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Sign-ups</th><td><label><input type="checkbox" name="gh_settings[form_open]" value="1" <?php checked( $o['form_open'] ); ?>> Accept new volunteer sign-ups</label>
						<p class="description">Untick to close the form; the page then shows a friendly "sign-ups are closed" message.</p></td></tr>
					<tr><th scope="row"><label for="gh-page">Sign-up page</label></th><td>
						<?php wp_dropdown_pages( array( 'name' => 'gh_settings[page_id]', 'id' => 'gh-page', 'selected' => (int) $o['page_id'], 'show_option_none' => '— None —', 'option_none_value' => 0 ) ); ?>
						<p class="description">This page is shown as a stand-alone festive page (the theme's header, footer and styles are not used). To make it the home page of gifthelper.co.za go to Settings → Reading → "A static page" and choose it as the Homepage.</p></td></tr>
					<tr><th scope="row"><label for="gh-venue">Venue name</label></th><td><input id="gh-venue" class="regular-text" name="gh_settings[venue]" value="<?php echo esc_attr( $o['venue'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-from">Send emails from</label></th><td><input id="gh-from" type="email" class="regular-text" name="gh_settings[from_email]" value="<?php echo esc_attr( $o['from_email'] ); ?>">
						<p class="description">Create this mailbox in cPanel → Email Accounts first, and send through it with an SMTP plugin (see the setup guide).</p></td></tr>
					<tr><th scope="row"><label for="gh-fromname">Sender name</label></th><td><input id="gh-fromname" class="regular-text" name="gh_settings[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-notify">Coordinator email</label></th><td><input id="gh-notify" type="email" class="regular-text" name="gh_settings[notify_email]" value="<?php echo esc_attr( $o['notify_email'] ); ?>">
						<p class="description">Gets a short email for every new volunteer. Volunteers' replies to their thank-you email also go here. Leave blank to turn off.</p></td></tr>
					<tr><th scope="row"><label for="gh-target">Volunteers needed per shift</label></th><td><input id="gh-target" type="number" min="1" max="50" class="small-text" name="gh_settings[target]" value="<?php echo esc_attr( (int) $o['target'] ); ?>">
						<p class="description">Shifts with fewer available volunteers than this are listed as "still needed" on the sign-up page and in the promotion messages.</p></td></tr>
					<tr><th scope="row" colspan="2"><h2 style="margin:0">Contact person in confirmation emails</h2><p class="description" style="font-weight:400">Coordinators can also change these in the coordinator area. Confirmation emails can't be sent until a name and a phone number or email are filled in.</p></th></tr>
					<tr><th scope="row"><label for="gh-cname">Coordinator name</label></th><td><input id="gh-cname" class="regular-text" name="gh_settings[contact_name]" value="<?php echo esc_attr( $o['contact_name'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-cphone">Coordinator phone</label></th><td><input id="gh-cphone" class="regular-text" name="gh_settings[contact_phone]" value="<?php echo esc_attr( $o['contact_phone'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-cemail">Coordinator email</label></th><td><input id="gh-cemail" type="email" class="regular-text" name="gh_settings[contact_email]" value="<?php echo esc_attr( $o['contact_email'] ); ?>">
						<p class="description">Volunteers' replies to the confirmation email go here. If blank, the coordinator email above is used.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2>Delete all volunteer records</h2>
			<p>Under POPIA, personal information should not be kept longer than needed. Once the project is over, download the Excel file if you need it, then delete the records here. This cannot be undone.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Delete ALL volunteer records permanently?');">
				<input type="hidden" name="action" value="gh_delete_all">
				<?php wp_nonce_field( 'gh_delete_all' ); ?>
				<label>Type <code>DELETE</code> to confirm: <input name="gh_confirm" autocomplete="off"></label>
				<button class="button button-link-delete">Delete all records</button>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Actions                                                             */
	/* ------------------------------------------------------------------ */

	public static function delete_one() {
		self::guard( 'gh_delete' );
		global $wpdb;
		$wpdb->delete( GH_Install::table(), array( 'id' => absint( $_GET['id'] ?? 0 ) ), array( '%d' ) ); // phpcs:ignore
		wp_safe_redirect( admin_url( 'admin.php?page=gh-volunteers&gh_msg=deleted' ) );
		exit;
	}

	public static function delete_all() {
		self::guard( 'gh_delete_all', 'manage_options' );
		if ( 'DELETE' !== trim( (string) wp_unslash( $_POST['gh_confirm'] ?? '' ) ) ) { // phpcs:ignore
			wp_die( 'Nothing was deleted. Type DELETE in the box to confirm.', 'Not confirmed', array( 'back_link' => true ) );
		}
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . GH_Install::table() ); // phpcs:ignore
		wp_safe_redirect( admin_url( 'admin.php?page=gh-volunteers&gh_msg=deleted_all' ) );
		exit;
	}

	/** Builds the two export sheets. Public so it can be tested. */
	public static function export_sheets( array $rows, array $grid ) {
		$dates  = GH_Config::dates();
		$shifts = GH_Config::shifts();

		$head = array( 'ID', 'Registered', 'First name', 'Last name', 'Age group', 'Gender', 'Email', 'Phone', 'Shifts' );
		foreach ( $shifts as $s ) {
			$head[] = $s['label'] . ' ' . $s['time'];
		}
		$head[] = 'Dates';
		foreach ( $dates as $d ) {
			$head[] = GH_Config::date_label( $d );
		}
		$head = array_merge( $head, array( 'No. of dates', 'Notes', 'Guardian agreed (under 18)', 'Agreed to volunteer freely', 'Agreed to privacy terms', 'Thank-you email sent', 'Last updated', 'Status', 'Confirmed', 'Confirmed shifts', 'Confirmation email', 'Needs review', 'Coordinator notes' ) );

		$vol = array( $head );
		foreach ( $rows as $r ) {
			$line = array(
				(int) $r['id'],
				$r['created_at'],
				$r['first_name'],
				$r['last_name'],
				GH_Config::label( 'ages', $r['age_group'] ),
				GH_Config::label( 'genders', $r['gender'] ),
				$r['email'],
				$r['phone'],
				implode( ', ', array_map( function ( $k ) { return GH_Config::shift_label( $k, false ); }, $r['shifts_a'] ) ),
			);
			foreach ( array_keys( $shifts ) as $k ) {
				$line[] = in_array( $k, $r['shifts_a'], true ) ? 'Yes' : '';
			}
			$line[] = implode( ', ', array_map( 'GH_Config::date_label', $r['dates_a'] ) );
			foreach ( $dates as $d ) {
				$line[] = in_array( $d, $r['dates_a'], true ) ? 'Yes' : '';
			}
			$line[] = count( $r['dates_a'] );
			$line[] = (string) $r['notes'];
			$line[] = 'under18' === $r['age_group'] ? ( $r['guardian_ack'] ? 'Yes' : 'No' ) : 'n/a';
			$line[] = $r['volunteer_ack'] ? 'Yes' : 'No';
			$line[] = $r['privacy_ack'] ? 'Yes' : 'No';
			$line[] = $r['email_sent'] ? 'Yes' : 'No';
			$line[] = (string) $r['updated_at'];
			$line[] = 'inactive' === $r['status'] ? 'Inactive' : 'Active';
			$line[] = 'not_confirmed' === $r['confirm_state'] ? 'No' : 'Yes';
			$line[] = implode( '; ', array_map( 'GH_Config::slot_label', $r['confirmed'] ? $r['slots_a'] : array() ) );
			$line[] = in_array( $r['confirm_state'], array( 'sent', 'changed' ), true ) ? 'Sent ' . $r['confirm_sent_at'] . ( 'changed' === $r['confirm_state'] ? ' (shifts changed since)' : '' ) : 'Not sent';
			$line[] = $r['review_flag'] ? 'Yes' : '';
			$line[] = (string) ( $r['coord_notes'] ?? '' );
			$vol[]  = $line;
		}
		$widths = array_merge( array( 6, 18, 14, 16, 15, 14, 30, 16, 30 ), array_fill( 0, count( $shifts ), 13 ), array( 40 ), array_fill( 0, count( $dates ), 11 ), array( 9, 40, 14, 14, 14, 12, 18, 10, 10, 60, 30, 12, 40 ) );

		$ros = array( array( 'Date' ) );
		foreach ( $shifts as $s ) {
			$ros[0][] = $s['label'] . ' ' . $s['time'] . ' – count';
			$ros[0][] = $s['label'] . ' – available volunteers';
		}
		foreach ( $grid as $d => $cells ) {
			$line = array( GH_Config::date_label( $d, true ) );
			foreach ( $cells as $names ) {
				$line[] = count( $names );
				$line[] = implode( ', ', $names );
			}
			$ros[] = $line;
		}
		$ros_w = array( 28 );
		foreach ( $shifts as $s ) {
			$ros_w[] = 12;
			$ros_w[] = 45;
		}

		return array(
			array( 'Volunteers', $vol, $widths ),
			array( 'Roster overview', $ros, $ros_w ),
			self::schedule_sheet( GH_Data::schedule() ),
		);
	}

	/** One row per date and shift: who is confirmed, and who else is available. */
	public static function schedule_sheet( array $schedule ) {
		$person = function ( $r ) {
			return trim( $r['first_name'] . ' ' . $r['last_name'] ) . ' (' . $r['phone'] . ')';
		};
		$rows = array( array( 'Date', 'Shift', 'Time', 'No. confirmed', 'Confirmed volunteers', 'Available, not yet confirmed' ) );
		foreach ( $schedule as $d => $cells ) {
			foreach ( $cells as $s => $c ) {
				$sh     = GH_Config::shifts()[ $s ];
				$rows[] = array(
					GH_Config::date_label( $d, true ),
					$sh['label'],
					$sh['time'],
					count( $c['confirmed'] ),
					implode( "\n", array_map( $person, $c['confirmed'] ) ),
					implode( "\n", array_map( $person, $c['available'] ) ),
				);
			}
		}
		return array( 'Schedule', $rows, array( 28, 16, 13, 13, 70, 70 ) );
	}

	/** Schedule only – handy for sharing the roster without everyone's full details. */
	public static function export_schedule() {
		self::guard( 'gh_export_schedule' );
		$sheet = self::schedule_sheet( GH_Data::schedule() );
		self::send_sheets( array( $sheet ), 'gifthelper-schedule-' . current_time( 'Y-m-d-Hi' ) );
	}

	/** Downloads the one-page A4 roster (names only). */
	public static function roster_pdf() {
		self::guard( 'gh_roster_pdf' );
		$confirmed = ! empty( $_GET['confirmed'] ); // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		$pdf       = GH_Roster_PDF::build( GH_Roster_PDF::names( GH_Data::schedule(), $confirmed ), GH_Config::get( 'venue' ), $confirmed );
		$now       = new DateTimeImmutable( 'now', new DateTimeZone( 'Africa/Johannesburg' ) );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="GiftHelper_A4_Roster_' . ( $confirmed ? 'Confirmed_' : '' ) . $now->format( 'Y-m-d-Hi' ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput -- binary PDF.
		exit;
	}

	public static function export() {
		self::guard( 'gh_export' );
		self::send_sheets( self::export_sheets( self::all(), self::roster() ), 'gifthelper-volunteers-' . current_time( 'Y-m-d-Hi' ) );
	}

	/** Streams sheets as .xlsx (or the first sheet as CSV if ZipArchive is missing). */
	private static function send_sheets( array $sheets, $name ) {
		nocache_headers();

		if ( GH_XLSX::available() ) {
			$x = new GH_XLSX();
			foreach ( $sheets as $s ) {
				$x->add_sheet( $s[0], $s[1], $s[2] );
			}
			$tmp = wp_tempnam( $name );
			if ( $tmp && $x->save( $tmp ) ) {
				header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
				header( 'Content-Disposition: attachment; filename="' . $name . '.xlsx"' );
				header( 'Content-Length: ' . filesize( $tmp ) );
				readfile( $tmp ); // phpcs:ignore
				@unlink( $tmp ); // phpcs:ignore
				exit;
			}
		}

		// Fallback when the server has no ZipArchive: CSV, which Excel also opens.
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		foreach ( $sheets[0][1] as $row ) {
			fputcsv(
				$out,
				array_map(
					function ( $v ) {
						$v = (string) $v;
						return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // Block spreadsheet formula injection.
					},
					$row
				)
			);
		}
		fclose( $out );
		exit;
	}
}

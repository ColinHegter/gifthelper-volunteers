<?php
/**
 * wp-admin: site-wide settings (administrators only), and the Excel and PDF downloads
 * used by the coordinator area. Day-to-day work happens in the coordinator area, not here.
 */

defined( 'ABSPATH' ) || exit;

class GH_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_gh_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_gh_roster_pdf', array( __CLASS__, 'roster_pdf' ) );
	}

	public static function menu() {
		add_menu_page( 'Gift Helper', 'Gift Helper', 'manage_options', 'gh-settings', array( __CLASS__, 'page_settings' ), 'dashicons-groups', 26 );
	}

	public static function register_settings() {
		register_setting( 'gh_settings_group', 'gh_settings', array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ) ) );
	}

	public static function sanitize_settings( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = GH_Config::defaults();
		$old = get_option( 'gh_settings', array() );
		return array_merge(
			is_array( $old ) ? $old : array(),
			array(
				'from_email'  => is_email( $in['from_email'] ?? '' ) ? sanitize_email( $in['from_email'] ) : $d['from_email'],
				'from_name'   => sanitize_text_field( $in['from_name'] ?? '' ) ?: $d['from_name'],
				'admin_email' => is_email( $in['admin_email'] ?? '' ) ? sanitize_email( $in['admin_email'] ) : $d['admin_email'],
				'form_open'   => empty( $in['form_open'] ) ? 0 : 1,
				'home_title'  => mb_substr( sanitize_text_field( $in['home_title'] ?? '' ), 0, 80 ) ?: $d['home_title'],
				'home_intro'  => mb_substr( sanitize_textarea_field( $in['home_intro'] ?? '' ), 0, 2000 ),
				'guide_url'   => esc_url_raw( $in['guide_url'] ?? '' ),
			)
		);
	}

	public static function page_settings() {
		$o = array_merge( GH_Config::defaults(), (array) get_option( 'gh_settings', array() ) );
		?>
		<div class="wrap">
			<h1>Gift Helper settings</h1>
			<p>Events, volunteers and approvals are managed in the <a href="<?php echo esc_url( GH_Coordinators::url() ); ?>"><strong>coordinator area</strong></a> (the District tab is for district admins). To give someone district access, give their user the <strong>District Gift Helper Admin</strong> role.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'gh_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Sign-ups</th><td><label><input type="checkbox" name="gh_settings[form_open]" value="1" <?php checked( $o['form_open'] ); ?>> Accept volunteer sign-ups on all event pages</label>
						<p class="description">Untick only to pause the whole site. Coordinators can pause their own event in the coordinator area.</p></td></tr>
					<tr><th scope="row"><label for="gh-admin-email">District admin email</label></th><td><input id="gh-admin-email" type="email" class="regular-text" name="gh_settings[admin_email]" value="<?php echo esc_attr( $o['admin_email'] ); ?>">
						<p class="description">Gets an email for every new event request. Replies to approval emails also go here.</p></td></tr>
					<tr><th scope="row"><label for="gh-from">Send emails from</label></th><td><input id="gh-from" type="email" class="regular-text" name="gh_settings[from_email]" value="<?php echo esc_attr( $o['from_email'] ); ?>">
						<p class="description">This mailbox must exist in cPanel and be used by the SMTP plugin. Emails to volunteers show the club's name as sender and replies go to the event's contact person.</p></td></tr>
					<tr><th scope="row"><label for="gh-fromname">Sender name for District emails</label></th><td><input id="gh-fromname" class="regular-text" name="gh_settings[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-home-title">Home page heading</label></th><td><input id="gh-home-title" class="regular-text" name="gh_settings[home_title]" value="<?php echo esc_attr( $o['home_title'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="gh-home-intro">Home page introduction</label></th><td><textarea id="gh-home-intro" class="large-text" rows="6" name="gh_settings[home_intro]"><?php echo esc_textarea( $o['home_intro'] ); ?></textarea>
						<p class="description">Leave a blank line between paragraphs.</p></td></tr>
					<tr><th scope="row"><label for="gh-guide">How-to guide link</label></th><td><input id="gh-guide" type="url" class="regular-text" name="gh_settings[guide_url]" value="<?php echo esc_attr( $o['guide_url'] ); ?>">
						<p class="description">Shown to coordinators and in approval emails.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Downloads (linked from the coordinator area)                        */
	/* ------------------------------------------------------------------ */

	private static function event_or_die( $action ) {
		check_admin_referer( $action );
		$e = GH_Events::get( absint( $_GET['event'] ?? 0 ) ); // phpcs:ignore
		if ( ! $e || ! GH_Events::can_manage( $e ) ) {
			wp_die( 'You do not have permission to do this.', 403 );
		}
		return $e;
	}

	public static function url( $action, array $e, array $extra = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action, 'event' => $e['id'] ), $extra ), admin_url( 'admin-post.php' ) ), $action );
	}

	public static function roster_pdf() {
		$e         = self::event_or_die( 'gh_roster_pdf' );
		$confirmed = ! empty( $_GET['confirmed'] ); // phpcs:ignore
		$pdf       = GH_Roster_PDF::build( $e, GH_Data::schedule( $e ), $confirmed );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . GH_Roster_PDF::filename( $e, $confirmed ) . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput -- binary PDF.
		exit;
	}

	/** Excel: Volunteers, Schedule (confirmed, with phone numbers) and Availability sheets. */
	public static function export() {
		$e     = self::event_or_die( 'gh_export' );
		if ( ! empty( $_GET['tshirts'] ) ) { // phpcs:ignore
			self::export_tshirts( $e, ! empty( $_GET['confirmed'] ) ); // phpcs:ignore
		}
		$only  = ! empty( $_GET['schedule'] ); // phpcs:ignore
		$rows  = GH_Data::query( $e, array( 'status' => 'all' ) );
		$grid  = GH_Data::schedule( $e );
		$qs    = GH_Form::question_list( $e );
		$label = function ( $sid ) use ( $e ) {
			return GH_Events::shift_label( $e, $sid, true, true );
		};

		$head = array( 'First name', 'Last name', 'Email', 'Phone', 'Age group' );
		if ( 'off' !== GH_Form::field_mode( $e, 'gender' ) ) {
			$head[] = 'Gender';
		}
		foreach ( $qs as $q ) {
			$head[] = $q['label'];
		}
		$head = array_merge( $head, array( 'Available for', 'Confirmed shifts', 'Confirmation', 'Helped', 'Badge', 'Status', 'Notes', 'Coordinator notes', 'Signed up' ) );
		$vols = array( $head );
		foreach ( $rows as $r ) {
			$line = array( $r['first_name'], $r['last_name'], $r['email'], $r['phone'], GH_Config::label( 'ages', $r['age_group'] ) );
			if ( 'off' !== GH_Form::field_mode( $e, 'gender' ) ) {
				$line[] = GH_Config::label( 'genders', $r['gender'] );
			}
			foreach ( $qs as $q ) {
				$line[] = isset( $r['answers'][ $q['key'] ] ) ? $r['answers'][ $q['key'] ] : '';
			}
			$vols[] = array_merge(
				$line,
				array(
					implode( "\n", array_map( $label, $r['avail_a'] ) ),
					implode( "\n", array_map( $label, $r['slots_a'] ) ),
					GH_Data::state_label( $r['confirm_state'] ),
					null === $r['attended'] ? '' : ( $r['attended'] ? 'Yes' : 'No' ),
					GH_Badges::visible( $r ) ? GH_Badges::name( $r['events_helped'] ) . ' (' . (int) $r['events_helped'] . ')' : '',
					'inactive' === $r['status'] ? 'Inactive' : 'Active',
					(string) $r['notes'],
					(string) $r['coord_notes'],
					(string) $r['created_at'],
				)
			);
		}

		$sched = array( array( 'Date', 'Role', 'Shift', 'Needed', 'Confirmed', 'Confirmed volunteers (phone)', 'Also available' ) );
		foreach ( $grid as $sid => $c ) {
			$s       = $e['shifts'][ $sid ];
			$sched[] = array(
				GH_Config::date_label( $s['day'], true ),
				$s['role'],
				trim( $s['label'] . ' ' . $s['time'] ),
				$s['needed'],
				count( $c['confirmed'] ),
				implode( "\n", array_map( function ( $r ) { return $r['first_name'] . ' ' . $r['last_name'] . ' (' . $r['phone'] . ')'; }, $c['confirmed'] ) ),
				implode( "\n", array_map( function ( $r ) { return $r['first_name'] . ' ' . $r['last_name']; }, $c['available'] ) ),
			);
		}
		$name   = preg_replace( '/[^a-z0-9]+/', '-', strtolower( $e['slug'] . '-' . $e['title'] ) ) . '-' . current_time( 'Y-m-d-Hi' );
		$sheets = $only ? array( array( 'Schedule', $sched, array( 26, 18, 22, 9, 11, 44, 40 ) ) ) : array(
			array( 'Volunteers', $vols, array() ),
			array( 'Schedule', $sched, array( 26, 18, 22, 9, 11, 44, 40 ) ),
		);
		self::send_sheets( $sheets, $name );
	}

	/** Excel: T-shirt totals (size by gender) and the distribution list. */
	private static function export_tshirts( array $e, $confirmed_only ) {
		$t    = GH_Data::tshirts( $e, $confirmed_only );
		$head = array_merge( array( 'Size' ), array_values( $t['genders'] ), count( $t['genders'] ) > 1 ? array( 'Total' ) : array() );
		$tot  = array( 'Size' => 'Total' );
		$x    = array( $head );
		$sum  = array_fill_keys( array_keys( $t['genders'] ), 0 );
		foreach ( $t['sizes'] as $size ) {
			$line = array( $size );
			$n    = 0;
			foreach ( $t['genders'] as $g => $label ) {
				$c        = isset( $t['grid'][ $size ][ $g ] ) ? $t['grid'][ $size ][ $g ] : 0;
				$line[]   = $c;
				$sum[ $g ] += $c;
				$n       += $c;
			}
			if ( count( $t['genders'] ) > 1 ) {
				$line[] = $n;
			}
			$x[] = $line;
		}
		$x[]  = array_merge( array( 'Total' ), array_values( $sum ), count( $t['genders'] ) > 1 ? array( array_sum( $sum ) ) : array() );
		$list = array( array( 'Last name', 'First name', 'Gender', 'Size', 'Confirmed', 'Phone', 'Received' ) );
		foreach ( $t['list'] as $r ) {
			$list[] = array( $r['last_name'], $r['first_name'], $r['gender'] ? GH_Config::label( 'genders', $r['gender'] ) : '', $r['tshirt'], $r['confirmed'] ? 'Yes' : 'No', $r['phone'], '' );
		}
		$name = preg_replace( '/[^a-z0-9]+/', '-', strtolower( $e['slug'] . '-tshirts' ) ) . '-' . current_time( 'Y-m-d-Hi' );
		self::send_sheets( array( array( 'T-shirt totals', $x, array() ), array( 'Distribution list', $list, array( 18, 16, 10, 12, 11, 16, 12 ) ) ), $name );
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

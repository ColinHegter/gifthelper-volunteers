<?php
/**
 * Public sign-up form on each event page: checks and saves a submission.
 *
 * The form has no nonce on purpose: page-caching plugins on shared hosting serve stale nonces
 * and real volunteers would be rejected. Spam is handled with a honeypot, a signed time stamp and a per-IP limit.
 */

defined( 'ABSPATH' ) || exit;

class GH_Form {

	/** @var array Field errors from the current POST. */
	public static $errors = array();
	/** @var array Submitted values to refill the form after an error. */
	public static $old = array();

	/* Template helpers ------------------------------------------------- */

	public static function val( $key ) {
		return isset( self::$old[ $key ] ) && ! is_array( self::$old[ $key ] ) ? self::$old[ $key ] : '';
	}

	public static function answer( $key ) {
		return isset( self::$old['answers'][ $key ] ) ? (string) self::$old['answers'][ $key ] : '';
	}

	public static function has( $key, $value = null ) {
		if ( ! isset( self::$old[ $key ] ) ) {
			return false;
		}
		if ( null === $value ) {
			return ! empty( self::$old[ $key ] );
		}
		return is_array( self::$old[ $key ] ) ? in_array( $value, self::$old[ $key ], true ) : self::$old[ $key ] === $value;
	}

	public static function error( $key ) {
		if ( empty( self::$errors[ $key ] ) ) {
			return '';
		}
		return '<p class="gh-error" id="gh-err-' . esc_attr( $key ) . '">' . esc_html( self::$errors[ $key ] ) . '</p>';
	}

	public static function invalid( $key ) {
		return empty( self::$errors[ $key ] ) ? '' : ' aria-invalid="true" aria-describedby="gh-err-' . esc_attr( $key ) . '"';
	}

	/** 'off' | 'optional' | 'required' for an optional field. */
	public static function field_mode( array $e, $key ) {
		return isset( $e['settings']['fields'][ $key ] ) ? $e['settings']['fields'][ $key ] : 'off';
	}

	/**
	 * Extra questions for this event (switched-on optional fields other than gender and notes, then the club's own questions).
	 *
	 * @return array[] key, label, type (select|text|textarea|yesno|choice), options, required, help.
	 */
	public static function question_list( array $e ) {
		$out = array();
		foreach ( GH_Config::optional_fields() as $k => $f ) {
			$mode = self::field_mode( $e, $k );
			if ( 'off' === $mode || in_array( $k, array( 'gender', 'notes' ), true ) ) {
				continue;
			}
			if ( 'tshirt' === $k ) {
				$f[2] = array_combine( self::tshirt_sizes( $e ), self::tshirt_sizes( $e ) );
			}
			$out[] = array( 'key' => $k, 'label' => $f[0], 'type' => $f[1], 'options' => $f[2], 'required' => 'required' === $mode, 'help' => $f[4] );
		}
		foreach ( (array) $e['settings']['custom'] as $c ) {
			$out[] = array(
				'key'      => $c['key'],
				'label'    => $c['label'],
				'type'     => $c['type'],
				'options'  => 'choice' === $c['type'] ? array_combine( $c['options'], $c['options'] ) : array(),
				'required' => ! empty( $c['required'] ),
				'help'     => '',
			);
		}
		return $out;
	}

	/** T-shirt sizes this event offers (all sizes if none were chosen). */
	public static function tshirt_sizes( array $e ) {
		$s = isset( $e['settings']['tshirt_sizes'] ) && is_array( $e['settings']['tshirt_sizes'] ) ? array_values( array_intersect( GH_Config::tshirt_sizes(), $e['settings']['tshirt_sizes'] ) ) : array();
		return $s ? $s : GH_Config::tshirt_sizes();
	}

	/** "Yes"/"No" answer options. */
	public static function yesno() {
		return array( 'Yes' => 'Yes', 'No' => 'No' );
	}

	/* ------------------------------------------------------------------ */
	/* Submission                                                          */
	/* ------------------------------------------------------------------ */

	/** Called by the router for a POST to an event page. */
	public static function handle_post( array $e ) {
		$result = self::process( $e, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( true === $result ) {
			wp_safe_redirect( add_query_arg( 'thanks', '1', $e['url'] ) . '#gh-signup' );
			exit;
		}
		self::$errors = $result['errors'];
		self::$old    = $result['old'];
	}

	/**
	 * @return true|array True on success, or array( 'errors' => [], 'old' => [] ).
	 */
	public static function process( array $e, array $in ) {
		$errors = array();

		if ( ! empty( $in['gh_website'] ) ) {
			return true; // Honeypot: bots fill the hidden field. Pretend success.
		}
		$ts  = isset( $in['gh_ts'] ) ? (int) $in['gh_ts'] : 0;
		$sig = isset( $in['gh_sig'] ) ? (string) $in['gh_sig'] : '';
		if ( ! hash_equals( wp_hash( 'gh-form-' . $ts ), $sig ) ) {
			$errors['form'] = 'Sorry, something went wrong. Please check your details and press the button again.';
		} elseif ( time() - $ts < 3 ) {
			return true; // Posted within 3 seconds of loading: a bot.
		}
		if ( ! $e['open'] ) {
			$errors['form'] = 'Volunteer sign-ups for this event are closed.';
		}
		$ip_key = 'gh_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore
		$tries  = (int) get_transient( $ip_key );
		if ( $tries >= 30 ) {
			$errors['form'] = 'Too many attempts from your connection. Please try again in an hour.';
		}
		set_transient( $ip_key, $tries + 1, HOUR_IN_SECONDS );

		$text   = function ( $k, $max ) use ( $in ) {
			return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( trim( sanitize_text_field( $in[ $k ] ) ), 0, $max ) : '';
		};
		$open   = array_keys( array_filter( $e['shifts'], function ( $s ) { return ! $s['past']; } ) );
		$chosen = isset( $in['shifts'] ) && is_array( $in['shifts'] ) ? array_map( 'intval', $in['shifts'] ) : array();
		$d      = array(
			'first_name'   => GH_Config::proper_name( $text( 'first_name', 100 ) ),
			'last_name'    => GH_Config::proper_surname( $text( 'last_name', 100 ) ),
			'age_group'    => $text( 'age_group', 20 ),
			'gender'       => 'off' === self::field_mode( $e, 'gender' ) ? '' : $text( 'gender', 20 ),
			'email'        => strtolower( sanitize_email( isset( $in['email'] ) ? (string) $in['email'] : '' ) ),
			'phone'        => $text( 'phone', 40 ),
			'notes'        => 'off' === self::field_mode( $e, 'notes' ) || ! isset( $in['notes'] ) ? '' : mb_substr( trim( sanitize_textarea_field( (string) $in['notes'] ) ), 0, 500 ),
			'shifts'       => array_values( array_intersect( $open, $chosen ) ),
			'answers'      => array(),
			'pref'         => $text( 'pref', 10 ),
			'volunteer_ack' => empty( $in['volunteer_ack'] ) ? 0 : 1,
			'privacy_ack'  => empty( $in['privacy_ack'] ) ? 0 : 1,
			'guardian_ack' => empty( $in['guardian_ack'] ) ? 0 : 1,
		);

		if ( '' === $d['first_name'] ) {
			$errors['first_name'] = 'Please enter your first name.';
		}
		if ( '' === $d['last_name'] ) {
			$errors['last_name'] = 'Please enter your last name.';
		}
		if ( ! array_key_exists( $d['age_group'], GH_Config::ages() ) ) {
			$errors['age_group'] = 'Please choose your age group.';
		} elseif ( 'under18' === $d['age_group'] && 'adults' === $e['settings']['minors'] ) {
			$errors['age_group'] = 'Sorry, this event needs volunteers aged 18 or over.';
		}
		$gmode = self::field_mode( $e, 'gender' );
		if ( 'off' !== $gmode && ( '' !== $d['gender'] || 'required' === $gmode ) && ! array_key_exists( $d['gender'], GH_Config::genders() ) ) {
			$errors['gender'] = 'Please choose an option.';
		}
		if ( 'required' === self::field_mode( $e, 'notes' ) && '' === $d['notes'] ) {
			$errors['notes'] = 'Please fill this in.';
		}
		if ( ! is_email( $d['email'] ) ) {
			$errors['email'] = 'Please enter a valid email address.';
		}
		if ( ! GH_Config::valid_phone( $d['phone'] ) ) {
			$errors['phone'] = 'Please enter a valid phone number, for example 082 123 4567.';
		}
		if ( ! $d['shifts'] ) {
			$errors['shifts'] = 'Please choose at least one ' . ( count( $e['shifts'] ) > 1 ? 'shift.' : 'time.' );
		} else {
			foreach ( $d['shifts'] as $i => $a ) {
				foreach ( array_slice( $d['shifts'], $i + 1 ) as $b ) {
					if ( GH_Events::clash( $e['shifts'][ $a ], $e['shifts'][ $b ] ) ) {
						$errors['shifts'] = 'Two of the shifts you chose overlap: ' . GH_Events::shift_label( $e, $a, true, true ) . ' and ' . GH_Events::shift_label( $e, $b, true, true ) . '. Please choose one of them.';
						break 2;
					}
				}
			}
		}
		foreach ( self::question_list( $e ) as $q ) {
			$v = isset( $in['answers'][ $q['key'] ] ) && is_string( $in['answers'][ $q['key'] ] ) ? mb_substr( trim( sanitize_text_field( $in['answers'][ $q['key'] ] ) ), 0, 300 ) : '';
			if ( in_array( $q['type'], array( 'select', 'choice' ), true ) && '' !== $v && ! array_key_exists( $v, $q['options'] ) ) {
				$errors[ 'q_' . $q['key'] ] = 'Please choose one of the options in the list.';
				$v                          = '';
			}
			if ( 'yesno' === $q['type'] && '' !== $v && ! array_key_exists( $v, self::yesno() ) ) {
				$v = '';
			}
			$d['answers'][ $q['key'] ] = $v;
			if ( $q['required'] && '' === $v && empty( $errors[ 'q_' . $q['key'] ] ) ) {
				$errors[ 'q_' . $q['key'] ] = 'Please answer this question.';
			}
		}
		if ( ! array_key_exists( $d['pref'], GH_Config::contact_prefs() ) ) {
			$errors['pref'] = 'Please choose one option.';
		}
		if ( ! $d['volunteer_ack'] ) {
			$errors['volunteer_ack'] = 'Please confirm that you are volunteering your time freely.';
		}
		if ( ! $d['privacy_ack'] ) {
			$errors['privacy_ack'] = 'Please agree to how we will use your details.';
		}
		if ( 'under18' === $d['age_group'] && ! $d['guardian_ack'] && 'adults' !== $e['settings']['minors'] ) {
			$errors['guardian_ack'] = 'Volunteers under 18 need a parent or guardian to agree.';
		}
		if ( 'under18' !== $d['age_group'] ) {
			$d['guardian_ack'] = 0;
		}

		if ( $errors ) {
			return array( 'errors' => $errors, 'old' => $d );
		}
		$signup_id = GH_Data::save_signup( $e, $d );
		if ( ! $signup_id ) {
			return array( 'errors' => array( 'form' => 'Sorry, we could not save your details just now. Please try again in a few minutes.' ), 'old' => $d );
		}
		GH_Data::set_email_sent( $signup_id, GH_Mailer::send_thank_you( $e, $d ) );
		GH_Mailer::notify_coordinator( $e, $d );
		return true;
	}
}

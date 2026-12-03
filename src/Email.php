<?php
declare(strict_types=1);

/**
 * Email address validation.
 *
 * The grammar follows the mailbox definition of RFC 5321 (the SMTP standard)
 * and the dot-atom / quoted-string forms of RFC 5322. It is deliberately not a
 * single regular expression: the length limits (local part 64 octets, whole
 * address 254 octets, each DNS label 63 octets), the dot rules of the local
 * part, the domain labels and the address-literal form are each checked on
 * their own, so a legal address is not turned away by an over-eager pattern.
 *
 * Internationalised domains are accepted: they are converted to their ASCII
 * (A-label / punycode) form, with `idn_to_ascii()` when the intl extension is
 * present and an RFC 3492 encoder otherwise. A non-ASCII local part is not
 * accepted, because delivering it needs SMTPUTF8 across the whole mail path
 * (RFC 6531).
 *
 * Syntax is not reachability. `domain_accepts_mail()` is a separate, optional
 * check: it asks DNS for an MX record and, when a domain publishes none, falls
 * back to the A/AAAA record the SMTP standard tells senders to use. A domain
 * that publishes a "null MX" (RFC 7505) is treated as refusing mail.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Email.
 */
class Email {

	/**
	 * Maximum octets in the local part (RFC 5321 §4.5.3.1.1).
	 */
	const MAX_LOCAL = 64;

	/**
	 * Maximum octets in a mailbox address (RFC 3696 erratum 1690: a 256-octet
	 * SMTP path carries two angle brackets, leaving 254).
	 */
	const MAX_ADDRESS = 254;

	/**
	 * Maximum octets in a DNS name (RFC 1035 §2.3.4).
	 */
	const MAX_DOMAIN = 253;

	/**
	 * Maximum octets in one DNS label (RFC 1035 §2.3.4).
	 */
	const MAX_LABEL = 63;

	/**
	 * Render a submitted address the way it is stored and sent.
	 *
	 * Surrounding whitespace and angle brackets are removed, a `mailto:`
	 * prefix is dropped, and an internationalised domain becomes its ASCII
	 * form. The local part is left exactly as typed (apart from the wrapper),
	 * because it is case-sensitive in principle.
	 *
	 * @param mixed $email Raw value.
	 * @return string Normalised address, or the input (trimmed) when it cannot
	 *                be split.
	 */
	public static function normalize( $email ) {
		if ( ! is_string( $email ) ) {
			return '';
		}

		$email = trim( $email );

		if ( 0 === stripos( $email, 'mailto:' ) ) {
			$email = trim( substr( $email, 7 ) );
		}

		if ( strlen( $email ) > 2 && '<' === $email[0] && '>' === substr( $email, -1 ) ) {
			$email = trim( substr( $email, 1, -1 ) );
		}

		$at = strrpos( $email, '@' );

		if ( false === $at || 0 === $at ) {
			return $email;
		}

		$local  = substr( $email, 0, $at );
		$domain = substr( $email, $at + 1 );
		$ascii  = self::domain_to_ascii( $domain );

		if ( false !== $ascii ) {
			$domain = $ascii;
		}

		return $local . '@' . $domain;
	}

	/**
	 * Is the address well formed?
	 *
	 * @param mixed $email Address.
	 * @param bool  $dns   Also require the domain to accept mail.
	 * @param int   $max   Optional storage ceiling in octets (0 = RFC limit).
	 * @return bool
	 */
	public static function is_valid( $email, $dns = false, $max = 0 ) {
		return '' === self::error( $email, $dns, $max );
	}

	/**
	 * The reason an address is not acceptable, as a message ready to print.
	 *
	 * @param mixed $email Address.
	 * @param bool  $dns   Also require the domain to accept mail.
	 * @param int   $max   Optional storage ceiling in octets (0 = RFC limit).
	 * @return string Empty string when the address is acceptable.
	 */
	public static function error( $email, $dns = false, $max = 0 ) {
		$parts = self::parse( $email );

		if ( '' !== $parts['code'] ) {
			return self::message( $parts['code'] );
		}

		$length = strlen( $parts['local'] . '@' . $parts['domain'] );

		if ( $max > 0 && $length > $max ) {
			return self::message( 'storage' );
		}

		if ( $dns && ! self::domain_accepts_mail( $parts['domain'] ) ) {
			return self::message( 'domain_mail' );
		}

		return '';
	}

	/**
	 * Split and validate an address.
	 *
	 * @param mixed $email Address.
	 * @return array{local:string,domain:string,code:string} The split parts and
	 *         an error code ('' when valid).
	 */
	public static function parse( $email ) {
		$email = self::normalize( $email );

		if ( '' === $email ) {
			return self::part( '', '', 'empty' );
		}

		if ( strlen( $email ) > self::MAX_ADDRESS ) {
			return self::part( '', '', 'length' );
		}

		$at = strrpos( $email, '@' );

		if ( false === $at || 0 === $at || strlen( $email ) - 1 === $at ) {
			return self::part( '', '', 'no_at' );
		}

		$local  = substr( $email, 0, $at );
		$domain = substr( $email, $at + 1 );

		$code = self::local_error( $local );

		if ( '' === $code ) {
			$code = self::domain_error( $domain );
		}

		return self::part( $local, $domain, $code );
	}

	/**
	 * Does a domain publish a mail route?
	 *
	 * @param string $domain Domain (ASCII).
	 * @return bool
	 */
	public static function domain_accepts_mail( $domain ) {
		$domain = strtolower( trim( (string) $domain ) );

		if ( '' === $domain || '[' === $domain[0] ) {
			return true;
		}

		// Documentation / local-only names are not looked up: they are reserved
		// precisely so that they never receive real mail.
		if ( self::is_reserved( $domain ) ) {
			return true;
		}

		/**
		 * Filter whether the domain is asked about in DNS.
		 *
		 * Sites on an intranet, or owners who do not want a network round trip
		 * on registration, can turn the lookup off.
		 *
		 * @param bool   $check  Whether to look the domain up.
		 * @param string $domain Domain being checked.
		 */
		if ( function_exists( 'apply_filters' ) && ! apply_filters( 'usercraft_email_check_dns', true, $domain ) ) {
			return true;
		}

		$key    = 'usercraft_mail_' . md5( $domain );
		$cached = function_exists( 'get_transient' ) ? get_transient( $key ) : false;

		if ( is_array( $cached ) && array_key_exists( 'ok', $cached ) ) {
			return (bool) $cached['ok'];
		}

		$ok = self::lookup_mail( $domain );

		if ( function_exists( 'set_transient' ) ) {
			set_transient( $key, array( 'ok' => $ok ), $ok ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		}

		return $ok;
	}

	/**
	 * Ask DNS whether the domain takes mail.
	 *
	 * A domain with no MX record still receives mail through its A/AAAA record
	 * (RFC 5321 §5.1, "implicit MX"), so that fallback is used. A null MX
	 * (a single MX with an empty target, RFC 7505) is a refusal. A resolver
	 * error is not treated as a refusal: an outage must not lock members out.
	 *
	 * @param string $domain Domain (ASCII).
	 * @return bool
	 */
	private static function lookup_mail( $domain ) {
		$mx = @dns_get_record( $domain, DNS_MX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a failed lookup is handled below.

		if ( false === $mx ) {
			return true;
		}

		if ( is_array( $mx ) && $mx ) {
			foreach ( $mx as $record ) {
				$target = isset( $record['target'] ) ? trim( (string) $record['target'] ) : '';

				if ( '' === $target || '.' === $target ) {
					return false;
				}
			}

			return true;
		}

		$a = @dns_get_record( $domain, DNS_A ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a failed lookup is handled below.

		if ( false === $a ) {
			return true;
		}

		if ( is_array( $a ) && $a ) {
			return true;
		}

		$aaaa = @dns_get_record( $domain, DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a failed lookup is handled below.

		if ( false === $aaaa ) {
			return true;
		}

		return is_array( $aaaa ) && ! empty( $aaaa );
	}

	/**
	 * Names reserved for documentation and local use (RFC 2606, RFC 6761).
	 *
	 * @param string $domain Lower-case domain.
	 * @return bool
	 */
	private static function is_reserved( $domain ) {
		$domain = rtrim( $domain, '.' );

		if ( in_array( $domain, array( 'example.com', 'example.net', 'example.org', 'localhost' ), true ) ) {
			return true;
		}

		foreach ( array( '.example', '.example.com', '.example.net', '.example.org', '.test', '.localhost', '.invalid' ) as $suffix ) {
			if ( substr( $domain, -strlen( $suffix ) ) === $suffix ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Validate the local part.
	 *
	 * @param string $local Local part.
	 * @return string Error code or ''.
	 */
	private static function local_error( $local ) {
		if ( '' === $local ) {
			return 'local';
		}

		if ( strlen( $local ) > self::MAX_LOCAL ) {
			return 'local_length';
		}

		// A quoted string is legal (RFC 5321 §4.1.2) and is accepted as written.
		if ( '"' === $local[0] ) {
			if ( strlen( $local ) < 3 || '"' !== substr( $local, -1 ) ) {
				return 'local_chars';
			}

			$inner = substr( $local, 1, -1 );
			$len   = strlen( $inner );

			for ( $i = 0; $i < $len; $i++ ) {
				$char = $inner[ $i ];

				if ( '\\' === $char ) {
					++$i;

					if ( $i >= $len ) {
						return 'local_chars';
					}

					$char = $inner[ $i ];
				} elseif ( '"' === $char ) {
					return 'local_chars';
				}

				if ( ord( $char ) < 32 || ord( $char ) > 126 ) {
					return 'local_chars';
				}
			}

			return '';
		}

		if ( false !== strpos( $local, '"' ) ) {
			return 'local_chars';
		}

		// Dot-atom: no leading dot, no trailing dot, no two dots in a row.
		if ( '.' === $local[0] || '.' === substr( $local, -1 ) || false !== strpos( $local, '..' ) ) {
			return 'local_dots';
		}

		// atext (RFC 5322 §3.2.3) plus the dot that joins atoms.
		if ( ! preg_match( '/^[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~.-]+$/', $local ) ) {
			return 'local_chars';
		}

		return '';
	}

	/**
	 * Validate the domain part.
	 *
	 * @param string $domain Domain part.
	 * @return string Error code or ''.
	 */
	private static function domain_error( $domain ) {
		if ( '' === $domain ) {
			return 'domain';
		}

		// Address literal: [192.0.2.1] or [IPv6:2001:db8::1] (RFC 5321 §4.1.3).
		if ( '[' === $domain[0] ) {
			if ( ']' !== substr( $domain, -1 ) ) {
				return 'domain';
			}

			$literal = substr( $domain, 1, -1 );

			if ( 0 === stripos( $literal, 'IPv6:' ) ) {
				return filter_var( substr( $literal, 5 ), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? '' : 'domain';
			}

			return filter_var( $literal, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ? '' : 'domain';
		}

		$ascii = self::domain_to_ascii( $domain );

		if ( false === $ascii || '' === $ascii ) {
			return 'domain';
		}

		if ( strlen( $ascii ) > self::MAX_DOMAIN ) {
			return 'domain_length';
		}

		$labels = explode( '.', $ascii );

		// A public address needs a fully qualified name; a bare host name is a
		// typo, not a deliverable domain.
		if ( count( $labels ) < 2 ) {
			return 'domain_labels';
		}

		foreach ( $labels as $label ) {
			if ( '' === $label ) {
				return 'domain_labels';
			}

			if ( strlen( $label ) > self::MAX_LABEL ) {
				return 'domain_length';
			}

			if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i', $label ) ) {
				return 'domain_chars';
			}
		}

		$tld = (string) end( $labels );

		if ( strlen( $tld ) < 2 ) {
			return 'domain_tld';
		}

		// A numeric top-level label is an unqualified IP, never a TLD.
		if ( preg_match( '/^[0-9]+$/', $tld ) ) {
			return 'domain_tld';
		}

		if ( 0 !== stripos( $tld, 'xn--' ) && ! preg_match( '/^[a-z]+$/i', $tld ) ) {
			return 'domain_tld';
		}

		return '';
	}

	/**
	 * Convert a domain to its ASCII form.
	 *
	 * @param string $domain Domain as typed.
	 * @return string|false ASCII domain, or false when a label cannot be
	 *                      converted.
	 */
	private static function domain_to_ascii( $domain ) {
		if ( '' === $domain ) {
			return false;
		}

		if ( '[' === $domain[0] ) {
			return $domain;
		}

		$labels = explode( '.', $domain );
		$out    = array();

		foreach ( $labels as $label ) {
			if ( '' === $label ) {
				$out[] = '';
				continue;
			}

			if ( preg_match( '/^[\x20-\x7E]+$/', $label ) ) {
				$out[] = strtolower( $label );
				continue;
			}

			if ( ! function_exists( 'mb_strtolower' ) ) {
				return false;
			}

			$label = mb_strtolower( $label, 'UTF-8' );

			if ( ! preg_match( '/^[\p{L}\p{M}\p{N}-]+$/u', $label ) ) {
				return false;
			}

			if ( function_exists( 'idn_to_ascii' ) ) {
				$ascii = idn_to_ascii( $label, defined( 'IDNA_DEFAULT' ) ? IDNA_DEFAULT : 0 );

				if ( false === $ascii || '' === $ascii ) {
					return false;
				}

				$out[] = strtolower( $ascii );
				continue;
			}

			$out[] = self::punycode_label( $label );
		}

		return implode( '.', $out );
	}

	/**
	 * Encode one label with the Punycode algorithm (RFC 3492).
	 *
	 * @param string $label Lower-case Unicode label.
	 * @return string A-label (`xn--…`).
	 */
	private static function punycode_label( $label ) {
		$code = array();
		$len  = mb_strlen( $label, 'UTF-8' );

		for ( $i = 0; $i < $len; $i++ ) {
			$code[] = self::codepoint( mb_substr( $label, $i, 1, 'UTF-8' ) );
		}

		$output = '';

		foreach ( $code as $point ) {
			if ( $point < 0x80 ) {
				$output .= chr( $point );
			}
		}

		$basic = strlen( $output );
		$handled = $basic;

		if ( $basic > 0 ) {
			$output .= '-';
		}

		$n      = 0x80;
		$delta  = 0;
		$bias   = 72;
		$length = count( $code );

		while ( $handled < $length ) {
			$next = PHP_INT_MAX;

			foreach ( $code as $point ) {
				if ( $point >= $n && $point < $next ) {
					$next = $point;
				}
			}

			$delta += ( $next - $n ) * ( $handled + 1 );
			$n      = $next;

			foreach ( $code as $point ) {
				if ( $point < $n ) {
					++$delta;
				}

				if ( $point === $n ) {
					$q = $delta;

					for ( $k = 36; ; $k += 36 ) {
						$threshold = $k <= $bias ? 1 : ( $k >= $bias + 26 ? 26 : $k - $bias );

						if ( $q < $threshold ) {
							break;
						}

						$output .= self::punycode_digit( $threshold + ( ( $q - $threshold ) % ( 36 - $threshold ) ) );
						$q       = intdiv( $q - $threshold, 36 - $threshold );
					}

					$output .= self::punycode_digit( $q );
					$bias    = self::punycode_adapt( $delta, $handled + 1, $handled === $basic );
					$delta   = 0;
					++$handled;
				}
			}

			++$delta;
			++$n;
		}

		return 'xn--' . $output;
	}

	/**
	 * Bias adaptation (RFC 3492 §6.1).
	 *
	 * @param int $delta     Delta.
	 * @param int $points    Number of code points handled so far.
	 * @param bool $first    Whether this is the first adaptation.
	 * @return int
	 */
	private static function punycode_adapt( $delta, $points, $first ) {
		$delta = $first ? intdiv( $delta, 700 ) : intdiv( $delta, 2 );
		$delta += intdiv( $delta, $points );

		$k = 0;

		while ( $delta > 455 ) {
			$delta = intdiv( $delta, 35 );
			$k    += 36;
		}

		return $k + intdiv( 36 * $delta, $delta + 38 );
	}

	/**
	 * Encode a digit value (0–35) as a Punycode character.
	 *
	 * @param int $digit Digit.
	 * @return string
	 */
	private static function punycode_digit( $digit ) {
		return chr( $digit < 26 ? 97 + $digit : 22 + $digit );
	}

	/**
	 * Code point of one UTF-8 character.
	 *
	 * @param string $char Character.
	 * @return int
	 */
	private static function codepoint( $char ) {
		if ( function_exists( 'mb_ord' ) ) {
			return (int) mb_ord( $char, 'UTF-8' );
		}

		$bytes = array_values( unpack( 'C*', $char ) );

		switch ( count( $bytes ) ) {
			case 1:
				return $bytes[0];
			case 2:
				return ( ( $bytes[0] & 0x1F ) << 6 ) | ( $bytes[1] & 0x3F );
			case 3:
				return ( ( $bytes[0] & 0x0F ) << 12 ) | ( ( $bytes[1] & 0x3F ) << 6 ) | ( $bytes[2] & 0x3F );
			default:
				return ( ( $bytes[0] & 0x07 ) << 18 ) | ( ( $bytes[1] & 0x3F ) << 12 ) | ( ( $bytes[2] & 0x3F ) << 6 ) | ( $bytes[3] & 0x3F );
		}
	}

	/**
	 * Build the parse result.
	 *
	 * @param string $local  Local part.
	 * @param string $domain Domain.
	 * @param string $code   Error code.
	 * @return array{local:string,domain:string,code:string}
	 */
	private static function part( $local, $domain, $code ) {
		return array(
			'local'  => $local,
			'domain' => $domain,
			'code'   => $code,
		);
	}

	/**
	 * Turn an error code into the sentence the member reads.
	 *
	 * @param string $code Error code.
	 * @return string
	 */
	private static function message( $code ) {
		switch ( $code ) {
			case 'empty':
				$message = __( 'Please enter an email address.', 'usercraft-membership' );
				break;
			case 'length':
			case 'storage':
				$message = __( 'This email address is too long.', 'usercraft-membership' );
				break;
			case 'no_at':
			case 'domain_labels':
				$message = __( 'This email address is incomplete: it needs a name, an @ and a full domain such as example.com.', 'usercraft-membership' );
				break;
			case 'local':
			case 'local_chars':
				$message = __( 'The part before @ contains characters that are not allowed.', 'usercraft-membership' );
				break;
			case 'local_length':
				$message = __( 'The part before @ in this email address is too long.', 'usercraft-membership' );
				break;
			case 'local_dots':
				$message = __( 'The part before @ may not start or end with a dot, or contain two dots in a row.', 'usercraft-membership' );
				break;
			case 'domain_length':
				$message = __( 'A part of the domain in this email address is too long.', 'usercraft-membership' );
				break;
			case 'domain_tld':
				$message = __( 'The domain ending (such as .com) in this email address is not valid.', 'usercraft-membership' );
				break;
			case 'domain_mail':
				$message = __( 'This email address uses a domain that does not accept email.', 'usercraft-membership' );
				break;
			case 'domain':
			case 'domain_chars':
			default:
				$message = __( 'The domain in this email address is not valid.', 'usercraft-membership' );
				break;
		}

		/**
		 * Filter the sentence shown for an invalid email address.
		 *
		 * @param string $message Message.
		 * @param string $code    Short reason code.
		 */
		return function_exists( 'apply_filters' ) ? (string) apply_filters( 'usercraft_email_error', $message, $code ) : $message;
	}
}

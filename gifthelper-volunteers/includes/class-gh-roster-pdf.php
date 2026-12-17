<?php
/**
 * Volunteer roster as a one-page A4 PDF: names only, date by shift, coloured by how many people each shift has.
 * Written directly as PDF, so it needs no extra library or outside service.
 */

defined( 'ABSPATH' ) || exit;

class GH_Roster_PDF {

	const W      = 595.276;
	const H      = 841.89;
	const TOP    = 174;                             // Where the first date row starts.
	const BOTTOM = 804;                             // Lowest point a date row may reach.
	const COLS   = array( 24, 119, 270, 421, 571.276 ); // Left edges of the columns, then the right edge.

	/* Colours: red, green, blue from 0 to 1. */
	const BLUE  = '0.098 0.271 0.545';
	const GOLD  = '0.980 0.643 0.102';
	const INK   = '0.090 0.200 0.310';
	const GREY  = '0.322 0.404 0.494';
	const RED   = '0.686 0.137 0.188';
	const LINE  = '0.816 0.863 0.925';
	const WHITE = '1 1 1';
	const BAND  = '0.949 0.965 0.980';
	const LOW   = '0.988 0.922 0.929';
	const MID   = '1 0.902 0.753';
	const HIGH  = '0.820 0.933 0.824';

	/** @var array Font data from pdf-fonts.php. */
	private $fonts;
	/** @var array Characters used per font: [font][glyph] => code point. */
	private $used = array( 'regular' => array(), 'bold' => array() );
	/** @var string[] Finished page contents. */
	private $pages = array();
	/** @var string Content of the page being drawn. */
	private $c = '';

	/**
	 * Names per date and shift, confirmed volunteers first.
	 *
	 * @param array $grid           From GH_Data::schedule().
	 * @param bool  $confirmed_only Leave out people who are available but not confirmed yet.
	 * @return array [date][shift] => string[]
	 */
	public static function names( array $grid, $confirmed_only = false ) {
		$out = array();
		foreach ( $grid as $d => $cells ) {
			foreach ( $cells as $s => $cell ) {
				$out[ $d ][ $s ] = array();
				foreach ( $confirmed_only ? $cell['confirmed'] : array_merge( $cell['confirmed'], $cell['available'] ) as $r ) {
					$out[ $d ][ $s ][] = trim( $r['first_name'] . ' ' . $r['last_name'] );
				}
			}
		}
		return $out;
	}

	/** @return string The finished PDF file. */
	public static function build( array $names, $venue, $confirmed_only = false ) {
		$pdf        = new self();
		$pdf->fonts = require GH_DIR . 'includes/pdf-fonts.php';
		$pdf->draw( $names, (string) $venue, $confirmed_only );
		return $pdf->output();
	}

	/* ------------------------------------------------------------------ */
	/* Layout                                                              */
	/* ------------------------------------------------------------------ */

	private function draw( array $names, $venue, $confirmed_only ) {
		$shifts = 0;
		$people = 0;
		$empty  = 0;
		$total  = 0;
		foreach ( $names as $cells ) {
			$total += self::row_height( $cells, 1 );
			foreach ( $cells as $list ) {
				$shifts++;
				$people += count( $list );
				$empty  += $list ? 0 : 1;
			}
		}
		$n       = function ( $count, $word ) {
			return $count . ' ' . $word . ( 1 === $count ? '' : 's' );
		};
		$summary = $n( $shifts, 'shift' ) . '   |   ' . $n( $people, 'volunteer assignment' ) . '   |   ' . $n( $empty, 'shift' ) . ' without volunteers';
		$now     = new DateTimeImmutable( 'now', new DateTimeZone( 'Africa/Johannesburg' ) );
		$source  = 'Source: GiftHelper export • ' . $now->format( 'j F Y, H:i' ) . ' | ' . ( $confirmed_only ? 'Confirmed volunteers only | ' : '' ) . 'Names only';

		// Busy rosters are drawn slightly smaller to stay on one page; past 75% they run on to another page.
		$k = max( 0.75, min( 1, ( self::BOTTOM - self::TOP ) / max( 1, $total ) ) );
		$y = $this->start_page( $venue, $summary );
		$i = 0;
		foreach ( $names as $date => $cells ) {
			$h = self::row_height( $cells, $k );
			if ( $y + $h > self::BOTTOM + 0.1 && $y > self::TOP ) {
				$this->end_page( $source );
				$y = $this->start_page( $venue, $summary );
			}
			$this->row( $date, $cells, $y, $h, $k, $i++ );
			$y += $h;
		}
		$this->end_page( $source );
	}

	private static function row_height( array $cells, $k ) {
		return $k * max( 43, 15 + 12 * max( array_map( 'count', $cells ) ) );
	}

	/** Title band, totals, colour key and column headings. Returns where the rows start. */
	private function start_page( $venue, $summary ) {
		$this->c = '';
		$right   = self::COLS[4];
		$dates   = GH_Config::dates();
		$first   = new DateTimeImmutable( $dates[0] );
		$last    = new DateTimeImmutable( end( $dates ) );
		$range   = $first->format( $first->format( 'Y-m' ) === $last->format( 'Y-m' ) ? 'j' : 'j F' ) . '–' . $last->format( 'j F Y' );

		$this->box( 24, 24, $right, 94, self::BLUE );
		$this->box( 24, 24, 29, 94, self::GOLD );
		$this->text( 40, 44, 'THE ROTARY CLUB OF KLOOF', 'bold', 10.2, self::WHITE );
		$this->text( 40, 65, 'Christmas Gift Wrapping | Volunteer Roster', 'bold', 17.1, self::WHITE );
		$this->text( 40, 82, $venue . '  •  ' . $range, 'regular', 10, self::WHITE, 520 );
		$this->text( 24, 110, $summary, 'bold', 10.1, self::BLUE, 547 );

		$this->box( 24, 120, 33, 129, self::LOW );
		$this->text( 38, 128, '0–1 volunteers', 'regular', 9, self::RED );
		$this->box( 191, 120, 200, 129, self::MID );
		$this->text( 205, 128, '2–3 volunteers', 'regular', 9, '0.557 0.282 0.051' );
		$this->box( 382, 120, 391, 129, self::HIGH );
		$this->text( 396, 128, '4+ volunteers', 'regular', 9, '0.133 0.396 0.176' );

		$this->box( 24, 140, $right, self::TOP, self::BLUE );
		$this->text( 33, 160, 'DATE', 'bold', 10, self::WHITE );
		$i = 1;
		foreach ( GH_Config::shifts() as $s ) {
			$this->text( self::COLS[ $i ] + 8, 154, strtoupper( $s['label'] ), 'bold', 9.4, self::WHITE );
			$this->text( self::COLS[ $i ] + 8, 167, $s['time'], 'regular', 9.1, self::WHITE );
			$i++;
		}
		return self::TOP;
	}

	private function row( $date, array $cells, $y, $h, $k, $index ) {
		$d = new DateTimeImmutable( $date );
		$this->box( self::COLS[0], $y, self::COLS[1], $y + $h, $index % 2 ? self::BAND : self::WHITE );
		$this->text( 33, $y + 15 * $k, $d->format( 'l' ), 'bold', 10 * $k, self::BLUE );
		$this->text( 33, $y + 29 * $k, $d->format( 'j F' ), 'regular', 9 * $k, self::INK );

		$i = 1;
		foreach ( $cells as $list ) {
			$x     = self::COLS[ $i ];
			$count = count( $list );
			$this->box( $x, $y, self::COLS[ $i + 1 ], $y + $h, $count > 3 ? self::HIGH : ( $count > 1 ? self::MID : self::LOW ) );
			if ( ! $list ) {
				$this->text( $x + 8, $y + 15 * $k, 'NO VOLUNTEERS', 'bold', 9.3 * $k, self::RED );
			}
			foreach ( $list as $line => $name ) {
				$this->text( $x + 8, $y + ( 15 + 12 * $line ) * $k, $name, 'bold', 9.8 * $k, self::INK, self::COLS[ $i + 1 ] - $x - 14 );
			}
			$i++;
		}
		for ( $i = 1; $i < 4; $i++ ) {
			$this->line( self::COLS[ $i ], $y, self::COLS[ $i ], $y + $h );
		}
		$this->line( self::COLS[0], $y + $h, self::COLS[4], $y + $h );
	}

	private function end_page( $source ) {
		$this->box( 24, 812.9, self::COLS[4], 814.7, self::GOLD );
		$this->text( 24, 825.9, $source, 'regular', 8, self::GREY );
		$this->pages[] = $this->c;
	}

	/* ------------------------------------------------------------------ */
	/* Drawing (y is measured from the top of the page)                    */
	/* ------------------------------------------------------------------ */

	/** A number with a full stop, whatever the server's language settings are. */
	private static function num( $n ) {
		return number_format( $n, 3, '.', '' );
	}

	private function box( $x1, $y1, $x2, $y2, $colour ) {
		$this->c .= $colour . ' rg ' . self::num( $x1 ) . ' ' . self::num( self::H - $y2 ) . ' ' . self::num( $x2 - $x1 ) . ' ' . self::num( $y2 - $y1 ) . " re f\n";
	}

	private function line( $x1, $y1, $x2, $y2 ) {
		$this->c .= self::LINE . ' RG 0.4 w ' . self::num( $x1 ) . ' ' . self::num( self::H - $y1 ) . ' m ' . self::num( $x2 ) . ' ' . self::num( self::H - $y2 ) . " l S\n";
	}

	/** @param float $max If set, longer text is made smaller to fit this width, then cut with "…". */
	private function text( $x, $y, $text, $font, $size, $colour, $max = 0 ) {
		$chars = $this->chars( $text, $font );
		$width = array_sum( array_column( $chars, 2 ) ) * $size / 1000;
		if ( $max && $width > $max ) {
			$small = max( $size * 0.7, $size * $max / $width );
			$dots  = $this->chars( '…', $font );
			$cut   = false;
			while ( $chars && ( array_sum( array_column( $chars, 2 ) ) + ( $cut ? $dots[0][2] : 0 ) ) * $small / 1000 > $max + 0.01 ) {
				array_pop( $chars );
				$cut = true;
			}
			$chars = $cut ? array_merge( $chars, $dots ) : $chars;
			$size  = $small;
		}
		$hex = '';
		foreach ( $chars as $ch ) {
			$hex                              .= sprintf( '%04X', $ch[1] );
			$this->used[ $font ][ $ch[1] ]     = $ch[0];
		}
		$this->c .= 'BT ' . $colour . ' rg /' . ( 'bold' === $font ? 'F2' : 'F1' ) . ' ' . self::num( $size ) . ' Tf ' . self::num( $x ) . ' ' . self::num( self::H - $y ) . ' Td <' . $hex . "> Tj ET\n";
	}

	/** @return array[] One [code point, glyph, width] per character. Characters the font doesn't have become "?". */
	private function chars( $text, $font ) {
		if ( class_exists( 'Normalizer' ) ) {
			$norm = Normalizer::normalize( $text, Normalizer::FORM_C );
			$text = false === $norm ? $text : $norm;
		}
		$map   = $this->fonts[ $font ]['map'];
		$out   = array();
		$split = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( $split ? $split : array() as $ch ) {
			$b  = array_values( unpack( 'C*', $ch ) );
			$cp = $b[0];
			if ( count( $b ) > 1 ) {
				$cp = $b[0] & ( 0xFF >> ( count( $b ) + 1 ) );
				foreach ( array_slice( $b, 1 ) as $next ) {
					$cp = ( $cp << 6 ) | ( $next & 0x3F );
				}
			}
			$cp    = isset( $map[ $cp ] ) ? $cp : 63;
			$out[] = array( $cp, $map[ $cp ][0], $map[ $cp ][1] );
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* File                                                                */
	/* ------------------------------------------------------------------ */

	private static function stream( $data, $extra = '' ) {
		if ( function_exists( 'gzcompress' ) ) {
			$data   = gzcompress( $data );
			$extra .= ' /Filter /FlateDecode';
		}
		return '<< /Length ' . strlen( $data ) . $extra . " >>\nstream\n" . $data . "\nendstream";
	}

	private function output() {
		// 1 catalogue, 2 page list, 3 information, 4-8 regular font, 9-13 bold font, then two objects per page.
		$o    = array();
		$kids = array();
		foreach ( $this->pages as $i => $content ) {
			$page           = 14 + 2 * $i;
			$kids[]         = $page . ' 0 R';
			$o[ $page ]     = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] /Resources << /Font << /F1 4 0 R /F2 9 0 R >> >> /Contents ' . ( $page + 1 ) . ' 0 R >>';
			$o[ $page + 1 ] = self::stream( $content );
		}
		$o[1] = '<< /Type /Catalog /Pages 2 0 R /Lang (en-ZA) /ViewerPreferences << /DisplayDocTitle true >> >>';
		$o[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . count( $kids ) . ' >>';
		$o[3] = '<< /Title (Christmas Gift Wrapping - Volunteer Roster) /Author (Rotary Club of Kloof) /Creator (GiftHelper) >>';
		$this->font_objects( $o, 4, 'regular' );
		$this->font_objects( $o, 9, 'bold' );
		ksort( $o );

		$pdf  = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
		$xref = '';
		foreach ( $o as $id => $body ) {
			$xref .= sprintf( "%010d 00000 n \n", strlen( $pdf ) );
			$pdf  .= $id . " 0 obj\n" . $body . "\nendobj\n";
		}
		$size = count( $o ) + 1;
		return $pdf . "xref\n0 " . $size . "\n0000000000 65535 f \n" . $xref . "trailer\n<< /Size " . $size . ' /Root 1 0 R /Info 3 0 R >>' . "\nstartxref\n" . strlen( $pdf ) . "\n%%EOF\n";
	}

	private function font_objects( array &$o, $id, $font ) {
		$f    = $this->fonts[ $font ];
		$name = 'GHROST+' . $f['name'];
		$ttf  = (string) file_get_contents( GH_DIR . 'assets/fonts/' . $f['file'] ); // phpcs:ignore
		$used = $this->used[ $font ];
		ksort( $used );

		$widths = '';
		$chars  = array();
		foreach ( $used as $glyph => $cp ) {
			$widths .= $glyph . ' [' . $f['map'][ $cp ][1] . '] ';
			$chars[] = sprintf( '<%04X> <%04X>', $glyph, $cp );
		}
		$cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
		foreach ( array_chunk( $chars, 100 ) as $part ) {
			$cmap .= count( $part ) . " beginbfchar\n" . implode( "\n", $part ) . "\nendbfchar\n";
		}
		$cmap .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";

		$o[ $id ]     = '<< /Type /Font /Subtype /Type0 /BaseFont /' . $name . ' /Encoding /Identity-H /DescendantFonts [' . ( $id + 1 ) . ' 0 R] /ToUnicode ' . ( $id + 4 ) . ' 0 R >>';
		$o[ $id + 1 ] = '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $name . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor ' . ( $id + 2 ) . ' 0 R /CIDToGIDMap /Identity /DW 600 /W [' . trim( $widths ) . '] >>';
		$o[ $id + 2 ] = '<< /Type /FontDescriptor /FontName /' . $name . ' /Flags 32 /FontBBox [' . $f['bbox'] . '] /ItalicAngle 0 /Ascent ' . $f['ascent'] . ' /Descent ' . $f['descent'] . ' /CapHeight 729 /StemV ' . ( 'bold' === $font ? 140 : 80 ) . ' /FontFile2 ' . ( $id + 3 ) . ' 0 R >>';
		$o[ $id + 3 ] = self::stream( $ttf, ' /Length1 ' . strlen( $ttf ) );
		$o[ $id + 4 ] = self::stream( $cmap );
	}
}

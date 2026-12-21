<?php
/**
 * An event's volunteer roster as an A4 PDF: names only, by date, shift and role,
 * coloured by how many of the people needed each shift has. Runs on to more pages when needed.
 * Written directly as PDF, so it needs no extra library or outside service.
 */

defined( 'ABSPATH' ) || exit;

class GH_Roster_PDF {

	const W      = 595.276;
	const H      = 841.89;
	const LEFT   = 24;
	const RIGHT  = 571.276;
	const SPLIT  = 178;                             // Shift column | names.
	const BOTTOM = 800;                             // Lowest point a row may reach.
	const NCOLS  = 3;                               // Name columns.

	/* Colours: red, green, blue from 0 to 1. */
	const BLUE  = '0.098 0.271 0.545';
	const GOLD  = '0.980 0.643 0.102';
	const INK   = '0.090 0.200 0.310';
	const GREY  = '0.322 0.404 0.494';
	const RED   = '0.686 0.137 0.188';
	const LINE  = '0.816 0.863 0.925';
	const WHITE = '1 1 1';
	const BAND  = '0.890 0.918 0.957';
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
	/** @var string PDF title. */
	private $title = 'Volunteer Roster';
	/** @var string PDF author. */
	private $author = 'Rotary';

	public static function filename( array $e, $confirmed_only ) {
		$now  = GH_Config::now();
		$name = preg_replace( '/[^A-Za-z0-9]+/', '_', $e['title'] );
		return trim( $name, '_' ) . '_Roster_' . ( $confirmed_only ? 'Confirmed_' : '' ) . $now->format( 'Y-m-d-Hi' ) . '.pdf';
	}

	/**
	 * @param array $grid From GH_Data::schedule().
	 * @return string The finished PDF file.
	 */
	public static function build( array $e, array $grid, $confirmed_only = false ) {
		$pdf         = new self();
		$pdf->fonts  = require GH_DIR . 'includes/pdf-fonts.php';
		$pdf->title  = $e['title'] . ' - Volunteer Roster';
		$pdf->author = $e['club']['name'];
		$pdf->draw( $e, $grid, (bool) $confirmed_only );
		return $pdf->output();
	}

	/* ------------------------------------------------------------------ */
	/* Layout                                                              */
	/* ------------------------------------------------------------------ */

	private function draw( array $e, array $grid, $confirmed_only ) {
		$rows   = array(); // day => [ [ shift, names[] (name, confirmed) ] ].
		$people = 0;
		$short  = 0;
		foreach ( $e['shifts'] as $sid => $s ) {
			$names = array();
			foreach ( $grid[ $sid ]['confirmed'] as $r ) {
				$names[] = array( trim( $r['first_name'] . ' ' . $r['last_name'] ), true );
			}
			if ( ! $confirmed_only ) {
				foreach ( $grid[ $sid ]['available'] as $r ) {
					$names[] = array( trim( $r['first_name'] . ' ' . $r['last_name'] ), false );
				}
			}
			$people += count( $names );
			$short  += count( $names ) < $s['needed'] ? 1 : 0;
			$rows[ $s['day'] ][] = array( $s, $names );
		}
		$n       = function ( $count, $word ) {
			return $count . ' ' . $word . ( 1 === $count ? '' : 's' );
		};
		$summary = $n( count( $e['shifts'] ), 'shift' ) . '   |   ' . $n( $people, 'volunteer assignment' ) . '   |   ' . $n( $short, 'shift' ) . ' still short of volunteers';
		$source  = 'Source: Gift Helper ' . GH_Events::short_host() . '/' . $e['slug'] . ' • ' . GH_Config::now()->format( 'j F Y, H:i' ) . ' | ' . ( $confirmed_only ? 'Confirmed volunteers only | ' : 'Bold: confirmed. Grey: available, not yet confirmed | ' ) . 'Names only';

		$this->multi = $e['multi_role'];
		$y           = $this->start_page( $e, $summary );
		foreach ( $rows as $day => $list ) {
			if ( $y + 18 + $this->row_height( $list[0][1] ) > self::BOTTOM ) {
				$this->end_page( $source );
				$y = $this->start_page( $e, $summary );
			}
			$y = $this->day_band( $day, $y, false );
			foreach ( $list as $i => $item ) {
				$h = $this->row_height( $item[1] );
				if ( $y + $h > self::BOTTOM ) {
					$this->end_page( $source );
					$y = $this->start_page( $e, $summary );
					$y = $this->day_band( $day, $y, true );
				}
				$this->row( $e, $item[0], $item[1], $y, $h, $i );
				$y += $h;
			}
		}
		$this->end_page( $source );
	}

	/** @var bool Rows have a role line too. */
	private $multi = false;

	private function row_height( array $names ) {
		return max( $this->multi ? 46 : 35, 16 + 12 * (int) ceil( count( $names ) / self::NCOLS ) );
	}

	/** Title band, totals and colour key. Returns where the rows start. */
	private function start_page( array $e, $summary ) {
		$this->c = '';
		$right   = self::RIGHT;
		$this->box( 24, 24, $right, 94, self::BLUE );
		$this->box( 24, 24, 29, 94, self::GOLD );
		$this->text( 40, 44, strtoupper( $e['club']['name'] ), 'bold', 10.2, self::WHITE, 520 );
		$this->text( 40, 65, $e['title'] . ' | Volunteer Roster', 'bold', 17.1, self::WHITE, 520 );
		$this->text( 40, 82, trim( $e['venue'] . ( $e['venue'] && $e['dates'] ? '  •  ' : '' ) . $e['dates'] ), 'regular', 10, self::WHITE, 520 );
		$this->text( 24, 110, $summary, 'bold', 10.1, self::BLUE, 547 );

		$this->box( 24, 120, 33, 129, self::LOW );
		$this->text( 38, 128, 'Fewer than half the people needed', 'regular', 9, self::RED );
		$this->box( 224, 120, 233, 129, self::MID );
		$this->text( 238, 128, 'More still needed', 'regular', 9, '0.557 0.282 0.051' );
		$this->box( 382, 120, 391, 129, self::HIGH );
		$this->text( 396, 128, 'Enough people', 'regular', 9, '0.133 0.396 0.176' );
		return 140;
	}

	private function day_band( $day, $y, $continued ) {
		$this->box( self::LEFT, $y, self::RIGHT, $y + 18, self::BLUE );
		$this->text( self::LEFT + 9, $y + 12.5, GH_Config::date_label( $day, true ) . ( $continued ? ' (continued)' : '' ), 'bold', 10, self::WHITE );
		return $y + 18;
	}

	private function row( array $e, array $s, array $names, $y, $h, $index ) {
		$count = count( $names );
		$fill  = $count >= $s['needed'] ? self::HIGH : ( $count * 2 >= $s['needed'] ? self::MID : self::LOW );
		$this->box( self::LEFT, $y, self::SPLIT, $y + $h, $index % 2 ? self::BAND : self::WHITE );
		$this->box( self::SPLIT, $y, self::RIGHT, $y + $h, $fill );

		$line = $y + 13;
		if ( $e['multi_role'] ) {
			$this->text( self::LEFT + 9, $line, $s['role'], 'bold', 9.6, self::BLUE, self::SPLIT - self::LEFT - 14 );
			$line += 11;
		}
		$label = trim( ( '' !== $s['label'] ? $s['label'] . '  ' : '' ) . $s['time'] );
		$this->text( self::LEFT + 9, $line, $label, $e['multi_role'] ? 'regular' : 'bold', 9.2, self::INK, self::SPLIT - self::LEFT - 14 );
		$this->text( self::LEFT + 9, $line + 11, $count . ' of ' . $s['needed'] . ' needed', 'regular', 8.4, self::GREY );

		if ( ! $names ) {
			$this->text( self::SPLIT + 8, $y + 14, 'NO VOLUNTEERS', 'bold', 9.3, self::RED );
		}
		$colw = ( self::RIGHT - self::SPLIT ) / self::NCOLS;
		$rows = (int) ceil( $count / self::NCOLS );
		foreach ( $names as $i => $nm ) {
			$col = (int) floor( $i / max( 1, $rows ) );
			$r   = $i % max( 1, $rows );
			$this->text( self::SPLIT + 8 + $col * $colw, $y + 14 + 12 * $r, $nm[0], $nm[1] ? 'bold' : 'regular', 9.4, $nm[1] ? self::INK : self::GREY, $colw - 12 );
		}
		$this->line( self::SPLIT, $y, self::SPLIT, $y + $h );
		$this->line( self::LEFT, $y + $h, self::RIGHT, $y + $h );
	}

	private function end_page( $source ) {
		$this->box( 24, 812.9, self::RIGHT, 814.7, self::GOLD );
		$this->text( 24, 825.9, $source, 'regular', 7.6, self::GREY, 500 );
		$this->text( 540, 825.9, 'Page ' . ( count( $this->pages ) + 1 ), 'regular', 7.6, self::GREY );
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

	/** Text for the document information, as UTF-16 so any name shows properly. */
	private static function pdf_string( $text ) {
		$u = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( (string) $text, 'UTF-16BE', 'UTF-8' ) : preg_replace( '/[^\x20-\x7E]/', '', (string) $text );
		return '<' . ( function_exists( 'mb_convert_encoding' ) ? 'FEFF' : '' ) . strtoupper( bin2hex( $u ) ) . '>';
	}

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
		$o[3] = '<< /Title ' . self::pdf_string( $this->title ) . ' /Author ' . self::pdf_string( $this->author ) . ' /Creator (GiftHelper) >>';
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

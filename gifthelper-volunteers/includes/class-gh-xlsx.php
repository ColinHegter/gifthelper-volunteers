<?php
/**
 * Minimal Excel (.xlsx) writer: several sheets, bold header row, frozen header,
 * filters and column widths. Needs PHP's ZipArchive (standard on cPanel hosting).
 */

defined( 'ABSPATH' ) || exit;

class GH_XLSX {

	private $sheets = array();

	/**
	 * @param string $name   Sheet name (max 31 chars).
	 * @param array  $rows   Rows of cells; the first row is styled as a header.
	 * @param array  $widths Column widths in characters.
	 */
	public function add_sheet( $name, array $rows, array $widths = array() ) {
		$name           = mb_substr( preg_replace( '/[\\\\\/\?\*\[\]:]/', ' ', $name ), 0, 31 );
		$this->sheets[] = compact( 'name', 'rows', 'widths' );
	}

	public static function available() {
		return class_exists( 'ZipArchive' );
	}

	public function save( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return false;
		}
		$n = count( $this->sheets );

		$types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
		for ( $i = 1; $i <= $n; $i++ ) {
			$types .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
		}
		$types .= '</Types>';
		$zip->addFromString( '[Content_Types].xml', $types );

		$zip->addFromString(
			'_rels/.rels',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>'
		);

		$sheets_xml = '';
		$defined    = '';
		$rels       = '';
		foreach ( $this->sheets as $i => $s ) {
			$sid         = $i + 1;
			$sheets_xml .= '<sheet name="' . self::esc( $s['name'] ) . '" sheetId="' . $sid . '" r:id="rId' . $sid . '"/>';
			$rels       .= '<Relationship Id="rId' . $sid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sid . '.xml"/>';
			$ref         = self::range( $s['rows'] );
			if ( $ref ) {
				$abs      = preg_replace( '/([A-Z]+)(\d+)/', '\$$1\$$2', $ref );
				$defined .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">\''
					. self::esc( str_replace( "'", "''", $s['name'] ) ) . '\'!' . $abs . '</definedName>';
			}
			$zip->addFromString( 'xl/worksheets/sheet' . $sid . '.xml', $this->sheet_xml( $s ) );
		}
		$rels .= '<Relationship Id="rId' . ( $n + 1 ) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

		$zip->addFromString(
			'xl/workbook.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<bookViews><workbookView/></bookViews><sheets>' . $sheets_xml . '</sheets>'
			. ( $defined ? '<definedNames>' . $defined . '</definedNames>' : '' )
			. '</workbook>'
		);
		$zip->addFromString(
			'xl/_rels/workbook.xml.rels',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>'
		);
		$zip->addFromString(
			'xl/styles.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
			. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
			. '<fill><patternFill patternType="solid"><fgColor rgb="FF17458F"/><bgColor indexed="64"/></patternFill></fill></fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="3">'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
			. '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
			. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
			. '</cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
			. '</styleSheet>'
		);

		return $zip->close();
	}

	private function sheet_xml( array $s ) {
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
		$ref = self::range( $s['rows'] );
		if ( $ref ) {
			$xml .= '<dimension ref="' . $ref . '"/>';
		}
		$xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
		$xml .= '<sheetFormatPr defaultRowHeight="15"/>';
		if ( $s['widths'] ) {
			$xml .= '<cols>';
			foreach ( $s['widths'] as $c => $w ) {
				$xml .= '<col min="' . ( $c + 1 ) . '" max="' . ( $c + 1 ) . '" width="' . (float) $w . '" customWidth="1"/>';
			}
			$xml .= '</cols>';
		}
		$xml .= '<sheetData>';
		foreach ( array_values( $s['rows'] ) as $r => $row ) {
			$rn   = $r + 1;
			$xml .= '<row r="' . $rn . '"' . ( 0 === $r ? ' ht="30" customHeight="1"' : '' ) . '>';
			foreach ( array_values( $row ) as $c => $val ) {
				$cell  = self::col( $c ) . $rn;
				$style = 0 === $r ? ' s="1"' : ' s="2"';
				if ( null === $val || '' === $val ) {
					$xml .= '<c r="' . $cell . '"' . $style . '/>';
				} elseif ( is_int( $val ) || is_float( $val ) ) {
					$xml .= '<c r="' . $cell . '"' . $style . '><v>' . $val . '</v></c>';
				} else {
					// Inline strings are never evaluated as formulas, so "=..." input is harmless.
					$xml .= '<c r="' . $cell . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">' . self::esc( (string) $val ) . '</t></is></c>';
				}
			}
			$xml .= '</row>';
		}
		$xml .= '</sheetData>';
		if ( $ref && count( $s['rows'] ) > 1 ) {
			$xml .= '<autoFilter ref="' . $ref . '"/>';
		}
		return $xml . '</worksheet>';
	}

	private static function range( array $rows ) {
		if ( ! $rows ) {
			return '';
		}
		$cols = 0;
		foreach ( $rows as $r ) {
			$cols = max( $cols, count( $r ) );
		}
		return $cols ? 'A1:' . self::col( $cols - 1 ) . count( $rows ) : '';
	}

	public static function col( $i ) {
		$s = '';
		for ( $i++; $i > 0; $i = intdiv( $i - 1, 26 ) ) {
			$s = chr( 65 + ( $i - 1 ) % 26 ) . $s;
		}
		return $s;
	}

	private static function esc( $s ) {
		$s = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s );
		return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}
}

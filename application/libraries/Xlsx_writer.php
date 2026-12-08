<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Trình ghi file Excel (.xlsx - Office Open XML) gọn nhẹ, không phụ thuộc thư viện ngoài.
 * Hỗ trợ: nhiều sheet, style (font, nền, viền, căn lề, wrap, định dạng số), gộp ô,
 * độ rộng cột, chiều cao dòng, cố định dòng/cột (freeze), autofilter, công thức, ẩn lưới, in ngang.
 *
 *   $x = new Xlsx_writer();
 *   $h = $x->style(array('bold' => TRUE, 'color' => 'FFFFFF', 'fill' => 'D70018', 'border' => 'thin'));
 *   $s = $x->add_sheet('Tổng quan', array('widths' => array(6, 30, 18), 'freeze' => 'A4'));
 *   $x->row($s, array('STT', 'Tên', 'Doanh thu'), $h, 24);
 *   $x->row($s, array(1, 'iPhone', array('v' => 1000000, 's' => $money)));
 *   $x->download('bao-cao.xlsx');
 */
class Xlsx_writer {

	protected $sheets = array();
	protected $fonts = array();
	protected $fills = array();
	protected $borders = array();
	protected $numfmts = array();
	protected $xfs = array();
	protected $cache = array();
	public $title = 'Báo cáo';
	public $author = 'Mobile Shop';

	const FONT = 'Arial';

	public function __construct()
	{
		$this->fonts[] = '<font><sz val="10"/><name val="'.self::FONT.'"/><family val="2"/></font>';
		$this->fills[] = '<fill><patternFill patternType="none"/></fill>';
		$this->fills[] = '<fill><patternFill patternType="gray125"/></fill>';
		$this->borders[] = '<border><left/><right/><top/><bottom/><diagonal/></border>';
		$this->xfs[] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
	}

	/**
	 * Đăng ký style, trả về chỉ số xf.
	 * Khóa hỗ trợ: bold, italic, size, color (hex), underline, fill (hex), border ('thin'|'medium'|'bottom'|'top'|'none'),
	 *              border_color, align ('left'|'center'|'right'), valign, wrap, indent, numfmt ('money'|'int'|'pct'|'date'|chuỗi)
	 */
	public function style(array $d)
	{
		$key = serialize($d);
		if (isset($this->cache[$key])) return $this->cache[$key];

		$font = '<font>'.( ! empty($d['bold']) ? '<b/>' : '').( ! empty($d['italic']) ? '<i/>' : '').( ! empty($d['underline']) ? '<u/>' : '')
			.'<sz val="'.(isset($d['size']) ? $d['size'] : 10).'"/>'
			.(isset($d['color']) ? '<color rgb="FF'.strtoupper($d['color']).'"/>' : '')
			.'<name val="'.self::FONT.'"/><family val="2"/></font>';
		$fontId = $this->reg($this->fonts, $font);

		$fillId = 0;
		if ( ! empty($d['fill']))
		{
			$fillId = $this->reg($this->fills, '<fill><patternFill patternType="solid"><fgColor rgb="FF'.strtoupper($d['fill']).'"/><bgColor indexed="64"/></patternFill></fill>');
		}

		$borderId = 0;
		if ( ! empty($d['border']) && $d['border'] !== 'none')
		{
			$c = '<color rgb="FF'.strtoupper(isset($d['border_color']) ? $d['border_color'] : 'D9DEE7').'"/>';
			$side = function ($name, $on, $type) use ($c) { return $on ? "<$name style=\"$type\">$c</$name>" : "<$name/>"; };
			$b = $d['border'];
			$type = in_array($b, array('medium', 'top_medium', 'bottom_medium')) ? 'medium' : 'thin';
			$all = in_array($b, array('thin', 'medium'));
			$xml = '<border>'.$side('left', $all, $type).$side('right', $all, $type)
				.$side('top', $all || in_array($b, array('top', 'top_medium')), $type)
				.$side('bottom', $all || in_array($b, array('bottom', 'bottom_medium')), $type).'<diagonal/></border>';
			$borderId = $this->reg($this->borders, $xml);
		}

		$numId = 0;
		if ( ! empty($d['numfmt']))
		{
			$map = array('money' => '#,##0" ₫";[Red]-#,##0" ₫";"–"', 'int' => '#,##0;[Red]-#,##0;"–"', 'pct' => '0.0%', 'date' => 'dd/mm/yyyy hh:mm', 'dec' => '#,##0.0');
			$code = isset($map[$d['numfmt']]) ? $map[$d['numfmt']] : $d['numfmt'];
			$idx = array_search($code, $this->numfmts, TRUE);
			if ($idx === FALSE) { $this->numfmts[] = $code; $idx = count($this->numfmts) - 1; }
			$numId = 164 + $idx;
		}

		$align = '';
		{
			$align = '<alignment'.( ! empty($d['align']) ? ' horizontal="'.$d['align'].'"' : '')
				.' vertical="'.( ! empty($d['valign']) ? $d['valign'] : 'center').'"'
				.( ! empty($d['wrap']) ? ' wrapText="1"' : '').( ! empty($d['indent']) ? ' indent="'.(int) $d['indent'].'"' : '').'/>';
		}
		$xf = '<xf numFmtId="'.$numId.'" fontId="'.$fontId.'" fillId="'.$fillId.'" borderId="'.$borderId.'" xfId="0"'
			.($numId ? ' applyNumberFormat="1"' : '').' applyFont="1"'.($fillId ? ' applyFill="1"' : '').($borderId ? ' applyBorder="1"' : '')
			.($align ? ' applyAlignment="1">'.$align.'</xf>' : '/>');
		$this->xfs[] = $xf;
		return $this->cache[$key] = count($this->xfs) - 1;
	}

	protected function reg(array &$list, $xml)
	{
		$i = array_search($xml, $list, TRUE);
		if ($i !== FALSE) return $i;
		$list[] = $xml;
		return count($list) - 1;
	}

	/**
	 * @param array $o widths (mảng độ rộng theo thứ tự cột), freeze ('A5'), tab ('D70018'), landscape (bool), filter ('A4:H4')
	 */
	public function add_sheet($name, array $o = array())
	{
		$name = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name), 0, 31);
		$this->sheets[] = array('name' => $name, 'rows' => array(), 'merges' => array(), 'heights' => array(), 'o' => $o);
		return count($this->sheets) - 1;
	}

	/** Ghi 1 dòng. Ô có thể là giá trị hoặc array('v' => giá trị, 's' => style, 'f' => công thức). @return int số dòng */
	public function row($sheet, array $cells, $style = 0, $height = NULL)
	{
		$r = count($this->sheets[$sheet]['rows']) + 1;
		$row = array();
		foreach (array_values($cells) as $c)
		{
			$row[] = is_array($c) ? $c + array('s' => $style) : array('v' => $c, 's' => $style);
		}
		$this->sheets[$sheet]['rows'][$r] = $row;
		if ($height) $this->sheets[$sheet]['heights'][$r] = $height;
		return $r;
	}

	public function blank($sheet, $height = NULL)
	{
		return $this->row($sheet, array(), 0, $height);
	}

	public function current_row($sheet)
	{
		return count($this->sheets[$sheet]['rows']);
	}

	/** Đặt tùy chọn sheet sau khi tạo (freeze, filter, ...) */
	public function set_option($sheet, $key, $value)
	{
		$this->sheets[$sheet]['o'][$key] = $value;
	}

	public function merge($sheet, $range)
	{
		$this->sheets[$sheet]['merges'][] = $range;
	}

	public static function col($i)
	{
		$s = '';
		$i++;
		while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m).$s; $i = (int) (($i - $m) / 26); }
		return $s;
	}

	protected function x($s)
	{
		$s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s);
		return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
	}

	protected function sheet_xml($sh)
	{
		$o = $sh['o'];
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
		$xml .= '<sheetPr>'.( ! empty($o['tab']) ? '<tabColor rgb="FF'.$o['tab'].'"/>' : '').'<pageSetUpPr fitToPage="1"/></sheetPr>';
		$xml .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0"'.(isset($o['zoom']) ? ' zoomScale="'.(int) $o['zoom'].'"' : '').'>';
		if ( ! empty($o['freeze']) && preg_match('/^([A-Z]+)(\d+)$/', $o['freeze'], $m))
		{
			$colIdx = 0; foreach (str_split($m[1]) as $ch) $colIdx = $colIdx * 26 + (ord($ch) - 64); $colIdx--;
			$rowIdx = (int) $m[2] - 1;
			$attr = ($colIdx ? ' xSplit="'.$colIdx.'"' : '').($rowIdx ? ' ySplit="'.$rowIdx.'"' : '');
			$pane = $colIdx && $rowIdx ? 'bottomRight' : ($rowIdx ? 'bottomLeft' : 'topRight');
			$xml .= '<pane'.$attr.' topLeftCell="'.$o['freeze'].'" activePane="'.$pane.'" state="frozen"/><selection pane="'.$pane.'"/>';
		}
		$xml .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="18" customHeight="1"/>';
		if ( ! empty($o['widths']))
		{
			$xml .= '<cols>';
			foreach (array_values($o['widths']) as $i => $w) $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
			$xml .= '</cols>';
		}
		$xml .= '<sheetData>';
		foreach ($sh['rows'] as $r => $cells)
		{
			$h = isset($sh['heights'][$r]) ? ' ht="'.$sh['heights'][$r].'" customHeight="1"' : '';
			$xml .= '<row r="'.$r.'"'.$h.'>';
			foreach ($cells as $i => $c)
			{
				$ref = self::col($i).$r;
				$s = (int) $c['s'];
				if (isset($c['f']))
				{
					$xml .= '<c r="'.$ref.'" s="'.$s.'"><f>'.$this->x(ltrim($c['f'], '=')).'</f></c>';
				}
				elseif ($c['v'] === NULL || $c['v'] === '')
				{
					$xml .= '<c r="'.$ref.'" s="'.$s.'"/>';
				}
				elseif (is_int($c['v']) || is_float($c['v']))
				{
					$xml .= '<c r="'.$ref.'" s="'.$s.'"><v>'.$c['v'].'</v></c>';
				}
				else
				{
					$xml .= '<c r="'.$ref.'" s="'.$s.'" t="inlineStr"><is><t xml:space="preserve">'.$this->x($c['v']).'</t></is></c>';
				}
			}
			$xml .= '</row>';
		}
		$xml .= '</sheetData>';
		if ( ! empty($o['filter'])) $xml .= '<autoFilter ref="'.$o['filter'].'"/>';
		if ($sh['merges'])
		{
			$xml .= '<mergeCells count="'.count($sh['merges']).'">';
			foreach ($sh['merges'] as $m) $xml .= '<mergeCell ref="'.$m.'"/>';
			$xml .= '</mergeCells>';
		}
		$xml .= '<printOptions horizontalCentered="1"/><pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>';
		$xml .= '<pageSetup paperSize="9" orientation="'.( ! empty($o['landscape']) ? 'landscape' : 'portrait').'" fitToWidth="1" fitToHeight="0"/>';
		$xml .= '<headerFooter><oddFooter>&amp;L'.$this->x($this->author).'&amp;CTrang &amp;P / &amp;N&amp;R&amp;D</oddFooter></headerFooter>';
		return $xml.'</worksheet>';
	}

	protected function styles_xml()
	{
		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
		if ($this->numfmts)
		{
			$xml .= '<numFmts count="'.count($this->numfmts).'">';
			foreach ($this->numfmts as $i => $f) $xml .= '<numFmt numFmtId="'.(164 + $i).'" formatCode="'.$this->x($f).'"/>';
			$xml .= '</numFmts>';
		}
		$xml .= '<fonts count="'.count($this->fonts).'">'.implode('', $this->fonts).'</fonts>';
		$xml .= '<fills count="'.count($this->fills).'">'.implode('', $this->fills).'</fills>';
		$xml .= '<borders count="'.count($this->borders).'">'.implode('', $this->borders).'</borders>';
		$xml .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
		$xml .= '<cellXfs count="'.count($this->xfs).'">'.implode('', $this->xfs).'</cellXfs>';
		$xml .= '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';
		return $xml.'</styleSheet>';
	}

	/** Tạo file .xlsx, trả về đường dẫn file tạm */
	public function save($path = NULL)
	{
		$path = $path ?: tempnam(sys_get_temp_dir(), 'xlsx');
		$zip = new ZipArchive();
		$zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
		$n = count($this->sheets);
		$ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			.'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
			.'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			.'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			.'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
			.'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
		for ($i = 1; $i <= $n; $i++) $ct .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
		$zip->addFromString('[Content_Types].xml', $ct.'</Types>');
		$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			.'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			.'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
			.'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>');
		$now = gmdate('Y-m-d\TH:i:s\Z');
		$zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
			.'<dc:title>'.$this->x($this->title).'</dc:title><dc:creator>'.$this->x($this->author).'</dc:creator>'
			.'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified></cp:coreProperties>');
		$zip->addFromString('docProps/app.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>'.$this->x($this->author).'</Application></Properties>');
		$wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView activeTab="0"/></bookViews><sheets>';
		$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
		$defined = '';
		foreach ($this->sheets as $i => $sh)
		{
			$wb .= '<sheet name="'.$this->x($sh['name']).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
			$rels .= '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>';
			if ( ! empty($sh['o']['filter']))
			{
				$ref = preg_replace('/([A-Z]+)(\d+)/', '\$$1\$$2', $sh['o']['filter']);
				$defined .= '<definedName name="_xlnm._FilterDatabase" localSheetId="'.$i.'" hidden="1">\''.$this->x(str_replace("'", "''", $sh['name'])).'\'!'.$ref.'</definedName>';
			}
			$zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $this->sheet_xml($sh));
		}
		$wb .= '</sheets>'.($defined ? '<definedNames>'.$defined.'</definedNames>' : '').'</workbook>';
		$rels .= '<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
		$zip->addFromString('xl/workbook.xml', $wb);
		$zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
		$zip->addFromString('xl/styles.xml', $this->styles_xml());
		$zip->close();
		return $path;
	}

	public function download($filename)
	{
		$path = $this->save();
		while (ob_get_level()) ob_end_clean();
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="'.$filename.'"; filename*=UTF-8\'\''.rawurlencode($filename));
		header('Content-Length: '.filesize($path));
		header('Cache-Control: max-age=0');
		readfile($path);
		@unlink($path);
		exit;
	}
}

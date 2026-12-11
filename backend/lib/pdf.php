<?php
/**
 * Kabaro Resume Builder — server-side PDF generation.
 * Pure PHP (TCPDF) so it runs on ANY PHP host, including shared cPanel.
 * Layout mirrors the on-screen preview: A4 portrait, brand-green accents.
 */

require __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';

class KabaroPdf {
  private static $ACCENT = array(141, 198, 63);   // #8dc63f
  private static $DARK   = array(26, 32, 40);     // #1a2028
  private static $GREY   = array(102, 102, 102);
  private static $BODY   = array(85, 85, 85);

  /** Returns the PDF as a string, or false on failure.
   *  $debug (test-only): disables font subsetting + stream compression so the
   *  text is inspectable for automated assertions. Never used in production. */
  public static function generate ($data, $cfg, $debug = false) {
    try {
      return self::build($data, $cfg, $debug);
    } catch (Exception $e) {
      error_log('KabaroPdf: ' . $e->getMessage());
      return false;
    }
  }

  private static function build ($data, $cfg, $debug = false) {
    $pdf = new TCPDF('P', 'mm', 'A4');
    $pdf->SetCreator('Kabaro Ready! Resume Builder');
    $pdf->SetAuthor('Kabaro Ready!');
    $pdf->SetSubject('Seafarer Curriculum Vitae');
    $pdf->SetCompression(!$debug);
    if ($debug) $pdf->setFontSubsetting(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);

    // Unicode-capable DejaVu Sans (regular + bold); fall back to core Helvetica.
    $font = 'helvetica';
    try {
      $pdf->AddFont('dejavusans', '', '');
      $pdf->AddFont('dejavusans', 'B', '');
      $font = 'dejavusans';
    } catch (Exception $e) {
      error_log('KabaroPdf: dejavusans unavailable, using helvetica: ' . $e->getMessage());
    }

    $pi         = isset($data['personalInfo']) ? $data['personalInfo'] : array();
    $experience = isset($data['experience'])   ? $data['experience']   : array();
    $education  = isset($data['education'])    ? $data['education']    : array();
    $projects   = isset($data['projects'])     ? $data['projects']     : array();
    $skills     = isset($data['skills'])       ? $data['skills']       : array();

    $pageW  = $pdf->GetPageWidth();
    $rightX = $pageW - 15;

    // Pre-compute derived values
    $name = self::titleCase(self::val($pi, 'fullName'));
    if ($name === '') $name = 'Your Name';
    $rank = self::val($pi, 'rank');

    $contact = array();
    $email = self::val($pi, 'email');
    if ($email !== '') $contact[] = $email;
    $phone = self::val($pi, 'phone');
    if ($phone !== '') $contact[] = $phone;
    $dob = self::val($pi, 'dateOfBirth');
    if ($dob !== '') $contact[] = 'DOB: ' . $dob;
    $nat = self::val($pi, 'nationality');
    if ($nat !== '') $contact[] = $nat;
    $addr = self::val($pi, 'address');
    if ($addr !== '') $contact[] = $addr;

    $skillText = array();
    foreach ($skills as $s) {
      if (is_scalar($s) && (string) $s !== '') $skillText[] = (string) $s;
    }

    $hasAny = self::listHas($experience, array('company', 'position'))
           || self::listHas($education, array('school', 'degree'))
           || self::listHas($projects, array('title', 'link'))
           || count($skillText) > 0;

    $pdf->AddPage();

    // ── Header ──────────────────────────────────────────────────────────
    // Hierarchy: Name (large, bold) → Rank (uppercase eyebrow) → Contact line.
    // The name auto-shrinks when it would overflow the printable width.
    $pdf->SetFont($font, 'B', 22);
    if ($pdf->GetStringWidth($name) > 180) {
      $pdf->SetFont($font, 'B', 18);
      if ($pdf->GetStringWidth($name) > 180) $pdf->SetFont($font, 'B', 15);
    }
    $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    $pdf->Cell(0, 13, $name, 0, 1, 'C');

    if ($rank !== '') {
      $pdf->SetFont($font, 'B', 11);
      $pdf->SetTextColor(self::$ACCENT[0], self::$ACCENT[1], self::$ACCENT[2]);
      $pdf->Cell(0, 7.5, strtoupper($rank), 0, 1, 'C');
    }

    // "Made with KabaroReady" attribution chip (+ check when personal info is shared).
    if (!empty($data['attribution'])) {
      $pdf->SetFont($font, 'B', 9);
      $pdf->SetTextColor(255, 255, 255);
      $pdf->SetFillColor(self::$ACCENT[0], self::$ACCENT[1], self::$ACCENT[2]);
      $badge = (!empty($data['verified']) ? "\xE2\x9C\x93  " : '') . 'Made with KabaroReady';
      $bw = $pdf->GetStringWidth($badge) + 8;
      $x = ($pageW - $bw) / 2;
      $pdf->RoundedRect($x, $pdf->GetY() + 0.5, $bw, 6.5, 3.25, '1111', 'F');
      $pdf->SetXY($x, $pdf->GetY() + 0.5);
      $pdf->Cell($bw, 6.5, $badge, 0, 1, 'C');
      $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
      $pdf->Ln(2.5);
    }

    if (count($contact) > 0) {
      $pdf->SetFont($font, '', 9);
      $pdf->SetTextColor(self::$GREY[0], self::$GREY[1], self::$GREY[2]);
      $pdf->MultiCell(0, 5, implode('   |   ', $contact), 0, 'C', false);
      $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    }

    // green rule under header
    $pdf->Ln(2);
    $pdf->SetDrawColor(self::$ACCENT[0], self::$ACCENT[1], self::$ACCENT[2]);
    $pdf->SetLineWidth(0.9);
    $ruleY = $pdf->GetY() + 1;
    $pdf->Line(15, $ruleY, $rightX, $ruleY);
    $pdf->SetY($ruleY + 6);

    // ── Sections ────────────────────────────────────────────────────────
    if (self::listHas($experience, array('company', 'position'))) {
      self::section($pdf, $font, 'Work Experience');
      foreach ($experience as $item) {
        $position = self::val($item, 'position');
        if ($position === '') $position = 'Position';
        $company = self::val($item, 'company');
        $vessel  = self::val($item, 'vessel');
        $sub = $company;
        if ($company === '') $sub = $vessel;
        if ($company !== '' && $vessel !== '') $sub = $company . '  ·  ' . $vessel;
        self::item($pdf, $font, $position, $sub, self::val($item, 'duration'), self::val($item, 'description'));
      }
      $pdf->Ln(2);
    }

    if (self::listHas($education, array('school', 'degree'))) {
      self::section($pdf, $font, 'Education');
      foreach ($education as $item) {
        $degree = self::val($item, 'degree');
        if ($degree === '') $degree = 'Degree';
        self::item($pdf, $font, $degree, self::val($item, 'school'), self::val($item, 'year'), self::val($item, 'description'));
      }
      $pdf->Ln(2);
    }

    if (count($skillText) > 0) {
      self::section($pdf, $font, 'Skills');
      $pdf->SetFont($font, '', 9.5);
      $pdf->SetTextColor(self::$BODY[0], self::$BODY[1], self::$BODY[2]);
      $pdf->MultiCell(0, 5.5, implode('   •   ', $skillText), 0, 'L', false);
      $pdf->Ln(2);
    }

    if (self::listHas($projects, array('title', 'link'))) {
      self::section($pdf, $font, 'Projects / Licenses');
      foreach ($projects as $item) {
        $title = self::val($item, 'title');
        if ($title === '') $title = 'Title';
        self::item($pdf, $font, $title, self::val($item, 'link'), '', self::val($item, 'description'));
      }
      $pdf->Ln(2);
    }

    if (!$hasAny) {
      $pdf->SetFont($font, '', 10);
      $pdf->SetTextColor(self::$GREY[0], self::$GREY[1], self::$GREY[2]);
      $pdf->MultiCell(0, 6, 'This resume is empty — fill in the form and export again.', 0, 'C', false);
    }

    return $pdf->Output('', 'S');
  }

  // ── helpers ───────────────────────────────────────────────────────────

  /** Scalar string value of a map key ('' when missing/non-scalar). */
  private static function val ($map, $key) {
    if (!is_array($map) || !isset($map[$key]) || !is_scalar($map[$key])) return '';
    return (string) $map[$key];
  }

  /** True when any item in the list has any of the given keys filled in. */
  private static function listHas ($items, $keys) {
    if (!is_array($items) || count($items) === 0) return false;
    foreach ($items as $item) {
      if (!is_array($item)) continue;
      foreach ($keys as $k) {
        if (self::val($item, $k) !== '') return true;
      }
    }
    return false;
  }

  /**
   * Smart title-case, mirrors the on-screen preview: only words entered in
   * all-lowercase get capitalized ("oclares" → "Oclares", "dela-cruz" →
   * "Dela-Cruz"). Legitimate mixed-case names ("McDonald", "O'Neil") pass
   * through untouched.
   */
  private static function titleCase ($s) {
    if (!is_string($s)) return '';
    $s = trim($s);
    if ($s === '') return $s;
    $words = explode(' ', $s);
    $out = array();
    foreach ($words as $w) {
      if ($w !== '' && $w === strtolower($w)) {
        $replaced = preg_replace_callback("/(^|[-'\\s])(\\p{Ll})/u", function ($m) {
          return $m[1] . self::upperU($m[2]);
        }, $w);
        if ($replaced !== null) $w = $replaced;
      }
      $out[] = $w;
    }
    return implode(' ', $out);
  }

  /** UTF-8 aware single-char uppercaser with a safe ASCII fallback. */
  private static function upperU ($ch) {
    return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
  }

  private static function need ($pdf, $space) {
    $bottom = $pdf->GetPageHeight() - 15;
    if ($pdf->GetY() + $space > $bottom) $pdf->AddPage();
  }

  private static function section ($pdf, $font, $title) {
    self::need($pdf, 18);
    $pdf->Ln(4);
    $pdf->SetFillColor(self::$ACCENT[0], self::$ACCENT[1], self::$ACCENT[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont($font, 'B', 11);
    $pdf->Cell(0, 8, '  ' . strtoupper($title), 0, 1, 'L', true);
    $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    $pdf->Ln(1.5);
  }

  private static function item ($pdf, $font, $title, $sub, $right, $desc) {
    $pageW  = $pdf->GetPageWidth();
    $rightX = $pageW - 15;
    self::need($pdf, 20);
    $y = $pdf->GetY();

    $rightW = 0.0;
    if ($right !== '') {
      $pdf->SetFont($font, '', 9);
      $pdf->SetTextColor(self::$GREY[0], self::$GREY[1], self::$GREY[2]);
      $rightW = $pdf->GetStringWidth($right) + 4;
      $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    }

    $pdf->SetFont($font, 'B', 11);
    $titleW = ($rightX - 15) - $rightW;
    if ($titleW < 45) $titleW = 45;
    $pdf->MultiCell($titleW, 5.5, $title, 0, 'L', false);
    $yAfter = $pdf->GetY();

    if ($right !== '') {
      $pdf->SetFont($font, '', 9);
      $pdf->SetTextColor(self::$GREY[0], self::$GREY[1], self::$GREY[2]);
      $pdf->SetXY($rightX - $rightW, $y);
      $pdf->Cell($rightW, 5.5, $right, 0, 0, 'R');
      $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    }
    // make sure we are below the (possibly wrapped) title
    if ($yAfter > $pdf->GetY()) $pdf->SetY($yAfter);

    if ($sub !== '') {
      $pdf->SetFont($font, '', 9.5);
      $pdf->SetTextColor(self::$GREY[0], self::$GREY[1], self::$GREY[2]);
      $pdf->MultiCell(0, 5, $sub, 0, 'L', false);
    }
    if ($desc !== '') {
      $pdf->SetFont($font, '', 9);
      $pdf->SetTextColor(self::$BODY[0], self::$BODY[1], self::$BODY[2]);
      $pdf->MultiCell(0, 4.8, $desc, 0, 'L', false);
    }
    $pdf->SetTextColor(self::$DARK[0], self::$DARK[1], self::$DARK[2]);
    $pdf->Ln(2.5);
  }
}
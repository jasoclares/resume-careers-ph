<?php
declare(strict_types=1);

/**
 * Stage 2 PDF acceptance - "Made with KabaroReady" attribution chip.
 *
 * - attribution=true,  verified=true  -> chip with the check mark present
 * - attribution=true,  verified=false -> chip present, check mark absent
 * - attribution=false                 -> chip text absent entirely
 *
 * Run: php backend/tests/stage2_pdf_test.php
 * ($debug=true disables font subsetting + compression so text is greppable.)
 * With the Unicode font (DejaVu) TCPDF writes text as UTF-16BE bytestrings,
 * so needles are converted from UTF-8 to UTF-16BE before searching.
 */

require __DIR__ . '/../lib/pdf.php';

$fail = 0;
function Check (string $name, bool $cond): void {
  global $fail;
  echo ($cond ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
  if (!$cond) $fail++;
}

/** UTF-8 -> UTF-16BE (what TCPDF actually writes into the content stream). */
function toUtf16be (string $s): string {
  $r = @iconv('UTF-8', 'UTF-16BE', $s);
  return $r === false ? $s : $r;
}

/** True when $needle appears in the PDF bytes (ASCII or UTF-16BE encoding). */
function pdfTextSearch (string $pdfBytes, string $needle): bool {
  return strpos($pdfBytes, $needle) !== false || strpos($pdfBytes, toUtf16be($needle)) !== false;
}

$resume = array(
  'personalInfo' => array('fullName' => 'jasmar oclares', 'rank' => 'chief mate'),
  'experience' => array(),
  'education' => array(),
  'skills' => array('Navigation'),
  'projects' => array(),
);
$chip = 'Made with KabaroReady';
$checkedChip = "\xE2\x9C\x93  Made with KabaroReady"; // check mark + two spaces + chip text

$withCheck = KabaroPdf::generate(array_merge($resume, array('attribution' => true, 'verified' => true)), array(), true);
$noCheck   = KabaroPdf::generate(array_merge($resume, array('attribution' => true, 'verified' => false)), array(), true);
$noChip    = KabaroPdf::generate(array_merge($resume, array('attribution' => false, 'verified' => true)), array(), true);

file_put_contents(__DIR__ . '/_pdf_check.pdf', (string) $withCheck);
file_put_contents(__DIR__ . '/_pdf_nocheck.pdf', (string) $noCheck);
file_put_contents(__DIR__ . '/_pdf_plain.pdf', (string) $noChip);

Check('A0 valid PDF produced (attribution + check)', is_string($withCheck) && strncmp((string) $withCheck, '%PDF', 4) === 0);
Check('A1 attribution + check: chip text present', pdfTextSearch((string) $withCheck, $chip));
Check('A2 attribution + check: checked chip present', strpos((string) $withCheck, toUtf16be($checkedChip)) !== false);
Check('B1 attribution only: chip text present', pdfTextSearch((string) $noCheck, $chip));
Check('B2 attribution only: checked chip absent', strpos((string) $noCheck, toUtf16be($checkedChip)) === false);
Check('C1 no attribution: chip text absent', !pdfTextSearch((string) $noChip, $chip));

echo PHP_EOL . ($fail === 0 ? 'ALL PASS' : $fail . ' FAILURE(S)') . PHP_EOL;
exit($fail === 0 ? 0 : 1);
<?php
// Builds docs/optimizer-how-it-works.pdf with the project's mPDF.
// Run from the project folder:  php docs/build-optimizer-pdf.php
// Edit the text below, then run again to update the PDF.
$root = dirname(__DIR__) . '/';
require $root . 'vendor/autoload.php';

$work = sys_get_temp_dir() . '/kbm-optimizer-pdf';
@mkdir($work . '/tmp', 0777, true);
$logo = $root . 'public/assets/images/logo.png';

// Diagram: a board cut into bands, each band into panels (guillotine). Three small
// drawings without text; captions are in the HTML (mPDF clips SVG text).
$box = fn ($inner) => '<svg xmlns="http://www.w3.org/2000/svg" width="152" height="222" viewBox="0 0 152 222">'
    . '<rect x="1" y="1" width="150" height="220" fill="#ffffff" stroke="#333333" stroke-width="1.5"/>' . $inner . '</svg>';
$p = fn ($x, $y, $w, $h, $c = '#089DD5') => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" fill=\"$c\"/>";
$svgs = [
    'bands1.svg' => $box('<line x1="1" y1="89" x2="151" y2="89" stroke="#DF1C21" stroke-width="3"/>'
        . '<line x1="1" y1="164" x2="151" y2="164" stroke="#DF1C21" stroke-width="3"/>'),
    'bands2.svg' => $box($p(3, 3, 70, 84) . $p(77, 3, 42, 84) . $p(123, 3, 26, 84)
        . $p(3, 91, 96, 71) . $p(103, 91, 46, 71) . $p(3, 166, 146, 40)),
    'bands3.svg' => $box($p(3, 3, 70, 84) . $p(77, 3, 72, 50) . $p(77, 57, 34, 28, '#646464') . $p(115, 57, 34, 28, '#646464')
        . $p(3, 91, 146, 71) . $p(3, 166, 146, 40)),
];
foreach ($svgs as $name => $svg) {
    file_put_contents("$work/$name", $svg);
}
$d = $work;

$css = <<<CSS
body { font-family: dejavusans, sans-serif; font-size: 10pt; color: #333333; line-height: 1.45; }
h1 { color: #089DD5; font-size: 20pt; margin: 0 0 2mm 0; }
h2 { color: #089DD5; font-size: 13pt; margin: 6mm 0 2mm 0; border-bottom: 0.4mm solid #089DD5; padding-bottom: 1mm; }
p { margin: 0 0 2.5mm 0; }
.lead { color: #646464; font-size: 11pt; }
ul, ol { margin: 0 0 2.5mm 0; padding-left: 6mm; }
li { margin-bottom: 1.2mm; }
table { border-collapse: collapse; width: 100%; margin: 1mm 0 3mm 0; }
th { background: #089DD5; color: #ffffff; text-align: left; padding: 1.6mm 2mm; font-size: 9.5pt; }
td { border-bottom: 0.2mm solid #cccccc; padding: 1.4mm 2mm; font-size: 9.5pt; }
td.n { text-align: right; }
tr.total td { font-weight: bold; border-top: 0.4mm solid #333333; }
.note { background: #f2f2f2; border-left: 1.2mm solid #DF1C21; padding: 2mm 3mm; margin: 2mm 0 3mm 0; }
code { font-family: dejavusansmono, monospace; font-size: 8.8pt; color: #333333; }
.small { font-size: 8.5pt; color: #646464; }
CSS;

$html = <<<HTML
<table style="width:100%; margin:0 0 4mm 0;"><tr>
  <td style="border:none; padding:0; width:30mm;"><img src="{$logo}" style="height:18mm;"></td>
  <td style="border:none; padding:0 0 0 4mm; vertical-align:middle;">
    <h1>How the cutting optimizer works</h1>
    <div class="lead">Koisa Board Masters · December 2026</div>
  </td>
</tr></table>

<p>When a job is optimized, the system works out how to cut every panel from full boards, using as
few boards as possible. This note explains the rules it follows, how it builds a layout, and how it
compares with MaxCut.</p>

<h2>The rules</h2>
<ul>
  <li><b>Panel-saw cuts only.</b> Every cut runs straight from one edge to the other, of the board or of
      a piece already cut from it. Every layout can be cut on a panel saw.</li>
  <li><b>Saw kerf.</b> The blade width from <i>Blade Size</i> (5 mm now) is left between panels, but
      not along the board edges. The edges are not trimmed.</li>
  <li><b>Grain.</b> If a board has grain (<i>Has grain</i> on the board form), each panel is cut with
      its length along the grain and is <b>never rotated</b>. Boards without grain can have panels turned
      when that fits better.</li>
  <li><b>One job, its own boards.</b> A board used by a job belongs to that customer, even if only
      part of it is used. Offcuts are not reused and jobs are never mixed on a board. The goal is
      the fewest boards per job.</li>
  <li><b>Panels that cannot fit</b> (too big for the board, or too long across a grained board) are
      left out and logged. The job form already refuses them when they are entered.</li>
</ul>

<h2>How a layout is built</h2>
<table style="width:100%; margin:1mm 0 3mm 0;"><tr>
  <td style="border:none; text-align:center; width:33%;"><img src="{$d}/bands1.svg" style="height:38mm;"></td>
  <td style="border:none; text-align:center; width:33%;"><img src="{$d}/bands2.svg" style="height:38mm;"></td>
  <td style="border:none; text-align:center; width:33%;"><img src="{$d}/bands3.svg" style="height:38mm;"></td>
</tr><tr>
  <td style="border:none; text-align:center; vertical-align:top;" class="small"><b>1.</b> First cuts split the board into bands (red).</td>
  <td style="border:none; text-align:center; vertical-align:top;" class="small"><b>2.</b> Each band is cut into panels.</td>
  <td style="border:none; text-align:center; vertical-align:top;" class="small"><b>3.</b> Space beside a smaller panel gets its own cuts (grey).</td>
</tr></table>
<ol>
  <li><b>Group the panels.</b> Panels of the same size are treated as one type with a quantity.</li>
  <li><b>Build one board at a time.</b> For an empty board, the optimizer tries many candidate layouts
      and keeps the one that puts the most panel area on it. The candidates include:
      <ul>
        <li><b>Strip layouts</b> (the way MaxCut lays out boards): the board is cut into bands across or
            strips along. Each band is filled end to end with the <i>combination</i> of panels that uses
            the most of its length. This is worked out exactly, not by trial. The band sizes are chosen
            together so they fill the whole board.</li>
        <li><b>Leftover spaces</b> beside narrower panels get the same treatment again, up to three
            levels deep, and finally the largest panel that still fits.</li>
        <li><b>Placement rules</b>: panels taken in different orders (largest area, longest side, and
            others), placed where they fit tightest, with different choices for which cut to make first.</li>
      </ul></li>
  <li><b>Repeat good layouts.</b> If the chosen layout can be cut again with the panels still needed,
      it is repeated. Identical boards are grouped as one pattern, like MaxCut's
      <i>"Layout 12 (x3)"</i>, which makes the saw operator's work simpler.</li>
  <li><b>Try more than one plan.</b> The whole job is planned twice: once favouring the fullest board,
      and once favouring boards that use up the big panels first. The plan with fewer boards wins.</li>
  <li><b>Empty the last board if possible.</b> The pieces of the emptiest board are tried in the gaps
      left on the other boards. If they all fit, that board is dropped.</li>
</ol>
<p>The result is the same every time for the same cutting list. Layouts are saved in the cache, so the
results, cutting list and report pages load quickly after the first run. A changed cutting list is
optimized again automatically.</p>

<h2>Compared with MaxCut</h2>
<p>Test job <b>"Maggie"</b>: 234 rows, 1056 panels on 6 boards, using the same board sizes, 5 mm kerf
and grain settings as MaxCut's own report for this job.</p>
<table>
  <tr><th>Board</th><th>Size (mm)</th><th>Grain</th><th style="text-align:right;">MaxCut</th><th style="text-align:right;">KBM optimizer</th></tr>
  <tr><td>White Timsales</td><td>2430 × 1210</td><td>none</td><td class="n">76</td><td class="n">76</td></tr>
  <tr><td>White Ply 3mm</td><td>2430 × 1210</td><td>none</td><td class="n">29</td><td class="n">29</td></tr>
  <tr><td>Dunblane Grey</td><td>2740 × 1820</td><td>none</td><td class="n">16</td><td class="n">16</td></tr>
  <tr><td>Harvard Cherry</td><td>2430 × 1210</td><td>along length</td><td class="n">4</td><td class="n">4</td></tr>
  <tr><td>Block Board White</td><td>2430 × 1210</td><td>none</td><td class="n">1</td><td class="n">1</td></tr>
  <tr><td>White MDF 16mm</td><td>2730 × 1830</td><td>none</td><td class="n">1</td><td class="n">1</td></tr>
  <tr class="total"><td>Total boards</td><td></td><td></td><td class="n">127</td><td class="n">127</td></tr>
</table>
<p>White Timsales waste is 5.23% against MaxCut's 5.21%. Every layout was checked by a separate
program: no overlaps, kerf kept, nothing off the board, grain respected and every cut edge to edge.
The first optimization of this job takes about 9 seconds; after that it comes from the cache.</p>

<div class="note"><b>Settings that affect the result:</b> board length, width and <i>Has grain</i> /
grain direction (Materials › Boards), and the blade width (Blade Size). Changing them changes the
layouts the next time a job is optimized.</div>

<h2>For developers</h2>
<ul>
  <li><code>app/Libraries/CutOptimizer.php</code>: the optimizer itself, in plain PHP with no database.
      Input: panel width, length, quantity; board size, kerf and allowed orientations.</li>
  <li><code>app/Helpers/board_usage_helper.php</code>: <code>optimizeBoardUsage(jobId, boardName)</code>
      reads the job's cutting rows, runs the optimizer, caches the result and returns one entry per
      board with each panel's <code>x</code>, <code>y</code> and <code>rotated</code>
      (x runs across the board width, y along its length).</li>
  <li>After any change to the algorithm, raise <code>CutOptimizer::VERSION</code> so cached
      layouts are rebuilt, and re-run the Maggie comparison above.</li>
</ul>
HTML;

$mpdf = new \Mpdf\Mpdf([
    'format' => 'A4', 'margin_left' => 16, 'margin_right' => 16, 'margin_top' => 14, 'margin_bottom' => 16,
    'tempDir' => $work . '/tmp',
]);
$mpdf->SetTitle('How the cutting optimizer works - Koisa Board Masters');
$mpdf->SetAuthor('Koisa Board Masters');
$mpdf->SetHTMLFooter('<div style="text-align:center; font-size:8pt; color:#646464;">Koisa Board Masters · How the cutting optimizer works · Page {PAGENO} of {nb}</div>');
$mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
$mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
@mkdir($root . 'docs', 0777, true);
$mpdf->Output($root . 'docs/optimizer-how-it-works.pdf', \Mpdf\Output\Destination::FILE);
echo "ok\n";

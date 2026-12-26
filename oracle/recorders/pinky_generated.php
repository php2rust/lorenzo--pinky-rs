<?php
// Pinky\loadTemplateString() and transformString() on generated Inky
// documents, for crates/pinky/tests/generated_test.rs. The generator has a
// fixed seed.
//
// Output: a JSON list of {source, parsed, output}, one case per line: the
// saveHTML() of the loaded and of the transformed document. A source that is
// not UTF-8 is {"hex": ...}.
//
//   pinky_generated.php [COUNT] [SEED]
declare(strict_types=1);

require __DIR__ . '/../../upstream/lorenzo/pinky/src/pinky.php';

mt_srand((int) ($argv[2] ?? 1026));

function pick(array $list)
{
    return $list[mt_rand(0, count($list) - 1)];
}

function chance(int $percent): bool
{
    return mt_rand(1, 100) <= $percent;
}

const INKY = ['container', 'row', 'columns', 'columns', 'spacer', 'button', 'menu', 'item', 'callout', 'wrapper', 'block-grid', 'h-line', 'center', 'center'];
const HTML = ['p', 'div', 'span', 'b', 'a', 'table', 'tr', 'td', 'th', 'tbody', 'ul', 'li', 'h1', 'img', 'br', 'hr', 'pre', 'script', 'style', 'form', 'input', 'select', 'option',
    'textarea', 'custom-tag', 'o:p', 'html', 'body', 'head', 'title', 'meta', 'font', 'dl', 'dt', 'dd', 'i', 'em', 'label', 'object', 'map', 'area', 'iframe', 'fieldset', 'legend', 'svg', 'section'];
const ATTRIBUTES = ['class', 'class', 'class', 'id', 'style', 'align', 'href', 'data-href', 'target', 'size', 'size-sm', 'size-lg', 'small', 'large', 'large', 'no-expander', 'up', 'title', 'dir', 'src', 'name', 'checked', 'CLASS', 'data-x', 'xml:lang'];
const VALUES = ['', '1', '6', '12', '12.0', ' 12 ', '-12', '.5', '12.', '1e1', '+12', 'a', 'a  b', ' x ', 'expand', 'expanded small', 'x.row', 'row', 'text-center', '#', 'http://x.test/?a=1&b=2', 'a b', 'é', '日本', 'false', 'true', '&amp;', '&lt;x&gt;', '&eacute;', "it's", 'a&nbsp;b', "a\tb", "a\nb", '%20é', 'top', '_blank', "\xff"];
const TEXTS = ['text', ' ', "\n", "\n  ", ' a ', 'é', '日本 x', '&nbsp;', '&amp;', '&lt;', '&#160;', '&#x1F600;', '&unknown;', '&amp', '<', 'a < b', "\t", "\xff", 'x&#0;y', '&#128;', '"q"', "\u{a0}", '😀'];

function attribute(): string
{
    $value = pick(VALUES);
    return ' ' . pick(ATTRIBUTES) . pick(["=\"$value\"", "=\"$value\"", "=\"$value\"", "='" . str_replace("'", '', $value) . "'", '', '=' . preg_replace('/[\s"\'<>]/', '', $value)]);
}

function node(int $depth): string
{
    if ($depth <= 0 || chance(25)) {
        return chance(90) ? pick(TEXTS) : pick(['<!-- c -->', '<?pi x?>', '<!---->', '</p>', '</div>', '</td>', '<![CDATA[x]]>', '<!DOCTYPE html>']);
    }
    $name = chance(60) ? pick(INKY) : pick(HTML);
    $attributes = '';
    while (chance(45)) {
        $attributes .= attribute();
    }
    $children = '';
    $list = ['row' => 'columns', 'menu' => 'item', 'center' => 'menu', 'table' => 'tr', 'tr' => 'td'][$name] ?? null;
    for ($i = mt_rand(0, 4); $i > 0; $i--) {
        $children .= null !== $list && chance(50) ? "<$list" . (chance(40) ? attribute() : '') . '>' . node($depth - 2) . "</$list>" : node($depth - 1);
    }
    $open = chance(5) ? strtoupper($name) : $name;
    return "<$open$attributes" . (chance(3) ? '/>' : '>') . $children . (chance(92) ? "</$name>" : '');
}

function document(): string
{
    $body = '';
    for ($i = mt_rand(1, 3); $i > 0; $i--) {
        $body .= node(mt_rand(1, 6));
    }
    if (chance(15)) {
        $head = pick(['', '<title>é</title>', '<meta charset="utf-8">', '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">', '<meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1">', '<style>a > b { c: "é" }</style>']);
        $body = pick(['', '<!DOCTYPE html>', "<!doctype html>\n", '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">']) . "<html><head>$head</head><body>$body</body></html>";
    }
    return $body;
}

$out = [];
for ($i = (int) ($argv[1] ?? 400); $i > 0; $i--) {
    $source = document();
    if ('' === $source) {
        continue;
    }
    $case = [
        'source' => mb_check_encoding($source, 'UTF-8') ? $source : ['hex' => bin2hex($source)],
        'parsed' => Pinky\loadTemplateString($source)->saveHTML(),
        'output' => Pinky\transformString($source)->saveHTML(),
    ];
    foreach (['parsed', 'output'] as $key) {
        if (!mb_check_encoding($case[$key], 'UTF-8')) {
            $case[$key] = ['hex' => bin2hex($case[$key])];
        }
    }
    $out[] = json_encode($case, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
echo "[\n", implode(",\n", $out), "\n]\n";

<?php
// lorenzo/pinky vectors (crates/pinky/tests/data/pinky.json):
//
// - "pinky": every document lorenzo/pinky's own tests transform
//   (ComponentsTest and GridTest through assertSameDocuments(), EncodingTest
//   through its data provider), on its pinned checkout: the test, the Inky
//   source, the test's expected HTML, "parsed" (Pinky\loadTemplateString()
//   then saveHTML(): the HTML parser and serializer alone) and "output"
//   (Pinky\transformString() then saveHTML());
// - "inputs": the same two for the inputs below (every Inky component and
//   attribute the stylesheets read, and the HTML forms the parser and the
//   serializer treat specially), or the exception.
//
// Strings are base64; a saveHTML() that returned false is false. Errors are
// "Class: message".
// Output: crates/pinky/tests/data/pinky.json (scripts/record.sh).

namespace {
require '/work/upstream/lorenzo/pinky/src/pinky.php';
}

// PHPUnit's TestCase, as much of it as pinky's tests use.
namespace PHPUnit\Framework {
class TestCase
{
    public function assertEquals($expected, $actual): void
    {
    }

    public function assertXmlStringEqualsXmlString($expected, $actual): void
    {
    }
}
}

namespace {
function error(\Throwable $e): string
{
    return base64_encode(sprintf('%s: %s', $e::class, $e->getMessage()));
}

// The parser and serializer alone, and the whole transform.
function transform(string $source): array
{
    $record = ['source' => base64_encode($source)];
    try {
        $html = Pinky\loadTemplateString($source)->saveHTML();
        $record['parsed'] = false === $html ? false : base64_encode($html);
    } catch (\Throwable $e) {
        $record['parsed_error'] = error($e);
    }
    try {
        $html = Pinky\transformString($source)->saveHTML();
        $record['output'] = false === $html ? false : base64_encode($html);
    } catch (\Throwable $e) {
        $record['error'] = error($e);
    }

    return $record;
}

$out = ['pinky' => [], 'inputs' => []];

// pinky's tests: assertSameDocuments() records instead of comparing.
foreach (['ComponentsTest', 'GridTest'] as $class) {
    $source = file_get_contents("/work/upstream/lorenzo/pinky/tests/$class.php");
    eval('?>'.$source);
    $recording = 'Recording'.$class;
    eval(<<<PHP
        final class $recording extends $class
        {
            public array \$records = [];
            public string \$test = '';

            protected function assertSameDocuments(\$doc, \$expectedS)
            {
                \$this->records[] = ['test' => '$class::'.\$this->test, 'expected' => base64_encode(\$expectedS)] + transform(\$doc);
            }
        }
        PHP);
    $test = new $recording();
    foreach (get_class_methods($test) as $method) {
        if (str_starts_with($method, 'test')) {
            $test->test = $method;
            $test->$method();
        }
    }
    array_push($out['pinky'], ...$test->records);
}
eval('?>'.file_get_contents('/work/upstream/lorenzo/pinky/tests/EncodingTest.php'));
foreach (EncodingTest::provideStrings() as $i => [$expected, $input]) {
    $out['pinky'][] = ['test' => "EncodingTest::testMultiByteContent #$i", 'expected' => base64_encode($expected)] + transform($input);
}

$inputs = [
    // the HTML parser and serializer
    'ASCII only',
    'Hello <b>world</b>',
    '<p>a</p>',
    '<div>x</div>text',
    '  leading space',
    "line\nbreak",
    ' ',
    "\n",
    '<!-- only -->',
    '<!-- c --><p>x</p>',
    '<p>x</p><!-- c -->',
    '<!DOCTYPE html><html><head><title>T</title></head><body><p>x</p></body></html>',
    '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><container>x</container></body></html>',
    '<html><head><style>p { color: red; } a > b {}</style></head><body><container>x</container></body></html>',
    '<head><meta charset="utf-8"></head><container>x</container>',
    '<title>t</title><container>x</container>',
    '<script>if (a < b && c) {}</script><p>x</p>',
    '<p>a &amp; b &lt; c &gt; d "e" \'f\'</p>',
    '<p title="a &quot; b &amp; c < d > e \'f\'">x</p>',
    '<a href="http://x.test/a b?c=d&amp;e=é#f g">l</a>',
    '<img src="a b.png" alt="é">',
    '<p>é ü ñ — “q” € 日本</p>',
    '<p>&nbsp;&copy;&hellip;&#8364;&#x1F600;&eacute;</p>',
    "\xff<p>x\xe9</p>",
    '<P CLASS="X" ID=Y>Up</P>',
    '<input type="checkbox" checked disabled>',
    '<br><hr><br/><img src="i">',
    '<p>a<p>b',
    '<ul><li>a<li>b</ul>',
    '<table><tr><td>a<td>b</table>',
    '<table><row><columns>x</columns></row></table>',
    '<b>x<p>y</p>z</b>',
    "<pre>  a\n  b  </pre>",
    '<pre> </pre>',
    '<p>  a   b  </p>',
    "<div>\n  <p>x</p>\n  </div>",
    '<textarea> a </textarea>',
    '<span> </span>',
    '<p><span>a</span> <span>b</span></p>',
    '<p>a</p> <p>b</p>',
    "<p>a</p>\n\n<p>b</p>",
    '<td>orphan</td>',
    '<unknown-tag attr>x</unknown-tag>',
    '<foo:bar>x</foo:bar>',
    '<?php echo 1; ?><p>x</p>',
    '<![CDATA[x]]><p>y</p>',
    '</p>stray',
    '<p>unclosed <b>bold',
    '<svg><circle r="1"/></svg>',
    '<select><option selected>x</select>',
    '<a name="n"></a>',
    '<p style="">empty attr</p>',
    "<p a='1' b=2 c>x</p>",
    "<p>tab\there</p>",
    '<p>&unknown; &amp</p>',
    '<p>&#0; &#xD800; &#65;</p>',
    '<p>a<br>b</p>',
    '<center><p>x</p></center>',
    '<p><center><b>x</b></center></p>',
    // container
    '<container>x</container>',
    '<container class="a  b" id="i" style="s">x</container>',
    '<CONTAINER Class="Up">x</CONTAINER>',
    '<container title="é">x</container>',
    '<container></container>',
    "<container>\n  <row>\n    <columns>\n      a\n    </columns>\n  </row>\n</container>",
    // row and columns
    '<container><row><columns>a</columns><columns>b</columns></row></container>',
    '<row class="r" dir="rtl"><columns small="6" large="4" class="c" no-expander id="x">a</columns></row>',
    '<row><columns large="12">a</columns></row>',
    '<row><columns small="12">a</columns></row>',
    '<row><columns small="6">a</columns></row>',
    '<row><columns>a</columns></row>',
    '<row><columns no-expander="false">a</columns></row>',
    '<row><columns no-expander="true">a</columns></row>',
    '<row><columns no-expander="">a</columns></row>',
    '<row><columns><row><columns>n</columns></row></columns></row>',
    '<row><columns><div class="x.row">n</div></columns></row>',
    '<row><columns><div class="row">n</div></columns></row>',
    '<columns>orphan</columns>',
    '<row><p>a</p><columns>b</columns><columns>c</columns></row>',
    '<row>text<columns>b</columns></row>',
    '<row><!-- c --><columns>b</columns></row>',
    '<row><columns>a</columns><columns>b</columns><columns>c</columns><columns>d</columns><columns>e</columns></row>',
    '<row><columns large="abc">x</columns></row>',
    '<row><columns small="0">x</columns></row>',
    '<row><columns large="12.0">x</columns></row>',
    '<row><columns large=" 12 ">x</columns></row>',
    '<row><columns>a</columns> <columns>b</columns></row>',
    '<row></row>',
    // center
    '<center><p class="c" align="left">x</p></center>',
    '<center>text<p>x</p></center>',
    '<center><menu><item href="#">a</item></menu></center>',
    '<center><menu class="m"><item href="#" class="i" target="_blank">a</item></menu></center>',
    '<center><center>x</center></center>',
    '<center><!-- c --><p>x</p></center>',
    '<center><row><columns>x</columns></row></center>',
    '<center><spacer size="4"></spacer></center>',
    // spacer
    '<spacer></spacer>',
    '<spacer size="10" class="s"></spacer>',
    '<spacer size-sm="5" size-lg="20"></spacer>',
    '<spacer size-sm="5" size-lg="20" class="c"></spacer>',
    '<spacer size-sm="5"></spacer>',
    '<spacer size-lg="7" id="x"></spacer>',
    '<spacer size=""></spacer>',
    '<spacer size="10" size-sm="3"></spacer>',
    '<spacer>content</spacer>',
    '<spacer size="1"></spacer><spacer size="2"></spacer>',
    // button
    '<button href="#">B</button>',
    '<button>no href</button>',
    '<button href="#" data-href="d" target="_t" class="expand small" id="i" style="s">B</button>',
    '<button class="expanded" href="#">B</button>',
    '<button class="expand" data-href="d">B</button>',
    '<button href="#"><b>x</b> y</button>',
    '<button href="#">a</button><button href="#">b</button>',
    '<button href="a"><button href="b">x</button></button>',
    '<button href="http://x.test/?a=1&amp;b=é c">B</button>',
    // menu and item
    '<menu><item>a</item><item href="#" target="_t" class="c" id="i">b</item></menu>',
    '<menu class="vertical" id="m"><th>x</th></menu>',
    '<item href="#">orphan</item>',
    '<menu><p>x</p></menu>',
    '<menu></menu>',
    // callout, wrapper, block-grid, h-line
    '<callout class="primary" id="c">x</callout>',
    '<callout>x</callout>',
    '<wrapper id="w" class="h">x</wrapper>',
    '<wrapper>x</wrapper>',
    '<block-grid up="3" class="b" id="g"><td>x</td></block-grid>',
    '<block-grid>x</block-grid>',
    '<h-line>',
    '<h-line class="d" id="h"></h-line>',
    // the serializer's encodings (a Content-Type meta) and attribute quoting
    '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><p title="é">é 日</p></body></html>',
    '<html><head><meta http-equiv="content-type" content="text/html; Charset = UTF-8"></head><body><p>é</p></body></html>',
    '<html><head><meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1"></head><body><p title="é">é 日</p></body></html>',
    '<html><head><meta http-equiv="Content-Type" content="text/html"></head><body><p>é</p></body></html>',
    '<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><p>é</p>',
    '<html><head><meta charset="utf-8"></head><body><p>é</p></body></html>',
    '<p title=\'a "b"\'>x</p>',
    '<p title="it\'s">x</p>',
    '<a href="  x y" name="a b">l</a>',
    '<a href=\'x"y\'>l</a>',
    '<p name="a b" src="c d">x</p>',
    '<form action="a b"><img src="&#233;"></form>',
    '<A HREF="X Y">l</A>',
    '<p title="&{x} &amp; <!--y-->">x</p>',
    '<p title="&foo; &amp &#233; &#0;">x</p>',
    '<p title=a&amp;b>x</p>',
    '<p id=a id=b>x</p>',
    '<option selected="selected">a</option><input checked="no">',
    "<p>a\rb</p>",
    '<p>&lt;!-- x --&gt;</p>',
    // the parser's tree building
    '<p/>x',
    '<br></br>',
    '<p>a</br>b</p>',
    '<html><body></body></html>text after',
    '<html><body><p>x</p></body></html><!-- after -->',
    '<p>a</p></html>b',
    '<body><body class="x">y</body>',
    '<body>x</body><head><title>t</title></head>',
    '<html><html lang="x"><p>y</p>',
    '<head></head><head><title>t</title></head>',
    '<!--> x',
    '<!---> x',
    '<!-- a -- b --><p>x</p>',
    '<!-- x --!><p>y</p>',
    '<!-- unterminated',
    '<?xml version="1.0" encoding="utf-8"?><p>x</p>',
    '<!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01//EN"><body> <p>a</p> <p>b</p> </body>',
    '<!doctype html><p>x</p>',
    '<script>a</b>c</script>',
    '<style>a { b: "</p>" }</style>',
    '<textarea><b>x</b></textarea>',
    '<title><b>x</b></title>',
    '<li>a</li>',
    '<a href="x">a<a href="y">b</a>',
    '<p><div>x</div></p>',
    '<p><table><tr><td>x</td></tr></table></p>',
    '<table><tr><td>a</td></tr><row><columns>b</columns></row></table>',
    '<div><row><columns>a</columns></row></div>',
    '<h1><p>x</p></h1>',
    '<ul><row><columns>a</columns></row></ul>',
    '<span><container>x</container></span>',
    '<b><row><columns>a</columns></row></b>',
    '< p>x',
    '<p>a < b</p>',
    '<p>a <3 b</p>',
    '<1>x',
    '<_x>y</_x>',
    '<p>x</p   >',
    '<p>x</p foo>',
    '<p class="a"class="b">x</p>',
    '<p =x>y</p>',
    '<p a=>y</p>',
    '<p a="x>y</p>',
    '<center><callout>x</callout><wrapper>y</wrapper><h-line></h-line><block-grid up="2">z</block-grid></center>',
    '<center><button href="#" class="c">B</button></center>',
    '<center><menu><item class="x">a</item><item>b</item></menu></center>',
    '<div class="a"><columns>x</columns></div>',
    '<div id="a" class="b"><columns>x</columns><columns>y</columns></div>',
    '<columns>a</columns><columns>b</columns>',
    // whole emails
    '<container><spacer size="16"></spacer><row><columns><h1>Title</h1><p>Text é</p><button href="#">Go</button></columns></row></container>',
    '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Mail</title><style>.x{}</style></head><body><table class="body"><tr><td class="center" align="center" valign="top"><center><container><row><columns small="12" large="6"><p>Hi</p></columns><columns small="12" large="6"><callout class="secondary"><p>Note</p></callout></columns></row><h-line></h-line><wrapper class="footer"><menu><item href="https://x.test/a">A</item><item href="https://x.test/b">B</item></menu></wrapper></container></center></td></tr></table></body></html>',
];
foreach ($inputs as $input) {
    $out['inputs'][] = transform($input);
}

echo json_encode($out, \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR), "\n";
}

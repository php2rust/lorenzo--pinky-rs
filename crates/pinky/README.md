<a href="https://php2rust.io"><img src="https://raw.githubusercontent.com/php2rust/.github/main/php2rust.svg" alt="php2rust — PHP to Rust" width="360" height="88"></a>

[Website](https://php2rust.io) · [All projects](https://github.com/php2rust)

_php2rust is an independent project. It is not affiliated with, or endorsed by, the authors of the original PHP software._

# php2rs-lorenzo-pinky

An unofficial Rust port of [lorenzo/pinky](https://github.com/lorenzo/pinky)
1.1.0: the Inky email templating language to HTML.

[Documentation](https://docs.rs/php2rs-lorenzo-pinky) ·
[Source](https://github.com/php2rust/lorenzo--pinky-rs/tree/main/crates/pinky) ·
[Original PHP package](https://github.com/lorenzo/pinky)

```toml
[dependencies]
php2rs-lorenzo-pinky = "0.1.0"
```

```rust
use php2rs_lorenzo_pinky::{php_dom_html, transform_string};

let document = transform_string(br##"<button href="#">Go</button>"##).expect("not empty");
let html = php_dom_html::save_html(&document, false)?;
assert!(String::from_utf8_lossy(&html).contains(r#"<table class="button">"#));
```

The HTML parser and serializer are the module `dom_html` of
[php2rs-compatibility-tools](https://github.com/php2rust/compatibility-tools)
(libxml2 2.9.14, MIT). lorenzo/pinky is copyright (c) José Lorenzo Rodríguez.

Not affiliated with or endorsed by Inky or libxml2. MIT, as the original: see
LICENSE and LICENSE-UPSTREAM for the licenses and copyright notices.

## Backends

pinky runs `DOMDocument::loadHTML()` (libxml2's HTML 4 parser), two XSL
stylesheets (libxslt), then the caller's `saveHTML()` (libxml2's HTML
serializer). The output depends on all three: how libxml repairs markup
(implied `html`, `body` and `p`, auto-closed elements, dropped misplaced
tags), the stylesheets' attribute order and `position()`, and how the
serializer writes entities, URI attributes and boolean attributes.

| PHP library | Rust | Why |
|---|---|---|
| libxml2's HTML parser and serializer (`DOMDocument::loadHTML()`, `saveHTML()`) | `dom_html` of [php2rs-compatibility-tools](https://github.com/php2rust/compatibility-tools), libxml2 2.9.14's parser and serializer (re-exported as `php2rs_lorenzo_pinky::php_dom_html`) | the Rust HTML parsers build a different tree: html5ever (scraper, kuchikiki) follows the WHATWG algorithm, not libxml's HTML 4 repairs; xmloxide's HTML mode (tried first) differs from libxml on implied elements and auto-closing; the libxml crate binds the C library, which needs `unsafe`; inky-core transforms Inky with its own rules and serializer, not pinky's stylesheets |
| libxslt with pinky's `inky.xsl` and `inky-center.xsl` | `src/lib.rs`: each template as a Rust function over the tree, with XSLT's `position()`/`last()` over the selected nodes, attribute replacement in place and `xsl:strip-space` | the stylesheets are fixed; the Rust XSLT engines (xrust, xee) are XSLT 3 or incomplete and would still need libxml's tree |
| mbstring `mb_encode_numericentity()` | `encode_numeric_entities()` | Rust's `utf8_chunks()` gives the same invalid sequences mbstring replaces with `?` |

The parsed tree (`loadTemplateString()` then `saveHTML()`) and the output
(`transformString()` then `saveHTML()`) are checked separately against
PHP for every recorded input.

## Contract

| Contract | Source | Evidence |
|---|---|---|
| `transform_string()`, `load_template_string()`, `transform_dom()` (`Pinky\transformString()`, `loadTemplateString()`, `transformDOM()`): every component of `inky.xsl` and `inky-center.xsl` (container, row, columns, spacer, button, menu, item, callout, wrapper, block-grid, h-line, center); `DOMDocument::loadHTML()`'s `ValueError` for `''` (`EmptySource`) | `src/pinky.php`, `src/inky.xsl`, `src/inky-center.xsl` | pinky's ComponentsTest, GridTest and EncodingTest (45 recorded cases), output and parsed tree byte for byte as PHP 8.4.27 on libxml2 2.9.14 |
| `transform_file()`, `load_template_file()`, `transform_many_files()`, `transform_many_strings()`, `transform_many_docs()` | `src/pinky.php` | `tests/functions_test.rs` (upstream has no tests for them) |
| `loadHTML()` and `saveHTML()` for these documents: implied and auto-closed elements, misplaced `html`/`head`/`body`, comments, processing instructions, doctypes, character and entity references, `script`/`style` content, the 100-character name limit, NUL; HTML 4 entity names or `&#N;` for non-ASCII, raw UTF-8 or Latin-1 under a `Content-Type` meta charset, URI attribute escaping, boolean attributes, the format newlines | `dom_html` | 199 edge inputs recorded from PHP, parsed tree and output |

`tests/data/pinky.json` is recorded by `oracle/recorders/pinky.php`, and 400 generated
documents (`pinky_generated.json`) by `pinky_generated.php` (`scripts/record.sh`).

## Differences

See [docs/differences.md](https://github.com/php2rust/lorenzo--pinky-rs/blob/main/docs/differences.md).

# php2rust-pinky

A port of [lorenzo/pinky](https://github.com/lorenzo/pinky) 1.1.0, the
Inky templating language to HTML (library name `php2rust_pinky`).
lorenzo/pinky is copyright (c) José Lorenzo Rodríguez, MIT
([LICENSE-UPSTREAM](../../LICENSE-UPSTREAM)); the HTML parser and
serializer are php2rust-dom-html, in
[php2rust-compatibility-tools](https://github.com/php2rust/compatibility-tools/tree/main/crates/php2rust-dom-html)
(libxml2 2.9.14, MIT). Unofficial, not affiliated with or endorsed by Inky
or libxml2.

It was written in [twigphp--Twig-rs](https://github.com/php2rust/twigphp--Twig-rs)
for twig/inky-extra's `inky_to_html` filter, and moved here with its
history; Twig-rs depends on it by git rev.

```rust
let doc = php2rust_pinky::transform_string(b"<button href=\"#\">Go</button>")?;
let html = php2rust_pinky::php_dom_html::save_html(&doc, false)?;
```

## Backends

pinky runs `DOMDocument::loadHTML()` (libxml2's HTML 4 parser), two XSL
stylesheets (libxslt), then the caller's `saveHTML()` (libxml2's HTML
serializer). The output depends on all three: how libxml repairs markup
(implied `html`, `body` and `p`, auto-closed elements, dropped misplaced
tags), the stylesheets' attribute order and `position()`, and how the
serializer writes entities, URI attributes and boolean attributes.

| PHP library | Rust | Why |
|---|---|---|
| libxml2's HTML parser and serializer (`DOMDocument::loadHTML()`, `saveHTML()`) | [php2rust-dom-html](https://github.com/php2rust/compatibility-tools/tree/main/crates/php2rust-dom-html) (php2rust-compatibility-tools), libxml2 2.9.14's parser and serializer (re-exported as `php2rust_pinky::php_dom_html`) | the Rust HTML parsers build a different tree: html5ever (scraper, kuchikiki) follows the WHATWG algorithm, not libxml's HTML 4 repairs; xmloxide's HTML mode (tried first) differs from libxml on implied elements and auto-closing; the libxml crate binds the C library, which needs `unsafe`; inky-core transforms Inky with its own rules and serializer, not pinky's stylesheets |
| libxslt with pinky's `inky.xsl` and `inky-center.xsl` | `src/lib.rs`: each template as a Rust function over the tree, with XSLT's `position()`/`last()` over the selected nodes, attribute replacement in place and `xsl:strip-space` | the stylesheets are fixed; the Rust XSLT engines (xrust, xee) are XSLT 3 or incomplete and would still need libxml's tree |
| mbstring `mb_encode_numericentity()` | `encode_numeric_entities()` | Rust's `utf8_chunks()` gives the same invalid sequences mbstring replaces with `?` |

The parsed tree (`loadTemplateString()` then `saveHTML()`) and the output
(`transformString()` then `saveHTML()`) are checked separately against
PHP for every recorded input.

## Contract

| Contract | Source | Evidence |
|---|---|---|
| `transform_string()`, `load_template_string()`, `transform_dom()` (`Pinky\transformString()`, `loadTemplateString()`, `transformDOM()`): every component of `inky.xsl` and `inky-center.xsl` (container, row, columns, spacer, button, menu, item, callout, wrapper, block-grid, h-line, center); `DOMDocument::loadHTML()`'s `ValueError` for `''` (`EmptySource`) | `src/pinky.php`, `src/inky.xsl`, `src/inky-center.xsl` | pinky's ComponentsTest, GridTest and EncodingTest (45 recorded cases), output and parsed tree byte for byte as PHP 8.4.27 on libxml2 2.9.14 |
| `loadHTML()` and `saveHTML()` for these documents: implied and auto-closed elements, misplaced `html`/`head`/`body`, comments, processing instructions, doctypes, character and entity references, `script`/`style` content, the 100-character name limit, NUL; HTML 4 entity names or `&#N;` for non-ASCII, raw UTF-8 or Latin-1 under a `Content-Type` meta charset, URI attribute escaping, boolean attributes, the format newlines | php2rust-dom-html | 199 edge inputs recorded from PHP, parsed tree and output |

`tests/data/pinky.json` is recorded by `oracle/recorders/pinky.php`
(`scripts/record.sh`).

## Known differences from PHP

| Area | PHP | This port | Why |
|---|---|---|---|
| Other libxml2 versions | PHP on libxml2 2.13 and later writes and repairs some markup differently | libxml2 2.9.14 (Debian bookworm, the oracle) | one version's rules; the recordings name it |
| A `Content-Type` meta charset other than UTF-8, ISO-8859-1 or US-ASCII | `saveHTML()` converts with iconv (and writes nothing for a charset iconv does not know) | php2rust-dom-html's `SaveError` | php2rust-dom-html refuses what it cannot write as libxml does; no recorded input uses another charset |
| libxml's parse errors | collected and discarded (`libxml_use_internal_errors()`) | not produced | nothing reads them |

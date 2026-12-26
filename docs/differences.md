# Differences from PHP

This is the complete list of the known differences between
`php2rs-lorenzo-pinky` and `lorenzo/pinky` 1.1.0. Each one has its reason, and the test
that fixes the behaviour of the port.

Review: tests and source compared with the PHP source on 2026-12-26
(`parity/ported-test-audit.tsv`). The recorded data in `crates/*/tests/data` gives the same
results as PHP. In the review, 25,000 more generated documents were compared with
PHP on libxml2 2.9.14; they are not in the repository. They gave no difference that is not in
this list.
Approved by the owner on 2026-12-26.

| No. | In PHP | In this port | Reason | Test |
|---|---|---|---|---|
| 1 | The HTML parser and serializer are those of the installed libxml2. Version 2.13 and later repair and write some HTML in another way. | They are always those of libxml2 2.9.14. | A port has one set of rules. | `pinky_test.rs` |
| 2 | `saveHTML()` converts a document whose `Content-Type` meta tag names another character set than UTF-8, ISO-8859-1 or US-ASCII. | `save_html()` of `php2rs-compatibility-tools` gives a `SaveError`. See [issue 4](https://github.com/php2rust/lorenzo--pinky-rs/issues/4). | PHP uses the iconv library for this. | `functions_test.rs::a_document_with_another_charset_cannot_be_saved` |
| 3 | `transformFile()` and `loadTemplateFile()` give a warning and then a `ValueError` for a file that cannot be read. | They give only the error (`EmptySource`). | The port gives no PHP warnings. | `functions_test.rs::a_file_that_cannot_be_read_is_an_empty_source` |
| 4 | `createInkyProcessor()` and `transformWithProcessor()` give and use `XSLTProcessor` objects, so a program can use other stylesheets. | These two functions do not exist. The two stylesheets of the package are Rust code. | Rust has no XSLT 1.0 engine that works on this document tree. | None |
| 5 | The parse errors of libxml are collected and then discarded. | There are no parse errors. | No code reads them. | None |

//! The functions of pinky.php that upstream does not test.
//!
//! Upstream: none

use std::path::Path;
use std::{env, fs, process};

use php2rs_compatibility_tools::dom_html::{Document, SaveError, save_html};
use php2rs_lorenzo_pinky::{
    EmptySource, load_template_file, transform_file, transform_many_docs, transform_many_files,
    transform_many_strings, transform_string,
};

const SOURCE: &str = "<h-line></h-line>";

fn html(doc: &Document) -> String {
    String::from_utf8(save_html(doc, false).unwrap()).unwrap()
}

#[test]
fn files_give_the_same_as_their_text() {
    let file = env::temp_dir().join(format!("pinky-{}.html", process::id()));
    fs::write(&file, SOURCE).unwrap();
    let expected = html(&transform_string(SOURCE.as_bytes()).unwrap());

    let one = transform_file(&file);
    let loaded = load_template_file(&file).unwrap();
    let many: Vec<_> = transform_many_files([("a", &file)]).collect();
    fs::remove_file(&file).unwrap();

    assert_eq!(expected, html(&one.unwrap()));
    assert_eq!("a", many[0].0);
    assert_eq!(expected, html(many[0].1.as_ref().unwrap()));
    for (key, doc) in transform_many_docs([(7, &loaded)]) {
        assert_eq!((7, &expected), (key, &html(&doc)));
    }
}

#[test]
fn an_empty_source_does_not_stop_the_others() {
    let many: Vec<_> = transform_many_strings([(0, ""), (1, SOURCE)]).collect();

    assert_eq!(Some(EmptySource), many[0].1.as_ref().err().copied());
    assert!(many[1].1.is_ok());
}

/// PHP also gives the warning of `file_get_contents()`.
#[test]
fn a_file_that_cannot_be_read_is_an_empty_source() {
    let result = transform_file(Path::new("/no/such/file.html"));

    assert_eq!(Some(EmptySource), result.err());
}

/// PHP writes the document in this charset with iconv.
#[test]
fn a_document_with_another_charset_cannot_be_saved() {
    let doc = transform_string(
        b"<meta http-equiv=\"Content-Type\" content=\"text/html; charset=windows-1252\"><p>e</p>",
    )
    .unwrap();

    assert_eq!(Some(SaveError), save_html(&doc, false).err());
}

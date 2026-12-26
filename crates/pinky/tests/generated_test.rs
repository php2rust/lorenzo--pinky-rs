//! Generated Inky documents against PHP's answers
//! (`scripts/record.sh`, `data/pinky_generated.json`).
//!
//! Upstream: none

use std::fs;
use std::path::Path;

use php2rs_compatibility_tools::dom_html::save_html;
use php2rs_lorenzo_pinky::{load_template_string, transform_dom};
use serde_json::Value as Json;

/// A recorded string: JSON text, or `{"hex": ...}` for bytes that are not
/// UTF-8.
fn text(value: &Json) -> Vec<u8> {
    value.as_str().map_or_else(
        || {
            value["hex"]
                .as_str()
                .unwrap()
                .as_bytes()
                .chunks(2)
                .map(|p| u8::from_str_radix(str::from_utf8(p).unwrap(), 16).unwrap())
                .collect()
        },
        |s| s.as_bytes().to_vec(),
    )
}

#[test]
fn generated_documents_match_php() {
    let path = Path::new(env!("CARGO_MANIFEST_DIR")).join("tests/data/pinky_generated.json");
    let cases: Vec<Json> = serde_json::from_str(&fs::read_to_string(path).unwrap()).unwrap();
    let mut failures = Vec::new();
    for case in &cases {
        let doc = load_template_string(&text(&case["source"])).unwrap();
        let parsed = save_html(&doc, true).unwrap();
        let output = save_html(&transform_dom(&doc), false).unwrap();
        for (what, got) in [("parsed", parsed), ("output", output)] {
            let expected = text(&case[what]);
            if got != expected {
                failures.push(format!(
                    "{what} of {}\n  PHP:  {:?}\n  Rust: {:?}",
                    case["source"],
                    String::from_utf8_lossy(&expected),
                    String::from_utf8_lossy(&got)
                ));
            }
        }
    }
    assert!(
        failures.is_empty(),
        "{} of {} differ:\n{}",
        failures.len(),
        cases.len(),
        failures.join("\n")
    );
}

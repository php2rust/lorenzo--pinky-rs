//! The integration tests, one binary (Cargo.toml `autotests = false`).
//!
//! Upstream: none

#![allow(
    clippy::expect_used,
    clippy::unwrap_used,
    reason = "test code; a panic is a test failure"
)]

mod functions_test;
mod generated_test;
mod pinky_test;

use php2rs_compatibility_tools::value::base64;
use serde_json::Value as Json;

/// The recorded vectors (`oracle/recorders/pinky.php`).
fn data() -> Json {
    serde_json::from_str(include_str!("data/pinky.json")).unwrap()
}

/// A base64 string of the recording.
fn bytes(json: &Json) -> Vec<u8> {
    base64::decode(json.as_str().expect("base64").as_bytes())
}

use typed_results::{FakeExecutor, Output, Runner};

fn main() {
    let mut runner = Runner::new(FakeExecutor(Ok(Output("ok".into()))), 1);
    runner.start("cargo test");
}

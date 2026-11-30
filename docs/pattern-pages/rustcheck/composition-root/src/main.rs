use composition_root::{LocalExecutor, Output, Runner};

fn main() {
    // Composition root: the one place a concrete executor is built.
    let executor = LocalExecutor::new("/bin/sh");
    let runner = Runner::new(executor);

    match runner.start("echo started") {
        Ok(Output(text)) => print!("{text}"),
        Err(error) => eprintln!("{error:?}"),
    }
}

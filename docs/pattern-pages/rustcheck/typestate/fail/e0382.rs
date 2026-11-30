struct DraftTask {
    command: String,
}

struct ReadyTask {
    command: String,
}

impl DraftTask {
    fn validate(self) -> Option<ReadyTask> {
        Some(ReadyTask { command: self.command })
    }
}

fn main() {
    let draft = DraftTask { command: "cargo test".to_string() };
    let ready = draft.validate();
    let again = draft.validate();
    println!("{}", ready.is_some() && again.is_some());
    let _ = |r: ReadyTask| r.command;
}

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

impl ReadyTask {
    fn start(self) -> String {
        self.command
    }
}

fn main() {
    let draft = DraftTask { command: "cargo test".to_string() };
    let running = draft.start();
    println!("{running}");
    let _ = DraftTask::validate;
}

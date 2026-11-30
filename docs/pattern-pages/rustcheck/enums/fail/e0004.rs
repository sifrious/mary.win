enum TaskState {
    Queued,
    Running { progress: u8 },
    Failed { message: String },
    Completed { output: String },
    Cancelled,
}

fn label(state: &TaskState) -> String {
    match state {
        TaskState::Queued => "queued".to_string(),
        TaskState::Running { progress } => format!("running {progress}%"),
        TaskState::Failed { message } => format!("failed: {message}"),
        TaskState::Completed { output } => format!("done: {output}"),
    }
}

fn main() {
    println!("{}", label(&TaskState::Cancelled));
    let _ = (TaskState::Queued, TaskState::Running { progress: 0 });
}

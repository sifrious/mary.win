#[derive(Debug, PartialEq)]
pub enum TaskState {
    Queued,
    Running { progress: u8 },
    Failed { message: String },
    Completed { output: String },
    Cancelled,
}

pub fn label(state: &TaskState) -> String {
    match state {
        TaskState::Queued => "queued".to_string(),
        TaskState::Running { progress } => format!("running {progress}%"),
        TaskState::Failed { message } => format!("failed: {message}"),
        TaskState::Completed { output } => format!("done: {output}"),
        TaskState::Cancelled => "cancelled".to_string(),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn every_state_has_a_label() {
        assert_eq!(label(&TaskState::Queued), "queued");
        assert_eq!(label(&TaskState::Running { progress: 40 }), "running 40%");
        assert_eq!(label(&TaskState::Failed { message: "exit 1".into() }), "failed: exit 1");
        assert_eq!(label(&TaskState::Completed { output: "ok".into() }), "done: ok");
        assert_eq!(label(&TaskState::Cancelled), "cancelled");
    }

    #[test]
    fn the_type_still_accepts_a_progress_of_250() {
        assert_eq!(label(&TaskState::Running { progress: 250 }), "running 250%");
    }
}

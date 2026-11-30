#[derive(Debug, Clone, PartialEq)]
pub struct TaskId(pub String);

pub struct RunnerState {
    pub running: Vec<TaskId>,
    pub capacity: usize,
}

impl RunnerState {
    pub fn is_full(&self) -> bool {
        self.running.len() >= self.capacity
    }
}

pub enum RunnerCommand {
    Start(TaskId),
    Cancel(TaskId),
}

#[derive(Debug, PartialEq)]
pub enum Decision {
    StartNow,
    CancelRunning,
}

#[derive(Debug, PartialEq)]
pub enum Rejection {
    Busy,
    UnknownTask,
}

pub fn decide(state: &RunnerState, command: &RunnerCommand) -> Result<Decision, Rejection> {
    match command {
        RunnerCommand::Start(_) if state.is_full() => Err(Rejection::Busy),
        RunnerCommand::Start(_) => Ok(Decision::StartNow),
        RunnerCommand::Cancel(id) if state.running.contains(id) => Ok(Decision::CancelRunning),
        RunnerCommand::Cancel(_) => Err(Rejection::UnknownTask),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn id(raw: &str) -> TaskId {
        TaskId(raw.to_string())
    }

    #[test]
    fn start_is_busy_when_the_slot_is_taken() {
        let state = RunnerState { running: vec![id("t-1")], capacity: 1 };

        assert_eq!(decide(&state, &RunnerCommand::Start(id("t-2"))), Err(Rejection::Busy));
    }

    #[test]
    fn two_callers_with_the_same_facts_both_get_start_now() {
        let state = RunnerState { running: vec![], capacity: 1 };

        assert_eq!(decide(&state, &RunnerCommand::Start(id("t-1"))), Ok(Decision::StartNow));
        assert_eq!(decide(&state, &RunnerCommand::Start(id("t-2"))), Ok(Decision::StartNow));
    }

    #[test]
    fn cancel_is_decided_from_the_running_list() {
        let state = RunnerState { running: vec![id("t-1")], capacity: 1 };

        assert_eq!(decide(&state, &RunnerCommand::Cancel(id("t-1"))), Ok(Decision::CancelRunning));
        assert_eq!(decide(&state, &RunnerCommand::Cancel(id("t-9"))), Err(Rejection::UnknownTask));
    }
}

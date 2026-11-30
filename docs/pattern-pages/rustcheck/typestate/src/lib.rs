#[derive(Debug, PartialEq)]
pub struct ValidationError;

#[derive(Debug)]
pub struct DraftTask {
    command: String,
}

#[derive(Debug, PartialEq)]
pub struct ReadyTask {
    command: String,
}

#[derive(Debug, PartialEq)]
pub struct RunningTask {
    command: String,
}

impl DraftTask {
    pub fn new(command: &str) -> Self {
        Self { command: command.to_string() }
    }

    pub fn validate(self) -> Result<ReadyTask, ValidationError> {
        if self.command.is_empty() {
            return Err(ValidationError);
        }
        Ok(ReadyTask { command: self.command })
    }
}

impl ReadyTask {
    pub fn start(self) -> RunningTask {
        RunningTask { command: self.command }
    }
}

impl RunningTask {
    pub fn command(&self) -> &str {
        &self.command
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn a_validated_draft_can_start() {
        let running = DraftTask::new("cargo test").validate().map(ReadyTask::start);

        assert_eq!(running.as_ref().map(RunningTask::command), Ok("cargo test"));
    }

    #[test]
    fn an_empty_command_never_becomes_ready() {
        assert_eq!(DraftTask::new("").validate(), Err(ValidationError));
    }
}

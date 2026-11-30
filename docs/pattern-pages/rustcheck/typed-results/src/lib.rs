#[derive(Debug, Clone, PartialEq)]
pub struct Output(pub String);

#[derive(Debug, Clone, PartialEq)]
pub enum RunError {
    PermissionDenied,
    Failed(String),
}

pub trait Executor {
    fn execute(&self, command: &str) -> Result<Output, RunError>;
}

#[derive(Debug, PartialEq)]
pub enum StartError {
    InvalidTask,
    PermissionDenied,
    Busy,
}

pub struct Runner<E: Executor> {
    executor: E,
    running: usize,
    capacity: usize,
}

impl<E: Executor> Runner<E> {
    pub fn new(executor: E, capacity: usize) -> Self {
        Self { executor, running: 0, capacity }
    }

    pub fn start(&mut self, command: &str) -> Result<Output, StartError> {
        if command.is_empty() {
            return Err(StartError::InvalidTask);
        }
        if self.running >= self.capacity {
            return Err(StartError::Busy);
        }
        self.running += 1;
        let result = match self.executor.execute(command) {
            Ok(output) => Ok(output),
            Err(RunError::PermissionDenied) => Err(StartError::PermissionDenied),
            Err(RunError::Failed(_)) => Err(StartError::InvalidTask),
        };
        self.running -= 1;
        result
    }
}

pub struct FakeExecutor(pub Result<Output, RunError>);

impl Executor for FakeExecutor {
    fn execute(&self, _command: &str) -> Result<Output, RunError> {
        self.0.clone()
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn caller_gets_permission_denied_from_a_fake() {
        let mut runner = Runner::new(FakeExecutor(Err(RunError::PermissionDenied)), 1);

        assert_eq!(runner.start("make deploy"), Err(StartError::PermissionDenied));
    }

    #[test]
    fn a_full_runner_says_busy_before_it_executes() {
        let mut runner = Runner::new(FakeExecutor(Ok(Output("ok".into()))), 0);

        assert_eq!(runner.start("cargo test"), Err(StartError::Busy));
    }
}

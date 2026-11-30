use std::process::Command;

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

pub struct LocalExecutor {
    shell: String,
}

impl LocalExecutor {
    pub fn new(shell: &str) -> Self {
        Self { shell: shell.to_string() }
    }
}

impl Executor for LocalExecutor {
    fn execute(&self, command: &str) -> Result<Output, RunError> {
        let out = Command::new(&self.shell)
            .arg("-c")
            .arg(command)
            .output()
            .map_err(|e| RunError::Failed(e.to_string()))?;
        Ok(Output(String::from_utf8_lossy(&out.stdout).into_owned()))
    }
}

pub struct Runner<E: Executor> {
    executor: E,
}

impl<E: Executor> Runner<E> {
    pub fn new(executor: E) -> Self {
        Self { executor }
    }

    pub fn start(&self, command: &str) -> Result<Output, RunError> {
        self.executor.execute(command)
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    struct FakeExecutor(Result<Output, RunError>);

    impl FakeExecutor {
        fn returning(result: Result<Output, RunError>) -> Self {
            Self(result)
        }
    }

    impl Executor for FakeExecutor {
        fn execute(&self, _command: &str) -> Result<Output, RunError> {
            self.0.clone()
        }
    }

    #[test]
    fn a_test_chooses_the_executor() {
        let runner = Runner::new(FakeExecutor::returning(Ok(Output("ok".into()))));

        assert_eq!(runner.start("cargo test"), Ok(Output("ok".into())));
    }
}

use std::collections::HashMap;
use std::time::Duration;

use tokio::sync::{mpsc, oneshot};
use tokio::task::{JoinError, JoinHandle};

#[derive(Debug, Clone, PartialEq, Eq, Hash)]
pub struct TaskId(pub String);

#[derive(Debug, PartialEq)]
pub enum TaskState {
    Completed,
    Cancelled,
}

pub struct ReadyTask {
    pub id: TaskId,
    pub timeout: Duration,
}

pub enum Message {
    Start(ReadyTask),
    Cancel(TaskId),
}

#[derive(Debug, PartialEq)]
pub enum SubmitError {
    Full,
    Closed,
}

#[derive(Debug, Default, PartialEq)]
pub struct ShutdownReport {
    pub cancelled: Vec<TaskId>,
    pub completed: Vec<TaskId>,
}

pub struct RunnerHandle {
    tx: mpsc::Sender<Message>,
    owner: JoinHandle<ShutdownReport>,
}

async fn run(task: ReadyTask, stop: oneshot::Receiver<()>) -> TaskState {
    tokio::select! {
        _ = stop => TaskState::Cancelled,
        _ = tokio::time::sleep(task.timeout) => TaskState::Completed,
    }
}

impl RunnerHandle {
    pub fn spawn() -> Self {
        Self::with_mailbox(32)
    }

    pub fn with_mailbox(capacity: usize) -> Self {
        let (tx, mut rx) = mpsc::channel::<Message>(capacity);
        let owner = tokio::spawn(async move {
            let mut jobs = HashMap::new();
            let mut stopping = Vec::new();
            while let Some(msg) = rx.recv().await {
                match msg {
                    Message::Start(task) => {
                        let (stop, stopped) = oneshot::channel();
                        jobs.insert(task.id.clone(), (stop, tokio::spawn(run(task, stopped))));
                    }
                    Message::Cancel(id) => {
                        if let Some((stop, job)) = jobs.remove(&id) {
                            let _ = stop.send(());
                            stopping.push((id, job));
                        }
                    }
                }
            }
            for (id, (stop, job)) in jobs {
                let _ = stop.send(());
                stopping.push((id, job));
            }
            let mut report = ShutdownReport::default();
            for (id, job) in stopping {
                match job.await {
                    Ok(TaskState::Cancelled) => report.cancelled.push(id),
                    Ok(TaskState::Completed) => report.completed.push(id),
                    Err(_) => {}
                }
            }
            report
        });
        Self { tx, owner }
    }

    pub fn try_submit(&self, msg: Message) -> Result<(), SubmitError> {
        self.tx.try_send(msg).map_err(|error| match error {
            mpsc::error::TrySendError::Full(_) => SubmitError::Full,
            mpsc::error::TrySendError::Closed(_) => SubmitError::Closed,
        })
    }

    pub async fn submit(&self, msg: Message) -> Result<(), SubmitError> {
        self.tx.send(msg).await.map_err(|_| SubmitError::Closed)
    }

    pub async fn shutdown(self) -> Result<ShutdownReport, JoinError> {
        drop(self.tx);
        self.owner.await
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn task(raw: &str) -> ReadyTask {
        ReadyTask { id: TaskId(raw.to_string()), timeout: Duration::from_secs(30) }
    }

    #[tokio::test]
    async fn cancel_lands_while_a_job_runs() {
        let runner = RunnerHandle::spawn();
        runner.submit(Message::Start(task("t-42"))).await.unwrap();
        runner.submit(Message::Cancel(TaskId("t-42".into()))).await.unwrap();

        let report = runner.shutdown().await.unwrap();

        assert_eq!(report.cancelled, vec![TaskId("t-42".into())]);
        assert!(report.completed.is_empty());
    }

    #[tokio::test]
    async fn a_full_mailbox_refuses_instead_of_waiting() {
        let runner = RunnerHandle::with_mailbox(1);

        assert_eq!(runner.try_submit(Message::Start(task("t-1"))), Ok(()));
        assert_eq!(runner.try_submit(Message::Start(task("t-2"))), Err(SubmitError::Full));
    }

    #[tokio::test]
    async fn closing_the_window_with_work_active_reports_it() {
        let runner = RunnerHandle::spawn();
        runner.submit(Message::Start(task("t-42"))).await.unwrap();

        let report = runner.shutdown().await.unwrap();

        assert_eq!(report.cancelled, vec![TaskId("t-42".into())]);
        assert!(report.completed.is_empty());
    }
}

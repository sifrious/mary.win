#[derive(Debug, Clone, PartialEq, Eq, Hash)]
pub struct TaskId(String);

#[derive(Debug, Clone, PartialEq, Eq, Hash)]
pub struct ProjectId(String);

impl TaskId {
    pub fn new(raw: &str) -> Option<Self> {
        if raw.is_empty() {
            return None;
        }
        Some(Self(raw.to_string()))
    }

    pub fn as_str(&self) -> &str {
        &self.0
    }
}

impl ProjectId {
    pub fn new(raw: &str) -> Option<Self> {
        if raw.is_empty() {
            return None;
        }
        Some(Self(raw.to_string()))
    }

    pub fn as_str(&self) -> &str {
        &self.0
    }
}

pub fn cancel(task: &TaskId) -> String {
    format!("cancelled {}", task.as_str())
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn an_empty_string_is_not_a_task_id() {
        assert_eq!(TaskId::new(""), None);
        assert_eq!(TaskId::new("t-42").map(|id| cancel(&id)), Some("cancelled t-42".into()));
    }
}

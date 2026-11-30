struct TaskId(String);
struct ProjectId(String);

fn cancel(task: TaskId) -> String {
    format!("cancelled {}", task.0)
}

fn main() {
    let task = TaskId("t-42".to_string());
    let project = ProjectId("molly".to_string());
    println!("{} in {}", task.0, project.0);
    cancel(project);
}

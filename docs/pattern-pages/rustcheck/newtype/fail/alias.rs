type TaskId = String;
type ProjectId = String;

fn cancel(task: TaskId) -> String {
    format!("cancelled {}", task)
}

fn main() {
    let project: ProjectId = "molly".to_string();
    println!("{}", cancel(project));
}

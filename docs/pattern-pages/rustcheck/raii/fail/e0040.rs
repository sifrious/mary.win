struct WorkspaceGuard;

impl Drop for WorkspaceGuard {
    fn drop(&mut self) {
        println!("removed");
    }
}

fn main() {
    let guard = WorkspaceGuard;
    guard.drop();
}

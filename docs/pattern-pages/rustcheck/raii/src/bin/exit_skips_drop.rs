use raii::WorkspaceGuard;

fn main() {
    let guard = WorkspaceGuard::create("raii-check-exit").expect("temp dir");
    println!("created {}", guard.path().display());
    std::process::exit(0);
}

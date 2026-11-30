pub mod runner;

use std::fs;
use std::io;
use std::path::{Path, PathBuf};

pub struct WorkspaceGuard {
    path: PathBuf,
}

impl WorkspaceGuard {
    pub fn create(name: &str) -> io::Result<Self> {
        let path = std::env::temp_dir().join(name);
        fs::create_dir_all(&path)?;
        Ok(Self { path })
    }

    pub fn path(&self) -> &Path {
        &self.path
    }
}

impl Drop for WorkspaceGuard {
    fn drop(&mut self) {
        let _ = fs::remove_dir_all(&self.path);
    }
}

#[derive(Debug, PartialEq)]
pub enum CheckError {
    PermissionDenied,
    Io(io::ErrorKind),
}

pub fn check_in_workspace(name: &str, command: &str) -> Result<usize, CheckError> {
    let guard = WorkspaceGuard::create(name).map_err(|e| CheckError::Io(e.kind()))?;
    if command.starts_with("sudo") {
        return Err(CheckError::PermissionDenied);
    }
    let script = guard.path().join("run.sh");
    fs::write(&script, command).map_err(|e| CheckError::Io(e.kind()))?;
    Ok(command.len())
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn workspace_is_removed_on_every_return_path() {
        let early = std::env::temp_dir().join("raii-check-early");
        assert_eq!(check_in_workspace("raii-check-early", "sudo make"), Err(CheckError::PermissionDenied));
        assert!(!early.exists());

        let late = std::env::temp_dir().join("raii-check-late");
        assert_eq!(check_in_workspace("raii-check-late", "make"), Ok(4));
        assert!(!late.exists());
    }
}

# Royal X Casino website

- `frontend/` - public site (uploaded to `/public_html`)
- `backend/` - PHP blog/admin (uploaded to `/backend`), database schema in `backend/install.sql`
- `.vscode/` - SFTP upload settings for VS Code

## Setup
1. Copy `backend/config.example.php` to `backend/config.php` and fill in the live DB password.
2. Copy `.vscode/sftp.example.json` to `.vscode/sftp.json` and fill in the FTP password.

Passwords are not stored in git; ask the owner for them.

# Scripts

This folder contains helper scripts.

`backup_db.ps1` - PowerShell script that prompts for DB user and DB name and runs `mysqldump` to create a timestamped SQL dump file. Example:

    PS> .\backup_db.ps1

The script requires `mysqldump` to be installed and available in `PATH`.

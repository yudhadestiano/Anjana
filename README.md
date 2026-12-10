# Anjana

Konfigurasi auto-deploy ke cPanel via GitHub Actions (`rsync` + SSH key) untuk 2 environment:

| Branch | Environment | Domain | Secret Folder Tujuan |
| --- | --- | --- | --- |
| `dev` | Development | `dev.anjana.id` | `REMOTE_DIR_DEV` |
| `main` | Production (Live) | `anjana.id` | `REMOTE_DIR` |

## Konfigurasi GitHub Secrets

Masuk ke **GitHub Repo → Settings → Secrets and variables → Actions → New repository secret**, lalu tambahkan:

- `SSH_HOST` — Hostname / IP server cPanel
- `SSH_PORT` — Port SSH server (misalnya `22` atau port custom cPanel)
- `SSH_USERNAME` — Username SSH / cPanel
- `SSH_PRIVATE_KEY` — Private key SSH (pastikan public key-nya sudah di-authorize di cPanel)
- `REMOTE_DIR` — Path absolut folder live `anjana.id` di server (contoh: `/home/username/public_html`)
- `REMOTE_DIR_DEV` — Path absolut folder dev `dev.anjana.id` di server (contoh: `/home/username/dev.anjana.id`)

## File & Folder yang Dikecualikan (`--exclude`)

File/folder berikut tidak akan ditimpa atau terhapus di server saat deploy:
- `.env`, `.env.*`, `.git/`, `.github/`, `.gitignore`
- Folder upload: `upload/`, `uploads/`, `public/uploads/`, `storage/app/public/`
- Folder cache: `cache/`, `storage/framework/cache/`, `storage/framework/sessions/`, `storage/framework/views/`, `bootstrap/cache/`, `writable/cache/`
- Folder logs: `logs/`, `log/`, `storage/logs/`, `writable/logs/`, `error_log`
- Folder sistem cPanel: `cgi-bin/`, `.well-known/`

"""Build a standalone, offline cPanel setup form from a clean Laravel release."""
import base64
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys
import tempfile
import time

source = Path(__file__).resolve().parent
stage = Path.cwd()
destination = Path(sys.argv[1]).resolve()
admin_email = 'initial-admin@setup.invalid'


def start_mysql(root):
    options = ['mysqld', '--no-defaults', f'--datadir={root}/data',
               f'--log-error={root}/mysql.log', '--mysqlx=OFF', '--skip-networking']
    subprocess.run(options + ['--initialize-insecure'], check=True)
    return subprocess.Popen(options + [f'--socket={root}/mysql.sock', f'--pid-file={root}/server.pid'])


def make_schema(root, server):
    socket = root / 'mysql.sock'
    client = ['--no-defaults', '--protocol=SOCKET', f'--socket={socket}', '-uroot']
    for _ in range(180):
        if server.poll() is not None:
            raise RuntimeError('MySQL sementara gagal dijalankan.')
        if socket.exists() and subprocess.run(['mysqladmin', *client, 'ping'], capture_output=True).returncode == 0:
            break
        time.sleep(.25)
    else:
        raise RuntimeError('MySQL sementara tidak merespons.')

    def query(sql):
        return subprocess.check_output(['mysql', *client, '-N', '-B', '-e', sql], text=True).strip()

    query('CREATE DATABASE erp_setup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
    # Never inherit the developer's database, .env, credentials or cached config.
    environment = {
        'PATH': os.environ['PATH'], 'APP_ENV': 'production', 'APP_DEBUG': 'false',
        'APP_KEY': 'base64:' + base64.b64encode(secrets.token_bytes(32)).decode(),
        'DB_CONNECTION': 'mysql', 'DB_DATABASE': 'erp_setup', 'DB_SOCKET': str(socket),
        'DB_USERNAME': 'root', 'DB_PASSWORD': '', 'DB_TIMEZONE': '+07:00',
        'CACHE_STORE': 'array', 'SESSION_DRIVER': 'array', 'QUEUE_CONNECTION': 'sync',
        'SEED_ADMIN_EMAIL': admin_email, 'SEED_ADMIN_PASSWORD': secrets.token_hex(32)
    }
    subprocess.run(['php', 'artisan', 'migrate', '--force', '--seed', '--quiet'],
                   env=environment, check=True)
    old_hash = query("SELECT password FROM erp_setup.users WHERE username='superadmin' AND must_change_password=1")
    if not old_hash or query('SELECT COUNT(*) FROM erp_setup.users') != '1':
        raise RuntimeError('Akun awal tidak sesuai.')
    dump = subprocess.check_output([
        'mysqldump', *client, '--compact', '--skip-add-drop-table', '--skip-lock-tables',
        '--skip-triggers', '--no-tablespaces', '--set-gtid-purged=OFF', '--skip-tz-utc',
        '--default-character-set=utf8mb4', '--hex-blob', '--init-command=SET time_zone="+07:00"',
        'erp_setup'
    ], text=True)
    if re.search(r'^\s*(DROP|TRUNCATE|DELETE|USE|CREATE DATABASE)\b', dump, re.I | re.M):
        raise RuntimeError('SQL instalasi mengandung operasi yang tidak diizinkan.')
    for value, marker in [(admin_email, '__EMAIL_HEX__'), (old_hash, '__BCRYPT_HEX__')]:
        if dump.count("'" + value + "'") != 1:
            raise RuntimeError('Data admin awal tidak unik.')
        dump = dump.replace("'" + value + "'", marker)
    return ("-- ERP Wathonnul Quran - hanya untuk database kosong\nSET NAMES utf8mb4;\n"
            "SET time_zone='+07:00';\nSET FOREIGN_KEY_CHECKS=0;\n" + dump +
            "\nSET FOREIGN_KEY_CHECKS=1;\n")


def render(sql):
    config = Path('.env.production.example').read_text().split('# Hanya untuk')[0].rstrip() + '\n'
    data = json.dumps({'sql': sql, 'env': config}).replace('<', r'\u003c')
    html = (source / 'setup.html').read_text()
    emblem = Path('public/images/pesantren/wathonul-quran.png').read_bytes()
    html = html.replace('<!--EMBLEM-->', base64.b64encode(emblem).decode('ascii'))
    html = html.replace('/*BCRYPT*/', Path('node_modules/bcryptjs/umd/index.js').read_text())
    html = html.replace('/*DATA*/null', data)
    destination.write_text(html)


if (stage / '.env').exists() or (stage / 'bootstrap/cache/config.php').exists() or (stage / '.git').exists():
    raise RuntimeError('Gunakan direktori build bersih.')
with tempfile.TemporaryDirectory(prefix='erp-init-', dir='/tmp') as temp:
    root = Path(temp)
    try:
        process = start_mysql(root)
        try:
            render(make_schema(root, process))
        finally:
            process.terminate()
            process.wait(timeout=60)
    except Exception:
        if (root / 'mysql.log').exists():
            print((root / 'mysql.log').read_text()[-1200:], file=sys.stderr)
        raise

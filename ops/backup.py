#!/usr/bin/env python3
"""Offline backup staging utility. Run only after all application writers are stopped."""
import argparse, hashlib, json, os, pathlib, re, shutil, subprocess, tarfile, tempfile
from datetime import datetime, timezone
P = pathlib.Path

def digest(p):
    with p.open('rb') as f: return hashlib.file_digest(f, 'sha256').hexdigest()

def copy_tree(src, dst):
    if not src.is_dir() or src.is_symlink(): raise ValueError('Direktori sumber tidak valid')
    dst.mkdir(mode=0o700)
    for p in sorted(src.rglob('*')):
        if p.is_symlink(): raise ValueError('Symlink ditolak')
        target=dst/p.relative_to(src)
        if p.is_dir(): target.mkdir(mode=0o700, exist_ok=True)
        elif p.is_file(): shutil.copyfile(p,target)
        else: raise ValueError('Berkas khusus ditolak')

def manifest(root):
    return {p.relative_to(root).as_posix(): {'bytes':p.stat().st_size,'sha256':digest(p)} for p in sorted(root.rglob('*')) if p.is_file() and p != root/'manifest.json'}

def verify(root):
    expected=json.loads((root/'manifest.json').read_text())
    if expected['files'] != manifest(root): raise ValueError('Manifest tidak cocok')
    if not (root/'database.sql').is_file() or not (root/'database.sql').stat().st_size: raise ValueError('Dump kosong')
    for name in ('local','ipm-private'):
        if not (root/name).is_dir(): raise ValueError('Penyimpanan tidak lengkap')
    return len(expected['files'])

def extract(archive, root):
    with tarfile.open(archive,'r:gz') as t:
        seen=set()
        for m in t:
            p=P(m.name)
            if p.is_absolute() or '..' in p.parts or m.name in seen or not (m.isfile() or m.isdir()): raise ValueError('Arsip tidak aman')
            seen.add(m.name)
            t.extract(m,root,filter='data')
    return verify(root)

def backup(a):
    if not a.writers_stopped: raise ValueError('Hentikan seluruh penulis data terlebih dahulu')
    if not re.fullmatch(r'[A-Fa-f0-9]{40,64}',a.recipient): raise ValueError('Gunakan fingerprint GPG penuh')
    if not re.fullmatch(r'[A-Za-z0-9_]+',a.database): raise ValueError('Nama database tidak valid')
    root=a.app.resolve(); out=a.output.resolve(); local=a.local.resolve(); ipm=(root/'storage/app/ipm-private').resolve()
    if out.is_relative_to(root) or out.is_relative_to(local) or out.is_relative_to(ipm): raise ValueError('Backup harus di luar aplikasi dan sumber')
    if out.exists(): raise ValueError('Tujuan sudah ada')
    if a.defaults.is_symlink() or a.defaults.stat().st_mode & 0o077: raise ValueError('Izin file kredensial harus 0600')
    with tempfile.TemporaryDirectory(dir=a.scratch) as tmp:
        stage=P(tmp)/'payload'; stage.mkdir(mode=0o700)
        with (stage/'database.sql').open('wb') as f:
            subprocess.run([a.dump,'--defaults-extra-file='+str(a.defaults.resolve()),'--single-transaction','--quick','--hex-blob','--routines','--events','--triggers','--databases',a.database],stdout=f,check=True)
        copy_tree(local,stage/'local'); copy_tree(ipm,stage/'ipm-private')
        (stage/'manifest.json').write_text(json.dumps({'created_utc':datetime.now(timezone.utc).isoformat(),'files':manifest(stage)},indent=2))
        verify(stage)
        archive=P(tmp)/'payload.tar.gz'
        with tarfile.open(archive,'w:gz') as t:
            for p in sorted(stage.iterdir()): t.add(p,arcname=p.name)
        encrypted=P(tmp)/'backup.gpg'
        subprocess.run(['gpg','--batch','--no-tty','--trust-model','always','--recipient',a.recipient,'--output',str(encrypted),'--encrypt',str(archive)],check=True)
        with out.open('xb') as f:
            try:
                with encrypted.open('rb') as src: shutil.copyfileobj(src,f)
                f.flush(); os.fsync(f.fileno())
            except BaseException:
                out.unlink(missing_ok=True); raise
    print('Backup terenkripsi dibuat; restore belum diuji.')

def inspect(a):
    with tempfile.TemporaryDirectory(dir=a.scratch) as tmp:
        archive=P(tmp)/'payload.tar.gz'; root=P(tmp)/'payload'; root.mkdir()
        subprocess.run(['gpg','--batch','--output',str(archive),'--decrypt',str(a.archive)],check=True)
        print('Manifest cocok:',extract(archive,root),'berkas. Tidak ada database yang diubah.')

def main():
    os.umask(0o077)
    p=argparse.ArgumentParser(); sub=p.add_subparsers(dest='cmd',required=True)
    b=sub.add_parser('backup'); b.add_argument('--app',type=P,required=True); b.add_argument('--local',type=P,required=True); b.add_argument('--output',type=P,required=True); b.add_argument('--defaults',type=P,required=True); b.add_argument('--database',required=True); b.add_argument('--recipient',required=True); b.add_argument('--dump',choices=['mysqldump','mariadb-dump'],default='mysqldump'); b.add_argument('--writers-stopped',action='store_true'); b.add_argument('--scratch',type=P,required=True)
    v=sub.add_parser('verify'); v.add_argument('archive',type=P); v.add_argument('--scratch',type=P,required=True)
    a=p.parse_args(); (backup if a.cmd=='backup' else inspect)(a)
if __name__=='__main__': main()

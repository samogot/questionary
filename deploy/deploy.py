#!/usr/bin/env python3
"""Deploy server/ from a jj revision to a hosting target over FTP(S).

    deploy/deploy.py staging                     # deploy @- (the last committed change)
    deploy/deploy.py production --rev main       # production accepts reviewed revisions only
    deploy/deploy.py staging --dry-run           # show what would change, touch nothing

Targets are defined in deploy/targets.json (not in git; see targets.example.json).
The FTP password comes from the target's "password" field, $DEPLOY_PASSWORD_<TARGET>,
or a prompt.

How it works:
- The file list and contents come from the git tree of the revision (`git archive`),
  so untracked files (generated pages, media, vendor/) are never uploaded or deleted.
- The remote keeps .deploy-manifest.json (blocked from the web by .htaccess):
  the deployed commit and the git blob id of every deployed file. Only files whose
  blob id differs are uploaded. Each file goes to a temporary name first and is then
  renamed, so no request sees a half-written file.
- Before uploading, the current remote copy of every file about to change is checked
  against the manifest. If it was edited on the server outside of deploys, the deploy
  stops and lists those files, so nobody's manual edits get overwritten silently.
  The first deploy to a target has no manifest; pass --assume-deployed REV to say
  which revision the server holds now (e.g. the snapshot import commit).
- After uploading, the target's smoke-test URLs must not answer HTTP 500 or show
  "Server configuration error". Only then are the paths in remove-on-server.txt deleted.
- To roll back, deploy the previous commit (printed at the start, and stored in the
  manifest as "previous_commit").
"""
import argparse
import ftplib
import getpass
import hashlib
import io
import json
import os
import posixpath
import subprocess
import sys
import tarfile
import time
import urllib.error
import urllib.request

HERE = os.path.dirname(os.path.abspath(__file__))
MANIFEST = '.deploy-manifest.json'
PREFIX = 'server/'


def run(*cmd: str) -> str:
    return subprocess.run(cmd, check=True, capture_output=True, text=True).stdout


def resolve(rev: str) -> str:
    out = run('jj', 'log', '--no-graph', '-r', rev, '-T', 'commit_id ++ "\\n"').split()
    if len(out) != 1:
        sys.exit(f'--rev {rev!r} must resolve to exactly one commit, got {len(out)}')
    return out[0]


def is_reviewed(commit: str) -> bool:
    return bool(run('jj', 'log', '--no-graph', '-r', f'{commit} & ::main', '-T', 'commit_id').strip())


def blob_id(data: bytes) -> str:
    return hashlib.sha1(b'blob %d\0' % len(data) + data).hexdigest()


def tree(git_dir: str, commit: str) -> dict:
    """path (relative to server/) -> (mode, blob id)"""
    files = {}
    for line in run('git', f'--git-dir={git_dir}', 'ls-tree', '-r', commit, PREFIX).splitlines():
        meta, path = line.split('\t', 1)
        mode, kind, blob = meta.split()
        if kind == 'blob':
            files[path[len(PREFIX):]] = (mode, blob)
    return files


def contents(git_dir: str, commit: str, paths: list) -> dict:
    if not paths:
        return {}
    tar_bytes = subprocess.run(
        ['git', f'--git-dir={git_dir}', 'archive', '--format=tar', commit, '--']
        + [PREFIX + p for p in paths], check=True, capture_output=True).stdout
    out = {}
    with tarfile.open(fileobj=io.BytesIO(tar_bytes)) as tar:
        for member in tar.getmembers():
            if member.isfile():
                out[member.name[len(PREFIX):]] = tar.extractfile(member).read()
    return out


class Remote:
    def __init__(self, target: dict, password: str, dry_run: bool):
        self.root = target['remote_dir'].rstrip('/') or '/'
        self.dry_run = dry_run
        cls = ftplib.FTP_TLS if target.get('tls', True) else ftplib.FTP
        self.ftp = cls(target['host'], timeout=60)
        self.ftp.login(target['user'], password)
        if isinstance(self.ftp, ftplib.FTP_TLS):
            self.ftp.prot_p()
        self.known_dirs = set()

    def path(self, rel: str) -> str:
        return posixpath.join(self.root, rel)

    def read(self, rel: str):
        buf = io.BytesIO()
        try:
            self.ftp.retrbinary('RETR ' + self.path(rel), buf.write)
        except ftplib.error_perm:
            return None
        return buf.getvalue()

    def ensure_dir(self, rel_dir: str):
        parts = [p for p in rel_dir.split('/') if p]
        for i in range(1, len(parts) + 1):
            d = '/'.join(parts[:i])
            if d in self.known_dirs:
                continue
            try:
                self.ftp.mkd(self.path(d))
            except ftplib.error_perm:
                pass  # already exists
            self.known_dirs.add(d)

    def write(self, rel: str, data: bytes, executable: bool = False):
        self.ensure_dir(posixpath.dirname(rel))
        tmp = self.path(posixpath.join(posixpath.dirname(rel), '.deploy-tmp-' + posixpath.basename(rel)))
        self.ftp.storbinary('STOR ' + tmp, io.BytesIO(data))
        self.ftp.rename(tmp, self.path(rel))
        if executable:
            try:
                self.ftp.sendcmd(f'SITE CHMOD 755 {self.path(rel)}')
            except ftplib.error_perm as e:
                print(f'  warning: could not chmod {rel}: {e}')

    def is_dir(self, full: str) -> bool:
        cwd = self.ftp.pwd()
        try:
            self.ftp.cwd(full)
            return True
        except ftplib.error_perm:
            return False
        finally:
            self.ftp.cwd(cwd)

    def exists(self, rel: str) -> bool:
        full = self.path(rel.rstrip('/'))
        parent, name = posixpath.split(full)
        try:
            return name in [posixpath.basename(n) for n in self.ftp.nlst(parent)]
        except ftplib.error_perm:
            return False

    def remove(self, rel: str):
        full = self.path(rel.rstrip('/'))
        if self.is_dir(full):
            for name in self.ftp.nlst(full):
                base = posixpath.basename(name)
                if base not in ('.', '..'):
                    self.remove(posixpath.join(rel.rstrip('/'), base))
            self.ftp.rmd(full)
        else:
            self.ftp.delete(full)


def smoke_test(urls: list) -> bool:
    ok = True
    for url in urls:
        try:
            with urllib.request.urlopen(url, timeout=30) as resp:
                status, body = resp.status, resp.read(65536)
        except urllib.error.HTTPError as e:
            status, body = e.code, e.read(65536)
        except OSError as e:
            print(f'  FAIL {url}: {e}')
            ok = False
            continue
        bad = status >= 500 or b'Server configuration error' in body
        print(f'  {"FAIL" if bad else "ok  "} {status} {url}')
        ok = ok and not bad
    return ok


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('target')
    ap.add_argument('--rev', default='@-', help='jj revision to deploy (default: @-)')
    ap.add_argument('--dry-run', action='store_true')
    ap.add_argument('--assume-deployed', metavar='REV',
                    help='first deploy only: the revision the server holds now')
    ap.add_argument('--force', action='store_true', help='overwrite files edited on the server')
    ap.add_argument('--skip-removals', action='store_true', help="don't delete remove-on-server.txt paths")
    args = ap.parse_args()

    with open(os.path.join(HERE, 'targets.json'), encoding='utf-8') as f:
        targets = json.load(f)
    if args.target not in targets:
        sys.exit(f'unknown target {args.target!r}; known: {", ".join(targets)}')
    target = targets[args.target]

    commit = resolve(args.rev)
    if target.get('require_reviewed', True) and not is_reviewed(commit):
        sys.exit(f'{commit[:12]} is not reviewed (not an ancestor of main); refusing to deploy to {args.target}')
    git_dir = run('jj', 'git', 'root').strip()
    files = tree(git_dir, commit)
    if not files:
        sys.exit(f'no {PREFIX} files in {commit[:12]}')

    password = (target.get('password') or os.environ.get('DEPLOY_PASSWORD_' + args.target.upper())
                or getpass.getpass(f'FTP password for {target["user"]}@{target["host"]}: '))
    remote = Remote(target, password, args.dry_run)

    raw = remote.read(MANIFEST)
    if raw:
        manifest = json.loads(raw)
    elif args.assume_deployed:
        base = resolve(args.assume_deployed)
        manifest = {'commit': base, 'files': {p: blob for p, (_, blob) in tree(git_dir, base).items()}}
    else:
        sys.exit(f'{args.target} has no {MANIFEST}. For the first deploy, pass --assume-deployed REV '
                 f'(the revision the server holds now) so edits made on the server can be detected.')
    print(f'{args.target}: deployed {manifest.get("commit") or "nothing (no manifest)"}')
    print(f'{args.target}: deploying {commit}{"  (dry run)" if args.dry_run else ""}')

    changed = sorted(p for p, (_, blob) in files.items() if manifest['files'].get(p) != blob)
    untracked_now = sorted(set(manifest['files']) - set(files))
    for p in changed:
        print(f'  {"new " if p not in manifest["files"] else "upd "} {p}')
    for p in untracked_now:
        print(f'  gone {p}  (no longer in the repo; left on the server, add it to remove-on-server.txt to delete)')

    drifted = []
    for p in changed:
        current = remote.read(p)
        if current is not None and blob_id(current) not in (manifest['files'].get(p), files[p][1]):
            drifted.append(p)
    if drifted:
        print(f'{len(drifted)} file(s) were changed on the server since the last deploy:')
        for p in drifted:
            print(f'  drift {p}')
        if not args.force:
            sys.exit('Stopping. Bring those edits into the repo first, or rerun with --force to overwrite them.')

    with open(os.path.join(HERE, 'remove-on-server.txt'), encoding='utf-8') as f:
        removals = [l.strip() for l in f if l.strip() and not l.startswith('#')]

    if args.dry_run:
        present = [r for r in removals if remote.exists(r)]
        for r in present:
            print(f'  del  {r}')
        print(f'{len(changed)} to upload, {len(present)} to delete. Dry run: nothing changed.')
        return

    data = contents(git_dir, commit, changed)
    for i, p in enumerate(changed, 1):
        print(f'  [{i}/{len(changed)}] {p}')
        remote.write(p, data[p], executable=files[p][0] == '100755')
        manifest['files'][p] = files[p][1]
    manifest.update(previous_commit=manifest.get('commit'), commit=commit,
                    deployed_at=time.strftime('%Y-%m-%dT%H:%M:%S%z'))
    remote.write(MANIFEST, json.dumps(manifest, indent=1, sort_keys=True).encode())

    urls = target.get('smoke_urls', [])
    if urls:
        print('smoke test:')
        if not smoke_test(urls):
            sys.exit(f'SMOKE TEST FAILED. Removals skipped. Roll back with: '
                     f'deploy/deploy.py {args.target} --rev {manifest["previous_commit"]}')

    if args.skip_removals:
        return
    for r in removals:
        if remote.exists(r):
            print(f'  del  {r}')
            remote.remove(r)
    print('done')


if __name__ == '__main__':
    main()

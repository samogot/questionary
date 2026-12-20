#!/usr/bin/env python3
"""Deploy server/ from a jj revision to a hosting target over FTP(S).

    deploy/deploy.py staging                     # deploy @- (the last committed change)
    deploy/deploy.py production --rev main       # production accepts reviewed revisions only
    deploy/deploy.py staging --dry-run           # show what would change, touch nothing

Targets are defined in deploy/targets.json (not in git; see targets.example.json).
The FTP password comes from, in order: the target's "password" field,
$DEPLOY_PASSWORD_<TARGET>, the 1Password reference in "password_op_ref" (read with
`op read`), or a prompt.

How it works:
- The file list and contents come from the git tree of the revision (`git archive`),
  so untracked files (generated pages, media, vendor/) are never uploaded or deleted.
  Tracked files listed in not-deployed.txt stay in the repo only.
- The remote keeps .deploy-manifest.json (blocked from the web by .htaccess):
  the deployed commit and the git blob id of every deployed file. Only files whose
  blob id differs are uploaded. Each file goes to a temporary name first and is then
  renamed, so no request sees a half-written file.
- Before anything else, every path in the target's "required_remote_files" (e.g. the
  server's config/secrets.php, which is not in git) must exist on the server.
- The manifest is not trusted blindly: every tracked file's size on the server is
  compared with what the last deploy wrote, and files that look different are
  downloaded and checked. Files restored or edited by hand are therefore uploaded
  again (they show as "drift"). Before uploading, the current remote copy of every file
  about to change is checked against the manifest. If it was edited on the server outside of deploys, the deploy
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
import re
try:
    import ssl
except ImportError:  # Python without SSL support
    ssl = None
import subprocess
import sys
import tarfile
import time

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


def matches_redacted(base: bytes, current: bytes) -> bool:
    """Whether current is base with its REDACTED_* placeholders filled in.

    The snapshot import replaced secrets with placeholders, so the server copies of
    those files never match the repo byte for byte. Each placeholder must stand for
    the same single-line value everywhere it occurs in the file.
    """
    parts = re.split(rb'(REDACTED_[A-Z_]+)', base)
    if len(parts) == 1:
        return False
    pattern, seen = b'', set()
    for i, part in enumerate(parts):
        if i % 2 == 0:
            pattern += re.escape(part)
        else:
            name = part.decode()
            pattern += b'(?P=%s)' % part if name in seen else b'(?P<%s>[^\'"\r\n]+)' % part
            seen.add(name)
    return re.fullmatch(pattern, current, re.S) is not None


def tree(git_dir: str, commit: str) -> dict:
    """path (relative to server/) -> (mode, blob id, size)"""
    files = {}
    for line in run('git', f'--git-dir={git_dir}', 'ls-tree', '-r', '-l', commit, PREFIX).splitlines():
        meta, path = line.split('\t', 1)
        mode, kind, blob, size = meta.split()
        if kind == 'blob':
            files[path[len(PREFIX):]] = (mode, blob, int(size))
    return files


def blob_sizes(git_dir: str, blobs) -> dict:
    blobs = sorted(blobs)
    if not blobs:
        return {}
    out = subprocess.run(['git', f'--git-dir={git_dir}', 'cat-file', '--batch-check'],
                         input='\n'.join(blobs) + '\n', check=True, capture_output=True, text=True).stdout
    sizes = {}
    for line in out.splitlines():
        parts = line.split()
        if len(parts) == 3:
            sizes[parts[0]] = int(parts[2])
    return sizes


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

    def _mlsd(self, full: str):
        """MLSD that tolerates file names that aren't UTF-8.

        ftplib.mlsd() decodes the listing strictly as UTF-8 and crashes on the old
        cp1251-named files in some study folders. Those can't be tracked files, so
        their names only need to survive decoding, not be readable.
        """
        self.ftp.sendcmd('TYPE A')
        raw = []
        with self.ftp.transfercmd('MLSD ' + full) as conn, conn.makefile('rb') as fp:
            for line in fp:
                raw.append(line.rstrip(b'\r\n'))
            if ssl is not None and isinstance(conn, ssl.SSLSocket):
                conn.unwrap()
        self.ftp.voidresp()
        for line in raw:
            facts_found, _, name = line.decode('utf-8', 'surrogateescape').partition(' ')
            entry = {}
            for fact in facts_found.rstrip(';').split(';'):
                key, _, value = fact.partition('=')
                entry[key.lower()] = value
            yield name, entry

    def sizes(self, rel_files) -> dict:
        """Size on the server of each given file that exists: rel path -> bytes."""
        rel_files = sorted(set(rel_files))
        try:
            try:
                self.ftp.sendcmd('OPTS MLST type;size;')
            except ftplib.error_perm:
                pass  # server sends its default facts, which include type and size
            list(self._mlsd(self.root))
            use_mlsd = True
        except ftplib.error_perm:
            use_mlsd = False  # old server: fall back to one SIZE command per file
        out = {}
        if use_mlsd:
            for d in sorted({posixpath.dirname(p) for p in rel_files}):
                try:
                    entries = list(self._mlsd(self.path(d)))
                except ftplib.error_perm:
                    continue  # directory doesn't exist yet
                for name, facts in entries:
                    if facts.get('type') == 'file' and 'size' in facts:
                        out[posixpath.join(d, name) if d else name] = int(facts['size'])
            return {p: out[p] for p in rel_files if p in out}
        self.ftp.voidcmd('TYPE I')
        for p in rel_files:
            try:
                out[p] = self.ftp.size(self.path(p))
            except ftplib.error_perm:
                pass
        return out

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
        # SIZE/CWD instead of listing the parent: listings can contain non-UTF-8 names.
        full = self.path(rel.rstrip('/'))
        try:
            self.ftp.voidcmd('TYPE I')
            self.ftp.size(full)
            return True
        except ftplib.error_perm:
            return self.is_dir(full)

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


def fetch(url: str):
    """(status, first 64 KiB of the body) or raises OSError.

    Uses curl, which trusts the macOS system certificates; Homebrew's Python often has
    no CA bundle and rejects every HTTPS certificate.
    """
    result = subprocess.run(['curl', '-sS', '--max-time', '30', '-o', '-', '-w', '\n%{http_code}', url],
                            capture_output=True)
    if result.returncode != 0:
        raise OSError(result.stderr.decode(errors='replace').strip())
    body, _, status = result.stdout.rpartition(b'\n')
    return int(status), body[:65536]


def smoke_test(urls: list) -> bool:
    ok = True
    for url in urls:
        try:
            status, body = fetch(url)
        except OSError as e:
            print(f'  FAIL {url}: {e}')
            ok = False
            continue
        bad = status >= 500 or b'Server configuration error' in body
        print(f'  {"FAIL" if bad else "ok  "} {status} {url}')
        ok = ok and not bad
    return ok


def ftp_password(name: str, target: dict) -> str:
    password = target.get('password') or os.environ.get('DEPLOY_PASSWORD_' + name.upper())
    if password:
        return password
    ref = target.get('password_op_ref')
    if ref:
        result = subprocess.run(['op', 'read', '--no-newline', ref], capture_output=True, text=True)
        if result.returncode != 0:
            sys.exit(f'op read {ref} failed: {result.stderr.strip()}')
        return result.stdout
    return getpass.getpass(f'FTP password for {target["user"]}@{target["host"]}: ')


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
    with open(os.path.join(HERE, 'not-deployed.txt'), encoding='utf-8') as f:
        repo_only = {l.strip() for l in f if l.strip() and not l.startswith('#')}
    files = {p: v for p, v in tree(git_dir, commit).items() if p not in repo_only}
    if not files:
        sys.exit(f'no {PREFIX} files in {commit[:12]}')

    password = ftp_password(args.target, target)
    remote = Remote(target, password, args.dry_run)

    missing = [f for f in target.get('required_remote_files', []) if not remote.exists(f)]
    if missing:
        sys.exit(f'{args.target} is missing {", ".join(missing)}; the deployed code needs it. '
                 f'Upload it first (see server/config/README.md). Nothing was changed.')

    raw = remote.read(MANIFEST)
    if raw and args.assume_deployed:
        sys.exit(f'{args.target} already has {MANIFEST}; --assume-deployed is only for the first deploy. '
                 f'Nothing was changed.')
    if raw:
        manifest = json.loads(raw)
    elif args.assume_deployed:
        base = resolve(args.assume_deployed)
        manifest = {'commit': base, 'files': {p: blob for p, (_, blob, _) in tree(git_dir, base).items()}}
    else:
        sys.exit(f'{args.target} has no {MANIFEST}. For the first deploy, pass --assume-deployed REV '
                 f'(the revision the server holds now) so edits made on the server can be detected.')
    print(f'{args.target}: deployed {manifest.get("commit") or "nothing (no manifest)"}')
    print(f'{args.target}: deploying {commit}{"  (dry run)" if args.dry_run else ""}')

    with open(os.path.join(HERE, 'remove-on-server.txt'), encoding='utf-8') as f:
        removals = [l.strip() for l in f if l.strip() and not l.startswith('#')]

    def scheduled_for_removal(path):
        return any(path == r or (r.endswith('/') and path.startswith(r)) for r in removals)

    # What is really on the server? The manifest only says what the last deploy wrote,
    # so compare sizes of all tracked files and download the ones that look different.
    remote_sizes = remote.sizes(files)
    deployed_sizes = blob_sizes(git_dir, set(manifest['files'].values()))
    candidates = [p for p, (_, blob, _) in files.items()
                  if manifest['files'].get(p) != blob
                  or p not in remote_sizes
                  or remote_sizes[p] != deployed_sizes.get(manifest['files'][p])]
    remote_now = {p: remote.read(p) if p in remote_sizes else None for p in candidates}
    base_tree = tree(git_dir, manifest['commit']) if manifest.get('commit') else {}
    base_data = contents(git_dir, manifest['commit'], [p for p in candidates if p in base_tree])
    changed, drifted, already = [], [], []
    for p in sorted(candidates):
        cur, blob = remote_now[p], files[p][1]
        if cur is not None and blob_id(cur) == blob:
            already.append(p)  # server already has the new version
            continue
        changed.append(p)
        if cur is not None and blob_id(cur) != manifest['files'].get(p) \
                and not matches_redacted(base_data.get(p, b''), cur):
            drifted.append(p)
    untracked_now = sorted(p for p in set(manifest['files']) - set(files)
                           if not scheduled_for_removal(p) and p not in repo_only)
    for p in changed:
        tag = 'new ' if remote_now[p] is None else 'drift' if p in drifted else 'upd '
        print(f'  {tag} {p}')
    for p in untracked_now:
        print(f'  gone {p}  (no longer in the repo; left on the server, add it to remove-on-server.txt to delete)')

    present = [r for r in removals if remote.exists(r)]
    for r in present:
        print(f'  del  {r}')

    if drifted:
        print(f'{len(drifted)} file(s) marked "drift" differ on the server from what the last deploy '
              f'wrote (edited or restored by hand).')
        if not args.force:
            sys.exit('Stopping. Bring those edits into the repo first, or rerun with --force to overwrite them.')

    data = contents(git_dir, commit, changed)
    placeholders = [p for p in changed if b'REDACTED_' in data[p]]
    if placeholders:
        sys.exit(f'{commit[:12]} has REDACTED_* secret placeholders in {", ".join(placeholders)}. '
                 f'Deploying it would break the site; it is not a usable rollback target.')

    if args.dry_run:
        print(f'{len(changed)} to upload, {len(present)} to delete. Dry run: nothing changed.')
        return

    for i, p in enumerate(changed, 1):
        print(f'  [{i}/{len(changed)}] {p}')
        remote.write(p, data[p], executable=files[p][0] == '100755')
        manifest['files'][p] = files[p][1]
    for p in already:
        manifest['files'][p] = files[p][1]
    manifest.update(previous_commit=manifest.get('commit'), commit=commit,
                    deployed_at=time.strftime('%Y-%m-%dT%H:%M:%S%z'))
    remote.write(MANIFEST, json.dumps(manifest, indent=1, sort_keys=True).encode())

    urls = target.get('smoke_urls', [])
    if urls:
        print('smoke test:')
        if not smoke_test(urls):
            sys.exit(f'SMOKE TEST FAILED. The new files are uploaded; removals were skipped. Check the site '
                     f'by hand. The previous deploy was {manifest["previous_commit"]}; redeploy it only if it '
                     f'works with the server as it is now (e.g. its config file).')

    if args.skip_removals:
        return
    for r in present:
        print(f'  deleting {r}')
        remote.remove(r)
    if present:
        gone = [p for p in manifest['files'] if p not in files and scheduled_for_removal(p)]
        for p in gone:
            del manifest['files'][p]
        remote.write(MANIFEST, json.dumps(manifest, indent=1, sort_keys=True).encode())
    print('done')


if __name__ == '__main__':
    main()

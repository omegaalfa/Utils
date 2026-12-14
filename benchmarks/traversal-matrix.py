#!/usr/bin/env python3
"""Prepare disk-backed fixtures and run sequential isolated PHP traversal matrices."""
import argparse
import hashlib
import json
import os
import platform
from pathlib import Path
import shutil
import subprocess
import time

REPO = Path(__file__).resolve().parents[1]
SIZES = [1000, 10000, 100000, 1000000]


def prepare(base):
    base.mkdir(parents=True, exist_ok=True)
    needed = sum(SIZES) * 2 + 3000
    stat = os.statvfs(base)
    info = {"path": str(base), "free_bytes": shutil.disk_usage(base).free,
            "free_inodes": stat.f_favail, "fixture_files": sum(SIZES) * 2,
            "guard_bytes": needed * 8192, "guard_inodes": int(needed * 1.1)}
    print(json.dumps(info), flush=True)
    if info['free_bytes'] < info['guard_bytes'] or info['free_inodes'] < info['guard_inodes']:
        raise RuntimeError('Insufficient disk space/inodes for fixtures with safety margin')
    (base / 'preflight.json').write_text(json.dumps(info, indent=2) + '\n')
    for size in SIZES:
        for layout in ['flat', 'tree']:
            directory = base / f'{layout}-{size}'
            marker = base / f'{layout}-{size}.ready.json'
            if marker.exists():
                if json.loads(marker.read_text()) != {'files': size, 'layout': layout}:
                    raise RuntimeError('Unexpected fixture marker')
                print('reuse', directory, flush=True)
                continue
            directory.mkdir(exist_ok=True)
            if any(directory.iterdir()):
                raise RuntimeError(f'Partial fixture requires explicit cleanup: {directory}')
            start = time.monotonic()
            for index in range(size):
                parent = directory
                if layout == 'tree':
                    parent = directory / f'd{index // 1000:04d}'
                    if index % 1000 == 0:
                        parent.mkdir()
                name = parent / f'b{index % 100:02d}-{index:07d}.dat'
                fd = os.open(name, os.O_CREAT | os.O_EXCL | os.O_WRONLY, 0o600)
                os.close(fd)
                if index and index % 100000 == 0:
                    print('created', layout, size, index, flush=True)
            marker.write_text(json.dumps({'files': size, 'layout': layout}) + '\n')
            print('prepared', directory, 'seconds', round(time.monotonic()-start, 2), flush=True)



def warm_metadata(base, results):
    """Prepare kernel metadata caches outside containers and measured intervals."""
    start = time.monotonic()
    count = 0
    def visit(directory):
        nonlocal count
        with os.scandir(directory) as entries:
            for entry in entries:
                entry.stat(follow_symlinks=False)
                if entry.is_dir(follow_symlinks=False):
                    visit(entry.path)
                elif entry.is_file(follow_symlinks=False):
                    count += 1
    for size in SIZES:
        for layout in ['flat', 'tree']:
            visit(base / f'{layout}-{size}')
    if count != sum(SIZES) * 2:
        raise RuntimeError('Metadata warmup found unexpected fixture file count')
    record = {'files': count, 'elapsed_seconds': time.monotonic()-start,
              'timestamp_unix': time.time(), 'kernel': platform.release(),
              'runner_sha256': hashlib.sha256(Path(__file__).read_bytes()).hexdigest(),
              'note': 'Sequential host stat pass before measurements; no cache flush/pinning guarantee.'}
    path = results / f'traversal-cache-warmup-{time.time_ns()}.json'
    path.write_text(json.dumps(record, indent=2) + '\n')
    print('host metadata warmup:', count, 'files, seconds', round(record['elapsed_seconds'], 2), flush=True)


def run(base, versions, resume=False):
    results = REPO / 'benchmarks/results'
    for version in versions:
        if version not in ['8.4', '8.5', '8.6']:
            raise RuntimeError('Supported runtimes: 8.4, 8.5, 8.6')
        if (results / f'traversal-php{version}.json').exists() and not resume:
            raise RuntimeError(f'Refusing to overwrite raw data for {version}; use --resume')
    worker = (REPO / 'benchmarks/traversal.php').read_bytes()
    plan = {'sizes': SIZES, 'layouts': ['flat', 'tree'], 'rates': [1, 10, 100],
            'limits': [0, 10, 100, 1000], 'warmups_per_case': 1,
            'samples_small': 10, 'samples_large': 5, 'cpuset': '0-3', 'cpus': 4,
            'memory_bytes': 512 * 1024 * 1024, 'php_child_memory_limit': '448M',
            'script_sha256': hashlib.sha256(worker).hexdigest(),
            'measurement_sha256': hashlib.sha256(worker.split(b'function matrix(', 1)[0]).hexdigest(),
            'filesystem_sha256': hashlib.sha256((REPO / 'src/Filesystem/Filesystem.php').read_bytes()).hexdigest()}
    plan_path = results / 'traversal-plan.json'
    if plan_path.exists():
        previous = json.loads(plan_path.read_text())
        if any(previous.get(key) != value for key, value in plan.items() if key != 'script_sha256'):
            raise RuntimeError('Measurement inputs differ; archive old data before a new experiment')
        previous['script_revisions'] = sorted(set(previous.get('script_revisions', [previous['script_sha256']])) | {plan['script_sha256']})
        plan_path.write_text(json.dumps(previous, indent=2) + '\n')
    else:
        plan['script_revisions'] = [plan['script_sha256']]
        plan_path.write_text(json.dumps(plan, indent=2) + '\n')
    # Finish million-file early-result cases across runtimes before full scans.
    for phase in ['priority', 'million', 'remaining']:
        for version in versions:
            image = f'dunglas/frankenphp:1-php{version}-bookworm'
            image_id = subprocess.check_output(['docker', 'image', 'inspect', '--format', '{{.Id}}', image], text=True).strip()
            metadata = subprocess.check_output(['docker', 'image', 'inspect', image_id], text=True)
            image_path = results / f'traversal-php{version}-image.json'
            if image_path.exists():
                if json.loads(image_path.read_text())[0]['Id'] != image_id:
                    raise RuntimeError('Docker image changed; cannot resume these samples')
            else:
                image_path.write_text(metadata)
            output = results / f'traversal-php{version}.json'
            completed = set()
            if output.exists():
                for line in output.read_text().splitlines():
                    row = json.loads(line)
                    if row['kind'] == 'metadata':
                        if row['data']['filesystem_sha256'] != plan['filesystem_sha256']:
                            raise RuntimeError('Recorded source differs')
                        continue
                    if row['warmup']:
                        continue
                    c = row['case']
                    key = (c['files'], c['layout'], c['rate'], c['limit'], c['backend'], row['round'])
                    if key in completed:
                        raise RuntimeError('Duplicate measured sample in checkpoint')
                    completed.add(key)
                if len(completed) == 7560:
                    print('already complete', version, flush=True)
                    continue
                backup = output.with_name(output.stem + '-before-resume-' + str(time.time_ns()) + '.json')
                shutil.copyfile(output, backup)
                if output.stat().st_size and not output.read_bytes().endswith(b'\n'):
                    with output.open('a') as stream:
                        stream.write('\n')
            checkpoint = results / f'traversal-checkpoint{version}.json'
            checkpoint.write_text(json.dumps(sorted(completed)) + '\n')
            cmd = ['docker', 'run', '--rm', '--entrypoint', 'php', '--network', 'none',
                   '--cpuset-cpus=0-3', '--cpus=4', '--memory=512m', '--memory-swap=512m',
                   '--pids-limit=128', '--tmpfs', '/tmp:rw,size=128m',
                   '--user', f'{os.getuid()}:{os.getgid()}',
                   '-v', f'{REPO}:/app:ro', '-v', f'{base}:/fixtures:ro', '-w', '/app', image_id,
                   '-n', '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0',
                   'benchmarks/traversal.php', 'matrix', '/fixtures', '/app/' + str(checkpoint.relative_to(REPO)), phase]
            warm_metadata(base, results)
            print('run', phase, version, image_id, 'completed samples reused', len(completed), flush=True)
            with output.open('a') as stream:
                process = subprocess.run(cmd, stdout=stream)
            if process.returncode:
                raise RuntimeError(f'Matrix {version} failed: exit {process.returncode}; raw output preserved')
            print('finished phase', phase, version, 'sha256', hashlib.sha256(output.read_bytes()).hexdigest(), flush=True)

if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--fixtures', type=Path, default=REPO.parent / 'utils-audit/traversal-fixtures')
    parser.add_argument('--prepare-only', action='store_true')
    parser.add_argument('--skip-prepare', action='store_true')
    parser.add_argument('--resume', action='store_true')
    parser.add_argument('--versions', nargs='+', default=['8.4', '8.5', '8.6'])
    args = parser.parse_args()
    base = args.fixtures.resolve()
    if not args.skip_prepare:
        prepare(base)
    if not args.prepare_only:
        run(base, args.versions, args.resume)

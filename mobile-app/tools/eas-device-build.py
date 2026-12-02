#!/usr/bin/env python3
"""Build a specific shared Git commit with EAS and retrieve its signed artifact."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
import time
from urllib.parse import urlsplit
from urllib.request import urlopen
from uuid import UUID

REPOSITORY = 'https://github.com/ManuZz80/landundstand.git'
PROJECT = '54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1'


def run(args, cwd):
    return subprocess.check_output(args, cwd=cwd, text=True)


def retrieve(app, build_id, args, version, number):
    while True:
        job = json.loads(run(['eas', 'build:view', build_id, '--json'], app))
        if (job['id'] != build_id or job['app']['id'] != PROJECT or
                job['platform'].lower() != args.platform or job['buildProfile'] != args.profile or
                job.get('gitCommitHash') != args.commit):
            raise SystemExit('EAS-Build ist dem erwarteten Projekt, Profil oder Commit nicht eindeutig zugeordnet.')
        if job['status'] == 'FINISHED':
            break
        if job['status'] in {'ERRORED', 'CANCELED'}:
            raise SystemExit('EAS-Build beendet: ' + job['status'])
        time.sleep(20)
    url = job['artifacts']['buildUrl']
    if urlsplit(url).scheme != 'https':
        raise SystemExit('Ungültige EAS-Artefaktadresse')
    if job.get('appVersion') != version or str(job.get('appBuildVersion')) != number:
        raise SystemExit('EAS-Version weicht vom geprüften Quellstand ab.')
    extension = 'ipa' if args.platform == 'ios' else ('aab' if args.profile == 'production' else 'apk')
    name = f'land-und-stand-{args.platform}-{version}-{number}-{args.profile}-{build_id}.{extension}'
    with tempfile.TemporaryDirectory(dir=args.artifacts) as scratch:
        artifact = Path(scratch) / name
        with urlopen(url, timeout=120) as source, artifact.open('wb') as output:
            shutil.copyfileobj(source, output)
        digest = hashlib.sha256()
        with artifact.open('rb') as binary:
            for chunk in iter(lambda: binary.read(1 << 20), b''):
                digest.update(chunk)
        result = args.artifacts / name
        if result.exists():
            with result.open('rb') as previous:
                previous_hash = hashlib.sha256()
                for chunk in iter(lambda: previous.read(1 << 20), b''):
                    previous_hash.update(chunk)
            if previous_hash.digest() != digest.digest():
                raise SystemExit('Vorhandenes NAS-Artefakt hat eine andere Prüfsumme.')
        else:
            artifact.replace(result)
        report = dict(platform=args.platform, version=version, buildNumber=number, commit=args.commit,
                      buildId=build_id, profile=args.profile, sha256=digest.hexdigest(),
                      projectId=PROJECT, signing='EAS remote', deviceTest='ausstehend',
                      api='https://staging.landundstand.de' if args.profile == 'staging' else 'https://www.landundstand.de')
        sidecar = Path(scratch) / 'report.json'
        sidecar.write_text(json.dumps(report, indent=2)+'\n')
        sidecar.replace(result.with_name(result.name+'.json'))
        print(result)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--commit', required=True, help='Vollständiger SHA des freigegebenen GitHub-Commits')
    parser.add_argument('--platform', required=True, choices=['android', 'ios'])
    parser.add_argument('--profile', required=True, choices=['preview', 'staging', 'production'])
    parser.add_argument('--artifacts', type=Path, default=Path(__file__).resolve().parents[1] / 'artifacts')
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--start', action='store_true', help='Freigegebenen Cloud-Build starten')
    mode.add_argument('--resume', type=UUID, help='Bereits gestarteten EAS-Build weiterverfolgen')
    args = parser.parse_args()
    if not re.fullmatch('[a-f0-9]{40}', args.commit):
        parser.error('Vollständiger Git-Commit erforderlich')
    with tempfile.TemporaryDirectory(prefix='landstand-eas-') as scratch:
        repo = Path(scratch) / 'source'
        subprocess.run(['git', 'clone', '--no-checkout', REPOSITORY, str(repo)], check=True)
        run(['git', 'checkout', '--detach', args.commit], repo)
        if run(['git', 'rev-parse', 'HEAD'], repo).strip() != args.commit:
            raise SystemExit('Abweichender Quellstand')
        app = repo / 'mobile-app'
        subprocess.run(['npm', 'ci', '--no-audit', '--no-fund'], cwd=app, check=True)
        for task in ('typecheck', 'lint', 'test'):
            subprocess.run(['npm', 'run', task], cwd=app, check=True)
        config = json.loads(run(['eas','config','--platform',args.platform,'--profile',args.profile,'--json','--non-interactive'], app))
        expo = config['appConfig']
        profile = config['buildProfile']
        api = 'https://staging.landundstand.de' if args.profile == 'staging' else 'https://www.landundstand.de'
        if profile['env']['EXPO_PUBLIC_API_URL'] != api or profile['credentialsSource'] != 'remote':
            raise SystemExit('Unerwartete API oder Signaturquelle')
        if (expo['extra']['eas']['projectId'] != PROJECT or expo.get('owner') != 'it-services-manuel-mertineit'
                or expo['slug'] != 'landandstand' or expo['android']['package'] != 'de.landundstand.app'
                or expo['ios']['bundleIdentifier'] != 'de.landundstand.app'):
            raise SystemExit('Unerwartete Expo-Projektzuordnung')
        number = str(expo['android']['versionCode'] if args.platform == 'android' else expo['ios']['buildNumber'])
        if run(['git','status','--porcelain','--untracked-files=no'],repo).strip():
            raise SystemExit('Build-Checkout wurde verändert')
        print(args.commit, args.platform, args.profile, expo['version'], number, flush=True)
        if not (args.start or args.resume):
            return
        args.artifacts.mkdir(parents=True, exist_ok=True)
        if args.resume:
            build_id = str(args.resume)
        else:
            jobs = json.loads(run(['eas','build','--platform',args.platform,'--profile',args.profile,
                                   '--non-interactive','--no-wait','--json'], app))
            build_id = str(UUID(jobs[0]['id']))
            print('EAS-Build-ID:',build_id,flush=True)
        retrieve(app, build_id, args, expo['version'], number)


if __name__ == '__main__':
    main()

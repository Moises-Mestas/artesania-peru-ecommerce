"""Copias verificables de PostgreSQL y archivos privados de la tienda."""

import argparse
from datetime import UTC, datetime
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import tarfile
import tempfile
from uuid import uuid4


DATABASE = "database.dump"
MEDIA = "media.tar.gz"
MANIFEST = "manifest.json"
WINDOWS_ROOT = Path(r"D:\VACACIONES2027\ARTESANIA_ECOMMERCE")


def safe_path(value: Path) -> Path:
    path = value.absolute()
    if os.name == "nt" and (not path.is_relative_to(WINDOWS_ROOT) or ".." in path.parts):
        raise ValueError("Las rutas locales deben permanecer dentro del proyecto en D:.")
    for part in (path, *path.parents):
        if part.is_symlink() or part.is_junction():
            raise ValueError(f"Ruta con enlace o punto de unión: {part}")
    return path


def postgres(bin_dir: Path | None, program: str, *args: str, capture=False) -> str:
    name = program + (".exe" if os.name == "nt" else "")
    executable = str(safe_path(bin_dir / name)) if bin_dir else name
    result = subprocess.run([executable, *args], check=True, text=True, capture_output=capture)
    return result.stdout.strip() if capture else ""


def digest(path: Path) -> str:
    with path.open("rb") as handle:
        return hashlib.file_digest(handle, "sha256").hexdigest()


def fail_scan(error: OSError) -> None:
    raise error


def inventory(media: Path) -> dict[str, tuple[int, int]]:
    files = {}
    for current, folders, names in media.walk(on_error=fail_scan, follow_symlinks=False):
        for folder in folders:
            entry = current / folder
            if entry.is_symlink() or entry.is_junction():
                raise ValueError(f"Directorio enlazado en los medios: {entry}")
        for name in names:
            entry = current / name
            if entry.is_symlink() or not entry.is_file():
                raise ValueError(f"Archivo especial en los medios: {entry}")
            status = entry.stat()
            files[entry.relative_to(media).as_posix()] = (status.st_size, status.st_mtime_ns)
    return files


def create(bin_dir: Path | None, media: Path, output: Path) -> None:
    media, output = safe_path(media), safe_path(output)
    if not media.is_dir() or output.is_relative_to(media) or media.is_relative_to(output):
        raise ValueError("Indica directorios separados de medios y respaldo.")
    output.mkdir(parents=True, exist_ok=True, mode=0o700)
    started = datetime.now(UTC)
    with tempfile.TemporaryDirectory(prefix=".backup-", dir=output) as scratch:
        work = Path(scratch)
        before = inventory(media)
        postgres(bin_dir, "pg_dump", "--no-password", "--format=custom", "--no-owner",
                 "--no-privileges", "--file", str(work / DATABASE))
        with tarfile.open(work / MEDIA, "w:gz", dereference=True) as archive:
            for name in sorted(before):
                archive.add(media / name, arcname=name, recursive=False)
        if inventory(media) != before:
            raise ValueError("Los medios cambiaron durante la copia. Reintenta en una ventana sin cambios de catálogo.")
        postgres(bin_dir, "pg_restore", "--list", str(work / DATABASE), capture=True)
        manifest = {"version": 1, "utc": started.isoformat(), "media_files": len(before),
                    "sha256": {name: digest(work / name) for name in (DATABASE, MEDIA)}}
        (work / MANIFEST).write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
        target = output / (started.strftime("%Y%m%dT%H%M%SZ") + "-" + uuid4().hex[:8])
        work.rename(target)
    print(target)


def verify(bundle: Path) -> dict:
    manifest = json.loads(safe_path(bundle / MANIFEST).read_text(encoding="utf-8"))
    if manifest.get("version") != 1:
        raise ValueError("Versión de respaldo incompatible.")
    for name in (DATABASE, MEDIA):
        if digest(safe_path(bundle / name)) != manifest["sha256"][name]:
            raise ValueError(f"La suma SHA-256 no coincide: {name}")
    return manifest


def restore(bin_dir: Path | None, bundle: Path, database: str, media: Path) -> None:
    if not re.fullmatch(r"[a-z][a-z0-9_]{0,62}", database) or database in {"postgres", "template0", "template1"}:
        raise ValueError("Indica el nombre de una base de recuperación.")
    bundle, media = safe_path(bundle), safe_path(media)
    if media.is_relative_to(bundle) or bundle.is_relative_to(media):
        raise ValueError("El directorio de recuperación debe estar separado del respaldo.")
    manifest = verify(bundle)
    postgres(bin_dir, "pg_restore", "--list", str(bundle / DATABASE), capture=True)
    empty = postgres(bin_dir, "psql", "-X", "-Atw", "--set", "ON_ERROR_STOP=1", "--dbname", database,
                     "--command", """SELECT NOT EXISTS (
                         SELECT FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                         WHERE n.nspname NOT IN ('pg_catalog', 'information_schema')
                         AND n.nspname !~ '^pg_'
                     )""", capture=True)
    if empty != "t":
        raise ValueError("La base de recuperación debe estar vacía.")

    media.mkdir(mode=0o700)
    complete = False
    try:
        with tarfile.open(bundle / MEDIA, "r:gz") as archive:
            count = 0
            for entry in archive:
                parts = entry.name.split("/")
                if not entry.isfile() or any(p in {"", ".", ".."} for p in parts) or any(
                    "\\" in p or ":" in p for p in parts
                ):
                    raise ValueError("El archivo de medios contiene una ruta o un tipo de entrada inesperados.")
                archive.extract(entry, media, filter="data")
                count += 1
            if count != manifest["media_files"]:
                raise ValueError("El número de archivos recuperados no coincide con el manifiesto.")
        postgres(bin_dir, "pg_restore", "--no-password", "--exit-on-error", "--single-transaction",
                 "--no-owner", "--no-privileges", "--dbname", database, str(bundle / DATABASE))
        complete = True
    finally:
        if not complete:
            shutil.rmtree(safe_path(media))
    print(f"Base {database} y {count} archivos recuperados.")


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--pg-bin", type=Path, help="Directorio de los ejecutables cliente de PostgreSQL")
    commands = parser.add_subparsers(dest="command", required=True)
    backup = commands.add_parser("create")
    backup.add_argument("--media", type=Path, required=True)
    backup.add_argument("--output", type=Path, required=True)
    recover = commands.add_parser("restore")
    recover.add_argument("--bundle", type=Path, required=True)
    recover.add_argument("--database", required=True)
    recover.add_argument("--media", type=Path, required=True)
    args = parser.parse_args()
    if os.name == "nt":
        if not args.pg_bin or not os.environ.get("PGPASSFILE"):
            parser.error("En Windows usa --pg-bin y PGPASSFILE apuntando al entorno portátil en D:.")
        safe_path(Path(os.environ["PGPASSFILE"]))
    try:
        if args.command == "create":
            if not os.environ.get("PGDATABASE"):
                raise ValueError("Define PGDATABASE con la base que se va a respaldar.")
            create(args.pg_bin, args.media, args.output)
        else:
            restore(args.pg_bin, args.bundle, args.database, args.media)
    except (ValueError, KeyError, OSError, tarfile.TarError, subprocess.CalledProcessError) as error:
        parser.exit(1, f"Respaldo incompleto: {error}\n")


if __name__ == "__main__":
    main()

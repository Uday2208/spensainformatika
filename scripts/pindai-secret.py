#!/usr/bin/env python3
"""Pindai secret bocor di folder dan/atau riwayat Git.
Adaptasi pola gitleaks (MIT), ditulis sendiri 1 Jan 2027.
Nilai secret tidak pernah dicetak utuh."""
import os, re, subprocess, sys

POLA = [
    ("private-key", re.compile(r"-----BEGIN (?:RSA |EC |OPENSSH |PGP )?PRIVATE KEY-----")),
    ("google-api-key", re.compile(r"AIza[0-9A-Za-z_\-]{35}")),
    ("openai-key", re.compile(r"\bsk-[A-Za-z0-9_\-]{20,}")),
    ("github-token", re.compile(r"\b(?:ghp|gho|ghu|ghs|ghr)_[A-Za-z0-9]{36,}|github_pat_[A-Za-z0-9_]{22,}")),
    ("aws-access-key", re.compile(r"\bAKIA[0-9A-Z]{16}\b")),
    ("slack-token", re.compile(r"\bxox[baprs]-[A-Za-z0-9\-]{10,}")),
    ("db-url-password", re.compile(r"\b(?:mysql|postgres(?:ql)?|mongodb(?:\+srv)?|redis)://[^\s:/@]+:([^\s/@]{4,})@")),
    ("penugasan-secret", re.compile(
        r"(?i)\b(?:password|passwd|secret|api[_-]?key|access[_-]?token|auth[_-]?token)\b\s*[:=]\s*['\"]([^'\"]{8,})['\"]")),
]
PLACEHOLDER = re.compile(r"(?i)^(contoh|example|xxx+|your[-_]|ganti|isi[-_]|placeholder|dummy|test|sample|\$\{|env\(|os\.environ|process\.env|getenv)")
LEWATI_DIR = {".git", "node_modules", "vendor", "__pycache__", ".next", "dist", "build"}
LEWATI_EXT = {".png", ".jpg", ".jpeg", ".gif", ".webp", ".ico", ".pdf", ".zip", ".mp4", ".mp3", ".woff", ".woff2", ".lock"}

def nilai_dari(m):
    for g in m.groups():
        if g:
            return g
    return m.group(0)

def pindai_teks(teks, label, temuan):
    for i, baris in enumerate(teks.splitlines(), 1):
        for nama, pola in POLA:
            m = pola.search(baris)
            if not m:
                continue
            nilai = nilai_dari(m)
            if PLACEHOLDER.search(nilai.strip()):
                continue
            temuan.append((label, i, nama, nilai[:4] + "***"))

def pindai_folder(akar):
    temuan = []
    for dirpath, dirs, files in os.walk(akar):
        dirs[:] = [d for d in dirs if d not in LEWATI_DIR]
        for f in files:
            path = os.path.join(dirpath, f)
            rel = os.path.relpath(path, akar)
            if os.path.splitext(f)[1].lower() in LEWATI_EXT:
                continue
            if f == ".env" or (f.startswith(".env.") and not f.endswith(".example")):
                # hanya masalah bila ter-track Git; cek di bawah
                r = subprocess.run(["git", "-C", akar, "ls-files", "--error-unmatch", rel],
                                   capture_output=True)
                if r.returncode == 0:
                    temuan.append((rel, 0, "env-ter-track", "****"))
                continue
            try:
                with open(path, encoding="utf-8", errors="ignore") as fh:
                    pindai_teks(fh.read(), rel, temuan)
            except OSError:
                pass
    return temuan

def pindai_riwayat(akar):
    temuan = []
    r = subprocess.run(["git", "-C", akar, "log", "-p", "--all", "--no-color"],
                       capture_output=True, text=True, errors="ignore")
    if r.returncode != 0:
        print("riwayat Git tidak bisa dibaca:", r.stderr.strip()[:200])
        return temuan
    commit = "?"
    for baris in r.stdout.splitlines():
        if baris.startswith("commit "):
            commit = baris.split()[1][:8]
        elif baris.startswith("+") and not baris.startswith("+++"):
            pindai_teks(baris[1:], f"commit {commit}", temuan)
    return temuan

def main():
    if len(sys.argv) < 2:
        print("pakai: pindai-secret.py <folder> [--riwayat]")
        return 2
    akar = sys.argv[1]
    temuan = pindai_folder(akar)
    if "--riwayat" in sys.argv:
        temuan += pindai_riwayat(akar)
    # buang duplikat persis
    temuan = sorted(set(temuan))
    if not temuan:
        print(f"Bersih: tidak ada pola secret ditemukan di {akar}")
        return 0
    print(f"TEMUAN {len(temuan)} pola secret di {akar}:")
    for label, baris, nama, samaran in temuan:
        print(f"  {label}:{baris} [{nama}] {samaran}")
    print("Berhenti push/deploy. Rotasi secret, bersihkan, pindai ulang.")
    return 1

if __name__ == "__main__":
    sys.exit(main())

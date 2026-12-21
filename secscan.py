#!/usr/bin/env python3
"""
secscan.py - single-file project security scanner (Python 3.8+, stdlib only)

What it checks
  1. Hard-coded secrets (API keys, tokens, private keys, passwords, DB URLs)
  2. Risky code patterns (eval, SQL injection, XSS sinks, weak crypto, etc.)
  3. Sensitive / dangerous files (.env, .pem, id_rsa, SQL dumps, backups, .git)
  4. Vulnerable dependencies (known CVEs) via the free OSV.dev database,
     with the fixed version when one exists
  5. Optional: secrets buried in git history (--history)

Usage
  python secscan.py /path/to/project
  python secscan.py . --json report.json --html report.html
  python secscan.py . --no-network        # skip CVE lookup (offline)
  python secscan.py . --history           # also scan git history for secrets
  python secscan.py . --fail-on high      # exit code 1 for CI pipelines

Only scan projects you own or are authorised to test.
"""
import argparse, json, math, os, re, subprocess, sys, html
import urllib.request, urllib.error
from collections import defaultdict

SKIP_DIRS = {".git", "node_modules", "venv", ".venv", "env", "__pycache__", "dist",
             "build", ".next", ".idea", ".vscode", "vendor", "target", ".tox",
             "site-packages", "wp-includes", "wp-admin"}
TEXT_EXT = {".py", ".js", ".jsx", ".ts", ".tsx", ".php", ".html", ".htm", ".java", ".go",
            ".rb", ".rs", ".c", ".cpp", ".cs", ".sh", ".bash", ".yml", ".yaml", ".json",
            ".xml", ".ini", ".cfg", ".conf", ".toml", ".env", ".properties", ".txt",
            ".md", ".sql", ".tf", ".gradle", ".kt", ".swift", ".vue", ".svelte", ".htaccess"}
MAX_SIZE = 1_000_000
SEV_ORDER = {"info": 0, "low": 1, "medium": 2, "high": 3, "critical": 4}

# ---------------------------------------------------------------- secrets
SECRET_PATTERNS = [
    ("AWS Access Key ID", r"\b(AKIA|ASIA)[0-9A-Z]{16}\b", "critical"),
    ("AWS Secret Key", r"(?i)aws(.{0,20})?(secret|private)?.{0,20}['\"][0-9a-zA-Z/+]{40}['\"]", "critical"),
    ("Google API Key", r"\bAIza[0-9A-Za-z_\-]{35}\b", "high"),
    ("GitHub Token", r"\b(ghp|gho|ghu|ghs|ghr)_[A-Za-z0-9]{36,}\b", "critical"),
    ("GitHub Fine-grained Token", r"\bgithub_pat_[A-Za-z0-9_]{50,}\b", "critical"),
    ("Slack Token", r"\bxox[abprs]-[A-Za-z0-9\-]{10,}\b", "high"),
    ("Stripe Live Key", r"\b(sk|rk)_live_[0-9a-zA-Z]{20,}\b", "critical"),
    ("Razorpay Live Key", r"\brzp_live_[0-9a-zA-Z]{10,}\b", "critical"),
    ("Anthropic API Key", r"\bsk-ant-[A-Za-z0-9_\-]{20,}\b", "critical"),
    ("OpenAI-style API Key", r"\bsk-[A-Za-z0-9]{32,}\b", "high"),
    ("SendGrid Key", r"\bSG\.[A-Za-z0-9_\-]{16,}\.[A-Za-z0-9_\-]{16,}\b", "high"),
    ("Twilio Key", r"\bSK[0-9a-fA-F]{32}\b", "medium"),
    ("Private Key Block", r"-----BEGIN (RSA |EC |DSA |OPENSSH |PGP )?PRIVATE KEY( BLOCK)?-----", "critical"),
    ("JWT Token", r"\beyJ[A-Za-z0-9_\-]{10,}\.eyJ[A-Za-z0-9_\-]{10,}\.[A-Za-z0-9_\-]{10,}\b", "medium"),
    ("DB URL with password", r"\b(postgres(ql)?|mysql|mongodb(\+srv)?|redis|amqp)://[^\s:/@'\"]+:[^\s@'\"]+@[^\s'\"]+", "high"),
    ("Hard-coded password/secret",
     r"(?i)\b(password|passwd|pwd|secret|api[_-]?key|access[_-]?token|auth[_-]?token|client[_-]?secret)\b\s*[:=]\s*['\"][^'\"\s]{8,}['\"]",
     "medium"),
]
PLACEHOLDER = re.compile(r"(?i)(example|your[_-]?|changeme|xxxx|<.*>|\$\{|%\(|process\.env|os\.environ|getenv|placeholder|dummy|sample|test)")

# ---------------------------------------------------------------- code patterns
CODE_PATTERNS = [
    # (name, regex, severity, extensions or None, advice)
    ("eval()/exec() on dynamic input", r"\b(eval|exec)\s*\(", "high", {".py", ".js", ".ts", ".php", ".rb"},
     "Avoid eval/exec; use safe parsers (json.loads, ast.literal_eval)."),
    ("Command injection risk (shell=True / os.system)", r"(shell\s*=\s*True|os\.system\s*\(|popen\s*\(|child_process\.exec\s*\()", "high",
     {".py", ".js", ".ts"}, "Pass argument lists without a shell; validate input."),
    ("PHP command execution", r"\b(system|shell_exec|passthru|proc_open|exec)\s*\(\s*\$", "high", {".php"},
     "Never pass user input to shell functions; use escapeshellarg."),
    ("SQL built with string concat/format", r"(?i)(select|insert|update|delete)\s.{0,80}(\+\s*\w|%s|\{\w*\}|\$_(GET|POST|REQUEST))", "high",
     {".py", ".js", ".ts", ".php", ".java", ".rb"}, "Use parameterised queries / prepared statements."),
    ("PHP superglobal used directly", r"\$_(GET|POST|REQUEST|COOKIE)\[[^\]]+\]", "medium", {".php"},
     "Validate and sanitise input; escape output (htmlspecialchars)."),
    ("PHP file inclusion from variable", r"\b(include|require)(_once)?\s*\(?\s*\$", "high", {".php"},
     "Possible LFI/RFI; whitelist allowed files."),
    ("Unsafe deserialization", r"\b(pickle\.loads?|yaml\.load\s*\((?!.*Loader)|unserialize\s*\(|marshal\.loads?)", "high",
     {".py", ".php"}, "Use yaml.safe_load / json; never deserialize untrusted data."),
    ("XSS sink (innerHTML / document.write / v-html)", r"(\.innerHTML\s*=|document\.write\s*\(|dangerouslySetInnerHTML|v-html)", "medium",
     {".js", ".jsx", ".ts", ".tsx", ".html", ".htm", ".vue"}, "Use textContent or sanitise with DOMPurify."),
    ("Weak hash (MD5/SHA1)", r"(?i)\b(md5|sha1)\s*\(|hashlib\.(md5|sha1)|createHash\(['\"](md5|sha1)['\"]\)", "medium", None,
     "Use bcrypt/argon2 for passwords, SHA-256+ for integrity."),
    ("TLS verification disabled", r"(verify\s*=\s*False|rejectUnauthorized\s*:\s*false|CURLOPT_SSL_VERIFYPEER\s*,\s*(false|0)|InsecureSkipVerify\s*:\s*true)",
     "high", None, "Keep certificate verification enabled."),
    ("Debug mode enabled", r"(?i)(\bDEBUG\s*=\s*True|app\.run\(.*debug\s*=\s*True|display_errors\s*=\s*(On|1)|WP_DEBUG['\"]?\s*,\s*true)",
     "medium", None, "Disable debug in production."),
    ("Wildcard CORS", r"(?i)(Access-Control-Allow-Origin['\"]?\s*[:,]\s*['\"]?\*|cors\(\s*\)|origin\s*:\s*['\"]\*['\"])", "medium", None,
     "Restrict allowed origins."),
    ("Insecure random for security use", r"\b(Math\.random|random\.random|rand\(|mt_rand\()", "low", None,
     "Use secrets / crypto.randomBytes for tokens."),
    ("Hard-coded http:// URL", r"['\"]http://(?!localhost|127\.0\.0\.1|0\.0\.0\.0|www\.w3\.org)[^'\"\s]+", "low", None,
     "Prefer https."),
    ("Bind to all interfaces", r"['\"]0\.0\.0\.0['\"]", "low", {".py", ".js", ".ts", ".go"}, "Bind to localhost unless needed."),
    ("Subresource without integrity (external script)", r"<script[^>]+src=['\"]https?://(?![^'\"]*\bintegrity=)[^'\"]+['\"][^>]*>", "low",
     {".html", ".htm", ".php"}, "Add integrity= and crossorigin= attributes to external scripts."),
    ("Target=_blank without noopener", r"<a[^>]+target=['\"]_blank['\"](?![^>]*noopener)[^>]*>", "low", {".html", ".htm", ".php", ".jsx", ".tsx"},
     "Add rel=\"noopener noreferrer\"."),
    ("Chmod 777", r"chmod\s+(-R\s+)?777", "medium", {".sh", ".bash", ".yml", ".yaml"}, "Use least-privilege permissions."),
    ("Docker runs as root / latest tag", r"(?im)^FROM\s+\S+:latest|^USER\s+root", "low", {".dockerfile", ""}, "Pin versions; run as non-root."),
]

SENSITIVE_FILES = [
    (r"(^|/)\.env(\..+)?$", "Environment file (may hold secrets)", "high"),
    (r"(^|/)id_(rsa|dsa|ecdsa|ed25519)$", "SSH private key", "critical"),
    (r"\.(pem|key|p12|pfx|jks|keystore)$", "Key / certificate file", "high"),
    (r"\.(sql|sqlite3?|db|dump)$", "Database dump/file", "medium"),
    (r"\.(bak|old|orig|swp|backup)$|~$", "Backup file (can leak source)", "medium"),
    (r"(^|/)(wp-config\.php|config\.php|settings\.py|database\.yml|credentials\.json|secrets\.ya?ml|\.htpasswd|\.npmrc|\.pypirc|\.netrc)$",
     "Config/credential file - verify no real secrets are committed", "medium"),
    (r"(^|/)(phpinfo|info|test|shell|adminer)\.php$", "Dangerous/debug PHP file", "high"),
    (r"(^|/)\.DS_Store$", ".DS_Store leaks directory structure", "low"),
]


def entropy(s):
    if not s:
        return 0
    p = [s.count(c) / len(s) for c in set(s)]
    return -sum(x * math.log2(x) for x in p)


def mask(s, keep=4):
    s = s.strip()
    return s[:keep] + "*" * max(0, min(len(s) - keep, 12)) if len(s) > keep else "****"


class Scanner:
    def __init__(self, root, network=True):
        self.root = os.path.abspath(root)
        self.network = network
        self.findings = []

    def add(self, cat, sev, title, path, line=None, detail="", fix=""):
        self.findings.append(dict(category=cat, severity=sev, title=title,
                                  file=os.path.relpath(path, self.root) if os.path.isabs(path) else path,
                                  line=line, detail=detail, fix=fix))

    # ------------------------------------------------------------ file walk
    def walk(self):
        for dp, dns, fns in os.walk(self.root):
            dns[:] = [d for d in dns if d not in SKIP_DIRS]
            for fn in fns:
                yield os.path.join(dp, fn)

    def scan_files(self):
        for path in self.walk():
            rel = os.path.relpath(path, self.root).replace(os.sep, "/")
            for rx, desc, sev in SENSITIVE_FILES:
                if re.search(rx, rel, re.I):
                    self.add("Sensitive file", sev, desc, path, fix="Remove from repo/webroot, rotate any secrets, add to .gitignore.")
                    break
            ext = os.path.splitext(path)[1].lower()
            base = os.path.basename(path).lower()
            if ext not in TEXT_EXT and base not in ("dockerfile", ".htaccess", ".env"):
                continue
            try:
                if os.path.getsize(path) > MAX_SIZE:
                    continue
                with open(path, "r", encoding="utf-8", errors="ignore") as f:
                    lines = f.read().splitlines()
            except OSError:
                continue
            if base.endswith(".min.js") or "lock" in base:
                continue
            self.scan_secrets(path, lines)
            self.scan_code(path, lines, ext if ext else ("" if base != "dockerfile" else ".dockerfile"))

    def scan_secrets(self, path, lines):
        for i, line in enumerate(lines, 1):
            if len(line) > 2000:
                continue
            for name, rx, sev in SECRET_PATTERNS:
                m = re.search(rx, line)
                if m and not PLACEHOLDER.search(m.group(0)):
                    self.add("Secret", sev, name, path, i, detail=mask(m.group(0), 6),
                             fix="Revoke/rotate this credential, remove it from code and git history, load from env vars or a secret manager.")
                    break
            else:
                for tok in re.findall(r"['\"]([A-Za-z0-9+/=_\-]{32,})['\"]", line):
                    if entropy(tok) > 4.5 and not PLACEHOLDER.search(line) and not re.search(r"(?i)(sha|hash|integrity|checksum|uuid)", line):
                        self.add("Secret", "low", "High-entropy string (possible secret)", path, i, detail=mask(tok, 6),
                                 fix="Verify whether this is a credential.")
                        break

    def scan_code(self, path, lines, ext):
        for i, line in enumerate(lines, 1):
            if len(line) > 1500 or line.lstrip().startswith(("#", "//", "*")):
                continue
            for name, rx, sev, exts, advice in CODE_PATTERNS:
                if exts is not None and ext not in exts:
                    continue
                if re.search(rx, line):
                    self.add("Code", sev, name, path, i, detail=line.strip()[:140], fix=advice)

    # ------------------------------------------------------------ git history
    def scan_history(self):
        if not os.path.isdir(os.path.join(self.root, ".git")):
            print("  (no .git folder - skipping history scan)")
            return
        try:
            out = subprocess.run(["git", "-C", self.root, "log", "-p", "--all", "-U0", "--no-color", "-n", "500"],
                                 capture_output=True, text=True, errors="ignore", timeout=180).stdout
        except Exception as e:
            print("  git history scan failed:", e)
            return
        seen, commit = set(), ""
        for line in out.splitlines():
            if line.startswith("commit "):
                commit = line[7:15]
            elif line.startswith("+") and not line.startswith("+++"):
                for name, rx, sev in SECRET_PATTERNS[:-1]:
                    m = re.search(rx, line)
                    if m and not PLACEHOLDER.search(m.group(0)):
                        key = (name, m.group(0))
                        if key not in seen:
                            seen.add(key)
                            self.add("Git history", sev, name + " in history", f"commit {commit}", detail=mask(m.group(0), 6),
                                     fix="Rotate the secret (it is permanently exposed), then purge with git-filter-repo/BFG.")

    # ------------------------------------------------------------ dependencies
    def collect_deps(self):
        deps = set()  # (ecosystem, name, version, source_file)
        for path in self.walk():
            b = os.path.basename(path)
            try:
                if b == "package-lock.json":
                    d = json.load(open(path, encoding="utf-8"))
                    for k, v in (d.get("packages") or {}).items():
                        if k.startswith("node_modules/") and v.get("version"):
                            deps.add(("npm", k.split("node_modules/")[-1], v["version"], path))
                    for k, v in (d.get("dependencies") or {}).items():
                        if isinstance(v, dict) and v.get("version"):
                            deps.add(("npm", k, v["version"], path))
                elif b == "package.json" and not os.path.exists(os.path.join(os.path.dirname(path), "package-lock.json")):
                    d = json.load(open(path, encoding="utf-8"))
                    for sec in ("dependencies", "devDependencies"):
                        for n, v in (d.get(sec) or {}).items():
                            ver = re.sub(r"^[^\d]*", "", v)
                            if re.match(r"^\d+(\.\d+)*", ver):
                                deps.add(("npm", n, ver, path))
                elif re.match(r"requirements.*\.txt$", b):
                    for line in open(path, encoding="utf-8", errors="ignore"):
                        m = re.match(r"^\s*([A-Za-z0-9_.\-]+)(\[.*\])?\s*==\s*([\w.\-+]+)", line)
                        if m:
                            deps.add(("PyPI", m.group(1), m.group(3), path))
                elif b == "Pipfile.lock":
                    d = json.load(open(path, encoding="utf-8"))
                    for sec in ("default", "develop"):
                        for n, v in (d.get(sec) or {}).items():
                            if v.get("version", "").startswith("=="):
                                deps.add(("PyPI", n, v["version"][2:], path))
                elif b == "composer.lock":
                    d = json.load(open(path, encoding="utf-8"))
                    for sec in ("packages", "packages-dev"):
                        for p in d.get(sec, []):
                            deps.add(("Packagist", p["name"], p["version"].lstrip("v"), path))
                elif b == "go.mod":
                    for m in re.finditer(r"^\s*([\w./\-]+)\s+v([\w.\-+]+)", open(path, encoding="utf-8", errors="ignore").read(), re.M):
                        if m.group(1) not in ("module", "go"):
                            deps.add(("Go", m.group(1), m.group(2), path))
                elif b == "Gemfile.lock":
                    for m in re.finditer(r"^    ([\w.\-]+) \(([\d.]+)\)$", open(path, encoding="utf-8", errors="ignore").read(), re.M):
                        deps.add(("RubyGems", m.group(1), m.group(2), path))
            except Exception:
                continue
        return sorted(deps)

    @staticmethod
    def _post(url, body):
        req = urllib.request.Request(url, data=json.dumps(body).encode(), headers={"Content-Type": "application/json"})
        with urllib.request.urlopen(req, timeout=30) as r:
            return json.load(r)

    @staticmethod
    def _get(url):
        with urllib.request.urlopen(url, timeout=30) as r:
            return json.load(r)

    def scan_deps(self):
        deps = self.collect_deps()
        print(f"  found {len(deps)} dependencies in manifests")
        if not deps or not self.network:
            return
        try:
            hits = {}
            for i in range(0, len(deps), 500):
                chunk = deps[i:i + 500]
                q = {"queries": [{"package": {"name": n, "ecosystem": e}, "version": v} for e, n, v, _ in chunk]}
                res = self._post("https://api.osv.dev/v1/querybatch", q)["results"]
                for dep, r in zip(chunk, res):
                    if r.get("vulns"):
                        hits[dep] = [v["id"] for v in r["vulns"]]
        except (urllib.error.URLError, TimeoutError, KeyError) as e:
            print("  CVE lookup failed (network?):", e)
            return
        cache = {}
        for (eco, name, ver, src), ids in hits.items():
            for vid in ids[:15]:
                if vid not in cache:
                    try:
                        cache[vid] = self._get("https://api.osv.dev/v1/vulns/" + vid)
                    except Exception:
                        cache[vid] = {}
                v = cache[vid]
                cves = [a for a in v.get("aliases", []) if a.startswith("CVE-")]
                sev = str((v.get("database_specific") or {}).get("severity", "medium")).lower()
                sev = {"moderate": "medium"}.get(sev, sev)
                if sev not in SEV_ORDER:
                    sev = "medium"
                fixed = set()
                for a in v.get("affected", []):
                    if a.get("package", {}).get("name", "").lower() == name.lower():
                        for rg in a.get("ranges", []):
                            for ev in rg.get("events", []):
                                if "fixed" in ev:
                                    fixed.add(ev["fixed"])
                fix = f"Upgrade {name} to {' / '.join(sorted(fixed))} or newer." if fixed else "No fixed version listed yet - check advisory / consider an alternative."
                self.add("Dependency CVE", sev, f"{name} {ver}: {', '.join(cves) or vid}", src,
                         detail=(v.get("summary") or v.get("details", ""))[:160], fix=fix)

    # ------------------------------------------------------------ run + report
    def run(self, history=False):
        print(f"[1/3] Scanning files in {self.root} ...")
        self.scan_files()
        print("[2/3] Checking dependencies for known CVEs ...")
        self.scan_deps()
        if history:
            print("[3/3] Scanning git history ...")
            self.scan_history()
        self.findings.sort(key=lambda f: -SEV_ORDER[f["severity"]])
        return self.findings


COLORS = {"critical": "\033[1;41m", "high": "\033[1;31m", "medium": "\033[33m", "low": "\033[36m", "info": "\033[37m"}


def print_report(findings):
    if not findings:
        print("\nNo findings. (This does not guarantee the project is secure.)")
        return
    counts = defaultdict(int)
    for f in findings:
        counts[f["severity"]] += 1
    print("\n" + "=" * 70)
    print("SUMMARY: " + ", ".join(f"{counts[s]} {s}" for s in ("critical", "high", "medium", "low") if counts[s]))
    print("=" * 70)
    for f in findings:
        loc = f["file"] + (f":{f['line']}" if f["line"] else "")
        tty = sys.stdout.isatty()
        sev = f"{COLORS[f['severity']]} {f['severity'].upper()} \033[0m" if tty else f"[{f['severity'].upper()}]"
        print(f"\n{sev} {f['category']} - {f['title']}\n   at {loc}")
        if f["detail"]:
            print("   ->", f["detail"])
        if f["fix"]:
            print("   fix:", f["fix"])


def write_html(findings, path):
    rows = "".join(
        f"<tr class='{f['severity']}'><td>{f['severity'].upper()}</td><td>{html.escape(f['category'])}</td>"
        f"<td>{html.escape(f['title'])}</td><td>{html.escape(f['file'])}{(':' + str(f['line'])) if f['line'] else ''}</td>"
        f"<td>{html.escape(f['detail'])}</td><td>{html.escape(f['fix'])}</td></tr>" for f in findings)
    open(path, "w", encoding="utf-8").write(
        "<!doctype html><meta charset=utf-8><title>Security report</title><style>body{font:14px sans-serif;margin:20px}"
        "table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:6px;vertical-align:top}"
        ".critical td:first-child{background:#b00020;color:#fff}.high td:first-child{background:#e53935;color:#fff}"
        ".medium td:first-child{background:#fb8c00}.low td:first-child{background:#80deea}</style>"
        f"<h1>Security scan report</h1><p>{len(findings)} findings</p><table><tr><th>Severity</th><th>Type</th><th>Issue</th>"
        f"<th>Location</th><th>Detail</th><th>Fix</th></tr>{rows}</table>")


def main():
    ap = argparse.ArgumentParser(description="Project security scanner")
    ap.add_argument("path", nargs="?", default=".")
    ap.add_argument("--json", help="write JSON report to file")
    ap.add_argument("--html", help="write HTML report to file")
    ap.add_argument("--no-network", action="store_true", help="skip OSV.dev CVE lookup")
    ap.add_argument("--history", action="store_true", help="scan last 500 commits for secrets")
    ap.add_argument("--fail-on", choices=list(SEV_ORDER), help="exit 1 if a finding >= this severity exists")
    a = ap.parse_args()
    if not os.path.isdir(a.path):
        sys.exit("Path not found: " + a.path)
    findings = Scanner(a.path, network=not a.no_network).run(history=a.history)
    print_report(findings)
    if a.json:
        json.dump(findings, open(a.json, "w"), indent=2)
        print("\nJSON report ->", a.json)
    if a.html:
        write_html(findings, a.html)
        print("HTML report ->", a.html)
    if a.fail_on and any(SEV_ORDER[f["severity"]] >= SEV_ORDER[a.fail_on] for f in findings):
        sys.exit(1)


if __name__ == "__main__":
    main()

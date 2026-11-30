#!/usr/bin/env python3
# Purpose: check src/Upgrade/ClassMap.php against what the 3.0 code really prints (new names emitted, old names gone).
# Run: cd /Users/alaahaddad/Sites/contrib/drupal-org/d8w3css && python3 scripts/check-class-map.py
# Inputs: src/Upgrade/ClassMap.php; templates, css, js, php, yml of d8w3css and its sibling folders amun, amunet, anhur.
# Changes: nothing; read-only, prints a report, exit 1 when any mismatch exists.
# Undo: nothing to undo.
"""Class-map consistency check for the W3CSS Theme 3.0 release.

Sections read from ClassMap::MAP:
- structural, ids, state, generic: each NEW name must be printed by a
  template, JS or PHP file (a name found only in CSS is reported as CSS-only),
  and each OLD name must no longer be printed or selected (a rename that did
  not happen).
- vocabulary: each NEW name must be printed (the old name is core's).
- unreleased: each non-NULL NEW name must be printed; each OLD name must not
  remain anywhere.
- context, removed, frozen: not checked (report-only or public API).

Not covered: SettingsMap.php (settings keys, not printed names), names built
by string concatenation in JS (a pattern target is matched by its fixed prefix).
"""
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FAMILY = os.path.dirname(ROOT)
MAPFILE = os.path.join(ROOT, 'src', 'Upgrade', 'ClassMap.php')
CODE_DIRS = [ROOT] + [os.path.join(FAMILY, n) for n in ('amun', 'amunet', 'anhur')]
EXT = {'.twig', '.css', '.js', '.php', '.theme', '.inc', '.module', '.yml'}
SKIP_DIRS = {'.git', 'node_modules', 'vendor', 'docs', 'tests', 'scripts', 'fonts',
             'images', 'libraries', '.claude'}
SKIP_FILES = {'CHANGELOG.md', 'README.md'}
CHECKED = ['structural', 'ids', 'state', 'generic']

# Vocabulary rows whose 3.0 twin is not printed by any template, script or PHP file. Allowed on
# purpose: the vocabulary section holds core or Classy names that the theme never rewrites
# (ClassMap.php docblock, "vocabulary"; Upgrade/W3cssClassMap.php: vocabulary names are core's and
# are not passed on), and Drupal core prints names such as button and error itself. Owner-approved
# list from the 2026-11-29 brief (bigrel-w3css-classmap-fix); any other vocabulary row must pass.
ALLOWED_VOCABULARY = {'checkbox', 'error', 'button', 'indented', 'links', 'requirements'}


def parse_map():
    """Return {section: [(key, value_or_None, line)]} from the MAP literal."""
    sections = {}
    cur = None
    with open(MAPFILE, encoding='utf-8') as fh:
        for no, line in enumerate(fh, 1):
            m = re.match(r"^    '([a-z]+)' => \[(\],?)?\s*$", line)
            if m:
                cur = m.group(1)
                sections[cur] = []
                if m.group(2):
                    cur = None
                continue
            if re.match(r"^    \],?\s*$", line):
                cur = None
                continue
            if cur is None:
                continue
            m = re.match(r"^      '((?:[^'\\]|\\.)*)' => (?:'((?:[^'\\]|\\.)*)'|(NULL)),?\s*$", line)
            if m:
                sections[cur].append((m.group(1), m.group(2), no))
                continue
            m = re.match(r"^      '((?:[^'\\]|\\.)*)',\s*$", line)
            if m:
                sections[cur].append((m.group(1), None, no))
    return sections


def load_files():
    out = []
    for base in CODE_DIRS:
        if not os.path.isdir(base):
            continue
        is_main = base == ROOT
        for dp, dns, fns in os.walk(base):
            rel = os.path.relpath(dp, base)
            dns[:] = [d for d in dns if d not in SKIP_DIRS
                      and not (is_main and rel == '.' and d in ('amun', 'amunet', 'anhur'))]
            if rel.startswith(os.path.join('src', 'Upgrade')):
                continue
            for fn in fns:
                ext = os.path.splitext(fn)[1]
                if ext not in EXT or fn in SKIP_FILES or '.min.' in fn:
                    continue
                path = os.path.join(dp, fn)
                try:
                    text = open(path, encoding='utf-8', errors='replace').read()
                except OSError:
                    continue
                if ext == '.css':
                    text = re.sub(r'/\*.*?\*/', lambda m: re.sub(r'[^\n]', ' ', m.group(0)), text, flags=re.S)
                out.append((os.path.relpath(path, FAMILY), ext, text.splitlines()))
    return out


def kind(ext):
    if ext == '.css':
        return 'css'
    return 'yml' if ext == '.yml' else 'code'


def hints(old, files):
    """Printed tokens that look like the real name: w3css-<old>[...]."""
    rx = re.compile(r'(?<![A-Za-z0-9_-])(w3css-' + re.escape(old) + r'[A-Za-z0-9_-]*)')
    seen = {}
    for path, ext, lines in files:
        if kind(ext) != 'code':
            continue
        for i, ln in enumerate(lines, 1):
            for m in rx.finditer(ln):
                seen.setdefault(m.group(1), f'{path}:{i}')
    return seen


def pat_re(name, boundary_right=True):
    """Regex source for a name that may hold {n}, {menu}, {size}."""
    src = re.escape(name)
    src = src.replace(r'\{n\}', r'[0-9]+').replace(r'\{menu\}', r'[a-z0-9-]+')
    src = src.replace(r'\{size\}', r'(?:small|medium|large)')
    return src


def find_new(name, files):
    """Hits of a NEW name: list of (kind, path, line)."""
    hits = []
    if '{' in name:
        prefix = name.split('{')[0]
        rx = re.compile(r'(?<![A-Za-z0-9_-])' + re.escape(prefix))
        full = re.compile(r'(?<![A-Za-z0-9_-])' + pat_re(name) + r'(?![A-Za-z0-9_-])')
        for path, ext, lines in files:
            for i, ln in enumerate(lines, 1):
                if full.search(ln) or rx.search(ln):
                    hits.append((kind(ext), path, i))
        return hits
    rx = re.compile(r'(?<![A-Za-z0-9_-])' + re.escape(name) + r'(?![A-Za-z0-9_-])')
    for path, ext, lines in files:
        for i, ln in enumerate(lines, 1):
            if rx.search(ln):
                hits.append((kind(ext), path, i))
    return hits


def find_dynamic(name, files):
    """A code line that builds the name from a shorter prefix by concatenation."""
    cuts = [m.end() for m in re.finditer(r'--|__|-', name) if m.end() < len(name)]
    for cut in sorted(set(cuts), reverse=True):
        prefix = name[:cut]
        if len(prefix) < 10:
            continue
        rx = re.compile(r'(?<![A-Za-z0-9_-])' + re.escape(prefix)
                        + r"""(?:['"]\s*[.~+]|\{\{|\$|%s|\{[a-z_]+\})""")
        for path, ext, lines in files:
            if kind(ext) != 'code':
                continue
            for i, ln in enumerate(lines, 1):
                if rx.search(ln):
                    return (path, i, prefix)
    return None


def find_old(name, files, mode):
    """Hits of an OLD name as printed or selected; mode is 'class' or 'id'.

    CSS: .old (class) or #old (id) selector. Twig: class="..." / id="..." value,
    or a quoted string equal to the name. JS and PHP: the name inside a quoted
    string, as a selector (.old / #old) or alone. Never plain prose or property names.
    """
    body = pat_re(name)
    end = r'(?![A-Za-z0-9_-])'
    mark = '#' if mode == 'id' else '.'
    sel = re.compile(re.escape(mark) + body + end)
    attr = re.compile(r'\b' + ('id' if mode == 'id' else 'class') + r'\s*=\s*"([^"]*)"')
    tok = re.compile(r'(?<![A-Za-z0-9_-])' + body + end)
    qstr = re.compile(r"""'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)\"""")
    hits = []
    for path, ext, lines in files:
        k = kind(ext)
        if k == 'yml':
            continue
        for i, ln in enumerate(lines, 1):
            hit = False
            if ext == '.css':
                hit = bool(sel.search(ln))
            else:
                for m in attr.finditer(ln):
                    if tok.search(m.group(1)):
                        hit = True
                for m in qstr.finditer(ln):
                    text = m.group(1) if m.group(1) is not None else m.group(2)
                    if sel.search(text) or (mode == 'class' and tok.fullmatch(text)):
                        hit = True
                    elif mode == 'class' and ext in ('.twig', '.js') and ' ' in text and tok.search(text):
                        hit = True
            if hit:
                hits.append((k, path, i))
    return hits


def main():
    sections = parse_map()
    files = load_files()
    mapfile = os.path.relpath(MAPFILE, FAMILY)
    new_seen = {}
    problems = []
    built = []
    checked_new = checked_old = allowed = 0
    for sec in CHECKED + ['vocabulary', 'unreleased']:
        for old, new, line in sections.get(sec, []):
            row = f"{mapfile}:{line}  [{sec}] '{old}' => '{new}'"
            if new is not None and new not in new_seen:
                checked_new += 1
                hits = find_new(new, files)
                code = [h for h in hits if h[0] == 'code']
                new_seen[new] = bool(code)
                dyn = None if code else find_dynamic(new, files)
                if dyn:
                    built.append(f"'{new}' built from prefix '{dyn[2]}' at {dyn[0]}:{dyn[1]}")
                if not code and not dyn and sec == 'vocabulary' and old in ALLOWED_VOCABULARY:
                    allowed += 1
                elif not code and not dyn:
                    lead = old.replace('d8w3css-', '', 1) if sec == 'unreleased' else old
                    hint = hints(lead, files)
                    extra = ''
                    if hint:
                        extra = '; printed instead: ' + ', '.join(f'{k} ({v})' for k, v in list(hint.items())[:3])
                    if hits:
                        h = hits[0]
                        what = f'selected at {h[1]}:{h[2]} ({h[0]}) but printed by no template, JS or PHP'
                        kindname = 'NEW NOT PRINTED (CSS/YAML only)'
                    else:
                        what = 'target found nowhere in d8w3css, amun, amunet, anhur'
                        kindname = 'NEW NOT EMITTED'
                    problems.append((kindname, row, what + extra))
            if sec != 'vocabulary':
                checked_old += 1
                oh = find_old(old, files, 'id' if sec == 'ids' else 'class')
                if oh:
                    shown = ', '.join(f'{h[1]}:{h[2]}' for h in oh[:3])
                    more = f' (+{len(oh) - 3} more)' if len(oh) > 3 else ''
                    problems.append(('OLD STILL PRESENT', row, f'old name at {shown}{more}'))
    print(f'Class map check: {sum(len(v) for v in sections.values())} map rows, '
          f'{len(files)} files scanned, {checked_new} distinct targets and {checked_old} old names checked.')
    for what, row, detail in problems:
        print(f'{what}: {row}\n        {detail}')
    print(f'{allowed} vocabulary row(s) allowed (core names, never rewritten; see ALLOWED_VOCABULARY).')
    print(f'{len(built)} target(s) printed by concatenation, not matched literally (listed with --built).')
    if '--built' in sys.argv:
        for b in built:
            print('  built: ' + b)
    print(f'{len(problems)} mismatch(es).')
    return 1 if problems else 0


if __name__ == '__main__':
    sys.exit(main())

#!/usr/bin/env python3
"""Pattern-figure builder for mary.win.

Reads a scene record (resources/patterns/figures/{slug}.json) and writes:
  partial   resources/views/patterns/figures/{slug}.blade.php  (inline SVG, CSS motion, stepwise view)
  static    public/img/patterns/{slug}.svg and {slug}-dark.svg (all stepwise states as panels)
  frames    one resolved SVG per timestamp, for rsvg-convert + ffmpeg

Usage:
  build.py partial <scene.json> <out.blade.php>
  build.py static  <scene.json> <light|dark> <out.svg>
  build.py frames  <scene.json> <light|dark> <fps> <outdir>      (frames carry the page background)
  build.py state   <scene.json> <light|dark> <state-id> <out.svg> [bg]
"""
import html
import json
import math
import os
import sys

# Resolved from resources/css/winrar.css (:root and [data-theme='dark']).
TOK = {
    'light': {'bg': '#ebf9f9', 'ink': '#165050', 'soft': '#2a6560', 'muted': '#4a7a76',
              'accent': '#1c6363', 'pop': '#d5569f', 'hair': '#cfe9e8'},
    'dark': {'bg': '#0c1f1e', 'ink': '#ebf9f9', 'soft': '#c6e4e1', 'muted': '#7fa9a4',
             'accent': '#4dcbcb', 'pop': '#f5a3d3', 'hair': '#1d4643'},
}
FONT = "'IBM Plex Mono','Courier New',monospace"
LH = 13  # line pitch inside a node


def esc(s):
    return html.escape(s, quote=False)


def num(v):
    s = ('%.2f' % v).rstrip('0').rstrip('.')
    return s if s else '0'


def hex2rgb(h):
    return tuple(int(h[i:i + 2], 16) for i in (1, 3, 5))


def lerp_hex(a, b, f):
    ra, rb = hex2rgb(a), hex2rgb(b)
    return '#%02x%02x%02x' % tuple(round(ra[i] + (rb[i] - ra[i]) * f) for i in range(3))


class Scene:
    def __init__(self, path):
        self.d = json.load(open(path))
        self.slug = self.d['pattern']
        self.L = self.d['layout']
        self.W, self.H = self.L['viewBox']
        self.states = self.d['states']
        self.ids = [s['id'] for s in self.states]
        self.F = self.d['animation']['fade_ms']
        self.starts, t = [], 0
        for s in self.states:
            self.starts.append(t)
            t += s['ms']
        self.T = t

    def code(self, eid):
        """State code per state for an element: A active, N normal, M muted, H hidden."""
        out = []
        for s in self.states:
            if eid in s['hidden']:
                out.append('H')
            elif eid in s['muted']:
                out.append('M')
            elif eid in s['active']:
                out.append('A')
            else:
                out.append('N')
        return out

    def seq_kfs(self, seq):
        """State-value sequence -> keyframes [(ms, value)], crossfading over F at each state start."""
        k = []
        n = len(seq)
        for i in range(n):
            prev = seq[i - 1]
            if i == 0 or prev != seq[i]:
                k.append((self.starts[i], prev))
                k.append((self.starts[i] + self.F, seq[i]))
        k.append((self.T, seq[-1]))
        return k

    def mover_kfs(self, m):
        base = self.starts[self.ids.index(m['state'])]
        op, tr = [], []
        first = m['segs'][0]['pts'][0]
        op.append((0, 0.0))
        tr.append((0, tuple(first)))
        pos = tuple(first)
        for seg in m['segs']:
            t0, t1 = base + seg['t'][0], base + seg['t'][1]
            pts = [tuple(p) for p in seg['pts']]
            op += [(t0 - 100, 0.0), (t0, 1.0), (t1, 1.0), (t1 + 100, 0.0)]
            tr += [(max(t0 - 101, 0), pos), (t0 - 100, pts[0])]
            lens = [math.dist(pts[i], pts[i + 1]) for i in range(len(pts) - 1)]
            tot, acc = sum(lens), 0
            tr.append((t0, pts[0]))
            for i, ln in enumerate(lens):
                acc += ln
                tr.append((t0 + (t1 - t0) * acc / tot, pts[i + 1]))
            pos = pts[-1]
        op.append((self.T, 0.0))
        tr.append((self.T, pos))
        return op, tr


def interp(kfs, t, kind):
    prev = kfs[0]
    for k in kfs:
        if k[0] >= t:
            if k[0] == prev[0]:
                return k[1]
            f = (t - prev[0]) / (k[0] - prev[0])
            a, b = prev[1], k[1]
            if kind == 'num':
                return a + (b - a) * f
            if kind == 'pos':
                return (a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f)
            return (a, b, f)  # colour: resolved by the caller
        prev = k
    return kfs[-1][1]


class Ctx:
    """How animated properties are written: 'anim' (CSS classes), 'state' (fixed state), 'frame' (time t)."""

    def __init__(self, scene, mode, k=None, t=None, theme=None):
        self.s, self.mode, self.k, self.t, self.theme = scene, mode, k, t, theme
        self.kf = {}       # (prop, kfs tuple) -> keyframes name
        self.combo = {}    # tuple of names -> class

    def _kfname(self, prop, kfs):
        key = (prop, tuple(kfs))
        if key not in self.kf:
            self.kf[key] = 'pf-%s-%d' % (self.s.slug, len(self.kf))
        return self.kf[key]

    def attrs(self, base_cls='', op=None, fill=None, op_kfs=None, tr_kfs=None):
        """op / fill are per-state sequences. Returns an attribute string, or None when invisible."""
        s = self.s
        cls = [base_cls] if base_cls else []
        extra = ''
        if self.mode == 'anim':
            names = []
            if op is not None:
                if len(set(op)) == 1:
                    if op[0] == 0:
                        return None
                    if op[0] != 1:
                        extra += ' opacity="%s"' % num(op[0])
                else:
                    names.append(self._kfname('opacity', s.seq_kfs(op)))
            if fill is not None:
                if len(set(fill)) == 1:
                    cls.append('i' if fill[0] == 'ink' else 'm')
                else:
                    cls.append('i')
                    names.append(self._kfname('fill', s.seq_kfs(fill)))
            if op_kfs is not None:
                names.append(self._kfname('opacity', op_kfs))
                extra += ' opacity="0"'
            if tr_kfs is not None:
                names.append(self._kfname('transform', tr_kfs))
            if names:
                key = tuple(names)
                if key not in self.combo:
                    self.combo[key] = 'a%d' % len(self.combo)
                cls.append(self.combo[key])
        elif self.mode == 'state':
            if op is not None:
                v = op[self.k]
                if v == 0:
                    return None
                if v != 1:
                    extra += ' opacity="%s"' % num(v)
            if fill is not None:
                cls.append('i' if fill[self.k] == 'ink' else 'm')
            if op_kfs is not None:
                return None  # movers are not drawn in a fixed state
        else:  # frame
            tok = TOK[self.theme]
            if op is not None:
                v = interp(s.seq_kfs(op), self.t, 'num')
                if v < 0.004:
                    return None
                if v < 0.996:
                    extra += ' opacity="%s"' % num(v)
            if fill is not None:
                r = interp(s.seq_kfs(fill), self.t, 'col')
                col = lerp_hex(tok[r[0]], tok[r[1]], r[2]) if isinstance(r, tuple) else tok[r]
                extra += ' style="fill:%s"' % col
            if op_kfs is not None:
                v = interp(op_kfs, self.t, 'num')
                if v < 0.004:
                    return None
                if v < 0.996:
                    extra += ' opacity="%s"' % num(v)
            if tr_kfs is not None:
                p = interp(tr_kfs, self.t, 'pos')
                extra += ' transform="translate(%s,%s)"' % (num(p[0]), num(p[1]))
        c = ' '.join(x for x in cls if x)
        return (' class="%s"' % c if c else '') + extra

    def css(self):
        """@keyframes and animation classes for 'anim' mode."""
        s, out = self.s, []
        for (prop, kfs), name in self.kf.items():
            steps = []
            for ms, v in kfs:
                pct = num(ms / s.T * 100) + '%'
                if prop == 'opacity':
                    val = 'opacity:%s' % num(v)
                elif prop == 'fill':
                    val = 'fill:var(--%s)' % v
                else:
                    val = 'transform:translate(%spx,%spx)' % (num(v[0]), num(v[1]))
                steps.append('%s{%s}' % (pct, val))
            out.append('@keyframes %s{%s}' % (name, ''.join(steps)))
        for names, cls in self.combo.items():
            out.append('.pf-%s .%s{animation:%s}' % (
                s.slug, cls, ','.join('%s %dms linear infinite' % (n, s.T) for n in names)))
        return '\n'.join(out)


OPS = {'solid': {'A': 1, 'N': 1, 'M': 0, 'H': 0}, 'dash': {'A': 0, 'N': 0, 'M': 1, 'H': 0},
       'em': {'A': 1, 'N': 0, 'M': 0, 'H': 0}, 'vis': {'A': 1, 'N': 1, 'M': 1, 'H': 0}}
# muted text uses --soft, not --muted: --muted on the light page is 4.49:1 (3.66:1 over the wash), below 4.5:1 for 10px text
FILL = {'A': 'ink', 'N': 'ink', 'M': 'soft', 'H': 'soft'}


def tag(name, a, body=None):
    if a is None:
        return ''
    return '<%s%s/>' % (name, a) if body is None else '<%s%s>%s</%s>' % (name, a, body, name)


def text(ctx, x, y, line, codes, anchor='start', cls_fill=True, states_in=None):
    s = ctx.s
    op = None
    if states_in is not None:
        op = [1 if sid in states_in else 0 for sid in s.ids]
    a = ctx.attrs(op=op, fill=[FILL[c] for c in codes] if cls_fill else None)
    if a is None:
        return ''
    extra = ' x="%s" y="%s" font-size="%s"' % (num(x), num(y), num(line.get('size', 10)))
    if line.get('weight'):
        extra += ' font-weight="%d"' % line['weight']
    if anchor != 'start':
        extra += ' text-anchor="%s"' % anchor
    if line.get('tracking'):
        extra += ' letter-spacing="%s"' % num(line['tracking'])
    return '<text%s%s>%s</text>' % (a, extra, esc(line['t']))


def layers(ctx, codes, draw):
    """Three stroke layers per shape: solid (normal), dash (muted), em (active). draw(kind) -> inner SVG."""
    out = ''
    for kind in ('dash', 'solid', 'em'):
        a = ctx.attrs(base_cls={'solid': 'si', 'dash': 'sm', 'em': 'sa'}[kind], op=[OPS[kind][c] for c in codes])
        if a is not None:
            out += '<g%s>%s</g>' % (a, draw(kind))
    return out


def node(ctx, n):
    s = ctx.s
    codes = s.code(n['id'])
    out = ''
    if n['kind'] == 'row':
        x, y = n['x'], n['y']

        def draw(kind):
            if kind == 'solid':
                return '<circle cx="%s" cy="%s" r="4.5" class="fi" stroke-width="1.2"/>' % (num(x), num(y))
            if kind == 'dash':
                return '<circle cx="%s" cy="%s" r="4.5" fill="none" stroke-width="1.2" stroke-dasharray="2.4 2.3"/>' % (num(x), num(y))
            return '<circle cx="%s" cy="%s" r="8" fill="none" stroke-width="1.8"/>' % (num(x), num(y))
        out += layers(ctx, codes, draw)
        for i, ln in enumerate(n['lines']):
            out += text(ctx, x + 16, y + 4 + i * LH, ln, codes, states_in=ln.get('in'))
        return '<g>%s</g>' % out
    x, y, w, h = n['x'], n['y'], n['w'], n['h']
    rx = {'struct': 2, 'trait': 12, 'scope': 6}[n['kind']]
    scope = n['kind'] == 'scope'

    def draw(kind):
        d = ''
        if kind == 'dash':
            d = ' stroke-dasharray="%s"' % ('1.5 3.5' if scope else '4 3')
        elif scope:
            d = ' stroke-dasharray="9 3 2 3"'
        sw = 2.4 if kind == 'em' else 1.2
        return '<rect x="%s" y="%s" width="%s" height="%s" rx="%d" fill="none" stroke-width="%s"%s/>' % (
            num(x), num(y), num(w), num(h), rx, num(sw), d)
    out += layers(ctx, codes, draw)
    if scope:
        for i, ln in enumerate(n['lines']):
            out += text(ctx, x + 8, y + 15 + i * LH, ln, codes)
        return '<g>%s</g>' % out
    # lines that share a slot (alternatives by state) occupy one row
    rows, seen = [], []
    for ln in n['lines']:
        if ln.get('in') and seen and seen[-1].get('in'):
            rows[-1].append(ln)
        else:
            rows.append([ln])
        seen.append(ln)
    y0 = y + h / 2 - (len(rows) - 1) * LH / 2 + 3.6
    for i, row in enumerate(rows):
        for ln in row:
            out += text(ctx, x + w / 2, y0 + i * LH, ln, codes, anchor='middle', states_in=ln.get('in'))
    return '<g>%s</g>' % out


def arrowhead(p0, p1, size, hollow):
    dx, dy = p1[0] - p0[0], p1[1] - p0[1]
    ln = math.hypot(dx, dy) or 1
    ux, uy = dx / ln, dy / ln
    bx, by = p1[0] - ux * size, p1[1] - uy * size
    hw = size * (0.55 if hollow else 0.5)
    pts = [(p1[0], p1[1]), (bx - uy * hw, by + ux * hw), (bx + uy * hw, by - ux * hw)]
    return ' '.join('%s,%s' % (num(a), num(b)) for a, b in pts), (bx, by)


def edge(ctx, e):
    codes = ctx.s.code(e['id'])
    pts = [tuple(p) for p in e['points']]

    def draw(kind):
        sw = 2.4 if kind == 'em' else 1.2
        size = {'solid': 7, 'hollow': 9, 'none': 0}[e['arrow']] * (1.2 if kind == 'em' else 1)
        line_pts, head = list(pts), ''
        if e['arrow'] != 'none':
            poly, base = arrowhead(pts[-2], pts[-1], size, e['arrow'] == 'hollow')
            line_pts[-1] = base
            if e['arrow'] == 'hollow':
                head = '<polygon points="%s" fill="none" stroke-width="%s" stroke-linejoin="round"/>' % (poly, num(sw))
            else:
                head = '<polygon points="%s" class="%s" stroke="none"/>' % (poly, {'solid': 'fi', 'dash': 'fm', 'em': 'fa'}[kind])
        d = ' stroke-dasharray="4 3"' if kind == 'dash' else ''
        return '<polyline points="%s" fill="none" stroke-width="%s" stroke-linejoin="round"%s/>%s' % (
            ' '.join('%s,%s' % (num(a), num(b)) for a, b in line_pts), num(sw), d, head)
    out = layers(ctx, codes, draw)
    lb = e.get('label')
    if lb:
        out += text(ctx, lb['x'], lb['y'], {'t': lb['t'], 'size': lb.get('size', 10)}, codes, anchor=lb.get('anchor', 'start'))
    return '<g>%s</g>' % out


def note(ctx, n):
    codes = ctx.s.code(n['id'])
    out = ''
    a = ctx.attrs(base_cls='fa', op=[OPS['em'][c] for c in codes])
    if a is not None:
        out += '<rect%s x="%s" y="%s" width="2.4" height="11"/>' % (a, num(n['x'] - 6), num(n['y'] - 9))
    g = ctx.attrs(op=[OPS['vis'][c] for c in codes])
    if g is None:
        return out
    return out + '<g%s>%s</g>' % (g, text(ctx, n['x'], n['y'], n, codes))


def shape(kind):
    if kind == 'dot':
        return '<circle r="4.5" class="fp si" stroke-width="1"/>'
    if kind == 'diamond':
        return '<polygon points="0,-6 6,0 0,6 -6,0" fill="none" class="si" stroke-width="1.6" stroke-linejoin="round"/><circle r="2" class="fp"/>'
    return '<rect x="-4.5" y="-4.5" width="9" height="9" class="fp si" stroke-width="1"/>'


def figure_body(ctx):
    """The figure's inner SVG (no <svg> wrapper)."""
    s, L = ctx.s, ctx.s.L
    out = []
    for e in L['edges']:
        out.append(edge(ctx, e))
    for n in L['nodes']:
        out.append(node(ctx, n))
    for n in L['notes']:
        out.append(note(ctx, n))
    for g in L['glyphs']:
        out.append('<g transform="translate(%s,%s)">%s</g>' % (num(g['x']), num(g['y']), shape(g['shape'])))
    cy = L['caption_y']
    out.append('<line x1="8" y1="%s" x2="%d" y2="%s" class="sh" stroke-width="1"/>' % (num(cy[0] - 14.5), s.W - 8, num(cy[0] - 14.5)))
    # captions: one group per distinct caption, visible in the states that use it
    caps = []
    for st in s.states:
        key = tuple(st['caption'])
        if key not in caps:
            caps.append(key)
    for key in caps:
        a = ctx.attrs(base_cls='c', op=[1 if tuple(st['caption']) == key else 0 for st in s.states])
        if a is None:
            continue
        lines = ''.join('<text x="8" y="%s" font-size="10">%s</text>' % (num(cy[i]), esc(t)) for i, t in enumerate(key))
        out.append('<g%s>%s</g>' % (a, lines))
    for m in L['movers']:
        op, tr = s.mover_kfs(m)
        a = ctx.attrs(op_kfs=op, tr_kfs=tr)
        if a is not None:
            out.append('<g%s>%s</g>' % (a, shape(m['shape'])))
    return ''.join(x for x in out if x)


def resolved_css(theme):
    t = TOK[theme]
    return ("svg{font-family:%s}.i{fill:%s}.m{fill:%s}.c{fill:%s}.si{stroke:%s}.sm{stroke:%s}.sa{stroke:%s}"
            ".sh{stroke:%s}.sp{stroke:%s}.fi{fill:%s}.fm{fill:%s}.fa{fill:%s}.fp{fill:%s}" % (
                FONT, t['ink'], t['soft'], t['soft'], t['ink'], t['muted'], t['accent'],
                t['hair'], t['pop'], t['ink'], t['muted'], t['accent'], t['pop']))


def standalone(scene, theme, inner, w, h, bg=False, scale_attr=True):
    d = scene.d
    head = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img">'
            '<title>%s</title><desc>%s</desc><style>%s</style>' % (
                w, h, w, h, esc(d['display_id'] + ' — ' + d['caption']), esc(d['description']), resolved_css(theme)))
    back = '<rect width="%d" height="%d" fill="%s"/>' % (w, h, TOK[theme]['bg']) if bg else ''
    return head + back + inner + '</svg>\n'


def stepwise_states(scene):
    return [i for i, st in enumerate(scene.states) if st.get('stepwise')]


def build_static(scene, theme):
    ks = stepwise_states(scene)
    cols = len(ks) if len(ks) <= 3 else 3
    rows = math.ceil(len(ks) / cols)
    gap, head = 28, 24
    w = cols * scene.W + (cols - 1) * gap
    h = rows * (scene.H + head) + (rows - 1) * 20
    inner = ''
    for j, k in enumerate(ks):
        ox = (j % cols) * (scene.W + gap)
        oy = (j // cols) * (scene.H + head + 20)
        ctx = Ctx(scene, 'state', k=k)
        label = '%d / %d · %s' % (j + 1, len(ks), scene.states[k]['title'])
        inner += ('<g transform="translate(%d,%d)"><text x="8" y="12" font-size="10" font-weight="600" class="i" letter-spacing="0.6">%s</text>'
                  '<g transform="translate(0,%d)">%s</g></g>' % (ox, oy, esc(label.upper()), head, figure_body(ctx)))
    return standalone(scene, theme, inner, w, h)


SHARED = r'''@once
<style>
    /* pattern figures — shared rules. Tokens only; the figure has no background of its own. */
    .pf { margin: 0; display: grid; gap: 12px; max-width: 100%; }
    .pf svg { display: block; width: 100%; height: auto; font-family: var(--font-mono); }
    .pf-anim { max-width: 400px; }
    .pf-steps { display: none; list-style: none; margin: 0; padding: 0; gap: 28px 24px;
        grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); }
    .pf-steps > li { display: grid; gap: 8px; align-content: start; max-width: 400px; min-width: 0; }
    .pf-stepno { font-size: var(--text-label-size); letter-spacing: var(--text-label-tracking);
        text-transform: uppercase; font-weight: 600; color: var(--ink); }
    .pf-cap { display: grid; gap: 6px; max-width: min(72ch, 100%); color: var(--muted);
        font-size: var(--text-caption-size); line-height: 1.7; }
    .pf-id { color: var(--ink); font-weight: 600; letter-spacing: var(--text-label-tracking); }
    .pf-toggle { justify-self: start; min-height: 36px; padding: 6px 12px; cursor: pointer;
        background: transparent; color: var(--ink); border: 1px solid var(--line);
        font-family: var(--font-mono); font-size: var(--text-label-size); font-weight: 600;
        letter-spacing: var(--text-label-tracking); text-transform: uppercase; }
    .pf-toggle:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .pf .i { fill: var(--ink); } .pf .m { fill: var(--soft); } .pf .c { fill: var(--soft); }
    .pf .si { stroke: var(--ink); } .pf .sm { stroke: var(--muted); } .pf .sa { stroke: var(--accent); }
    .pf .sh { stroke: var(--hair); } .pf .sp { stroke: var(--pop); }
    .pf .fi { fill: var(--ink); } .pf .fm { fill: var(--muted); } .pf .fa { fill: var(--accent); } .pf .fp { fill: var(--pop); }
    .pf.is-paused .pf-anim *, .pf.is-offscreen .pf-anim * { animation-play-state: paused; }
    .pf.is-paused .pf-anim { display: none; }
    .pf.is-paused .pf-steps { display: grid; }
    @media (prefers-reduced-motion: reduce) {
        .pf .pf-anim { display: none; }
        .pf .pf-steps { display: grid; }
        .pf .pf-toggle { display: none; }
    }
</style>
@endonce'''

SCRIPT = r'''@once
<script>
    /* pattern figures: pause/play swaps the moving figure for its stepwise view; motion also stops off screen */
    (function () {
        document.querySelectorAll('[data-pf]').forEach(function (fig) {
            var btn = fig.querySelector('.pf-toggle');
            if (btn) {
                btn.hidden = false;
                btn.addEventListener('click', function () {
                    var paused = fig.classList.toggle('is-paused');
                    btn.textContent = paused ? 'Play the animation' : 'Pause and show the steps';
                });
            }
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        fig.classList.toggle('is-offscreen', !entry.isIntersecting);
                    });
                }).observe(fig);
            }
        });
    })();
</script>
@endonce'''


def build_partial(scene, scene_path):
    d, slug = scene.d, scene.slug
    fid = d['figure_id']
    ctx = Ctx(scene, 'anim')
    body = figure_body(ctx)
    ks = stepwise_states(scene)
    steps = []
    for j, k in enumerate(ks):
        st = scene.states[k]
        label = 'Step %d of %d: %s. %s' % (j + 1, len(ks), st['title'], ' '.join(st['caption']))
        steps.append(
            '        <li>\n            <span class="pf-stepno">%d / %d · %s</span>\n'
            '            <svg viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="%s">%s</svg>\n        </li>' % (
                j + 1, len(ks), esc(st['title']), scene.W, scene.H, scene.W, scene.H,
                html.escape(label, quote=True), figure_body(Ctx(scene, 'state', k=k))))
    return '''{{-- %(display)s — generated from resources/patterns/figures/%(slug)s.json. Edit the scene record, not this file.
     Inline SVG on the page's own tokens (resources/css/winrar.css); CSS motion only; the stepwise list is the
     static and reduced-motion equivalent. Source correspondence and verification: docs/pattern-pages/figures.md --}}
%(shared)s
<style>
%(css)s
</style>
<figure class="pf pf-%(slug)s" id="%(fid)s" data-pf>
    <svg class="pf-anim" viewBox="0 0 %(w)d %(h)d" width="%(w)d" height="%(h)d" role="img" aria-labelledby="%(fid)s-title" aria-describedby="%(fid)s-desc">
        <title id="%(fid)s-title">%(title)s</title>
        <desc id="%(fid)s-desc">%(desc)s</desc>
        %(body)s
    </svg>
    <ol class="pf-steps" aria-label="%(title)s, one state at a time">
%(steps)s
    </ol>
    <figcaption class="pf-cap">
        <span><span class="pf-id">%(display)s</span> · %(caption)s</span>
        <span>%(evidence)s</span>
        <button type="button" class="pf-toggle" hidden>Pause and show the steps</button>
    </figcaption>
</figure>
%(script)s
''' % {
        'display': esc(d['display_id']), 'slug': slug, 'shared': SHARED, 'css': ctx.css(), 'fid': fid,
        'w': scene.W, 'h': scene.H, 'title': esc(d['learning_objective']), 'desc': esc(d['description']),
        'body': body, 'steps': '\n'.join(steps), 'caption': esc(d['caption']),
        'evidence': esc(d['evidence_note']), 'script': SCRIPT,
    }


def main():
    cmd, scene = sys.argv[1], Scene(sys.argv[2])
    if cmd == 'partial':
        open(sys.argv[3], 'w').write(build_partial(scene, sys.argv[2]))
    elif cmd == 'static':
        open(sys.argv[4], 'w').write(build_static(scene, sys.argv[3]))
    elif cmd == 'state':
        k = scene.ids.index(sys.argv[4])
        open(sys.argv[5], 'w').write(standalone(scene, sys.argv[3], figure_body(Ctx(scene, 'state', k=k)), scene.W, scene.H, bg=len(sys.argv) > 6))
    elif cmd == 'frames':
        theme, fps, out = sys.argv[3], int(sys.argv[4]), sys.argv[5]
        os.makedirs(out, exist_ok=True)
        step = 1000 // fps
        n = scene.T // step
        for i in range(n):
            ctx = Ctx(scene, 'frame', t=i * step, theme=theme)
            open(os.path.join(out, 'f%04d.svg' % i), 'w').write(standalone(scene, theme, figure_body(ctx), scene.W, scene.H, bg=True))
        print('%s: %d frames, %d ms, %d fps' % (scene.slug, n, scene.T, fps))


if __name__ == '__main__':
    main()

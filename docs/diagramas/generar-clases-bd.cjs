// Genera docs/diagramas/clases-base-de-datos.svg a partir de un volcado del esquema PostgreSQL.
// Uso: node generar-clases-bd.cjs esquema.json
//   esquema.json = { cols: [{t,c,d,l,n}], pk: [{t,c}], fk: [{t,r,def}], v: [{t}] } (information_schema / pg_constraint)
const fs = require('fs');
const path = require('path');
const s = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));

const esc = (x) => String(x).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const tipo = (c) => ({
  'character varying': `varchar(${c.l})`, 'character': `char(${c.l})`, 'timestamp without time zone': 'timestamp',
  'time without time zone': 'time', 'double precision': 'double',
}[c.d] ?? c.d);

// ---- tablas, PK y FK ----
const tables = {};
for (const c of s.cols) {
  if (c.t === 'migrations') continue;
  (tables[c.t] ??= { name: c.t, cols: [] }).cols.push(c);
}
const pk = new Set(s.pk.map((p) => `${p.t}.${p.c}`));
const fkCols = new Set();
const fks = s.fk.map((f) => {
  const [, from, to] = f.def.match(/FOREIGN KEY \(([^)]+)\) REFERENCES \w+\(([^)]+)\)/);
  const cols = from.split(',').map((x) => x.trim());
  cols.forEach((c) => fkCols.add(`${f.t}.${c}`));
  return { t: f.t, r: f.r, cols, cascade: /ON DELETE CASCADE/.test(f.def) };
});
const views = new Set(s.v.map((v) => v.t));

// Relación 1 a 1 cuando la FK es la PK completa o tiene restricción única conocida.
const UNICAS = new Set(['perfil_academico.id_tutor', 'formulario.id_calificacion', 'calificacion_resena.id_inscripcion,id_curso',
  'certificado.id_inscripcion,id_curso', 'reporte_resena.id_calificacion']);
const SUBTIPOS = new Set(['estudiante', 'tutor', 'administrador']); // PK = FK → usuario

// ---- distribución (columnas de la cuadrícula) ----
const COLS = [
  ['facultad', 'carrera', 'notificacion_usuario', 'notificacion', 'horario_academico'],
  ['usuario', 'estudiante', 'solicitud_habilitacion', 'documento_solicitud'],
  ['administrador', 'tutor', 'inscripcion', 'certificado'],
  ['perfil_academico', 'curso', 'curso_inscripcion'],
  ['calificacion_resena', 'categoria', 'temario', 'recurso', 'horario_curso', 'recordatorio_sesion'],
  ['reporte_resena', 'formulario', 'sesion_curso', 'restablecimiento_clave', 'configuracion'],
];
const BW = 300, GAP_X = 90, GAP_Y = 46, TOP = 70, LEFT = 40, ROW = 17, HEAD = 34;
const box = {};
let maxY = 0;
COLS.forEach((list, i) => {
  let y = TOP;
  // separaciones extra para alinear con sus vecinos
  const extra = { tutor: 40, inscripcion: 120, curso_inscripcion: 30, solicitud_habilitacion: 40, horario_academico: 30 };
  for (const t of list) {
    y += extra[t] ?? 0;
    const h = HEAD + tables[t].cols.length * ROW + 12;
    box[t] = { x: LEFT + i * (BW + GAP_X), y, w: BW, h };
    y += h + GAP_Y;
  }
  maxY = Math.max(maxY, y);
});
const W = LEFT * 2 + COLS.length * BW + (COLS.length - 1) * GAP_X, H = maxY + 10;

// ---- clases ----
const out = [];
for (const [t, b] of Object.entries(box)) {
  const isView = views.has(t);
  out.push(`<g><rect x="${b.x}" y="${b.y}" width="${b.w}" height="${b.h}" class="${isView ? 'vista' : 'clase'}"/>`);
  out.push(`<rect x="${b.x}" y="${b.y}" width="${b.w}" height="${HEAD}" class="${isView ? 'cabv' : 'cab'}"/>`);
  if (isView) out.push(`<text x="${b.x + b.w / 2}" y="${b.y + 13}" class="ster">«view»</text>`);
  out.push(`<text x="${b.x + b.w / 2}" y="${b.y + (isView ? 28 : 22)}" class="nom">${esc(t)}</text>`);
  tables[t].cols.forEach((c, i) => {
    const k = `${t}.${c.c}`;
    const tags = [pk.has(k) ? 'PK' : null, fkCols.has(k) ? 'FK' : null].filter(Boolean);
    const y = b.y + HEAD + 15 + i * ROW;
    out.push(`<text x="${b.x + 10}" y="${y}" class="${pk.has(k) ? 'atr pk' : 'atr'}">${pk.has(k) ? '#' : '+'} ${esc(c.c)}${c.n === 'YES' && !pk.has(k) ? '?' : ''} : ${esc(tipo(c))}</text>`);
    if (tags.length) out.push(`<text x="${b.x + b.w - 10}" y="${y}" class="tag">«${tags.join(',')}»</text>`);
  });
  out.push('</g>');
}

// ---- conectores ----
const links = [];
function anchors(a, b) {
  const A = box[a], Bx = box[b];
  if (A.x === Bx.x) { // misma columna: vertical
    const down = A.y < Bx.y;
    return [{ x: A.x + A.w / 2, y: down ? A.y + A.h : A.y, side: down ? 'B' : 'T' }, { x: Bx.x + Bx.w / 2, y: down ? Bx.y : Bx.y + Bx.h, side: down ? 'T' : 'B' }];
  }
  const right = A.x < Bx.x;
  const lo = Math.max(A.y, Bx.y) + 12, hi = Math.min(A.y + A.h, Bx.y + Bx.h) - 12;
  let ya, yb;
  if (lo <= hi) ya = yb = (lo + hi) / 2;
  else {
    const clamp = (v, r) => Math.min(Math.max(v, r.y + 22), r.y + r.h - 12);
    ya = clamp(Bx.y + Bx.h / 2, A); yb = clamp(A.y + A.h / 2, Bx);
  }
  return [{ x: right ? A.x + A.w : A.x, y: ya, side: right ? 'R' : 'L' }, { x: right ? Bx.x : Bx.x + Bx.w, y: yb, side: right ? 'L' : 'R' }];
}
function label(p, text, dy = -6) {
  const dx = p.side === 'R' ? 8 : p.side === 'L' ? -8 : 8;
  const anchor = p.side === 'L' ? 'end' : 'start';
  const yy = p.side === 'B' ? p.y + 16 : p.side === 'T' ? p.y - 6 : p.y + dy;
  links.push(`<text x="${p.x + dx}" y="${yy}" class="mul" text-anchor="${anchor}">${esc(text)}</text>`);
}
const shift = {}; // separa conectores que salen del mismo lado
function nudge(t, p) {
  const k = `${t}:${p.side}:${Math.round(p.y)}:${Math.round(p.x)}`;
  const n = (shift[k] = (shift[k] ?? -1) + 1);
  if (p.side === 'T' || p.side === 'B') p.x += n * 40; else p.y += n * 18;
}
for (const f of fks) {
  if (!box[f.t] || !box[f.r]) continue;
  if (f.t === 'reporte_resena' && f.r === 'usuario') continue; // se dibujan aparte
  const [a, b] = anchors(f.t, f.r);
  nudge(f.t, a); nudge(f.r, b);
  if (SUBTIPOS.has(f.t)) { // generalización (tabla de subtipo con PK = FK)
    const ang = Math.atan2(b.y - a.y, b.x - a.x), L = 16, Wd = 9;
    const bx = b.x - L * Math.cos(ang), by = b.y - L * Math.sin(ang);
    links.push(`<line x1="${a.x}" y1="${a.y}" x2="${bx}" y2="${by}" class="gen"/>`);
    links.push(`<polygon points="${b.x},${b.y} ${bx + Wd * Math.sin(ang)},${by - Wd * Math.cos(ang)} ${bx - Wd * Math.sin(ang)},${by + Wd * Math.cos(ang)}" class="tri"/>`);
    continue;
  }
  const unique = UNICAS.has(`${f.t}.${f.cols.join(',')}`);
  const nullable = f.cols.some((c) => tables[f.t].cols.find((x) => x.c === c)?.n === 'YES');
  links.push(`<line x1="${a.x}" y1="${a.y}" x2="${b.x}" y2="${b.y}" class="${f.cascade ? 'comp' : 'as'}"/>`);
  if (f.cascade) { // rombo relleno en el lado del dueño (composición)
    const ang = Math.atan2(a.y - b.y, a.x - b.x), L = 11, Wd = 6;
    const p1 = [b.x + L * Math.cos(ang) - Wd * Math.sin(ang), b.y + L * Math.sin(ang) + Wd * Math.cos(ang)];
    const p2 = [b.x + 2 * L * Math.cos(ang), b.y + 2 * L * Math.sin(ang)];
    const p3 = [b.x + L * Math.cos(ang) + Wd * Math.sin(ang), b.y + L * Math.sin(ang) - Wd * Math.cos(ang)];
    links.push(`<polygon points="${b.x},${b.y} ${p1} ${p2} ${p3}" class="rombo"/>`);
  }
  label(a, unique ? '0..1' : '0..*');
  label(b, nullable ? '0..1' : '1', f.cascade ? 14 : -6);
}
// reporte_resena → usuario (id_tutor y revisado_por) por encima de las clases
const R = box.reporte_resena, U = box.usuario;
[['id_tutor', 1, 18, R.x + 110, U.x + U.w / 2 + 40], ['revisado_por', '0..1', 36, R.x + 190, U.x + U.w / 2 + 110]].forEach(([n, m, y, xr, xu]) => {
  links.push(`<polyline points="${xr},${R.y} ${xr},${y} ${xu},${y} ${xu},${U.y}" class="as"/>`);
  links.push(`<text x="${xr + 6}" y="${R.y - 6}" class="mul">0..*</text><text x="${xu + 6}" y="${U.y - 6}" class="mul">${m}</text>`);
  links.push(`<text x="${(xr + xu) / 2}" y="${y - 4}" class="rol" text-anchor="middle">${n}</text>`);
});
// dependencia de la vista sesion_curso
{
  const v = box.sesion_curso, hc = box.horario_curso;
  const y1 = v.y + v.h / 2;
  links.push(`<path d="M ${v.x} ${y1} L ${hc.x + hc.w + 4} ${hc.y + hc.h / 2}" class="dep" marker-end="url(#open)"/>`);
  links.push(`<text x="${v.x - 8}" y="${y1 - 8}" class="rol" text-anchor="end">«use»</text>`);
}

// ---- leyenda ----
const lx = box.horario_academico.x, ly = Math.max(box.horario_academico.y + box.horario_academico.h, box.documento_solicitud.y + box.documento_solicitud.h) + 50;
const leyenda = `<g transform="translate(${lx},${ly})"><rect width="680" height="118" rx="6" class="ley"/>
<text x="14" y="22" class="nom" style="text-anchor:start">Leyenda</text>
<text x="14" y="44" class="atr"># PK clave primaria · «FK» clave foránea · campo? admite NULL</text>
<line x1="14" y1="64" x2="74" y2="64" class="as"/><text x="84" y="68" class="atr">asociación (FK)</text>
<line x1="250" y1="64" x2="310" y2="64" class="comp"/><polygon points="310,64 321,58 332,64 321,70" class="rombo"/><text x="342" y="68" class="atr">composición (ON DELETE CASCADE)</text>
<line x1="14" y1="90" x2="58" y2="90" class="gen"/><polygon points="74,90 58,84 58,96" class="tri"/><text x="84" y="94" class="atr">generalización (subtipo: PK = FK a usuario)</text>
<text x="14" y="110" class="atr">PostgreSQL 17 · ${Object.keys(box).length - 1} tablas y 1 vista</text></g>`;

const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H + 60}" viewBox="0 0 ${W} ${H + 60}" font-family="Segoe UI, Arial, sans-serif">
<defs><marker id="open" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="9" markerHeight="9" orient="auto"><path d="M 0 0 L 10 5 L 0 10" fill="none" stroke="#5a6b85" stroke-width="1.4"/></marker></defs>
<style>
 .clase{fill:#fff;stroke:#2f5d9e;stroke-width:1.5}.cab{fill:#dce9fb;stroke:#2f5d9e;stroke-width:1.5}
 .vista{fill:#fff;stroke:#7a5aa8;stroke-width:1.5;stroke-dasharray:6 3}.cabv{fill:#ece3f7;stroke:#7a5aa8;stroke-width:1.5}
 .nom{font-size:15px;font-weight:700;fill:#13294b;text-anchor:middle}
 .ster{font-size:11px;font-style:italic;fill:#5a4a7a;text-anchor:middle}
 .atr{font-family:Consolas, 'Courier New', monospace;font-size:12px;fill:#26354d}.pk{font-weight:700;fill:#0f3d82}
 .tag{font-family:Consolas, monospace;font-size:11px;fill:#8a5a00;text-anchor:end}
 .as{stroke:#5a6b85;stroke-width:1.3;fill:none}.comp{stroke:#5a6b85;stroke-width:1.3}
 .rombo{fill:#3a4a63;stroke:#3a4a63}.gen{stroke:#1b2a41;stroke-width:1.5}.tri{fill:#fff;stroke:#1b2a41;stroke-width:1.5}
 .dep{fill:none;stroke:#7a5aa8;stroke-width:1.3;stroke-dasharray:6 4}
 .mul{font-size:12px;font-weight:700;fill:#a0331f}.rol{font-size:12px;font-style:italic;fill:#3a4a63}
 .ley{fill:#fbfcfe;stroke:#b8c4d6}
</style>
<rect width="100%" height="100%" fill="#fff"/>
${links.join('\n')}
${out.join('\n')}
${leyenda}
<text x="${W - LEFT}" y="${H + 40}" text-anchor="end" font-size="20" font-weight="700" fill="#13294b">Sistema de Tutorías UAGRM — Diagrama de clases de la base de datos</text>
</svg>`;
fs.writeFileSync(path.join(__dirname, 'clases-base-de-datos.svg'), svg);
console.log(`clases-base-de-datos.svg ${W}x${H + 60}`);

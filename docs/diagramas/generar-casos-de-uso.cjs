// Genera docs/diagramas/casos-de-uso-general.svg (UML 2.5). Uso: node generar-casos-de-uso.cjs
const fs = require('fs');
const path = require('path');

const W = 2000, H = 1720;
const B = { x: 300, y: 130, w: 1420, h: 1470 }; // límite del sistema
const RX = 128, RY = 27;
const out = [];
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function wrap(text, max = 27) {
  const lines = [''];
  for (const w of text.split(' ')) {
    const cur = lines[lines.length - 1];
    if ((cur + ' ' + w).trim().length > max && cur) lines.push(w); else lines[lines.length - 1] = (cur + ' ' + w).trim();
  }
  return lines;
}

const cases = {};
function uc(id, label, x, y) {
  cases[id] = { x, y };
  const lines = wrap(label);
  out.push(`<ellipse cx="${x}" cy="${y}" rx="${RX}" ry="${RY}" class="uc"/>`);
  lines.forEach((l, i) => out.push(`<text x="${x}" y="${y + (i - (lines.length - 1) / 2) * 15 + 4.5}" class="uct">${i === 0 ? `<tspan class="cu">${l.split(' ')[0]}</tspan> ` + esc(l.split(' ').slice(1).join(' ')) : esc(l)}</text>`));
}

const actors = {};
function actor(id, name, x, y) {
  actors[id] = { x, y };
  out.push(`<g class="actor"><circle cx="${x}" cy="${y - 40}" r="13"/><line x1="${x}" y1="${y - 27}" x2="${x}" y2="${y + 6}"/>` +
    `<line x1="${x - 22}" y1="${y - 16}" x2="${x + 22}" y2="${y - 16}"/><line x1="${x}" y1="${y + 6}" x2="${x - 17}" y2="${y + 32}"/>` +
    `<line x1="${x}" y1="${y + 6}" x2="${x + 17}" y2="${y + 32}"/></g>`);
  name.split('\n').forEach((n, i) => out.push(`<text x="${x}" y="${y + 52 + i * 16}" class="act">${esc(n)}</text>`));
}

function edgeOfEllipse(c, from) {
  const dx = from.x - c.x, dy = from.y - c.y;
  const t = 1 / Math.sqrt((dx / RX) ** 2 + (dy / RY) ** 2);
  return { x: c.x + dx * t, y: c.y + dy * t };
}
const links = [];
function assoc(a, ...ids) {
  for (const id of ids) {
    const A = actors[a], C = cases[id];
    const side = C.x > A.x ? 1 : -1;
    const start = { x: A.x + side * 26, y: A.y - 10 };
    const vertical = Math.abs(C.x - A.x) < 300 && C.y > A.y + 60; // actor arriba del caso
    const s = vertical ? { x: A.x, y: A.y + 60 } : start;
    const e = vertical ? edgeOfEllipse(C, s) : { x: C.x - side * RX, y: C.y }; // punta lateral: no cruza otros casos
    links.push(`<line x1="${s.x}" y1="${s.y}" x2="${e.x.toFixed(1)}" y2="${e.y.toFixed(1)}" class="as"/>`);
  }
}
function generalization(points) { // hijo → padre; la última coordenada recibe el triángulo
  const p = points, n = p.length;
  const [x1, y1] = p[n - 2], [x2, y2] = p[n - 1];
  const ang = Math.atan2(y2 - y1, x2 - x1), L = 16, Wd = 9;
  const bx = x2 - L * Math.cos(ang), by = y2 - L * Math.sin(ang);
  const pts = p.slice(0, -1).map(([x, y]) => `${x},${y}`).join(' ') + ` ${bx},${by}`;
  links.push(`<polyline points="${pts}" class="gen"/>`);
  links.push(`<polygon points="${x2},${y2} ${bx + Wd * Math.sin(ang)},${by - Wd * Math.cos(ang)} ${bx - Wd * Math.sin(ang)},${by + Wd * Math.cos(ang)}" class="tri"/>`);
}
function extend(from, to, label = '«extend»') { // flecha discontinua por el lado derecho
  const f = cases[from], t = cases[to];
  const x = f.x + RX - 10, y1 = f.y - 12, y2 = t.y + 12, cx = f.x + RX + 40;
  links.push(`<path d="M ${x} ${y1} C ${cx} ${y1 - 8}, ${cx} ${y2 + 8}, ${x + 2} ${y2 + 2}" class="dep" marker-end="url(#open)"/>`);
  links.push(`<text x="${cx + 4}" y="${(y1 + y2) / 2 + 4}" class="ster">${label}</text>`);
}

// ---------------- Casos de uso ----------------
const LX = 540, RXC = 1480, step = 66;
// Visitante (sin sesión)
uc('CU01', 'CU01 Registrar y autenticar usuario', LX, 200);
uc('CU24', 'CU24 Recuperar contraseña', LX, 266);
uc('CU25v', 'CU25 Verificar certificado', LX, 332);
cases.CU25v.label = true;
// Usuario autenticado (todos los roles)
const UY = 245;
uc('CU02', 'CU02 Gestionar perfil de usuario', 840, UY);
uc('CU19', 'CU19 Recibir notificaciones', 1100, UY + 40);
uc('CU27', 'CU27 Ver panel de inicio por rol', 1360, UY);
// Estudiante
const est = [
  ['CU03', 'CU03 Solicitar habilitación como tutor'],
  ['CU11', 'CU11 Realizar búsqueda'],
  ['CU12', 'CU12 Filtrar resultados'],
  ['CU13', 'CU13 Visualizar detalles del curso'],
  ['CU14', 'CU14 Gestionar inscripción'],
  ['CU16', 'CU16 Calificar tutor y reseña'],
  ['CU17', 'CU17 Responder formulario'],
  ['CU25', 'CU25 Obtener certificado de participación'],
  ['CU29', 'CU29 Gestionar horario académico'],
  ['CU30', 'CU30 Recomendar tutorías según el horario'],
  ['CU26', 'CU26 Consultar calendario y recordatorios'],
];
est.forEach(([id, l], i) => uc(id, l, LX, 450 + i * step));
// Administrador
const adm = [
  ['CU04', 'CU04 Revisar solicitud'],
  ['CU05', 'CU05 Validar solicitud'],
  ['CU20', 'CU20 Gestionar usuarios'],
  ['CU21', 'CU21 Gestionar categorías'],
  ['CU31', 'CU31 Gestionar facultades y carreras'],
  ['CU28', 'CU28 Configurar logo y fondo del login'],
  ['CU22', 'CU22 Generar reportes del administrador'],
];
adm.forEach(([id, l], i) => uc(id, l, RXC, 420 + i * step));
// Compartidos administrador–tutor
uc('CU32', 'CU32 Moderar comentarios ofensivos', RXC, 420 + 7 * step + 20);
uc('CU33', 'CU33 Consultar reportes analíticos', RXC, 420 + 8 * step + 20);
// Tutor
const tut = [
  ['CU06', 'CU06 Gestionar perfil académico'],
  ['CU07', 'CU07 Gestionar cursos'],
  ['CU08', 'CU08 Gestionar temarios'],
  ['CU09', 'CU09 Publicar curso'],
  ['CU10', 'CU10 Gestionar curso publicado'],
  ['CU15', 'CU15 Gestionar estudiantes inscritos'],
  ['CU18', 'CU18 Ver reseñas y formularios'],
  ['CU23', 'CU23 Generar reportes del tutor'],
];
const T0 = 420 + 9 * step + 40;
tut.forEach(([id, l], i) => uc(id, l, RXC, T0 + i * step));

// ---------------- Actores ----------------
actor('usuario', 'Usuario', 1100, 62);
actor('visitante', 'Visitante', 140, 270);
actor('estudiante', 'Estudiante', 140, 800);
actor('reloj', 'Reloj del sistema\n«actor»', 150, 1330);
actor('admin', 'Administrador', 1860, 640);
actor('tutor', 'Tutor', 1860, T0 + 200);
// Las etiquetas de los actores Usuario no deben chocar con el límite
// ---------------- Relaciones ----------------
assoc('visitante', 'CU01', 'CU24', 'CU25v');
assoc('usuario', 'CU02', 'CU19', 'CU27');
assoc('estudiante', ...est.map((e) => e[0]));
assoc('reloj', 'CU26');
assoc('admin', ...adm.map((e) => e[0]), 'CU32', 'CU33');
assoc('tutor', 'CU32', 'CU33', ...tut.map((e) => e[0]));
extend('CU12', 'CU11');
extend('CU17', 'CU16');
// Generalizaciones de actores
generalization([[118, 776], [40, 776], [40, 46], [1074, 46]]);                       // Estudiante → Usuario
generalization([[1884, 630], [1965, 630], [1965, 46], [1126, 46]]);                  // Administrador → Usuario
generalization([[1860, T0 + 236], [1860, 1680], [80, 1680], [80, 812], [116, 812]]);  // Tutor → Estudiante

// ---------------- Nota ----------------
const nota = [
  'Notas',
  '• Tutor es un Estudiante con solicitud aprobada:',
  '   hereda todos sus casos de uso.',
  '• Estudiante y Administrador heredan de Usuario',
  '   (perfil, notificaciones y panel de inicio).',
  '• El Reloj del sistema envía los recordatorios',
  '   de sesiones (tarea programada).',
  '• El sistema no procesa pagos.',
];
const nx = 820, ny = 900, nw = 400, nh = 30 + nota.length * 19;
const notaSvg = `<path d="M ${nx} ${ny} h ${nw - 18} l 18 18 v ${nh - 18} h -${nw} z" class="nota"/>` +
  `<path d="M ${nx + nw - 18} ${ny} v 18 h 18" class="nota"/>` +
  nota.map((t, i) => `<text x="${nx + 16}" y="${ny + 26 + i * 19}" class="${i === 0 ? 'notat' : 'notal'}">${esc(t)}</text>`).join('');

const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" font-family="Segoe UI, Arial, sans-serif">
<defs><marker id="open" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="9" markerHeight="9" orient="auto-start-reverse"><path d="M 0 0 L 10 5 L 0 10" fill="none" stroke="#3b4a63" stroke-width="1.4"/></marker></defs>
<style>
 .uc{fill:#eef5ff;stroke:#2f5d9e;stroke-width:1.6}
 .uct{font-size:13px;fill:#1b2a41;text-anchor:middle}
 .cu{font-weight:700;fill:#174ea6}
 .actor circle,.actor line{fill:#fff;stroke:#1b2a41;stroke-width:2}
 .act{font-size:15px;font-weight:700;text-anchor:middle;fill:#1b2a41}
 .as{stroke:#4a5a73;stroke-width:1.3}
 .gen{fill:none;stroke:#1b2a41;stroke-width:1.5}
 .tri{fill:#fff;stroke:#1b2a41;stroke-width:1.5}
 .dep{fill:none;stroke:#3b4a63;stroke-width:1.3;stroke-dasharray:6 4}
 .ster{font-size:12px;fill:#3b4a63;font-style:italic}
 .nota{fill:#fffbe6;stroke:#b59a3a;stroke-width:1.3}
 .notat{font-size:14px;font-weight:700;fill:#5c4a12}.notal{font-size:13px;fill:#4a3d12}
</style>
<rect width="${W}" height="${H}" fill="#fff"/>
<rect x="${B.x}" y="${B.y}" width="${B.w}" height="${B.h}" rx="6" fill="#fbfcfe" stroke="#1b2a41" stroke-width="2"/>
<text x="${B.x + B.w / 2}" y="${B.y + B.h - 60}" text-anchor="middle" font-size="22" font-weight="700" fill="#1b2a41">Sistema de Tutorías UAGRM</text>
<text x="${B.x + B.w / 2}" y="${B.y + B.h - 36}" text-anchor="middle" font-size="14" fill="#52657e">Diagrama de casos de uso general (CU01 – CU33)</text>
${links.join('\n')}
${out.join('\n')}
${notaSvg}
</svg>`;
fs.writeFileSync(path.join(__dirname, 'casos-de-uso-general.svg'), svg);
console.log('casos-de-uso-general.svg');

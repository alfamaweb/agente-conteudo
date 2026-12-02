// Teste do formulário no modo WordPress, sem WordPress: carrega shell + adapter-wp + app com um servidor REST falso na memória.
// Uso: node check-wp.js <schema.json>      (precisa de jsdom@22.1.0, como check.js)
const fs = require('fs'), path = require('path');
const file = process.argv[2];
if (!file) { console.error('Uso: node check-wp.js <schema.json>'); process.exit(1); }
const schema = JSON.parse(fs.readFileSync(file, 'utf8'));
let JSDOM, VirtualConsole;
for (const base of [process.cwd(), __dirname]) { try { ({ JSDOM, VirtualConsole } = require(require.resolve('jsdom', { paths: [base] }))); break; } catch (e) {} }
if (!JSDOM) { console.error('jsdom não encontrado (npm install jsdom@22.1.0).'); process.exit(1); }
const A = path.join(__dirname, '..', 'assets'), rd = n => fs.readFileSync(path.join(A, n), 'utf8');
const shell = rd('shell.html').replace('{{SITE_NOME}}', schema.site);
const html = `<!doctype html><html><head><meta charset="utf-8"><style>${rd('app.css')}</style></head><body>${shell}</body></html>`;

const db = { v: {}, c: {}, l: {}, f: {}, status: '' }, log = [];
const errs = []; const vc = new VirtualConsole();
vc.on('jsdomError', e => { const m = String(e.message || e); if (!/scrollTo/.test(m)) errs.push(m.slice(0, 200)); });
const dom = new JSDOM(html, { runScripts: 'dangerously', pretendToBeVisual: true, virtualConsole: vc, url: 'https://site.test/?mapa-de-conteudo=COD' });
const w = dom.window; w.URL.createObjectURL = () => 'blob:x'; w.URL.revokeObjectURL = () => {};
w.MDC = { rest: 'https://site.test/wp-json/mdc/v1', code: 'COD' };
w.fetch = async (url, o) => {
  const p = url.replace('https://site.test/wp-json/mdc/v1', ''); const h = o.headers || {};
  log.push((o.method || 'GET') + ' ' + p);
  const res = (code, data) => ({ ok: code < 300, status: code, json: async () => data });
  if (h['X-MDC-Codigo'] !== 'COD') return res(403, { code: 'mdc_negado' });
  if (p === '/schema') return res(200, Object.assign({}, schema, { shots: {} }));
  if (p === '/state') return res(200, JSON.parse(JSON.stringify({ v: db.v, c: db.c, l: db.l, f: db.f, status: db.status })));
  const b = o.body && typeof o.body === 'string' ? JSON.parse(o.body) : null;
  if (p === '/set') { const m = { v: db.v, c: db.c, l: db.l }[b.tipo]; if (b.valor === null) delete m[b.chave]; else m[b.chave] = b.valor; return res(200, { ok: true }); }
  if (p === '/submit') { db.status = 'enviado'; return res(200, { ok: true }); }
  if (p === '/delete-file') { delete db.f[b.chave]; return res(200, { ok: true }); }
  return res(404, {});
};
const addScript = code => { const el = w.document.createElement('script'); el.textContent = code; w.document.body.appendChild(el); };
addScript(rd('adapter-wp.js')); addScript(rd('app.js')); addScript('window.__go=startApp();');
const sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  await w.__go; await sleep(200);
  const d = w.document, out = [];
  const tabs = [...d.querySelectorAll('#tabs button')];
  out.push('abas: ' + tabs.length + ' (esperado ' + (schema.pages.length + 2) + ')');
  w.eval('select("home")'); const tab = tabs.find(b => b.dataset.tab === schema.pages[0].id); tab.click(); await sleep(50);
  const inp = d.querySelector('.field.t-T textarea, .field.t-T input.inp');
  inp.value = 'Texto de teste do cliente'; inp.dispatchEvent(new w.Event('input', { bubbles: true }));
  await sleep(1000);
  const k = Object.keys(db.v)[0];
  out.push('gravou no servidor: ' + (k ? k + ' = ' + JSON.stringify(db.v[k]) : 'NADA (erro)'));
  out.push('valores no servidor: ' + Object.keys(db.v).length + ' ' + JSON.stringify(Object.entries(db.v).slice(0,6))); out.push('chamadas: ' + [...new Set(log)].join(', '));
  // simular recarga: novo carregamento deve trazer o valor de volta
  const st = await w.eval('ADAPTER.load()'); out.push('recarga traz valor: ' + (Object.keys(st.S.v).length === Object.keys(db.v).length && Object.keys(db.v).length > 0) + ' (' + Object.keys(st.S.v).length + ' de ' + Object.keys(db.v).length + ')');
  // finalizar
  const ok = await w.eval('ADAPTER.submit()'); out.push('finalizar: ' + ok + ', status=' + db.status);
  // código errado deve ser negado
  w.MDC.code = 'X'; const bad = await w.fetch('https://site.test/wp-json/mdc/v1/state', { headers: { 'X-MDC-Codigo': 'X' } }); out.push('código errado: http ' + bad.status);
  console.log(out.join('\n'));
  console.log(errs.length ? 'ERROS:\n' + errs.join('\n') : 'execução: sem erros');
  process.exit(0);
})().catch(e => { console.error('FALHOU', e); process.exit(1); });

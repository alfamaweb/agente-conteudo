// Teste do HTML gerado: sintaxe do script e, se o jsdom estiver instalado, renderização e interação reais.
// Uso: node check.js <caminho\para\index.html>
// Para o teste completo: npm install jsdom@22.1.0 (na pasta scripts ou na pasta do projeto; Node 18/20).
const fs = require('fs');
const path = require('path');
const file = process.argv[2];
if (!file) { console.error('Uso: node check.js <index.html>'); process.exit(1); }
const html = fs.readFileSync(file, 'utf8');
const scripts = [...html.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(m => m[1]);
if (!scripts.length) { console.error('Script não encontrado'); process.exit(1); }
scripts.forEach(s => new Function(s)); // erro de sintaxe lança aqui
console.log('sintaxe: ok');

let JSDOM, VirtualConsole;
for (const base of [process.cwd(), __dirname, path.dirname(file)]) {
  try { ({ JSDOM, VirtualConsole } = require(require.resolve('jsdom', { paths: [base] }))); break; } catch (e) {}
}
if (!JSDOM) { console.log('jsdom não encontrado: teste de renderização pulado (npm install jsdom@22.1.0).'); process.exit(0); }

const errs = []; const vc = new VirtualConsole();
vc.on('jsdomError', e => { const m = String(e.message || e); if (!/Not implemented: window\.scrollTo/.test(m)) errs.push(m.slice(0, 200)); });
vc.on('error', e => errs.push(String(e).slice(0, 200)));
const dom = new JSDOM(html, { runScripts: 'dangerously', pretendToBeVisual: true, virtualConsole: vc, url: 'https://exemplo.test/#inicio' });
const w = dom.window; w.URL.createObjectURL = () => 'blob:x'; w.URL.revokeObjectURL = () => {};
setTimeout(() => {
  const out = [];
  const tabs = [...w.document.querySelectorAll('#tabs button')];
  out.push('abas: ' + tabs.length);
  // trava: a 2ª página não abre com a 1ª vazia
  tabs[2].click(); out.push('trava (2ª página com a 1ª vazia): ' + (w.document.querySelector('#main .blockbox') ? 'bloqueou' : 'NÃO BLOQUEOU'));
  w.eval('PAGES.forEach(p=>p.secoes.forEach((s,si)=>s.campos.forEach((f,fi)=>{if(f.k!=="A")S.l[fkey(p,si,fi)]=true;})));select(cur)');
  let campos = 0; tabs.forEach(b => { b.click(); campos += w.document.querySelectorAll('.field').length; });
  out.push('campos renderizados: ' + campos);
  // preencher o primeiro texto e conferir o contador
  const tabPag = tabs.find(b => b.dataset.tab !== 'inicio'); if (tabPag) tabPag.click();
  const inp = w.document.querySelector('.field.t-T textarea, .field.t-T input.inp');
  if (inp) { inp.value = 'x'.repeat(8); inp.dispatchEvent(new w.Event('input', { bubbles: true }));
    out.push('contador após 8 caracteres: ' + inp.closest('.field').querySelector('.counter').textContent); }
  const problemas = w.eval(`(function(){const o=[];for(const p of PAGES){ if(!IMG[p.img]) o.push('SEM IMAGEM: '+p.id+' (img="'+p.img+'")');
    p.secoes.forEach(s=>{ if(s.y!=null && (s.y+s.h)>p.H) o.push('SEÇÃO FORA DA TELA: '+p.id+' / '+s.nome); if(!s.campos.length) o.push('SEÇÃO VAZIA: '+p.id+' / '+s.nome);
      s.campos.forEach(f=>{ if((f.k==='T'||f.k==='B') && !(f.min>=0 && f.max>f.min)) o.push('LIMITE INVÁLIDO: '+p.id+' / '+f.n); }); }); } return o;})()`);
  out.push('linhas de exportação: ' + w.eval('buildRows().length'));
  console.log(out.join('\n'));
  console.log(problemas.length ? 'PROBLEMAS:\n' + problemas.join('\n') : 'dados: ok');
  console.log(errs.length ? 'ERROS DE EXECUÇÃO:\n' + errs.join('\n') : 'execução: sem erros');
}, 500);

/**
 * Tutorial guiado das telas do cliente. Os passos vêm do <x-tutorial> da tela (JSON em [data-tutorial-passos]);
 * cada passo destaca o primeiro elemento visível com data-tutorial="<alvo>" (sem alvo, o balão fica no centro).
 * Abre sozinho na primeira visita do cliente a cada tela e pelo botão "Como usar".
 */
const visivel = el => el && el.offsetParent !== null && el.getBoundingClientRect().height > 0;

let estado = null;

function passosDaTela() {
    const fonte = document.querySelector('[data-tutorial-passos]');
    if (!fonte) return null;
    let passos = [];
    try { passos = JSON.parse(fonte.textContent); } catch { return null; }
    const comAlvo = passos.map(p => ({ ...p, el: p.alvo ? [...document.querySelectorAll(`[data-tutorial="${p.alvo}"]`)].find(visivel) : null }));
    return { tela: fonte.dataset.tela, auto: fonte.dataset.auto === '1', passos: comAlvo.filter(p => !p.alvo || p.el) };
}

function criar() {
    const raiz = document.createElement('div');
    raiz.setAttribute('role', 'dialog');
    raiz.setAttribute('aria-modal', 'true');
    raiz.innerHTML = `
        <div data-t="fundo" style="position:fixed;inset:0;z-index:9998"></div>
        <div data-t="foco" style="position:fixed;z-index:9999;border-radius:10px;box-shadow:0 0 0 3px #0057fc,0 0 0 9999px rgba(15,23,42,.55);pointer-events:none;transition:all .2s ease"></div>
        <div data-t="balao" style="transition:top .25s ease,left .25s ease;position:fixed;z-index:10000;width:340px;max-width:calc(100vw - 32px);background:#fff;border-radius:12px;padding:20px;box-shadow:0 12px 32px rgba(0,0,0,.25);font-family:inherit">
            <div style="display:flex;justify-content:space-between;align-items:start;gap:12px">
                <p data-t="titulo" style="margin:0;font-size:17px;font-weight:600;color:#212529"></p>
                <button type="button" data-t="fechar" aria-label="Fechar tutorial" style="border:0;background:none;font-size:20px;line-height:1;color:#6b737b;cursor:pointer">×</button>
            </div>
            <p data-t="texto" style="margin:8px 0 16px;font-size:14px;line-height:1.5;color:#343a40"></p>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                <span data-t="conta" style="font-size:12px;color:#6b737b"></span>
                <span style="display:flex;gap:8px">
                    <button type="button" data-t="voltar" style="border:1px solid #868e96;background:#fff;color:#212529;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:500;cursor:pointer">Voltar</button>
                    <button type="button" data-t="proximo" style="border:0;background:#0057fc;color:#fff;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:500;cursor:pointer"></button>
                </span>
            </div>
        </div>`;
    document.body.appendChild(raiz);
    raiz.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 200, easing: 'ease-out' });
    raiz.querySelector('[data-t="fechar"]').onclick = fechar;
    raiz.querySelector('[data-t="fundo"]').onclick = fechar;
    raiz.querySelector('[data-t="voltar"]').onclick = () => ir(estado.i - 1);
    raiz.querySelector('[data-t="proximo"]').onclick = () => (estado.i < estado.passos.length - 1 ? ir(estado.i + 1) : fechar());
    return raiz;
}

function posicionar() {
    if (!estado) return;
    const { raiz, passos, i } = estado;
    const p = passos[i];
    const foco = raiz.querySelector('[data-t="foco"]');
    const balao = raiz.querySelector('[data-t="balao"]');
    const larg = balao.offsetWidth, alt = balao.offsetHeight, m = 12;
    if (!p.el) {
        Object.assign(foco.style, { top: '50%', left: '50%', width: '0px', height: '0px', boxShadow: '0 0 0 9999px rgba(15,23,42,.55)' });
        Object.assign(balao.style, { top: `${(innerHeight - alt) / 2}px`, left: `${(innerWidth - larg) / 2}px` });
        return;
    }
    const r = p.el.getBoundingClientRect();
    const pad = 6;
    Object.assign(foco.style, {
        top: `${r.top - pad}px`, left: `${r.left - pad}px`, width: `${r.width + pad * 2}px`, height: `${r.height + pad * 2}px`,
        boxShadow: '0 0 0 3px #0057fc,0 0 0 9999px rgba(15,23,42,.55)',
    });
    let top = r.bottom + pad + m;
    if (top + alt > innerHeight - m) top = r.top - pad - m - alt;
    if (top < m) top = Math.min(innerHeight - alt - m, Math.max(m, r.top + pad));
    let left = Math.min(Math.max(m, r.left), innerWidth - larg - m);
    if (r.width > innerWidth * 0.6 && top === r.top + pad) left = innerWidth - larg - m * 2;
    Object.assign(balao.style, { top: `${top}px`, left: `${left}px` });
}

function ir(i) {
    if (!estado || i < 0 || i >= estado.passos.length) return;
    estado.i = i;
    const p = estado.passos[i];
    const { raiz } = estado;
    raiz.querySelector('[data-t="titulo"]').textContent = p.titulo;
    raiz.querySelector('[data-t="texto"]').textContent = p.texto;
    raiz.querySelector('[data-t="conta"]').textContent = `${i + 1} de ${estado.passos.length}`;
    raiz.querySelector('[data-t="voltar"]').style.visibility = i === 0 ? 'hidden' : 'visible';
    raiz.querySelector('[data-t="proximo"]').textContent = i === estado.passos.length - 1 ? 'Concluir' : 'Próximo';
    if (p.el) p.el.scrollIntoView({ block: 'center', behavior: 'instant' });
    requestAnimationFrame(posicionar);
    raiz.querySelector('[data-t="proximo"]').focus();
}

function teclas(e) {
    if (!estado) return;
    if (e.key === 'Escape') fechar();
    if (e.key === 'ArrowRight') ir(estado.i + 1);
    if (e.key === 'ArrowLeft') ir(estado.i - 1);
}

function fechar() {
    if (!estado) return;
    const r = estado.raiz;
    r.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 150, easing: 'ease-in' }).finished.then(() => r.remove(), () => r.remove());
    estado = null;
    removeEventListener('resize', posicionar);
    removeEventListener('scroll', posicionar, true);
    removeEventListener('keydown', teclas);
}

function abrir() {
    fechar();
    const dados = passosDaTela();
    if (!dados || !dados.passos.length) return;
    try { localStorage.setItem(`tutorial-visto:${dados.tela}`, '1'); } catch {}
    estado = { raiz: criar(), passos: dados.passos, i: 0 };
    addEventListener('resize', posicionar);
    addEventListener('scroll', posicionar, true);
    addEventListener('keydown', teclas);
    ir(0);
}

export function iniciarTutorial() {
    window.tutorial = { abrir, fechar };
    const dados = passosDaTela();
    if (!dados?.auto) return;
    let visto = false;
    try { visto = localStorage.getItem(`tutorial-visto:${dados.tela}`) === '1'; } catch {}
    if (!visto) setTimeout(abrir, 700);
}

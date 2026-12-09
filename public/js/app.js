import Alpine from 'alpine';
import { editorTextos } from 'editor-textos';
import { formPerguntas } from 'form-perguntas';
import { painelGeracao } from 'painel-geracao';
import { iniciarTutorial } from 'tutorial';

const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** POST JSON (ou FormData) para as rotas do agente. Devolve {ok, ...} ou {erro}. */
window.enviar = async (url, dados = {}) => {
    const form = dados instanceof FormData;
    try {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token(), Accept: 'application/json', ...(form ? {} : { 'Content-Type': 'application/json' }) },
            body: form ? dados : JSON.stringify(dados),
        });
        const corpo = await r.json().catch(() => ({}));
        if (!r.ok) return { erro: corpo.erro ?? corpo.message ?? `Erro ${r.status}` };
        return corpo;
    } catch {
        return { erro: 'Não foi possível falar com o servidor. Confira a conexão e tente de novo.' };
    }
};

/**
 * Atualiza só o conteúdo da tela (o <main> e a barra de etapas), sem recarregar a página.
 * Usado depois de salvar, aprovar, ajustar e ao trocar de parte na tela de textos.
 */
window.atualizarTela = async (url = location.href, empilhar = false) => {
    try {
        const r = await fetch(url, { headers: { Accept: 'text/html' }, cache: 'no-store' });
        if (!r.ok || new URL(r.url).pathname !== new URL(url, location.href).pathname) throw new Error();
        const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
        const novo = doc.querySelector('main');
        const atual = document.querySelector('main');
        if (!novo || !atual) throw new Error();
        atual.innerHTML = novo.innerHTML;
        atual.classList.remove('surgir');
        void atual.offsetWidth;
        atual.classList.add('surgir');
        const barra = document.querySelector('[data-barra]');
        const barraNova = doc.querySelector('[data-barra]');
        if (barra && barraNova) barra.innerHTML = barraNova.innerHTML;
        document.title = doc.title;
        if (empilhar) {
            history.pushState({ parcial: true }, '', url);
            const editor = document.querySelector('[data-editor]');
            if (editor && editor.getBoundingClientRect().top < 0) editor.scrollIntoView({ block: 'start' });
        }
    } catch {
        location.href = url;
    }
};
window.addEventListener('popstate', () => window.atualizarTela(location.href));

document.addEventListener('click', e => {
    const a = e.target.closest('a[data-parcial]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    if (document.querySelector('[data-rascunho="1"]') && !confirm('Há texto digitado que não foi salvo. Sair desta parte mesmo assim?')) return;
    window.atualizarTela(a.href, true);
});

window.addEventListener('beforeunload', e => {
    if (document.querySelector('[data-rascunho="1"]')) { e.preventDefault(); e.returnValue = ''; }
});

Alpine.data('editorTextos', editorTextos);
Alpine.data('formPerguntas', formPerguntas);
Alpine.data('painelGeracao', painelGeracao);
window.Alpine = Alpine;
Alpine.start();
iniciarTutorial();

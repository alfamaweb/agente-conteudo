const FONTES = {
    'Loos Compressed': '"Loos Compressed", "Previa Condensada", "Arial Narrow", sans-serif',
    Roboto: '"Previa Roboto", Roboto, Arial, sans-serif',
    Inter: 'Inter, "Previa Roboto", Arial, sans-serif',
};

const claro = cor => {
    const m = /^#?([0-9a-f]{6})$/i.exec(cor ?? '');
    if (!m) return false;
    const n = parseInt(m[1], 16);
    return 0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255) > 150;
};

const tamanhoPx = t => {
    const m = /(\d+)\s*[×x]\s*(\d+)/.exec(t ?? '');
    return m ? { w: Number(m[1]), h: Number(m[2]) } : null;
};

/**
 * Editor de uma parte (seção) da página na tela de textos.
 * d: { rota, campos[], foco, pagina {W, img}, secao {id, y, h}, proxima }
 */
export function editorTextos(d) {
    return {
        rota: d.rota,
        campos: d.campos,
        pagina: d.pagina,
        secao: d.secao,
        proxima: d.proxima,
        foco: d.foco,
        rascunho: Object.fromEntries(d.campos.map(c => [c.ikey, { texto: c.texto ?? '', destino: c.destino ?? '' }])),
        mostrar: true,
        lupa: false,
        largura: 1000,
        mostrarNaLupa: true,
        pendente: false,
        salvando: null,
        erro: null,
        erros: {},
        avisosImagem: {},
        arrastando: null,
        LARGURA: 252,

        campo(ikey) { return this.campos.find(c => c.ikey === ikey); },
        mudou(ikey) {
            const c = this.campo(ikey);
            const r = this.rascunho[ikey];
            return r.texto !== (c.texto ?? '') || r.destino !== (c.destino ?? '');
        },
        temRascunho() { return this.campos.some(c => c.editavel && this.mudou(c.ikey)); },
        n(ikey) { return this.rascunho[ikey].texto.trim().length; },
        cabe(ikey) {
            const c = this.campo(ikey);
            return c.min == null || c.max == null || (this.n(ikey) >= c.min && this.n(ikey) <= c.max);
        },
        contador(ikey) {
            const c = this.campo(ikey);
            const n = this.n(ikey);
            if (this.cabe(ikey)) return { ok: true, rotulo: 'Cabe no layout', apoio: `${n} de ${c.max} letras` };
            return { ok: false, rotulo: n > c.max ? 'Passou do limite' : 'Muito curto', apoio: `${n} de ${n > c.max ? c.max : `${c.min} a ${c.max}`} letras` };
        },
        get campoFoco() { return this.campo(this.foco) ?? this.campos.find(c => c.editavel); },

        async chamar(acao, dados, depois) {
            this.pendente = true;
            this.erro = null;
            const r = await window.enviar(`${this.rota}/${acao}`, dados);
            this.pendente = false;
            if (r.erro) { this.erro = r.erro; return false; }
            if (depois) await depois(); else await window.atualizarTela();
            return true;
        },
        async salvar(ikey) {
            const c = this.campo(ikey);
            this.salvando = ikey;
            this.erros[ikey] = null;
            const r = await window.enviar(`${this.rota}/editar`, { ikey, texto: this.rascunho[ikey].texto, ...(c.k === 'B' ? { destino: this.rascunho[ikey].destino } : {}) });
            this.salvando = null;
            if (r.erro) this.erros[ikey] = r.erro; else await window.atualizarTela();
        },
        ajustar(pedido) { return this.chamar('ajustar', { ikey: this.campoFoco.ikey, pedido }); },
        async desfazerTudo() {
            for (const c of this.campos.filter(c => c.editado)) {
                const ok = await this.chamar('desfazer', { ikey: c.ikey }, () => {});
                if (!ok) return;
            }
            await window.atualizarTela();
        },
        aprovar(sim) {
            return this.chamar('aprovar', { secao: this.secao.id, aprovar: sim }, () =>
                sim && this.proxima ? window.atualizarTela(this.proxima, true) : window.atualizarTela());
        },

        async enviarImagem(ikey, versao, arquivo) {
            if (!arquivo) return;
            const f = new FormData();
            f.set('arquivo', arquivo);
            f.set('ikey', ikey);
            f.set('versao', versao);
            this.salvando = `${ikey}:${versao}`;
            this.erros[`${ikey}:${versao}`] = null;
            const r = await window.enviar(`${this.rota}/imagem`, f);
            this.salvando = null;
            if (r.erro) this.erros[`${ikey}:${versao}`] = r.erro; else await window.atualizarTela();
        },
        async removerImagem(ikey, versao) {
            const r = await window.enviar(`${this.rota}/imagem/remover`, { ikey, versao });
            if (r.erro) this.erros[`${ikey}:${versao}`] = r.erro; else await window.atualizarTela();
        },
        conferirImagem(ikey, versao, img, recomendado, nome) {
            const alvo = tamanhoPx(recomendado);
            const k = `${ikey}:${versao}`;
            if (!alvo || !img.naturalWidth || /svg/i.test(nome ?? '')) { this.avisosImagem[k] = null; return; }
            this.avisosImagem[k] = img.naturalWidth < alvo.w * 0.9 || img.naturalHeight < alvo.h * 0.9
                ? `A imagem tem ${img.naturalWidth} × ${img.naturalHeight} px, menor que o recomendado. Pode ficar sem nitidez.` : null;
        },

        noLayout() {
            return this.campos.filter(c => c.pos && (this.rascunho[c.ikey]?.texto ?? c.texto ?? '').trim())
                .map(c => ({ ikey: c.ikey, pos: c.pos, texto: this.rascunho[c.ikey]?.texto ?? c.texto ?? '' }));
        },
        estiloTexto(item, escala, y0) {
            const p = item.pos;
            return {
                left: `${p.x * escala - 3}px`, top: `${(p.y - y0) * escala - 2}px`, width: `${p.w * escala + 6}px`, minHeight: `${p.h * escala + 4}px`,
                padding: '2px 3px', borderRadius: '3px',
                background: claro(p.cor) ? 'rgba(20,24,20,.55)' : 'rgba(255,255,255,.72)',
                backdropFilter: 'blur(6px)', WebkitBackdropFilter: 'blur(6px)',
                color: p.cor ?? '#212529', fontSize: `${Math.max((p.fs ?? 16) * escala, 4)}px`, fontWeight: p.peso ?? 400,
                fontFamily: FONTES[p.fonte ?? ''] ?? 'inherit',
                lineHeight: 1.12, textAlign: p.alinhar ?? 'left', whiteSpace: 'pre-wrap', wordBreak: 'break-word',
            };
        },
        get escala() { return this.LARGURA / this.pagina.W; },
        get estiloRecorte() {
            const e = this.escala;
            return {
                height: `${Math.min(this.secao.h * e, 320)}px`,
                backgroundImage: `url(${this.pagina.img})`, backgroundRepeat: 'no-repeat',
                backgroundSize: `${this.LARGURA}px auto`, backgroundPosition: `0 -${this.secao.y * e}px`,
            };
        },
        get k() { return this.largura / this.pagina.W; },
        abrirLupa() {
            this.mostrarNaLupa = this.mostrar;
            this.lupa = true;
            this.$nextTick(() => { const el = document.getElementById('rolagem-lupa'); if (el) el.scrollTop = Math.max(0, this.secao.y * this.k - 40); });
        },
    };
}

const FONTES = {
    'Loos Compressed': '"Loos Compressed", "Previa Condensada", "Arial Narrow", sans-serif',
    Roboto: '"Previa Roboto", Roboto, Arial, sans-serif',
    Inter: 'Inter, "Previa Roboto", Arial, sans-serif',
    Montserrat: 'Montserrat, "Previa Roboto", Arial, sans-serif',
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

const carregar = src => new Promise((ok, erro) => {
    const i = new Image();
    i.onload = () => ok(i);
    i.onerror = erro;
    i.src = src;
});

/**
 * Acha no print do layout onde ficam as fotos de uma seção (o mapa só traz a posição dos textos).
 * Divide a seção em blocos de 8 px, separa o que é fundo liso do que é foto e procura áreas do tamanho pedido para a imagem.
 * O tamanho pedido no mapa é o dobro do tamanho na tela. Devolve os espaços na ordem de leitura.
 */
function espacosDeFoto(img, W, secao, largura, altura, quantos) {
    const B = 8, k = img.naturalWidth / W;
    const cw = img.naturalWidth, ch = Math.floor(secao.h * k);
    const tela = document.createElement('canvas');
    tela.width = cw; tela.height = ch;
    const ctx = tela.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(img, 0, Math.floor(secao.y * k), cw, ch, 0, 0, cw, ch);
    const px = ctx.getImageData(0, 0, cw, ch).data;
    const bw = Math.floor(cw / B), bh = Math.floor(ch / B);
    const media = new Float32Array(bw * bh * 3), desvio = new Float32Array(bw * bh), contagem = new Map();
    for (let r = 0; r < bh; r++) {
        for (let c = 0; c < bw; c++) {
            let s = [0, 0, 0], q = [0, 0, 0];
            for (let y = 0; y < B; y++) {
                for (let x = 0; x < B; x++) {
                    const i = ((r * B + y) * cw + c * B + x) * 4;
                    for (let t = 0; t < 3; t++) { s[t] += px[i + t]; q[t] += px[i + t] * px[i + t]; }
                }
            }
            const b = r * bw + c, n = B * B;
            let d = 0;
            for (let t = 0; t < 3; t++) { media[b * 3 + t] = s[t] / n; d += Math.sqrt(Math.max(0, q[t] / n - (s[t] / n) ** 2)); }
            desvio[b] = d / 3;
            const chave = media.slice(b * 3, b * 3 + 3).map(v => Math.floor(v / 8)).join(',');
            contagem.set(chave, (contagem.get(chave) ?? 0) + 1);
        }
    }
    const chaveFundo = [...contagem].sort((a, b) => b[1] - a[1])[0][0];
    const fundo = [0, 0, 0];
    let nf = 0;
    for (let b = 0; b < bw * bh; b++) {
        if (media.slice(b * 3, b * 3 + 3).map(v => Math.floor(v / 8)).join(',') === chaveFundo) { for (let t = 0; t < 3; t++) fundo[t] += media[b * 3 + t]; nf++; }
    }
    for (let t = 0; t < 3; t++) fundo[t] /= nf;
    const textura = desvio.map(d => (d > 12 ? 1 : 0));
    const ocupado = desvio.map((d, b) => (d > 12 || Math.abs(media[b * 3] - fundo[0]) + Math.abs(media[b * 3 + 1] - fundo[1]) + Math.abs(media[b * 3 + 2] - fundo[2]) > 30 ? 1 : 0));

    const visto = new Uint8Array(bw * bh), grupos = [];
    for (let b0 = 0; b0 < bw * bh; b0++) {
        if (!ocupado[b0] || visto[b0]) continue;
        const fila = [b0];
        visto[b0] = 1;
        let r0 = bh, r1 = 0, c0 = bw, c1 = 0;
        while (fila.length) {
            const b = fila.pop(), r = Math.floor(b / bw), c = b % bw;
            r0 = Math.min(r0, r); r1 = Math.max(r1, r); c0 = Math.min(c0, c); c1 = Math.max(c1, c);
            for (const [dr, dc] of [[1, 0], [-1, 0], [0, 1], [0, -1]]) {
                const rr = r + dr, cc = c + dc, v = rr * bw + cc;
                if (rr >= 0 && rr < bh && cc >= 0 && cc < bw && ocupado[v] && !visto[v]) { visto[v] = 1; fila.push(v); }
            }
        }
        grupos.push({ r0, c0, r1: r1 + 1, c1: c1 + 1 });
    }

    const bs = B / k, sw = largura / 2, sh = altura / 2, saida = [];
    grupos.filter(g => (g.c1 - g.c0) * bs >= sw * 0.7 && (g.r1 - g.r0) * bs >= sh * 0.7)
        .sort((a, b) => a.r0 - b.r0 || a.c0 - b.c0)
        .forEach(g => {
            const x0 = g.c0 * bs, y0 = secao.y + g.r0 * bs, wg = (g.c1 - g.c0) * bs, hg = (g.r1 - g.r0) * bs;
            if (saida.length >= quantos) return;
            if (quantos === 1 && (wg > sw * 1.15 || hg > sh * 1.15)) {
                const rw = Math.max(1, Math.round(sw / bs)), rh = Math.max(1, Math.round(sh / bs));
                let melhor = -1, pos = null;
                for (let r = g.r0; r + rh <= g.r1; r++) {
                    for (let c = g.c0; c + rw <= g.c1; c++) {
                        let soma = 0;
                        for (let y = r; y < r + rh; y += 2) for (let x = c; x < c + rw; x += 2) soma += textura[y * bw + x];
                        if (soma > melhor) { melhor = soma; pos = { x: x0 + (c - g.c0) * bs, y: y0 + (r - g.r0) * bs }; }
                    }
                }
                if (pos) saida.push({ x: pos.x, y: pos.y, w: sw, h: sh });
                return;
            }
            const colunas = Math.max(1, Math.round(wg / sw)), linhas = hg >= sh * 1.6 ? Math.max(1, Math.round(hg / sh)) : 1;
            const passo = colunas > 1 ? wg / colunas : Math.min(sw, wg);
            for (let l = 0; l < linhas; l++) {
                for (let c = 0; c < colunas && saida.length < quantos; c++) saida.push({ x: x0 + c * passo, y: y0 + l * sh, w: passo, h: Math.min(sh, hg) });
            }
        });

    return saida;
}

const hex = c => '#' + c.map(v => Math.round(v).toString(16).padStart(2, '0')).join('');

const mediana = lista => {
    if (!lista.length) return null;
    return [0, 1, 2].map(i => { const v = lista.map(p => p[i]).sort((a, b) => a - b); return v[v.length >> 1]; });
};

/** Recorte da seção no tamanho original do print. */
function recorteDaSecao(img, W, secao) {
    const r = img.naturalWidth / W;
    const tela = document.createElement('canvas');
    tela.width = img.naturalWidth;
    tela.height = Math.max(1, Math.round(secao.h * r));
    tela.getContext('2d').drawImage(img, 0, Math.round(secao.y * r), tela.width, tela.height, 0, 0, tela.width, tela.height);
    return { tela, r };
}

/** Pixels da seção inteira, para ler cores e medir o texto do layout. */
function pixelsDaSecao(recorte) {
    const { tela } = recorte;
    return tela.getContext('2d', { willReadFrequently: true }).getImageData(0, 0, tela.width, tela.height);
}

const cor = (px, x, y) => { const i = (y * px.width + x) * 4; return [px.data[i], px.data[i + 1], px.data[i + 2]]; };
const distancia = (a, b) => Math.abs(a[0] - b[0]) + Math.abs(a[1] - b[1]) + Math.abs(a[2] - b[2]);

function anel(px, x0, y0, x1, y1, folga) {
    const pontos = [];
    const X0 = Math.max(0, x0 - folga), Y0 = Math.max(0, y0 - folga), X1 = Math.min(px.width - 1, x1 + folga), Y1 = Math.min(px.height - 1, y1 + folga);
    for (let x = X0; x <= X1; x += 2) { pontos.push(cor(px, x, Y0), cor(px, x, Y1)); }
    for (let y = Y0; y <= Y1; y += 2) { pontos.push(cor(px, X0, y), cor(px, X1, y)); }
    return pontos;
}

/** Entre as faixas de linhas com texto, a que mais encosta na caixa [a, b] (ou a mais perto dela). */
function faixaDeTexto(inicio, fim, pulo, temTexto, a, b) {
    const faixas = [];
    let atual = null, vazio = 0;
    for (let y = inicio; y <= fim; y++) {
        if (temTexto(y)) {
            if (atual && vazio <= pulo) atual[1] = y; else { atual = [y, y]; faixas.push(atual); }
            vazio = 0;
        } else vazio++;
    }
    if (!faixas.length) return null;
    const nota = ([c, d]) => Math.min(b, d) - Math.max(a, c);
    return faixas.reduce((m, f) => (nota(f) > nota(m) ? f : m));
}

/**
 * Ajusta a caixa achada pela IA às letras de verdade do print: cresce para cima, para baixo e para os lados
 * enquanto encontra pixels de texto perto da borda, pulando o espaço entre linhas e entre palavras.
 * Devolve a caixa em pixels do recorte e as cores do fundo e das letras.
 */
function medirCaixa(px, recorte, secao, pos) {
    const r = recorte.r;
    let x0 = Math.max(0, Math.floor(pos.x * r)), y0 = Math.max(0, Math.floor((pos.y - secao.y) * r));
    let x1 = Math.min(px.width - 1, Math.ceil((pos.x + pos.w) * r)), y1 = Math.min(px.height - 1, Math.ceil((pos.y - secao.y + pos.h) * r));
    if (x1 - x0 < 3 || y1 - y0 < 3) return null;
    const borda = anel(px, x0, y0, x1, y1, 4);
    const fundo = mediana(borda);
    const vertical = pos.h > pos.w * 1.8;
    const liso = !vertical && borda.filter(c => distancia(c, fundo) < 40).length / borda.length > 0.6;
    let fs = pos.fs ?? 16;
    const letraPx = fs * r;
    const temTexto = (xa, ya, xb, yb) => {
        let n = 0;
        for (let y = ya; y <= yb; y++) for (let x = xa; x <= xb; x++) if (distancia(cor(px, x, y), fundo) > 90 && ++n > 1) return true;
        return false;
    };
    if (liso) {
        const crescer = (limite, pulo, linha) => {
            let ultimo = 0, vazio = 0;
            for (let d = 1; d <= limite; d++) {
                if (linha(d)) { ultimo = d; vazio = 0; } else if (++vazio > pulo) break;
            }
            return ultimo;
        };
        const lh = Math.max(4, letraPx * 1.3);
        const linhas = Math.max(1, Math.round((y1 - y0) / lh));
        const faixa = faixaDeTexto(Math.max(0, y0 - Math.round(Math.max(lh * 1.2, (y1 - y0) * 0.6))), Math.min(px.height - 1, y1 + Math.round(Math.max(lh * 1.2, (y1 - y0) * 0.6))), Math.round(lh * 0.45), y => temTexto(x0, y, x1, y), y0, y1);
        if (faixa) {
            [y0, y1] = faixa;
            fs = Math.max(fs * 0.7, Math.min(fs * 1.5, (y1 - y0) / r / (linhas * 1.2 - 0.4)));
        }
        const dir = crescer(Math.round(letraPx * (pos.k === 'B' ? 1.5 : 6)), Math.round(letraPx * 0.45), d => x1 + d < px.width && temTexto(x1 + d, y0, x1 + d, y1));
        const esq = crescer(Math.round(letraPx * (pos.k === 'B' ? 1.5 : 4)), Math.round(letraPx * 0.35), d => x0 - d >= 0 && temTexto(x0 - d, y0, x0 - d, y1));
        x1 += dir; x0 -= esq;
    }
    const dentro = [];
    for (let y = y0; y <= y1; y += 2) for (let x = x0; x <= x1; x += 2) { const c = cor(px, x, y); if (distancia(c, fundo) > 90) dentro.push(c); }
    dentro.sort((a, b) => distancia(b, fundo) - distancia(a, fundo));
    const letra = dentro.length ? mediana(dentro.slice(0, Math.max(1, Math.ceil(dentro.length * 0.15)))) : null;
    const fundoFinal = liso ? mediana(anel(px, x0, y0, x1, y1, 4)) : fundo;
    return {
        caixa: { x: x0 / r, y: secao.y + y0 / r, w: (x1 - x0) / r, h: (y1 - y0) / r, fs },
        liso, fundo: hex(fundoFinal), letra: letra ? hex(letra) : (claro(hex(fundoFinal)) ? '#212529' : '#ffffff'),
    };
}

const suave = m => `linear-gradient(to right, transparent, #000 ${m}px, #000 calc(100% - ${m}px), transparent), linear-gradient(to bottom, transparent, #000 ${m}px, #000 calc(100% - ${m}px), transparent)`;

let medidor = null;

/** Quantas linhas o texto ocupa numa largura, quebrando nas palavras como o navegador. */
function contarLinhas(texto, fonte, largura) {
    medidor ??= document.createElement('canvas').getContext('2d');
    medidor.font = fonte;
    let linhas = 0;
    for (const paragrafo of String(texto).split('\n')) {
        let atual = '';
        linhas++;
        for (const palavra of paragrafo.split(/\s+/).filter(Boolean)) {
            const tentativa = atual ? `${atual} ${palavra}` : palavra;
            if (atual && medidor.measureText(tentativa).width > largura) { linhas++; atual = palavra; } else atual = tentativa;
        }
    }
    return linhas;
}

const ajustes = new Map();

/** Maior fonte (até a do layout, e no mínimo 60% dela) com que o texto novo cabe no espaço do texto antigo. */
function fonteQueCabe(texto, fs, peso, familia, largura, altura) {
    const chave = [texto, fs, peso, familia, largura, altura].join('|');
    if (ajustes.has(chave)) return ajustes.get(chave);
    const limite = Math.max(altura, fs * 1.2) * 1.08;
    let f = fs;
    while (f > fs * 0.6 && contarLinhas(texto, `${peso} ${f}px ${familia}`, largura) * f * 1.2 > limite) f *= 0.95;
    if (ajustes.size > 500) ajustes.clear();
    ajustes.set(chave, f);
    return f;
}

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
        ajustando: null,
        pedidoAjuste: null,
        salvando: null,
        erro: null,
        erros: {},
        avisosImagem: {},
        arrastando: null,
        pagImg: {},
        cores: {},
        localizando: false,
        biblioteca: null,
        bibliotecaAberta: false,
        LARGURA: 252,

        async init() {
            window.addEventListener('message', e => this.receberIcone(e));
            if (!this.pagina.img || this.secao.y == null || !this.secao.h) return;
            let img;
            try { img = await carregar(this.pagina.img); } catch { return; }
            const alvo = this.campos.filter(c => ['I', 'C'].includes(c.k) && !c.pos && !/fundo/i.test(c.nome) && tamanhoPx(c.tamanho?.computador));
            try {
                for (const fkey of [...new Set(alvo.map(c => c.fkey))]) {
                    const itens = alvo.filter(c => c.fkey === fkey).sort((a, b) => a.item - b.item);
                    const t = tamanhoPx(itens[0].tamanho.computador);
                    espacosDeFoto(img, this.pagina.W, this.secao, t.w, t.h, itens.length).forEach((pos, i) => { itens[i].pos = pos; });
                }
            } catch {}
            const recorte = recorteDaSecao(img, this.pagina.W, this.secao);
            if (this.secao.localizar) await this.localizar(recorte);
            this.medirCores(recorte);
        },
        async localizar(recorte) {
            this.localizando = true;
            try {
                const escala = Math.min(1, 1280 / recorte.tela.width);
                const menor = document.createElement('canvas');
                menor.width = Math.round(recorte.tela.width * escala);
                menor.height = Math.round(recorte.tela.height * escala);
                menor.getContext('2d').drawImage(recorte.tela, 0, 0, menor.width, menor.height);
                const r = await window.enviar(`${this.rota}/posicoes`, { secao: this.secao.id, imagem: menor.toDataURL('image/jpeg', 0.85) });
                for (const [fkey, lista] of Object.entries(r.posicoes ?? {})) {
                    this.campos.filter(c => c.fkey === fkey && !c.pos).forEach(c => { if (lista[c.item - 1]) c.pos = lista[c.item - 1]; });
                }
            } catch {}
            this.localizando = false;
        },
        medirCores(recorte) {
            const cores = {};
            let px;
            try { px = pixelsDaSecao(recorte); } catch { return; }
            for (const c of this.campos) {
                if (!c.pos || !['T', 'B'].includes(c.k)) continue;
                try { const k = medirCaixa(px, recorte, this.secao, { ...c.pos, k: c.k }); if (k) cores[c.ikey] = k; } catch {}
            }
            this.cores = cores;
        },
        campo(ikey) { return this.campos.find(c => c.ikey === ikey); },
        mudou(ikey) {
            const c = this.campo(ikey);
            const r = this.rascunho[ikey];
            return r.texto !== (c.texto ?? '') || r.destino !== (c.destino ?? '');
        },
        foraDoLimite() { return this.campos.some(c => c.editavel && !this.cabe(c.ikey)); },
        temRascunho() { return this.campos.some(c => c.editavel && this.mudou(c.ikey)); },
        n(ikey) { return this.rascunho[ikey].texto.trim().length; },
        paraDepois(ikey) {
            const c = this.campo(ikey);
            return this.n(ikey) === 0 && ['depois', 'vazio'].includes(c.situacao?.tipo);
        },
        cabe(ikey) {
            const c = this.campo(ikey);
            return this.paraDepois(ikey) || c.min == null || c.max == null || (this.n(ikey) >= c.min && this.n(ikey) <= c.max);
        },
        contador(ikey) {
            const c = this.campo(ikey);
            const n = this.n(ikey);
            if (this.paraDepois(ikey)) return { ok: true, depois: true, rotulo: 'A enviar depois', apoio: `até ${c.max} letras` };
            if (this.cabe(ikey)) return { ok: true, rotulo: 'Cabe no layout', apoio: `${n} de ${c.max} letras` };
            return { ok: false, rotulo: n > c.max ? 'Não cabe no layout' : 'Muito curto', apoio: `${n} de ${n > c.max ? c.max : `${c.min} a ${c.max}`} letras` };
        },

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
        async ajustar(pedido, ikey) {
            this.foco = ikey;
            this.ajustando = ikey;
            this.pedidoAjuste = pedido;
            this.erros[ikey] = null;
            this.pendente = true;
            const r = await window.enviar(`${this.rota}/ajustar`, { ikey, pedido });
            this.pendente = false;
            this.ajustando = null;
            if (r.erro) this.erros[ikey] = r.erro; else await window.atualizarTela();
        },
        liberarVersoes(ikey) { return this.chamar('versoes/liberar', { ikey }); },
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

        abrirBiblioteca(ikey, versao) {
            this.biblioteca = { ikey, versao };
            this.bibliotecaAberta = true;
        },
        receberIcone(e) {
            const d = e.data;
            if (e.origin !== location.origin || d?.source !== 'icon-library' || d.type !== 'insert' || !this.biblioteca || !d.svg) return;
            const { ikey, versao } = this.biblioteca;
            this.biblioteca = null;
            const nome = `icone-${String(d.name).replace(/[^a-z0-9-]/gi, '')}-${String(d.family).replace(/[^a-z]/gi, '')}.svg`;
            this.enviarImagem(ikey, versao, new File([d.svg], nome, { type: 'image/svg+xml' }));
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
            const texto = c => this.rascunho[c.ikey]?.texto ?? c.texto ?? '';
            const comPos = this.campos.filter(c => c.pos && texto(c).trim()).map(c => ({ ikey: c.ikey, pos: c.pos, texto: texto(c) }));
            const semPos = this.campos.filter(c => !c.pos && ['T', 'B'].includes(c.k) && c.item === 1 && texto(c).trim());
            if (!semPos.length || comPos.length) return comPos;
            const W = this.pagina.W;
            const largura = W * 0.5;
            const x = W * 0.06;
            const fim = this.secao.y + this.secao.h * 0.94;
            let y = this.secao.y + this.secao.h * 0.08;
            const montados = [];
            for (const c of semPos) {
                const titulo = /t[ií]tulo/i.test(c.nome) && !/curto/i.test(c.nome);
                const fs = titulo ? Math.min(44, W / 32) : Math.min(18, W / 80);
                const t = texto(c);
                const linhas = Math.max(1, Math.ceil((t.length * fs * 0.52) / largura));
                const h = linhas * fs * 1.2;
                if (y + h > fim) break;
                montados.push({ ikey: c.ikey, texto: t, pos: { x, y, w: c.k === 'B' ? Math.min(largura, t.length * fs * 0.62 + fs) : largura, h, fs, peso: titulo || c.k === 'B' ? 600 : 400 } });
                y += h + fs * 0.7;
            }
            return [...comPos, ...montados];
        },
        imagensNoLayout() {
            return this.campos.filter(c => c.pos && c.imagens?.desktop).map(c => ({ ikey: c.ikey, pos: c.pos, url: c.imagens.desktop.url }));
        },
        estiloCaixa(p, escala, y0) {
            return { left: `${p.x * escala}px`, top: `${(p.y - y0) * escala}px`, width: `${p.w * escala}px`, height: `${p.h * escala}px` };
        },
        estiloTexto(item, escala, y0) {
            const cor = this.cores[item.ikey];
            const p = cor ? { ...item.pos, ...cor.caixa } : item.pos;
            const vertical = p.h > p.w * 1.8;
            const familia = FONTES[p.fonte ?? ''] ?? (this.$root ? getComputedStyle(this.$root).fontFamily : 'sans-serif');
            const peso = p.peso ?? 400;
            const base = Math.min(p.fs ?? 16, (vertical ? p.w : p.h) / 1.05);
            const fs = vertical ? base : fonteQueCabe(item.texto, base, peso, familia, p.w, p.h);
            const folga = cor ? Math.max(cor.liso ? 2 : 5, fs * escala * (cor.liso ? 0.25 : 0.9)) : 3;
            const fundo = cor?.liso ? { background: cor.fundo } : {
                background: cor ? `${cor.fundo}99` : (claro(p.cor) ? 'rgba(20,24,20,.55)' : 'rgba(255,255,255,.72)'),
                backdropFilter: 'blur(14px)', WebkitBackdropFilter: 'blur(14px)',
                ...(cor ? { maskImage: suave(folga), WebkitMaskImage: suave(folga), maskComposite: 'intersect', WebkitMaskComposite: 'source-in' } : {}),
                ...(cor ? { textShadow: `0 1px 2px ${claro(cor.fundo) ? 'rgba(255,255,255,.6)' : 'rgba(0,0,0,.45)'}` } : {}),
            };
            const altura = vertical ? Math.max(p.h, String(item.texto).length * fs * 0.56) : p.h;
            return {
                left: `${p.x * escala - folga}px`, top: `${(p.y + p.h - altura - y0) * escala - folga}px`, width: `${p.w * escala + folga * 2}px`,
                ...(vertical ? { height: `${altura * escala + folga * 2}px`, writingMode: 'vertical-rl', transform: 'rotate(180deg)', overflow: 'hidden' } : { minHeight: `${p.h * escala + folga * 2}px` }),
                padding: `${folga}px`, borderRadius: '3px', ...fundo,
                color: p.cor ?? cor?.letra ?? '#212529', fontSize: `${Math.max(fs * escala, 4)}px`, fontWeight: peso,
                fontFamily: familia,
                lineHeight: 1.2, textAlign: p.alinhar ?? 'left', whiteSpace: 'pre-wrap', wordBreak: 'break-word',
            };
        },
        get escala() { return this.LARGURA / this.pagina.W; },
        get fundoEnviado() {
            if (!this.mostrar) return null;
            const c = this.campos.find(c => c.k === 'I' && !c.pos && /fundo/i.test(c.nome) && c.imagens?.desktop);
            return c ? c.imagens.desktop.url : null;
        },
        get estiloRecorte() {
            const e = this.escala;
            const fundo = this.fundoEnviado;
            return {
                height: `${Math.min(this.secao.h * e, 320)}px`,
                backgroundImage: fundo ? `linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.25)), url(${fundo})` : `url(${this.pagina.img})`,
                backgroundRepeat: 'no-repeat',
                backgroundSize: fundo ? 'cover' : `${this.LARGURA}px auto`,
                backgroundPosition: fundo ? 'center' : `0 -${this.secao.y * e}px`,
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

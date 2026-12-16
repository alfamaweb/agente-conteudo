/** Painel de geração: enquanto escreve, consulta o estado a cada 2 s e recarrega a tela quando surgem partes novas (se não houver texto sem salvar). */
export function painelGeracao(rota) {
    return {
        e: null,
        erro: null,
        prontasAntes: null,
        novas: false,
        timer: null,
        get prontas() { return this.e ? this.e.secoes.filter(s => s.status === 'pronta').length : 0; },
        get comErro() { return this.e ? this.e.secoes.filter(s => s.status === 'erro').length : 0; },
        get total() { return this.e?.secoes.length || 1; },
        get pct() { return Math.round((this.prontas / this.total) * 100); },
        get esperando() { return this.e?.estado === 'na_fila' || (this.e?.estado === 'fila_parada' && !this.e.reiniciar); },
        get rodando() { return this.e?.estado === 'gerando' || this.esperando; },
        get atual() { return this.e?.secoes.find(s => s.status === 'gerando'); },
        get etapaAtual() {
            if (this.esperando) return 0;
            if (this.pct < 10) return 4;
            return this.pct < 100 ? 5 : 6;
        },
        get parteAtual() { return this.e ? Math.min(this.prontas + 1, this.e.secoes.length) : 0; },
        get tudoPronto() { return this.e && this.prontas === this.e.secoes.length && this.e.secoes.length > 0; },
        get titulo() {
            if (this.esperando) return 'Preparando a escrita…';
            if (this.rodando) return `Escrevendo: ${this.atual?.nome ?? '…'}`;
            if (this.tudoPronto) return 'Todas as partes foram escritas';
            if (this.prontas === 0) return 'O conteúdo ainda não foi gerado';
            return `${this.prontas} de ${this.e.secoes.length} partes escritas`;
        },
        async atualizar() {
            const r = await fetch(`${rota}/estado`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!r.ok) return;
            const novo = await r.json();
            const prontas = novo.secoes.filter(s => s.status === 'pronta').length;
            if (this.prontasAntes !== null && prontas !== this.prontasAntes) {
                if (document.querySelector('[data-rascunho="1"]')) this.novas = true; else return window.atualizarTela();
            }
            this.prontasAntes = prontas;
            this.e = novo;
        },
        parado: false,
        async acompanhar() {
            clearTimeout(this.timer);
            if (this.parado) return;
            await this.atualizar();
            if (this.rodando && !this.parado) this.timer = setTimeout(() => this.acompanhar(), this.e?.estado === 'fila_parada' ? 10000 : 2000);
        },
        destroy() { this.parado = true; clearTimeout(this.timer); },
        iniciar() { this.acompanhar(); },
        async gerar() {
            this.erro = null;
            const r = await window.enviar(`${rota}/gerar`);
            if (r.erro) this.erro = r.erro;
            await this.acompanhar();
        },
    };
}

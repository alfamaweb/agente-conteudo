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
        get rodando() { return ['gerando', 'na_fila'].includes(this.e?.estado); },
        get atual() { return this.e?.secoes.find(s => s.status === 'gerando'); },
        get tudoPronto() { return this.e && this.prontas === this.e.secoes.length && this.e.secoes.length > 0; },
        get titulo() {
            if (this.e?.estado === 'na_fila') return 'Preparando a escrita…';
            if (this.rodando) return `Escrevendo: ${this.atual?.nome ?? '…'}`;
            if (this.tudoPronto) return 'Todas as partes foram escritas';
            if (this.prontas === 0) return 'Os textos ainda não foram gerados';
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
            if (this.rodando && !this.parado) this.timer = setTimeout(() => this.acompanhar(), 2000);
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

const FORMATOS = {
    url: { re: /^https?:\/\/[^\s.]+\.[^\s]{2,}$/i, msg: 'Informe o endereço completo, começando com https://' },
    mail: { re: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/, msg: 'Informe um e-mail válido' },
    tel: { re: /^\(\d{2}\)\s?\d{4,5}-\d{4}$/, msg: 'Use o formato (00) 0000-0000' },
    date: { re: /^\d{2}\/\d{2}\/\d{4}$/, msg: 'Use o formato 00/00/0000' },
};

/**
 * Perguntas por página do site, em passos. Cada troca de página salva as respostas.
 * d: { rota, perguntas[], base {contexto, fatos, quantidades, enviarDepois, paginasPuladas} }
 */
export function formPerguntas(d) {
    const respostaInicial = q => d.base.contexto.find(c => c.paginaId === q.paginaId && c.pergunta === q.texto)?.resposta ?? '';
    const paginas = [...new Map(d.perguntas.map(q => [q.paginaId, q.paginaNome]))];
    return {
        rota: d.rota,
        base: d.base,
        perguntas: d.perguntas,
        paginas,
        contexto: Object.fromEntries(d.perguntas.filter(q => q.camada === 2).map(q => [q.id, respostaInicial(q)])),
        fatos: { ...(Array.isArray(d.base.fatos) ? {} : d.base.fatos) },
        quantidades: { ...(Array.isArray(d.base.quantidades) ? {} : d.base.quantidades) },
        depois: [...d.base.enviarDepois],
        puladas: [...d.base.paginasPuladas],
        passo: 0,
        erro: null,
        pendente: false,

        init() {
            const i = this.paginas.findIndex(([pid]) => this.faltamNa(pid) > 0);
            this.passo = Math.max(0, i);
        },
        problema(c, i) {
            const v = (this.fatos[this.chave(c, i)] ?? '').trim();
            if (!v) return null;
            const formato = FORMATOS[c.tipo];
            if (formato && !formato.re.test(v)) return formato.msg;
            if (c.maxLetras && v.length > c.maxLetras) return `${v.length} letras: no layout cabem até ${c.maxLetras}`;
            return null;
        },
        get comProblema() { return this.perguntas.some(q => q.camada === 3 && !this.tudoDepois(q) && q.campos.some(c => this.itens(c).some(i => this.problema(c, i)))); },
        chave(c, i) { return `${c.fkey}.${i}${c.destinoFato ? '.u' : ''}`; },
        qtd(c) { return c.repetivel ? Math.max(1, this.quantidades[c.fkey] ?? 1) : c.fixos; },
        itens(c) { return Array.from({ length: this.qtd(c) }, (_, i) => i + 1); },
        tudoDepois(q) { return q.camada === 3 && q.campos.every(c => this.depois.includes(c.fkey)); },
        respondida(q) {
            if (this.puladas.includes(q.paginaId)) return true;
            if (q.camada === 2) return !!this.contexto[q.id]?.trim();
            if (this.tudoDepois(q)) return true;
            return q.campos.every(c => this.itens(c).every(i => (this.fatos[this.chave(c, i)] ?? '').trim()));
        },
        get faltam() { return this.perguntas.filter(q => !this.respondida(q)).length; },
        faltamNa(pid) { return this.perguntas.filter(q => q.paginaId === pid && !this.respondida(q)).length; },
        daPagina() { return this.perguntas.filter(q => q.paginaId === this.paginas[this.passo][0]); },
        get ultimo() { return this.passo === this.paginas.length - 1; },
        alternarDepois(q, marcar) {
            q.campos.forEach(c => {
                this.depois = this.depois.filter(f => f !== c.fkey);
                if (marcar) this.depois.push(c.fkey);
            });
        },
        alternarPulada(pid, marcar) {
            this.puladas = this.puladas.filter(p => p !== pid);
            if (marcar) this.puladas.push(pid);
        },
        mudarQtd(c, v) { this.quantidades[c.fkey] = Math.max(1, Math.min(c.max, Number(v) || 1)); },
        async salvar(seguir = false, proximo = null) {
            this.pendente = true;
            this.erro = null;
            const r = await window.enviar(this.rota, {
                contexto: this.contexto, fatos: this.fatos, enviarDepois: this.depois, quantidades: this.quantidades, paginasPuladas: this.puladas, seguir,
            });
            this.pendente = false;
            if (r.erro) { this.erro = r.erro; return; }
            if (proximo !== null) {
                this.passo = proximo;
                this.$refs.topo?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            if (seguir && r.ir) location.href = r.ir;
        },
        async refazer() {
            this.pendente = true;
            const r = await window.enviar(`${this.rota}/refazer`);
            this.pendente = false;
            if (r.erro) this.erro = r.erro; else location.reload();
        },
    };
}

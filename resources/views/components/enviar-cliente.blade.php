@props(['p'])
@php
    $bt = \App\View\Ui::class;
    $rota = "/p/{$p->slug}";
    $temConvite = \App\Servidor\Convite::existe($p);
    $validadeLink = $temConvite ? \App\Servidor\Convite::validade($p)->setTimezone('America/Sao_Paulo')->format('d/m/Y') : null;
    $linkVencido = \App\Servidor\Convite::vencido($p);
    $temChave = (bool) $p->chave_ia;
@endphp
<div class="relative" x-data="{ aberto: false, link: null, validade: @js($validadeLink), vencido: @js($linkVencido), copiado: false, erro: null, pendente: false, chave: '', chavePropria: @js($temChave),
    async gerar() { this.pendente = true; this.erro = null; this.copiado = false; const r = await window.enviar('{{ $rota }}/convite', { chave: this.chave }); this.pendente = false; if (r.erro) this.erro = r.erro; else { this.link = r.link; this.validade = r.validade; this.vencido = false; this.chavePropria = r.chavePropria; this.chave = ''; } },
    async tirarChave() { this.pendente = true; this.erro = null; const r = await window.enviar('{{ $rota }}/chave', { chave: '' }); this.pendente = false; if (r.erro) this.erro = r.erro; else this.chavePropria = r.chavePropria; } }">
    <button type="button" class="{{ $bt::botao('fantasma') }}" @click="aberto = !aberto"><x-icone nome="icon-arrow-right" /> Enviar para o cliente</button>
    <div x-show="aberto" x-cloak @click.outside="aberto = false" class="absolute right-0 top-14 z-20 flex w-[420px] flex-col gap-3 rounded-card border border-borda bg-surface p-5 shadow-lg">
        <p class="text-grande font-medium text-texto">Link do cliente</p>
        <p class="text-corpo text-texto-2">O cliente abre o link, vê só o espaço dele e preenche a empresa e as perguntas e revisa o conteúdo. O link vale {{ config('agente.validade_link_dias') }} dias e gerar um novo derruba o anterior.</p>
        <p x-show="validade" class="text-legenda" :class="vencido ? 'text-erro' : 'text-texto-apoio'" x-text="vencido ? `O link atual venceu em ${validade}.` : `O link atual vale até ${validade}.`"></p>
        <template x-if="link">
            <div class="flex flex-col gap-2">
                <input readonly :value="link" @focus="$event.target.select()" class="h-10 w-full rounded-ctl border border-borda-campo bg-canvas px-3 text-legenda">
                <div class="flex gap-2">
                    <button type="button" class="{{ $bt::botao('secundario', 'flex-1') }}" @click="navigator.clipboard.writeText(link); copiado = true" x-text="copiado ? 'Copiado' : 'Copiar'"></button>
                    <a :href="link" target="_blank" rel="noreferrer" class="inline-flex flex-1 items-center justify-center rounded-ctl border border-primaria px-5 py-2.5 text-botao font-medium uppercase text-primaria hover:bg-primaria-suave">Abrir</a>
                </div>
                <p class="text-legenda text-texto-apoio">O código aparece só agora. Se perder, gere outro.</p>
            </div>
        </template>
        <div class="flex flex-col gap-2 border-t border-borda pt-3">
            <label for="chave-{{ $p->slug }}" class="text-corpo font-medium text-texto">Chave da IA deste cliente <span class="font-normal text-texto-apoio">(opcional)</span></label>
            <p x-show="chavePropria" class="flex items-center justify-between gap-2 text-legenda text-sucesso">Este cliente já usa uma chave própria. <button type="button" class="text-legenda font-medium text-erro underline" :disabled="pendente" @click="tirarChave()">Voltar para a chave da Alfama</button></p>
            <input id="chave-{{ $p->slug }}" type="password" x-model="chave" autocomplete="off" :placeholder="chavePropria ? 'Colar uma chave nova para trocar' : 'Em branco, usa a chave da Alfama'" class="h-10 w-full rounded-ctl border border-borda-campo bg-surface px-3 text-legenda">
            <p class="text-legenda text-texto-apoio">O uso dessa chave não entra no orçamento da Alfama. Ela fica guardada criptografada e não aparece de novo.</p>
        </div>
        <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="gerar()" x-text="pendente ? 'Gerando…' : (link ? 'Gerar outro link' : '{{ $temConvite ? 'Gerar link novo' : 'Gerar link' }}')"></button>
    </div>
</div>

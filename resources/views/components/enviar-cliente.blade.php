@props(['p'])
@php
    $bt = \App\View\Ui::class;
    $rota = "/p/{$p->slug}";
    $temConvite = \App\Servidor\Convite::existe($p);
    $validadeLink = $temConvite ? \App\Servidor\Convite::validade($p)->setTimezone('America/Sao_Paulo')->format('d/m/Y') : null;
    $linkVencido = \App\Servidor\Convite::vencido($p);
@endphp
<div class="relative" x-data="{ aberto: false, link: null, validade: @js($validadeLink), vencido: @js($linkVencido), copiado: false, erro: null, pendente: false,
    async gerar() { this.pendente = true; this.erro = null; this.copiado = false; const r = await window.enviar('{{ $rota }}/convite'); this.pendente = false; if (r.erro) this.erro = r.erro; else { this.link = r.link; this.validade = r.validade; this.vencido = false; } } }">
    <button type="button" class="{{ $bt::botao('fantasma') }}" @click="aberto = !aberto"><x-icone nome="icon-arrow-right" /> Enviar para o cliente</button>
    <div x-show="aberto" x-cloak @click.outside="aberto = false" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-1 scale-95" class="origin-top-right absolute right-0 top-14 z-20 flex w-[420px] flex-col gap-3 rounded-card border border-borda bg-surface p-5 shadow-lg">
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
        <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="gerar()" x-text="pendente ? 'Gerando…' : (link ? 'Gerar outro link' : '{{ $temConvite ? 'Gerar link novo' : 'Gerar link' }}')"></button>
    </div>
</div>

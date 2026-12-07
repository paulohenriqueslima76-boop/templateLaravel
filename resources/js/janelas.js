/**
 * Barra de janelas: no desktop, cada tela aberta pelo menu vira uma janela
 * (um iframe) que continua viva enquanto se usa outra. No celular não há
 * janelas: os links navegam normalmente.
 *
 * Incluído direto na página por resources/views/filament/janelas/head.blade.php.
 */
(() => {
    /**
     * Quais janelas estão abertas e o que fazer ao abrir ou fechar. Não mexe na
     * página: quem desenha é `iniciarBarra`.
     */
    function criarGerente({ limite, temAlteracoes, salvar, aoMudar, janelas = [], ativa = null }) {
        let lista = janelas
        let atual = ativa
        let pergunta = null
        let sequencia = lista.reduce((maior, janela) => Math.max(maior, janela.id), 0)

        const mudou = () => aoMudar()

        function remover(id) {
            lista = lista.filter((janela) => janela.id !== id)

            if (atual === id) {
                atual = lista.length ? lista[lista.length - 1].id : null
            }

            mudou()
        }

        const gerente = {
            get lista() { return lista },
            get ativa() { return atual },
            get pergunta() { return pergunta },

            // A mesma tela pode ser aberta várias vezes, cada uma numa aba.
            abrir(endereco) {
                // No limite, a mais antiga dá lugar à nova.
                if (lista.length >= limite) {
                    return gerente.fechar(lista[0].id, () => gerente.abrir(endereco))
                }

                sequencia += 1
                lista = [...lista, { id: sequencia, atual: endereco, titulo: 'Carregando…' }]
                gerente.ativar(sequencia)
            },

            ativar(id) {
                pergunta = null
                atual = id
                mudou()
            },

            minimizar() {
                pergunta = null
                atual = null
                mudou()
            },

            /** Título da aba, numerado quando há outras com o mesmo: "Tabelas (2)". */
            rotulo(id) {
                const { titulo } = lista.find((janela) => janela.id === id)
                const posicao = lista.filter((janela) => janela.titulo === titulo).findIndex((janela) => janela.id === id)

                return posicao > 0 ? `${titulo} (${posicao + 1})` : titulo
            },

            alternar(id) {
                return atual === id ? gerente.minimizar() : gerente.ativar(id)
            },

            /** Com alterações não salvas, mostra a janela e pergunta antes. */
            fechar(id, depois = null) {
                if (temAlteracoes(id)) {
                    atual = id
                    pergunta = { id, depois }

                    return mudou()
                }

                pergunta = null
                remover(id)
                depois?.()
            },

            /** @param {'sim'|'nao'|'cancelar'} resposta */
            async responder(resposta) {
                if (!pergunta) {
                    return
                }

                const { id, depois } = pergunta
                pergunta = null
                mudou()

                if (resposta === 'cancelar') {
                    return
                }

                // Se não salvou (campo inválido, por exemplo), a janela fica aberta com os erros.
                if (resposta === 'sim' && !(await salvar(id))) {
                    return gerente.ativar(id)
                }

                remover(id)
                depois?.()
            },
        }

        return gerente
    }

    if (typeof window === 'undefined') {
        module.exports = { criarGerente }

        return
    }

    const config = window.janelasConfig
    const naJanela = window.self !== window.top
    const noDesktop = () => window.matchMedia('(min-width: 1024px)').matches
    const gerenteDoTopo = () => (naJanela ? window.parent.gerenteDeJanelas : window.gerenteDeJanelas)

    document.documentElement.classList.toggle('na-janela', naJanela)

    // Pedido de uma tela (botão do grid, seta do FK) para abrir outra.
    window.addEventListener('abrir-janela', ({ detail }) => {
        const gerente = gerenteDoTopo()

        if (gerente && window.top.matchMedia('(min-width: 1024px)').matches) {
            return gerente.abrir(new URL(detail.url, window.location.href).href)
        }

        window.location.href = detail.url
    })

    window.addEventListener('janela-salva', () => gerenteDoTopo()?.registrarSalvamento())

    // Chamada pela barra para atualizar uma janela depois que outra salvou algo.
    window.atualizarJanela = () => window.Livewire?.all().forEach((componente) => componente.$wire.$refresh())

    /**
     * Colocado nas telas com formulário (App\Filament\Janelas): diz à barra se há
     * alterações e como salvar.
     */
    window.janelaDeFormulario = (wire, metodo) => ({
        init() {
            let original = null
            const foto = () => JSON.stringify(wire.data ?? {})

            // A foto é tirada na primeira interação, depois que os campos já se ajustaram.
            const fotografar = () => { original ??= foto() }
            document.addEventListener('pointerdown', fotografar, true)
            document.addEventListener('keydown', fotografar, true)

            window.addEventListener('janela-salva', () => setTimeout(() => { original = foto() }))

            window.janelaAtual = {
                temAlteracoes: () => original !== null && foto() !== original,

                salvar: () => new Promise((resolver) => {
                    const concluir = (salvou) => {
                        window.removeEventListener('janela-salva', aoSalvar)
                        resolver(salvou)
                    }
                    const aoSalvar = () => concluir(true)

                    window.addEventListener('janela-salva', aoSalvar)

                    // Sem o aviso de salvo logo após a resposta, a gravação não aconteceu.
                    Promise.resolve(wire.call(metodo)).finally(() => setTimeout(() => concluir(false), 1500))
                }),
            }
        },
    })

    function iniciarBarra() {
        const quadros = new Map()
        let salvamentos = 0

        const criar = (tag, classe) => {
            const elemento = document.createElement(tag)
            elemento.className = classe

            return elemento
        }

        // Cópia de uma peça de resources/views/filament/janelas/modelos.blade.php.
        const copiar = (modelo) => document.getElementById(modelo).content.firstElementChild.cloneNode(true)

        const area = criar('div', 'janelas-area')
        const barra = criar('nav', 'janelas-barra')
        const abas = criar('div', 'janelas-lista')
        const contador = criar('div', 'janelas-contador')
        const aviso = criar('div', 'janelas-pergunta')
        barra.setAttribute('aria-label', 'Janelas abertas')
        aviso.setAttribute('role', 'alertdialog')
        barra.append(abas, contador)
        document.body.append(area, aviso, barra)

        const guardado = JSON.parse(sessionStorage.getItem(config.chave) ?? 'null')

        const gerente = criarGerente({
            limite: config.limite,
            janelas: guardado?.janelas ?? [],
            // Recarregar a mesma página volta para a janela em que se estava.
            ativa: guardado?.pagina === window.location.href ? guardado.ativa : null,
            temAlteracoes: (id) => quadros.get(id)?.contentWindow?.janelaAtual?.temAlteracoes() ?? false,
            salvar: (id) => quadros.get(id).contentWindow.janelaAtual.salvar(),
            aoMudar: () => desenhar(),
        })

        gerente.registrarSalvamento = () => { salvamentos += 1 }

        const guardar = () => sessionStorage.setItem(config.chave, JSON.stringify({
            janelas: gerente.lista,
            ativa: gerente.ativa,
            pagina: window.location.href,
        }))

        function quadroDe(janela) {
            if (quadros.has(janela.id)) {
                return quadros.get(janela.id)
            }

            const quadro = criar('iframe', 'janelas-quadro')
            quadro.addEventListener('load', () => {
                const pagina = quadro.contentDocument
                const titulo = pagina.querySelector('.fi-header-heading')?.textContent.trim() || pagina.title

                janela.atual = quadro.contentWindow.location.href
                janela.titulo = titulo
                quadro.title = titulo
                desenhar()
            })
            quadro.dataset.visto = salvamentos
            quadro.src = janela.atual
            area.append(quadro)
            quadros.set(janela.id, quadro)

            return quadro
        }

        function posicionar() {
            const menu = document.querySelector('.fi-sidebar')?.getBoundingClientRect()
            const topo = document.querySelector('.fi-topbar-ctn')?.getBoundingClientRect()

            area.style.left = barra.style.left = aviso.style.left = `${Math.max(menu?.right ?? 0, 0)}px`
            area.style.top = `${Math.max(topo?.bottom ?? 0, 0)}px`
        }

        function desenhar() {
            const abertas = new Set(gerente.lista.map((janela) => janela.id))

            quadros.forEach((quadro, id) => {
                if (!abertas.has(id)) {
                    quadro.remove()
                    quadros.delete(id)
                }
            })

            // Os iframes nunca mudam de lugar na página (isso os recarregaria): só aparecem ou somem.
            gerente.lista.forEach((janela) => {
                const ativa = janela.id === gerente.ativa
                const quadro = ativa ? quadroDe(janela) : quadros.get(janela.id)

                if (!quadro) {
                    return
                }

                if (ativa && quadro.hidden && Number(quadro.dataset.visto) < salvamentos) {
                    quadro.dataset.visto = salvamentos
                    quadro.contentWindow.atualizarJanela?.()
                }

                quadro.hidden = !ativa
            })

            area.hidden = gerente.ativa === null
            barra.hidden = gerente.lista.length === 0
            document.documentElement.classList.toggle('com-janelas', !barra.hidden)

            abas.replaceChildren(...gerente.lista.map((janela) => {
                const item = copiar('janelas-modelo-item')
                const titulo = item.querySelector('.janelas-titulo')
                const fechar = item.querySelector('.janelas-fechar')

                const rotulo = gerente.rotulo(janela.id)

                item.classList.toggle('ativa', janela.id === gerente.ativa)
                titulo.classList.toggle('fi-active', janela.id === gerente.ativa)
                titulo.title = rotulo
                titulo.querySelector('.fi-tabs-item-label').textContent = rotulo
                titulo.addEventListener('click', () => gerente.alternar(janela.id))
                fechar.setAttribute('aria-label', `Fechar ${rotulo}`)
                fechar.addEventListener('click', () => gerente.fechar(janela.id))

                return item
            }))

            const total = gerente.lista.length
            const selo = copiar(total >= config.limite ? 'janelas-modelo-contador-cheio' : 'janelas-modelo-contador')
            selo.querySelector('.fi-badge-label').textContent = `${total} de ${config.limite} abas`
            contador.replaceChildren(selo)

            const pergunta = gerente.pergunta
            aviso.hidden = pergunta === null

            if (pergunta) {
                const cartao = copiar('janelas-modelo-pergunta')

                cartao.querySelector('p').textContent = `Salvar as alterações de "${gerente.rotulo(pergunta.id)}" antes de fechar?`
                cartao.querySelectorAll('[data-resposta]').forEach((resposta) => {
                    resposta.addEventListener('click', () => gerente.responder(resposta.dataset.resposta))
                })
                aviso.replaceChildren(cartao)
            }

            posicionar()
            guardar()
        }

        // Captura o clique antes da página: o link abre numa janela em vez de navegar.
        document.addEventListener('click', (evento) => {
            const link = evento.target.closest?.('a[href]')

            if (!link || !noDesktop() || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey
                || (link.target && link.target !== '_self') || link.hasAttribute('download')) {
                return
            }

            const destino = new URL(link.href, window.location.href)
            const caminho = destino.pathname.replace(/\/$/, '')
            const doPainel = destino.origin === window.location.origin && (caminho === config.base || caminho.startsWith(`${config.base}/`))
            const soAncora = destino.hash !== '' && destino.pathname === window.location.pathname && destino.search === window.location.search

            if (!doPainel || soAncora || /\/(login|logout)$/.test(caminho)) {
                return
            }

            evento.preventDefault()

            // O segundo clique de um duplo clique não abre outra aba.
            if (evento.detail > 1) {
                return
            }

            // O início, quando já é a página de fundo, só esconde as janelas.
            if (caminho === config.base && window.location.pathname.replace(/\/$/, '') === config.base) {
                return gerente.minimizar()
            }

            gerente.abrir(destino.href)
        }, true)

        window.addEventListener('beforeunload', (evento) => {
            if (gerente.lista.some((janela) => quadros.get(janela.id)?.contentWindow?.janelaAtual?.temAlteracoes())) {
                evento.preventDefault()
                evento.returnValue = ''
            }
        })

        // O tema é trocado no menu do topo: repassa o aviso do Filament para as janelas abertas.
        window.addEventListener('theme-changed', ({ detail }) => {
            quadros.forEach(({ contentWindow: janela }) => {
                janela?.dispatchEvent(new janela.CustomEvent('theme-changed', { detail }))
            })
        })

        window.addEventListener('resize', posicionar)
        window.gerenteDeJanelas = gerente
        desenhar()
    }

    if (!naJanela) {
        document.addEventListener('DOMContentLoaded', iniciarBarra)
    }
})()

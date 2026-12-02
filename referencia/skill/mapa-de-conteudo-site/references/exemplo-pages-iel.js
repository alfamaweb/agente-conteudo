// Exemplo de referência: dados do mapa do IEL (padrão ouro). Copie a estrutura, não o conteúdo.
// Construtores disponíveis (definidos no template): T, B, I, C, L, A, INT, EXT, TOPO_IMG, ICO.
const PAGES=[
{id:"home",nome:"Home",img:"home",W:1600,H:4618,lead:"A página inicial do site.",secoes:[
 {nome:"Banner principal",y:142,h:744,campos:[
  I("Imagem de cada painel","4 imagens","1192 × 1296 px","mesmo arquivo","WebP","Foto vertical. No computador, os painéis fechados aparecem como tiras estreitas, então deixe o assunto bem no centro. No celular, qualquer painel abre ao toque."),
  T("Título curto do painel (aparece na vertical quando fechado)","4",10,25,"Para você, estudante"),
  T("Palavra curta acima do título (painel aberto)","4",10,20,"Para sua Empresa"),
  T("Título (painel aberto)","4",20,35,"Sua empresa. Novas possibilidades."),
  T("Texto (painel aberto)","4",90,145,"Encontre soluções em pessoas, gestão, inovação e inteligência…"),
  B("Botão (painel aberto)","4",15,25,"Conheça nossas soluções",INT("a página que o painel apresenta (Para Sua Empresa, Para Você Estudante, Para Você Profissional ou Sobre o IEL)"))]},
 {nome:"IEL em Números",y:886,h:285,campos:[
  C("Ícone de cada número","4 ícones","64 × 64 px","mesmo arquivo",ICO),
  T("Destaque (número ou palavra)","4",5,10,"+55 anos"),
  T("Texto de apoio","4",30,70,"Presente em todo o Brasil com mais de 40 anos de atuação em Sergipe.")]},
 {nome:"Terra de Oportunidades",y:1171,h:598,campos:[
  I("Imagem (pessoas recortadas, sem fundo)","1 imagem","1188 × 940 px","716 × 440 px","WebP com fundo transparente"),
  T("Título","1",30,50,"Terra de Oportunidades, Inovação e Crescimento."),
  T("Texto","1",100,165,"Há mais de 55 anos, o IEL conecta talentos, desenvolve pessoas…"),
  B("Botão principal","1",15,25,"Conheça nossas soluções",INT("Nossas Soluções")),
  B("Botão secundário","1",15,25,"Saiba mais sobre o IEL",INT("Sobre o IEL"))]},
 {nome:"Últimas Notícias",y:1769,h:620,campos:[
  A("Cards de notícia","Aparecem sozinhos: as 4 notícias mais recentes. O cadastro de uma notícia está na aba Notícias.")]},
 {nome:"Observatório da Indústria",y:2389,h:692,campos:[
  T("Título","1",20,40,"Observatório da Indústria de Sergipe"),
  T("Texto","1",120,200,"Por meio do site do Observatório da Indústria de Sergipe são divulgadas análises…"),
  I("Imagem do painel (dashboard)","1 imagem","1398 × 604 px","716 × 440 px","WebP"),
  C("Ícone de cada card","3 ícones","48 × 48 px","48 × 48 px",ICO),
  T("Título de cada card","3",5,20,"Portal Observatório"),
  T("Texto de cada card","3",30,225,"Conhecimento para decisões inteligentes."),
  B("Link de cada card","3",15,25,"Acesse o portal",EXT("endereço do Observatório (portal, painel de notícias econômicas e boletins)"))]},
 {nome:"Vagas disponíveis",y:3081,h:892,campos:[
  T("Título da seção","1",55,95,"O IEL Sergipe está disponibilizando novas vagas. Não perca a oportunidade de se candidatar."),
  T("Tipo da vaga (em cada vaga)","1 por vaga",10,25,"Estágio não Obrigatório"),
  T("Título da vaga","1 por vaga",10,20,"ESTÁGIO EM MECÂNICA"),
  T("Cidade e UF","1 por vaga",5,10,"Aracaju/SE"),
  T("Modalidade","1 por vaga",5,10,"Presencial"),
  T("Remuneração (bolsa)","1 por vaga",5,10,"R$ 850,00"),
  L("Data","1 por vaga","Formato 00/00/0000"),
  L("Link para se candidatar","1 por vaga","Endereço (URL) da vaga",null,EXT("endereço da vaga no portal de carreiras")),
  L("Link do botão \"Ver todas as vagas\"","1","Endereço da página com todas as vagas",null,EXT("portal de carreiras"))]},
 {nome:"Dúvidas",y:3973,h:294,campos:[
  T("Título","1",15,25,"Ficou com alguma dúvida?"),
  T("Texto","1",25,45,"Fale conosco e tire todas as suas dúvidas."),
  B("Botão","1",10,20,"Entre em contato",INT("Contato"))]}
]},
{id:"sobre",nome:"Sobre o IEL",img:"sobre",W:1600,H:3565,secoes:[
 {nome:"Topo da página",y:142,h:530,campos:[
  TOPO_IMG("3200 × 1060 px","780 × 1040 px"),
  T("Título","1",35,60,"Conectamos talentos e impulsionamos o futuro dos negócios."),
  T("Descrição","1",60,100,"O IEL conecta pessoas e empresas para transformar realidades…"),
  B("Botão 1","1",15,25,"Conheça nossas soluções",INT("Nossas Soluções")),
  B("Botão 2","1",10,20,"Entre em contato",INT("Contato"))]},
 {nome:"Introdução",y:672,h:526,campos:[
  T("Título","1",15,30,"Somos parte do Sistema FIES"),
  T("Texto, 1º parágrafo","1",445,740,"Há mais de cinco décadas, o IEL Sergipe atua no desenvolvimento da indústria…"),
  T("Texto, 2º parágrafo","1",355,595,"Com uma equipe multidisciplinar e soluções alinhadas às necessidades do mercado…")]},
 {nome:"Nossos valores",y:1198,h:173,campos:[
  C("Ícone de cada valor","4 ícones","80 × 80 px","72 × 72 px",ICO),
  T("Título de cada valor","4",10,25,"FOCO EM RESULTADOS")]},
 {nome:"Vídeo institucional",y:1371,h:662,campos:[
  T("Título da seção","1",15,25,"+ sobre o IEL Sergipe"),
  L("Vídeo","1 vídeo","Link do vídeo no YouTube. A capa vem do próprio YouTube, não precisa enviar imagem.",null,EXT("endereço do vídeo no YouTube")),
  I("Capa do vídeo (só aparece se a miniatura do YouTube falhar)","1 imagem","2016 × 900 px","716 × 600 px","WebP","Normalmente a capa vem do YouTube e esta imagem não aparece. Ela é a reserva para quando a miniatura não carregar."),
  T("Título do vídeo","1",25,40,"IEL Aracaju: Um Novo Conceito em Gestão"),
  T("Legenda do vídeo","1",35,60,"Assista e entenda nosso modelo de aceleração de negócios")]},
 {nome:"Depoimento",y:2033,h:284,campos:[
  T("Citação","1",180,300,"Entendemos as pessoas como as protagonistas da transformação…"),
  T("Nome","1",10,30,"Nome do Superintendente"),
  T("Cargo","1",20,30,"Superintendente do IEL Aracaju")]},
 {nome:"Nossa História",y:2317,h:905,campos:[
  T("Título","1",5,10,"História"),
  T("Subtítulo","1",15,25,"Quem foi Euvaldo Lodi"),
  T("Texto, 1º parágrafo","1",230,385,"Mineiro de Ouro Preto e nascido em 1896, Euvaldo Lodi foi engenheiro civil…"),
  T("Texto, 2º parágrafo","1",250,410,"Como político, em 1933, Lodi foi membro da Assembleia Nacional Constituinte…"),
  T("Texto, 3º parágrafo","1",285,470,"Em 1969, nascia o Instituto Euvaldo Lodi, uma homenagem…"),
  I("Foto","1 imagem","1192 × 1554 px","716 × 480 px","WebP","Vertical no computador e horizontal no celular: envie as duas versões.")]}
]},
{id:"solucoes",nome:"Nossas Soluções",img:"solucoes",W:1600,H:2840,secoes:[
 {nome:"Topo da página",y:142,h:530,campos:[
  TOPO_IMG("3200 × 1060 px","780 × 1040 px"),
  T("Título","1",15,25,"Conheça Nossas Soluções"),
  T("Descrição","1",90,155,"O IEL Sergipe oferece soluções completas para empresas, estudantes e profissionais…")]},
 {nome:"Soluções para cada perfil",y:672,h:1528,campos:[
  T("Palavra curta acima do título","1",10,15,"NOSSAS SOLUÇÕES"),
  T("Título da seção","1",15,25,"Soluções para cada perfil"),
  I("Imagem de cada banner (Empresa, Estudante, Profissional)","3 imagens","2440 × 800 px","716 × 600 px","WebP"),
  T("Título de cada banner","3",10,25,"Para sua Empresa"),
  T("Texto de cada banner","3",90,220,"Encontre soluções em pessoas, gestão, inovação e inteligência…"),
  B("Botão de cada banner","3",15,30,"Conheça nossas soluções",INT("Para Sua Empresa, Para Você Estudante e Para Você Profissional, nessa ordem"))]},
 {nome:"Chamada no fim da página",y:2200,h:297,campos:[
  T("Título","1",15,30,"Não sabe por onde começar?"),
  T("Texto","1",65,105,"Fale com nossos especialistas e encontre a solução ideal…"),
  B("Botão","1",10,20,"Entre em contato",INT("Contato"))]}
]},
{id:"empresa",nome:"Para Sua Empresa",img:"empresa",W:1600,H:2835,secoes:[
 {nome:"Topo da página",y:142,h:530,campos:[
  TOPO_IMG("3200 × 1060 px","780 × 1040 px"),
  T("Título","1",45,80,"Soluções para desenvolver pessoas, fortalecer empresas e impulsionar carreiras."),
  T("Descrição","1",120,200,"Oferecemos soluções em desenvolvimento de carreiras, educação executiva…")]},
 {nome:"Serviços para empresas",y:672,h:1520,campos:[
  T("Palavra curta acima do título","1",5,15,"PARA EMPRESA"),
  T("Título da seção","1",15,30,"Nossas soluções para Empresas"),
  I("Imagem de fundo de cada card","6 imagens","1192 × 800 px","716 × 1040 px","WebP","No celular os seis cards usam a mesma medida. A altura do card varia com o texto, então deixe o assunto no centro."),
  T("Título de cada card","6",10,25,"RECRUTAMENTO E SELEÇÃO"),
  T("Texto de cada card","6",100,490,"O IEL encontra o talento ideal para você. O IEL oferece soluções completas…"),
  B("Botão do card 1 (Recrutamento e Seleção)","1",5,20,"Saiba mais",EXT("portal de carreiras para empresas")),
  B("Botão dos cards 2 a 6","5",5,25,"Solicite sua proposta",EXT("formulário online de solicitação de proposta"))]},
 {nome:"Chamada no fim da página",y:2192,h:300,campos:[
  T("Título","1",20,35,"Transforme sua empresa com o IEL"),
  T("Texto","1",90,150,"Oferecemos soluções sob medida para os desafios estratégicos do seu negócio…"),
  B("Botão","1",10,20,"Entre em contato",INT("Contato"))]}
]},
{id:"estudante",nome:"Para Você, Estudante",img:"estudante",W:1600,H:2351,secoes:[
 {nome:"Topo da página",y:142,h:530,campos:[
  TOPO_IMG("3200 × 1060 px","780 × 1040 px"),
  T("Título","1",30,50,"Encontre oportunidades para começar sua carreira"),
  T("Descrição","1",160,265,"No IEL, você encontra oportunidades para dar os primeiros passos…")]},
 {nome:"Serviços para estudantes",y:672,h:1036,campos:[
  T("Palavra curta acima do título","1",10,15,"PARA ESTUDANTES"),
  T("Título da seção","1",20,35,"Nossas soluções para Estudantes"),
  I("Imagem de fundo dos cards Estágio e Cursos EAD","2 imagens","1192 × 720 px","716 × 900 px","WebP"),
  I("Imagem do banner Inova Talentos (largura total)","1 imagem","2440 × 760 px","716 × 900 px","WebP","Largo no computador e vira um card alto no celular."),
  T("Título de cada card","3",5,15,"ESTÁGIO"),
  T("Texto de cada card","3",95,415,"O IEL conecta estudantes do ensino médio, técnico e superior…"),
  B("Botão do card Estágio","1",5,25,"Vagas disponíveis",EXT("portal de vagas de estágio")),
  B("Botão do card Cursos EAD","1",5,25,"Saiba mais",EXT("plataforma dos cursos EAD")),
  B("Botão do card Inova Talentos","1",5,25,"Cadastre seu currículo",EXT("portal de cadastro de candidatos"))]},
 {nome:"Chamada no fim da página",y:1708,h:300,campos:[
  T("Título","1",25,45,"Comece sua jornada profissional com o IEL"),
  T("Texto","1",55,90,"Descubra oportunidades que transformam sua carreira…"),
  B("Botão","1",10,20,"Cadastre seu Perfil",EXT("portal de cadastro de candidatos"))]}
]},
{id:"profissional",nome:"Para Você, Profissional",img:"profissional",W:1600,H:2251,secoes:[
 {nome:"Topo da página",y:142,h:530,campos:[
  TOPO_IMG("3200 × 1060 px","780 × 1040 px"),
  T("Título","1",35,55,"Desenvolva novas competências e avance na sua carreira."),
  T("Descrição","1",120,200,"No IEL você encontra capacitações, educação executiva e oportunidades…")]},
 {nome:"Serviços para profissionais",y:672,h:936,campos:[
  T("Palavra curta acima do título","1",10,20,"PARA PROFISSIONAIS"),
  T("Título da seção","1",20,35,"Nossas soluções para Profissionais"),
  I("Imagem de fundo de cada card","3 imagens","1192 × 640 px (o card alto à direita: 1200 × 1344 px)","716 × 640 px","WebP","No celular o card só fica mais alto se o texto for longo. Deixe o assunto no centro."),
  T("Título de cada card","3",10,30,"EDUCAÇÃO EXECUTIVA"),
  T("Texto de cada card","3",125,510,"O IEL oferece cursos e programas de Educação Executiva…"),
  B("Botão de cada card","3",5,15,"Inscreva-se",EXT("formulário online de inscrição (no layout: Inscreva-se, Acesse e Veja a agenda)"))]},
 {nome:"Chamada no fim da página",y:1608,h:300,campos:[
  T("Título","1",25,45,"Invista no seu futuro profissional com o IEL."),
  T("Texto","1",50,85,"Programas e soluções desenhados para acelerar sua carreira…"),
  B("Botão","1",10,20,"Entre em contato",INT("Contato"))]}
]},
{id:"noticias",nome:"Notícias",img:"noticias",W:1600,H:2769,secoes:[
 {nome:"Topo da página",y:142,h:428,campos:[
  I("Imagem de fundo do topo","1 imagem","3200 × 840 px","780 × 920 px","WebP","O texto fica à esquerda, sobre um escurecimento da foto."),
  T("Título","1",25,45,"Fique por dentro do que acontece aqui no IEL"),
  T("Descrição","1",50,90,"Informações atualizadas sobre educação, inovação, estágio e oportunidades aqui no IEL.")]},
 {nome:"Filtros por categoria",y:634,h:54,campos:[
  T("Nome de cada categoria","até 6 visíveis",5,40,"Educação, Inovação, Estágio, Eventos")]},
 {nome:"Notícia em destaque",y:736,h:440,campos:[
  I("Capa da notícia","1 imagem","1604 × 880 px","mesmo arquivo","WebP","É a mesma capa usada em todo o site. No celular o site corta as bordas de cima e de baixo."),
  T("Categoria","1",5,10,"Inovação"),
  T("Título","1",45,80,"IEL Sergipe lança hub de aceleração para startups locais em parceria com a FIES"),
  T("Resumo","1",150,250,"A iniciativa busca conectar a indústria tradicional às novas tecnologias…")]},
 {nome:"Lista de notícias (cadastro de uma notícia)",y:1224,h:1154,campos:[
  I("Capa da notícia","1 por notícia","1604 × 880 px","mesmo arquivo","WebP","Deixe o assunto no centro: o site corta a capa para cada tamanho de card."),
  T("Categoria","1 por notícia",5,15,"Mentoria"),
  T("Título","1 por notícia",45,95,"Programa de Mentoria para Mulheres reforça protagonismo feminino na indústria baiana"),
  L("Data","1 por notícia","Automática, no formato 00/00/0000"),
  A("Paginação","Automática.")]}
]},
{id:"artigo",nome:"Artigo de notícia",img:"artigo",W:1600,H:3698,secoes:[
 {nome:"Topo do artigo",y:142,h:428,campos:[
  A("Fundo do topo","O topo do artigo é azul sólido, sem imagem."),
  T("Título","1",50,85,"IEL Sergipe lança hub de aceleração de startups em parceria com o ecossistema local"),
  T("Autor","1",5,20,"Equipe IEL Sergipe"),
  A("Data e tempo de leitura","Automáticos."),
  T("Hashtag","1",10,15,"#AceleraSergipe")]},
 {nome:"Imagem de destaque",y:634,h:470,x:190,w:802,campos:[
  I("Imagem de destaque do artigo (campo separado da capa)","1 imagem","1604 × 880 px","716 × 800 px","WebP","Horizontal no computador e quase quadrada no celular: envie as duas versões."),
  T("Legenda da imagem","1",70,110,"Lançamento oficial reuniu líderes industriais, investidores de risco e founders…")]},
 {nome:"Corpo do artigo",y:1104,h:1426,x:190,w:802,campos:[
  T("Título de seção (letras maiores)","quantos precisar",15,30,"O que é o Hub de Aceleração?"),
  T("Subtítulo","quantos precisar",15,40,"Como funciona o programa"),
  T("Parágrafo","quantos precisar",120,415,"O Instituto Euvaldo Lodi (IEL Sergipe) dá um passo histórico…"),
  T("Citação em destaque","até 1",130,210,"Nosso objetivo não é apenas criar novas empresas, mas fundar conexões duradouras…"),
  T("Item de lista com marcadores","quantos precisar",35,75,"Mentorias individuais semanais com especialistas de mercado."),
  T("Pergunta (perguntas e respostas)","quantas precisar",20,40,"Qual é a duração do programa?"),
  T("Resposta","1 por pergunta",120,200,"Startups em estágio de validação ou tração inicial…"),
  I("Imagem dentro do texto","quantas precisar","1604 × 880 px","716 × 800 px","WebP")]},
 {nome:"Tags e autor",y:2530,h:307,x:190,w:802,campos:[
  T("Tags do artigo","até 5",5,30,"Inovação, Startups, Aceleração"),
  I("Foto do autor","1 imagem","160 × 160 px","mesmo arquivo","WebP","Quadrada, com o rosto no centro. O site faz o recorte redondo."),
  T("Nome do autor","1",10,20,"Equipe IEL Sergipe"),
  T("Cargo do autor","1",30,50,"Redação e Assessoria de Comunicação Institucional"),
  T("Mini biografia","1",90,150,"Produzimos conteúdos oficiais focados no ecossistema industrial…")]},
 {nome:"Barra lateral",y:634,h:556,x:1000,w:410,campos:[
  T("Título de cada artigo relacionado","3 escolhidos",30,55,"Indústria 4.0: Desafios de implantação em Sergipe"),
  A("Índice do artigo","Gerado sozinho a partir dos títulos do texto. A miniatura de cada relacionado usa a capa da notícia.")]},
 {nome:"Postagens recentes",y:2837,h:518,campos:[
  A("Cards de notícia","Aparecem sozinhos, com a capa, categoria, data e título de cada notícia.")]}
]},
{id:"contato",nome:"Contato",img:"contato",W:1600,H:1553,secoes:[
 {nome:"Topo da página",y:142,h:328,campos:[
  T("Título","1",15,25,"Fale com o IEL Sergipe"),
  T("Descrição","1",100,165,"Estamos prontos para ouvir você. Utilize nossos canais de atendimento…")]},
 {nome:"Canais de atendimento",y:470,h:500,campos:[
  T("Título da seção","1",15,30,"Nossos canais de atendimento"),
  L("Telefones","2","Formato (00) 0000-0000","(79) 3226-7490"),
  T("Texto de apoio aos telefones","1",25,45,"Nossa equipe está pronta para atender você."),
  T("Dias de atendimento","1",15,25,"Segunda a sexta-feira"),
  L("Faixas de horário","2","Formato 7h às 12h","7h às 12h e 13h às 16h"),
  T("Observação sobre feriados","1",20,35,"Exceto feriados nacionais e locais."),
  T("Descrição de cada e-mail","2",25,50,"Dúvidas sobre estágio e cadastro de estudantes"),
  L("E-mails","2","Endereço de e-mail válido","vagas.iel@fies.org.br")]},
 {nome:"Chamada no fim da página",y:970,h:240,campos:[
  T("Título","1",25,45,"O próximo passo da sua jornada começa aqui."),
  T("Texto","1",50,85,"Seja você estudante, profissional ou empresa, o IEL tem a solução certa para você."),
  B("Chamada","1",20,35,"Entre em contato e vamos conversar!",EXT("canal de atendimento, como formulário ou WhatsApp"))]}
]},
{id:"politicas",nome:"Políticas e Mapa do Site",img:"politicas",W:1600,H:2574,lead:"Política de Privacidade, Termos de Uso e Mapa do Site compartilham o mesmo desenho. A tela ao lado mostra a Política de Privacidade.",secoes:[
 {nome:"Topo da página (as 3 páginas)",y:142,h:320,campos:[
  T("Título","1",30,55,"Política de Privacidade, Termos de Uso e Mapa do Site"),
  L("Data da última atualização","1","Formato 00/00/0000")]},
 {nome:"Texto principal",y:526,h:1641,x:190,w:800,campos:[
  T("Política de Privacidade: texto de abertura","1",80,130,"Esta política reúne as regras de coleta, uso, compartilhamento e proteção…"),
  T("Política de Privacidade: título de cada seção","7",10,30,"1.1. Coleta de Dados"),
  T("Política de Privacidade: texto de cada seção","7",90,215,"Coletamos informações fornecidas diretamente por você…"),
  T("Seção 1.7: nome do encarregado (DPO)","1",30,55,"Encarregado de Proteção de Dados do Sistema FIES"),
  L("Seção 1.7: e-mail e telefone do encarregado","2","E-mail válido e telefone (00) 0000-0000"),
  T("Seção 1.7: endereço do encarregado","1",45,70,"Av. Dr. Carlos Rodrigues da Cruz, 826, Capucho - Aracaju - SE"),
  T("Termos de Uso: título de cada seção","7",15,30,"1.1. Aceitação dos Termos"),
  T("Termos de Uso: texto de cada seção","7",75,195,"Ao acessar o portal, você aceita automaticamente estes termos…"),
  T("Mapa do Site: texto de apresentação","1",90,155,"Índice lógico e linear de todas as seções e links externos do Portal IEL Sergipe…"),
  A("Mapa do Site: lista de páginas e links","Gerada sozinha a partir das páginas do site.")]},
 {nome:"Barra lateral (as 3 páginas)",y:526,h:748,x:1000,w:410,campos:[
  T("Canal do Titular: título","1",10,20,"Canal do Titular"),
  T("Canal do Titular: texto","1",90,150,"Caso queira reportar um incidente de privacidade de dados…"),
  L("Canal do Titular: e-mail de contato","1","Endereço de e-mail válido","iel.se@fies.org.br"),
  T("Documentos relacionados: nome de cada documento","3",15,40,"Termos de Uso do Portal"),
  L("Documentos relacionados: arquivo ou link","3","Arquivo PDF ou endereço (URL)")]}
]},
{id:"global",nome:"Em todas as páginas",img:"home",W:1600,H:4618,crop:[4267,4618],lead:"Estas informações aparecem em todas as páginas e são cadastradas uma só vez.",secoes:[
 {nome:"Cabeçalho: logo",y:50,h:92,campos:[
  C("Logo do topo","1 arquivo","320 × 90 px","mesmo arquivo","SVG ou PNG com fundo transparente")]},
 {nome:"Rodapé: logo",y:4267,h:351,campos:[
  C("Logo do rodapé","1 arquivo","372 × 116 px","mesmo arquivo","SVG ou PNG com fundo transparente")]},
 {nome:"Favicon",y:null,h:0,campos:[
  FAVICON()]},
 {nome:"Rodapé: Fale conosco",y:4267,h:351,campos:[
  L("Telefone","1","Formato (00) 0000-0000","(79) 3226-7490"),
  L("Site","1","Endereço (URL)","se.iel.org.br",EXT("site do IEL Sergipe")),
  L("E-mail","1","Endereço de e-mail válido","iel.se@fies.org.br"),
  T("Endereço","1",35,65,"Av. Dr. Carlos Rodrigues da Cruz, 826, Capucho - Aracaju - SE")]},
 {nome:"Rodapé: Siga o IEL",y:4267,h:351,x:1050,w:400,campos:[
  L("Redes sociais (Instagram e YouTube)","2","Apenas o endereço (URL) de cada rede",null,EXT("endereço da rede social"))]},
 {nome:"Barra superior do site",y:0,h:50,campos:[
  L("Links dos portais do Sistema (FIES, SESI, SENAI e IEL)","4","Endereço (URL) de cada portal","fies.org.br, sesi-se.org.br, senai-se.org.br",EXT("endereço de cada portal"))]}
]}
];

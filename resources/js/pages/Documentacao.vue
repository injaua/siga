<script setup>
import { computed, ref } from 'vue';
import Icon from '../components/Icon.vue';
import PageHeader from '../components/PageHeader.vue';
import { t } from '../i18n';
import { auth } from '../stores/auth';

/**
 * Documentação de utilização: guias de cada módulo, mostrados apenas a quem tem acesso ao módulo
 * (as mesmas permissões do menu). Os guias sem permissões são para todos.
 */
const GUIAS = [
    { id: 'conta', titulo: 'Primeiros passos e a minha conta', icon: 'users', passos: [
        'Use o menu à esquerda: só aparecem os módulos a que o seu perfil dá acesso.',
        'No canto superior direito, abra o menu do utilizador para editar os seus dados, carregar uma imagem de perfil ou alterar a senha (é pedida a senha actual).',
        'Em Mensagens recebe as comunicações enviadas pela escola na plataforma; o número de mensagens por ler aparece no menu.',
        'Pode mudar o idioma (português/inglês) no topo da página.',
    ] },
    { id: 'plataforma', titulo: 'Administração da plataforma, escolas e redes', icon: 'globe', permissoes: ['estrutura.gerir', 'estrutura.ver'], passos: [
        'Em Escolas e redes registe uma escola ou rede: o administrador é criado automaticamente e a escola recebe as suas configurações e o ano lectivo corrente.',
        'Indique a província, o distrito e a ZIP nos dados da escola.',
        'Use os botões de cada linha para configurar a escola, personalizar a identidade visual e configurar as integrações (IA, SMS, WhatsApp).',
        'Para consultar os dados de uma escola, escolha-a no selector do topo da página.',
    ] },
    { id: 'acessos', titulo: 'Utilizadores, tipos de utilizador e permissões', icon: 'shield', permissoes: ['utilizadores.gerir', 'perfis.gerir', 'perfis.atribuir'], passos: [
        'Em Utilizadores e Permissões crie contas e atribua um ou mais perfis; pode acrescentar permissões directas a um utilizador.',
        'Alunos e professores criam-se nos respectivos menus; os encarregados na ficha do aluno.',
        'No separador Tipos de utilizador ajuste as permissões de um perfil ou crie perfis próprios da escola.',
        'Ninguém altera os seus próprios perfis ou estado, para não perder o acesso.',
    ] },
    { id: 'configuracao', titulo: 'Configurações e personalização da escola', icon: 'settings', permissoes: ['escola.configurar', 'identidade.configurar'], passos: [
        'Em Configurações defina os dados da escola, o trimestre em curso, a carga lectiva e as taxas de INSS e IRPS usadas nos salários.',
        'Em Ensino e classes indique se a escola lecciona o Ensino Primário, o Secundário ou ambos, e as classes do I e do II Ciclo de cada um; as turmas passam a aceitar só essas classes.',
        'Em Personalização escolha o nome, o logótipo, o favicon e as cores; os campos vazios herdam da rede ou da plataforma.',
    ] },
    { id: 'integracoes', titulo: 'Integrações: IA, SMS e WhatsApp', icon: 'link', permissoes: ['ia.configurar', 'comunicacao.configurar'], passos: [
        'Em Integrações escolha o provedor de IA (Claude, qualquer API compatível com OpenAI, Gemini ou o modo simulado), indique a chave de API e o modelo e active as funcionalidades.',
        'Use "Testar ligação" depois de guardar. As chaves ficam cifradas e nunca voltam a ser mostradas.',
        'Numa rede, a rede pode disponibilizar o provedor, mas cada escola tem de activar a integração.',
        'Para SMS e WhatsApp indique as credenciais do provedor (Twilio, gateway HTTP ou Meta).',
    ] },
    { id: 'secretaria', titulo: 'Alunos, matrículas e encarregados', icon: 'student', permissoes: ['alunos.ver', 'alunos.gerir'], passos: [
        'Em Alunos registe o aluno (a conta é criada automaticamente) e matricule-o numa turma.',
        'Na ficha do aluno associe os encarregados de educação; um encarregado pode ter vários educandos.',
        'O boletim do aluno mostra as médias trimestrais e a média final de cada disciplina.',
    ] },
    { id: 'pedagogico', titulo: 'Turmas, disciplinas, horários e relatórios', icon: 'class', permissoes: ['turmas.ver', 'turmas.gerir', 'horarios.gerir', 'relatorios.pedagogicos'], passos: [
        'Crie o ano lectivo, as disciplinas e as turmas; em cada turma atribua o professor de cada disciplina e a carga horária.',
        'Em Horários monte a grelha semanal: o sistema impede conflitos de professor, sala e turno.',
        'Em Relatórios obtenha a lista nominal, o mapa de aproveitamento e a frequência por turma.',
    ] },
    { id: 'planificacao', titulo: 'Planificação pedagógica', icon: 'tasks', permissoes: ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'], passos: [
        'O Programa de ensino, o Plano analítico e o Plano quinzenal são ficheiros Word ou PDF: cada um tem a sua pasta, onde se criam subpastas (ex.: por ano, classe ou disciplina).',
        'A direcção pedagógica, os delegados de disciplina e os coordenadores carregam os ficheiros (vários de uma vez, até 50 MB cada), criam pastas e movem ou eliminam documentos. Os professores só consultam.',
        'Clique num documento para o pré-visualizar e imprimir; também o pode descarregar ou enviar a pessoas ou perfis (chega a Documentos › Recebidos).',
        'Um documento recebido em Documentos › Recebidos guarda-se no arquivo com "Guardar um recebido", na pasta aberta.',
        'O plano de aula é feito pelo professor da disciplina no sistema: escolha a disciplina e classe, as turmas, a data, a hora e o tempo, e imprima-o com o cabeçalho oficial.',
        'Na ficha de cada professor (Professores) atribua as funções: delegado de disciplina, coordenador de ciclo ou de classe e director de turma. Cada um vê os planos de aula do seu âmbito e gere o arquivo da planificação.',
    ] },
    { id: 'professor', titulo: 'Aulas, tarefas, presenças e notas', icon: 'teacher', permissoes: ['aulas.leccionar', 'notas.lancar'], passos: [
        'Em Minhas Turmas abra a disciplina para registar aulas, conteúdos, materiais e tarefas.',
        'Na aula registe as presenças; no DEC (separador da disciplina) lance as notas do ano inteiro (ACS e AT de cada trimestre): as médias trimestrais e a média final são calculadas automaticamente, e no fim aparece o mapa estatístico. Só o trimestre actual está aberto; os outros ficam para consulta.',
        'O DEC exporta-se em Excel, CSV ou PDF. Para lançar a partir de uma folha, exporte o DEC, preencha as colunas do trimestre actual e use "Importar": as notas lidas aparecem na folha para rever antes de guardar.',
        'Corrija as submissões das tarefas e deixe feedback ao aluno.',
    ] },
    { id: 'aluno', titulo: 'Área do aluno e do encarregado', icon: 'family', permissoes: ['portal.aluno', 'portal.encarregado'], passos: [
        'Consulte as disciplinas, as aulas, as tarefas por entregar, as notas, as faltas e o horário.',
        'O encarregado escolhe o educando no topo do menu.',
        'Em Finanças (propinas), Exames, Transporte e Refeitório consulte as cobranças, os exames, a rota e a ementa.',
    ] },
    { id: 'ia', titulo: 'Assistente de IA', icon: 'info', permissoes: ['ia.redigir', 'ia.planificar', 'ia.analisar', 'ia.perguntar', 'ia.aprender'], passos: [
        'Escolha a funcionalidade: perguntar, redigir textos, planificar aulas, analisar turmas, insights da escola ou acompanhamento do aluno.',
        'A IA usa apenas os dados a que já tem acesso; os alunos são enviados apenas pelo número na lista, sem nomes.',
        'Pode continuar cada conversa e reabri-la no histórico. Revise sempre o texto antes de o usar.',
        'A lista de alunos em risco é calculada pelo SIGA (sem IA), a partir das negativas e das faltas.',
    ] },
    { id: 'financas', titulo: 'Finanças: propinas, pagamentos e recibos', icon: 'chart', permissoes: ['financas.ver', 'financas.gerir', 'financas.receber'], passos: [
        'Crie as rubricas (propina mensal, taxa de matrícula, exame…).',
        'Em "Emitir cobranças" escolha a rubrica, o mês e o vencimento: é emitida uma cobrança a cada aluno matriculado, sem duplicar.',
        'Em "Receber" registe o pagamento (total ou parcial) e o método: é emitido o recibo e o valor entra na caixa ou no banco.',
    ] },
    { id: 'contabilidade', titulo: 'Contabilidade', icon: 'file', permissoes: ['contabilidade.ver', 'contabilidade.gerir'], passos: [
        'O plano de contas simplificado é criado automaticamente; pode acrescentar contas.',
        'As entradas e saídas de caixa e banco (propinas, salários, despesas) são lançadas automaticamente.',
        'Use os lançamentos manuais para aberturas e regularizações (o débito tem de igualar o crédito).',
        'Consulte o balancete e a demonstração de resultados por período.',
    ] },
    { id: 'rh', titulo: 'Recursos humanos e salários', icon: 'users', permissoes: ['funcionarios.ver', 'funcionarios.gerir', 'rh.assiduidade', 'rh.recrutamento', 'rh.salarios'], passos: [
        'Registe os funcionários com o salário base e os subsídios; associe a conta de utilizador para que vejam os seus recibos.',
        'Registe as faltas: as injustificadas descontam no salário. Aprove ou rejeite os pedidos de férias, dispensas e licenças.',
        'No recrutamento crie vagas, registe candidaturas e contrate: o candidato passa a funcionário.',
        'Em Salários processe o mês, confira os recibos e feche: o total líquido sai do banco e fica bloqueado.',
    ] },
    { id: 'meus-pedidos', titulo: 'Os meus pedidos e recibos', icon: 'clock', permissoes: ['rh.pedidos'], passos: [
        'Peça férias, dispensas ou licenças indicando o período; acompanhe a decisão.',
        'Consulte os recibos de vencimento dos meses fechados.',
    ] },
    { id: 'entradas-saidas', titulo: 'Entradas e saídas: expediente, portaria, stock e caixa', icon: 'arrow', permissoes: ['correspondencia.gerir', 'correspondencia.despachar', 'portaria.gerir', 'stock.gerir', 'tesouraria.gerir'], passos: [
        'Expediente: registe a correspondência recebida ou expedida (numerada automaticamente, ex.: E-2026/0001), digitalize-a e despache-a.',
        'Portaria: registe a entrada de visitantes e de alunos fora de horas (a saída de alunos exige autorização) e registe a saída.',
        'Stock: registe as entradas (compras, doações) e as saídas (consumo, requisições) de materiais; o stock nunca fica negativo.',
        'Caixa e banco: registe entradas e saídas de dinheiro; os saldos são actualizados e lançados na contabilidade.',
    ] },
    { id: 'inventario', titulo: 'Inventário e património', icon: 'tasks', permissoes: ['inventario.gerir'], passos: [
        'Registe os bens com código, localização, estado e valor.',
        'Registe as transferências, avarias, reparações e abates: o estado e a localização do bem são actualizados.',
    ] },
    { id: 'biblioteca', titulo: 'Biblioteca', icon: 'book', permissoes: ['biblioteca.gerir', 'biblioteca.consultar'], passos: [
        'Pesquise o catálogo e veja quantos exemplares estão disponíveis; reserve os livros sem exemplares livres.',
        'Bibliotecário: registe empréstimos (máximo de 3 por leitor, 14 dias por omissão) e devoluções; quem tem atrasos não leva mais livros.',
    ] },
    { id: 'exames', titulo: 'Exames', icon: 'grade', permissoes: ['exames.ver', 'exames.gerir', 'exames.vigiar'], passos: [
        'Marque o exame (disciplina, classe, época, data, hora, sala e vigilantes): o sistema impede sobreposições.',
        'Inscreva os alunos da classe e, no dia, registe as presenças e as ocorrências (vigilantes) e as notas (coordenação).',
    ] },
    { id: 'comunicacao', titulo: 'Comunicação: plataforma, email, SMS e WhatsApp', icon: 'mail', permissoes: ['comunicados.enviar', 'comunicacao.sms', 'comunicacao.whatsapp'], passos: [
        'Escolha o canal e os destinatários (turmas, perfis, funcionários ou números), escreva a mensagem e use "Ver destinatários" antes de enviar.',
        'O envio decorre em segundo plano; no histórico veja a entrega a cada destinatário e quem leu.',
        'O SMS e o WhatsApp só ficam disponíveis depois de configurados nas integrações.',
    ] },
    { id: 'documentos', titulo: 'Documentos: pastas, partilha, envio e recepção', icon: 'file', permissoes: ['documentos_partilhados.usar', 'documentos_partilhados.gerir'], passos: [
        'Em Os meus documentos crie pastas e subpastas e carregue ficheiros (vários de uma vez, cada um até 50 MB) para a pasta aberta; use "Mover para…" para os reorganizar.',
        'Ao carregar, escolha com quem partilhar: só consigo, com toda a escola ou com perfis e pessoas seleccionados (aparecem em Partilhados comigo).',
        'Use "Enviar" para mandar um documento a pessoas ou a todos de um perfil, com uma mensagem: os destinatários recebem-no em Recebidos, e o menu mostra quantos estão por ler.',
        'Em Enviados veja a quem enviou e se já leram. Só o autor (ou quem gere os documentos) pode alterar ou eliminar um documento.',
    ] },
    { id: 'agenda', titulo: 'Agenda e calendário escolar', icon: 'calendar', permissoes: ['agenda.ver', 'agenda.gerir', 'calendario.ver', 'calendario.gerir'], passos: [
        'No Calendário escolar consulte os trimestres, as interrupções, os feriados e as épocas de exames e de matrículas.',
        'Na Agenda consulte os eventos destinados a si; quem gere a agenda cria eventos e regista as actas das reuniões.',
    ] },
    { id: 'transporte', titulo: 'Transporte escolar', icon: 'pin', permissoes: ['transporte.ver', 'transporte.gerir'], passos: [
        'Registe as viaturas (lotação, seguro, inspecção) e as rotas (motorista, horários, paragens, mensalidade).',
        'Inscreva os alunos nas rotas: a rota não excede a lotação e cada aluno tem uma única rota activa.',
        'Os alertas mostram as viaturas com o seguro ou a inspecção a vencer.',
    ] },
    { id: 'galeria', titulo: 'Galeria', icon: 'eye', permissoes: ['galeria.ver', 'galeria.gerir'], passos: [
        'Veja os álbuns publicados para o seu público.',
        'Quem gere a galeria cria álbuns, carrega várias fotografias de uma vez e publica o álbum quando estiver pronto.',
    ] },
    { id: 'tarefas', titulo: 'Tarefas da equipa', icon: 'check', permissoes: ['tarefas_internas.usar', 'tarefas_internas.gerir'], passos: [
        'Veja as tarefas atribuídas a si, inicie-as e marque-as como concluídas.',
        'Quem gere as tarefas atribui-as a qualquer membro da equipa, com prioridade e prazo; as atrasadas ficam assinaladas.',
    ] },
    { id: 'actividades', titulo: 'Actividades escolares', icon: 'success', permissoes: ['actividades.ver', 'actividades.gerir'], passos: [
        'Planeie a actividade (tipo, data, local, responsável e orçamento) e aprove-a.',
        'Acrescente os participantes (alunos ou turmas inteiras) e, no fim, escreva o relatório.',
    ] },
    { id: 'refeitorio', titulo: 'Refeitório', icon: 'home', permissoes: ['refeitorio.ver', 'refeitorio.gerir'], passos: [
        'Consulte a ementa da semana.',
        'Quem gere o refeitório publica a ementa e regista as refeições servidas pelo número de matrícula (cada pessoa recebe cada refeição uma vez).',
    ] },
    { id: 'documentos-oficiais', titulo: 'Documentos oficiais e pedidos à secretaria', icon: 'file', permissoes: ['documentos.emitir', 'documentos.aprovar'], passos: [
        'Em Documentos oficiais emita declarações de matrícula, frequência e aproveitamento, certificados, boletins e guias de transferência.',
        'Quem não tem a permissão de aprovar emite o documento "a aguardar aprovação"; o Chefe da Secretaria ou a Direcção aprova.',
        'Cada documento é numerado por ano e leva um código QR e um código de verificação: qualquer pessoa confirma a autenticidade em /verificar.',
        'No separador Pedidos trate os pedidos dos alunos e encarregados: emita, rejeite com motivo ou marque como entregue.',
        'No separador Modelos adapte o texto de cada documento com os marcadores (ex.: {aluno.nome}); o conteúdo fica congelado em cada emissão.',
        'Imprima ou guarde como PDF; um documento errado anula-se com o motivo e deixa de ser válido na verificação.',
    ] },
    { id: 'pedidos-secretaria', titulo: 'Pedir documentos à secretaria', icon: 'file', permissoes: ['documentos.solicitar'], passos: [
        'Em Pedidos à secretaria escolha o documento e indique para que fim é.',
        'Acompanhe o estado do pedido; quando estiver pronto, imprima-o ou guarde-o como PDF.',
    ] },
    { id: 'pre-inscricoes', titulo: 'Pré-inscrição online', icon: 'student', permissoes: ['admissoes.gerir'], passos: [
        'Em Configurações abra as pré-inscrições, indique as classes aceites e as vagas por classe, e defina o código da escola.',
        'Divulgue o endereço público /inscricao/<código da escola>: os candidatos submetem os dados e os documentos e recebem um código de acompanhamento.',
        'Em Pré-inscrições analise, admita, coloque em lista de espera ou rejeite. Sem vaga, a admissão passa automaticamente para a lista de espera.',
        'Os admitidos matriculam-se escolhendo a turma: é criado o aluno, com a conta de acesso.',
    ] },
    { id: 'transicao', titulo: 'Transição de ano lectivo', icon: 'arrow', permissoes: ['anos_lectivos.gerir', 'matriculas.aprovar'], passos: [
        'Abra o ano seguinte a partir do ano actual: as turmas e as disciplinas são copiadas (e, se quiser, os professores).',
        'Veja a proposta: quem transita passa à classe seguinte, quem não transita repete, e a 12.ª classe concluída sai sem matrícula.',
        'Ajuste a turma ou a acção de cada aluno e execute; pode tornar o novo ano o ano activo.',
    ] },
    { id: 'pagamentos-online', titulo: 'Pagamentos electrónicos e lembretes de dívida', icon: 'chart', permissoes: ['financas.configurar', 'portal.aluno', 'portal.encarregado'], passos: [
        'Em Integrações configure o M-Pesa (chave da API, chave pública e código do serviço) e/ou o agregador do e-Mola, e active-os.',
        'O aluno ou o encarregado paga em Propinas: confirma no telemóvel e o recibo é emitido automaticamente, com a entrada na tesouraria.',
        'Em Configurações active os lembretes de dívida: os encarregados recebem uma mensagem semanal com as cobranças vencidas.',
    ] },
    { id: 'avaliacao-online', titulo: 'Testes online', icon: 'check', permissoes: ['avaliacoes.criar', 'portal.aluno', 'portal.encarregado'], passos: [
        'O professor cria questões no banco (escolha, verdadeiro/falso, resposta curta ou aberta) ou pede propostas à IA e revê-as.',
        'Cria o teste para a turma, com o período, a duração e as questões, e publica-o.',
        'O aluno realiza o teste uma vez, dentro do tempo; as questões objectivas são corrigidas automaticamente.',
        'As respostas abertas são corrigidas pelo professor nos resultados; a nota (0 a 20) é recalculada.',
    ] },
    { id: 'disciplina-saude', titulo: 'Registo comportamental e saúde escolar', icon: 'shield', permissoes: ['comportamento.registar', 'disciplina.gerir', 'saude.gerir'], passos: [
        'Em Registo comportamental, o professor regista as ocorrências (observações, comportamento positivo e infracções) dos seus alunos.',
        'A direcção e o responsável disciplinar aplicam as medidas educativas e informam o encarregado.',
        'A saúde escolar regista a ficha de saúde, as vacinas e os atendimentos: os dados clínicos ficam cifrados e cada consulta é auditada.',
        'O aluno e o encarregado vêem as ocorrências e a ficha de saúde em Comportamento e saúde.',
    ] },
    { id: 'internato', titulo: 'Internato', icon: 'home', permissoes: ['internato.gerir'], passos: [
        'Registe os quartos com a capacidade e, se for o caso, o sexo dos alunos que os ocupam.',
        'Aloje os alunos internos: o sistema não excede a capacidade do quarto nem mistura sexos num quarto reservado.',
        'Registe cada saída com o motivo e quem a autorizou, e o regresso; os regressos atrasados aparecem no resumo.',
        'Registe as supervisões diárias das instalações; as que têm problemas ficam assinaladas.',
    ] },
    { id: 'caa', titulo: 'Centro de Apoio à Aprendizagem', icon: 'book', permissoes: ['caa.gerir'], passos: [
        'Crie os módulos por disciplina e classe (pode ligar o ficheiro guardado em Documentos) e registe a entrega a cada aluno.',
        'Divulgue as tutorias e os encontros de orientação: os alunos da classe vêem-nos em Ensino à distância.',
        'Lance as notas das avaliações dos módulos e entregue os resultados: só então ficam visíveis para o aluno e o encarregado.',
    ] },
    { id: 'desempenho', titulo: 'Avaliação de desempenho', icon: 'grade', permissoes: ['desempenho.avaliar', 'desempenho.homologar', 'rh.pedidos', 'aulas.leccionar'], passos: [
        'Quem avalia (direcção, adjunto pedagógico, delegado de disciplina) pontua cada critério de 1 a 5: a classificação (0 a 20) e a menção são calculadas.',
        'O Director homologa a avaliação e pode atribuir um prémio; depois de homologada já não pode ser alterada.',
        'Cada professor ou funcionário vê as suas avaliações em O meu desempenho, toma conhecimento e pode comentar.',
        'O Quadro de honra mostra os três melhores alunos de cada turma (média global), para a premiação.',
    ] },
    { id: 'transferencias', titulo: 'Transferências entre escolas da rede', icon: 'arrow', permissoes: ['transferencias.gerir', 'transferencias.aprovar'], passos: [
        'Na escola de origem peça a transferência para outra escola da rede: é emitida a guia de transferência com as classificações.',
        'A escola de destino vê a transferência em Recebidas, consulta a guia e aceita (escolhendo a turma) ou recusa com o motivo.',
        'Ao aceitar, a conta do aluno passa para a nova escola, que cria a sua ficha; a matrícula de origem fica "transferida" e o histórico mantém-se.',
    ] },
    { id: 'avisos', titulo: 'Avisos automáticos e notas dos testes', icon: 'mail', passos: [
        'O aluno e os encarregados recebem um aviso em Mensagens quando um documento pedido fica pronto ou é recusado, quando é registado um pagamento, quando há uma ocorrência (infracção ou comportamento positivo) e quando uma transferência é aceite.',
        'Em Configurações a escola pode enviar estes avisos também por SMS.',
        'Nos resultados de um teste online, o professor lança as notas no DEC como ACS ou AT do trimestre escolhido.',
        'Em Importar dados é possível trazer notas de anos anteriores (número de matrícula, ano lectivo, disciplina, trimestre, tipo e nota).',
    ] },
    { id: 'estatistica-importacao', titulo: 'Estatística oficial, exportação e importação', icon: 'chart', permissoes: ['relatorios.administrativos', 'relatorios.pedagogicos', 'estatisticas.ver', 'dados.importar_exportar'], passos: [
        'Em Estatística oficial obtenha os mapas de efectivos (3 de Março) e de aproveitamento e exporte-os para Excel ou PDF.',
        'Todas as listas de gestão têm o botão Exportar (Excel, CSV ou PDF), com os filtros que estiver a usar.',
        'Em Importar dados descarregue o modelo, preencha-o, valide (os erros aparecem por linha) e importe as linhas válidas.',
        'Na rede, o Comparativo da rede mostra os indicadores das escolas lado a lado e assinala as que estão muito abaixo da média.',
    ] },
];

// O Administrador (plataforma e escola) e as direcções vêem toda a documentação.
const PERFIS_COM_TUDO = ['admin', 'escola_admin', 'rede_admin', 'director_escola', 'director_adjunto_pedagogico', 'director_adjunto_administrativo', 'director_adjunto'];
const veTudo = computed(() => auth.nivel === 'plataforma' || (auth.user?.perfis ?? []).some((perfil) => PERFIS_COM_TUDO.includes(perfil.slug)));

const filtro = ref('');
const disponiveis = computed(() => GUIAS.filter((guia) => veTudo.value || !guia.permissoes || auth.pode(...guia.permissoes)));
const visiveis = computed(() => {
    const termo = filtro.value.trim().toLowerCase();
    return disponiveis.value.filter((guia) => !termo || [guia.titulo, ...guia.passos].some((texto) => t(texto).toLowerCase().includes(termo)));
});
</script>

<template>
    <PageHeader
        :title="$t('Documentação')"
        :subtitle="veTudo ? $t('Guias de todos os módulos do sistema.') : $t('Guias dos módulos a que o seu perfil ({perfil}) dá acesso.', { perfil: auth.user?.perfil_label ?? '' })"
    />
    <div class="position-relative mb-3" style="max-width: 24rem">
        <Icon name="search" :size="15" class="position-absolute top-50 translate-middle-y ms-2 text-body-tertiary" />
        <input v-model="filtro" type="search" class="form-control ps-4" :placeholder="$t('Pesquisar na documentação…')" />
    </div>
    <div class="row g-4">
        <div class="col-lg-3 d-none d-lg-block">
            <nav class="nav flex-column small sticky-top" style="top: 5rem">
                <a v-for="guia in visiveis" :key="guia.id" :href="`#guia-${guia.id}`" class="nav-link px-0 py-1">{{ $t(guia.titulo) }}</a>
            </nav>
        </div>
        <div class="col-lg-9 d-grid gap-3">
            <section v-for="guia in visiveis" :id="`guia-${guia.id}`" :key="guia.id" class="card card-body">
                <h2 class="h6 fw-semibold d-flex align-items-center gap-2"><Icon :name="guia.icon" :size="18" /> {{ $t(guia.titulo) }}</h2>
                <ol class="small mb-0 ps-3">
                    <li v-for="(passo, indice) in guia.passos" :key="indice" class="mb-1">{{ $t(passo) }}</li>
                </ol>
            </section>
            <p v-if="!visiveis.length" class="text-body-secondary">{{ $t('Nenhum guia encontrado.') }}</p>
        </div>
    </div>
</template>

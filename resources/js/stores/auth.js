import { reactive } from 'vue';

const CHAVE_EDUCANDO = 'siga.educando';
const CHAVE_ESCOLA = 'siga.escola';

function numeroGuardado(chave) {
    try {
        return Number(localStorage.getItem(chave)) || null;
    } catch {
        return null;
    }
}

function guardar(chave, valor) {
    try {
        if (valor) localStorage.setItem(chave, String(valor));
        else localStorage.removeItem(chave);
    } catch {
        // Escolha válida apenas nesta sessão.
    }
}

/**
 * Estado global do utilizador autenticado: permissões (dos perfis e directas), dados de
 * referência (opções), a escola em contexto e, para o encarregado de educação, os educandos.
 */
export const auth = reactive({
    user: null,
    opcoes: null,
    // Identidade visual em uso (do nível do utilizador, ou a pública antes de iniciar sessão).
    identidade: null,
    // Mensagens recebidas na plataforma ainda por ler (mostradas no menu).
    mensagensPorLer: 0,
    documentosPorLer: 0,
    carregado: false,
    educandos: [],
    educandoId: numeroGuardado(CHAVE_EDUCANDO),
    // Escola escolhida pela plataforma (Administrador) ou por uma rede de escolas.
    escolaId: numeroGuardado(CHAVE_ESCOLA),

    /**
     * O utilizador tem pelo menos uma das permissões indicadas.
     */
    pode(...chaves) {
        const permissoes = this.user?.permissoes ?? [];
        return chaves.some((chave) => permissoes.includes(chave));
    },

    get nivel() {
        return this.user?.nivel ?? null;
    },

    /**
     * Utilizador de uma escola (a escola é fixa); os restantes escolhem a escola a consultar.
     */
    get daEscola() {
        return this.nivel === 'escola';
    },

    get temEscola() {
        return Boolean(this.opcoes?.escola_actual);
    },

    get isAluno() {
        return Boolean(this.user?.aluno_id) && this.pode('portal.aluno');
    },

    get isEncarregado() {
        return Boolean(this.user?.encarregado_id) && this.pode('portal.encarregado');
    },

    get isProfessor() {
        return Boolean(this.user?.professor_id);
    },

    /**
     * Acompanha toda a actividade pedagógica da escola (gestão, direcção, supervisão).
     */
    get isGestao() {
        return this.pode('pedagogico.supervisionar');
    },

    /**
     * Aluno ou encarregado: vêem a área do aluno (disciplinas, tarefas, notas, horário).
     */
    get isAreaAluno() {
        return this.isAluno || this.isEncarregado;
    },

    get educando() {
        return this.educandos.find((educando) => educando.id === this.educandoId) ?? this.educandos[0] ?? null;
    },
});

export function escolherEducando(id) {
    auth.educandoId = id;
    guardar(CHAVE_EDUCANDO, id);
}

export function escolherEscola(id) {
    auth.escolaId = id || null;
    guardar(CHAVE_ESCOLA, auth.escolaId);
}

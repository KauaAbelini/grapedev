<?php
/*
=========================================================
API DE AVALIAÇÕES (feedbacks)
GET                      -> lista todas as avaliações (público)
POST {acao:"criar"}      -> publica (logado) ou ANÔNIMO ({anonimo:true}, sem login)
POST {acao:"editar"}     -> edita a PRÓPRIA avaliação
POST {acao:"excluir"}    -> exclui a PRÓPRIA avaliação

Segurança:
- Editar/excluir só acontece com "WHERE id = ? AND usuario_id = ?",
  então ninguém mexe no comentário de outra pessoa, mesmo
  chamando a API direto.
- Token CSRF da sessão em todo POST.
- Limite simples: 1 avaliação nova a cada 30 s por sessão.
=========================================================
*/

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth/auth.php';

// conexao.php encerra com texto puro se o banco cair; aqui devolvemos JSON.
ob_start();
try {
    require_once __DIR__ . '/../database/conexao.php';
} catch (Throwable $e) {
    $conexao = null;
}
$saida = ob_get_clean();
if (!isset($conexao) || !($conexao instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não foi possível conectar ao banco de dados.', 'dados' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

iniciarSessao();

function responder($sucesso, $mensagem = '', $dados = [], $status = 200)
{
    http_response_code($status);
    echo json_encode([
        'sucesso' => $sucesso,
        'mensagem' => $mensagem,
        'dados' => $dados
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- garante a tabela e as colunas necessárias ---------- */
function prepararTabela(mysqli $conexao): void
{
    $conexao->query("
        CREATE TABLE IF NOT EXISTS feedbacks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NULL,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(180) NULL,
            comentario TEXT NOT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            data_edicao DATETIME NULL,
            INDEX idx_feedback_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $colunas = [];
    $res = $conexao->query("SHOW COLUMNS FROM feedbacks");
    while ($c = $res->fetch_assoc()) {
        $colunas[strtolower($c['Field'])] = true;
        // comentário anônimo não tem dono: usuario_id precisa aceitar NULL
        if (strtolower($c['Field']) === 'usuario_id' && strtoupper($c['Null']) === 'NO') {
            $conexao->query("ALTER TABLE feedbacks MODIFY usuario_id INT NULL");
        }
    }

    $faltando = [
        'usuario_id'   => "ADD COLUMN usuario_id INT NULL",
        'nome'         => "ADD COLUMN nome VARCHAR(120) NOT NULL DEFAULT ''",
        'comentario'   => "ADD COLUMN comentario TEXT NULL",
        'email'        => "ADD COLUMN email VARCHAR(180) NULL",
        'rating'       => "ADD COLUMN rating TINYINT NOT NULL DEFAULT 5",
        'data_criacao' => "ADD COLUMN data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'data_edicao'  => "ADD COLUMN data_edicao DATETIME NULL",
        'anonimo'      => "ADD COLUMN anonimo TINYINT(1) NOT NULL DEFAULT 0",
        'ip_hash'      => "ADD COLUMN ip_hash CHAR(64) NULL",
    ];
    foreach ($faltando as $coluna => $sql) {
        if (!isset($colunas[$coluna])) {
            $conexao->query("ALTER TABLE feedbacks $sql");
            // tabelas antigas guardavam a nota na coluna "nota"
            if ($coluna === 'rating' && isset($colunas['nota'])) {
                $conexao->query("UPDATE feedbacks SET rating = nota WHERE nota BETWEEN 1 AND 5");
            }
        }
    }
}

try {
    prepararTabela($conexao);
} catch (Throwable $e) {
    error_log('feedback: ' . $e->getMessage());
    responder(false, 'Erro ao preparar a tabela de avaliações.', [], 500);
}

function listarFeedbacks(mysqli $conexao): array
{
    // o nome vem da própria avaliação ou, se estiver vazio, da conta de quem escreveu
    $resultado = $conexao->query("
        SELECT
            f.id,
            f.usuario_id,
            f.anonimo,
            COALESCE(NULLIF(f.nome, ''), u.nome, 'Visitante') AS nome,
            f.comentario,
            f.rating,
            DATE_FORMAT(f.data_criacao, '%d/%m/%Y') AS data,
            DATE_FORMAT(f.data_edicao, '%d/%m/%Y às %H:%i') AS editado_em
        FROM feedbacks f
        LEFT JOIN usuarios u ON u.id = f.usuario_id
        ORDER BY f.data_criacao DESC, f.id DESC
    ");

    $uidAtual = (int) ($_SESSION['usuario_id'] ?? 0);
    $meusAnon = $_SESSION['feedback_anon_ids'] ?? [];
    $feedbacks = [];
    while ($linha = $resultado->fetch_assoc()) {
        $anonimo = (int) $linha['anonimo'] === 1;
        $dono = $linha['usuario_id'] === null ? null : (int) $linha['usuario_id'];
        $meu = ($uidAtual > 0 && $dono === $uidAtual) || ($dono === null && in_array((int) $linha['id'], $meusAnon, true));
        $feedbacks[] = [
            'id'         => (int) $linha['id'],
            // em comentário anônimo, ninguém vê de quem é (só o próprio autor sabe que é dele)
            'usuario_id' => $anonimo ? ($meu ? $dono : null) : $dono,
            'anonimo'    => $anonimo,
            'meu'        => $meu,
            'nome'       => $anonimo ? 'Anônimo' : $linha['nome'],
            'comentario' => $linha['comentario'],
            'rating'     => (int) $linha['rating'],
            'data'       => $linha['data'],
            'editado'    => $linha['editado_em'] !== null,
            'editado_em' => $linha['editado_em'],
        ];
    }
    return $feedbacks;
}

function validarTexto(string $comentario, int $rating): void
{
    if ($comentario === '') {
        responder(false, 'Escreva seu comentário.', [], 422);
    }
    if (mb_strlen($comentario) > 1500) {
        responder(false, 'O comentário deve ter no máximo 1.500 caracteres.', [], 422);
    }
    if ($rating < 1 || $rating > 5) {
        responder(false, 'Escolha uma avaliação de 1 a 5 estrelas.', [], 422);
    }
}

if (empty($_SESSION['feedback_csrf'])) {
    $_SESSION['feedback_csrf'] = bin2hex(random_bytes(32));
}

/* ---------- GET: lista pública ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    responder(true, 'Avaliações carregadas.', [
        'feedbacks'  => listarFeedbacks($conexao),
        'usuario_id' => isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null,
        'nome'       => $_SESSION['usuario_nome'] ?? '',
        'email'      => $_SESSION['usuario_email'] ?? '',
        'csrf'       => $_SESSION['feedback_csrf'],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método não permitido.', [], 405);
}

$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    responder(false, 'Dados inválidos.', [], 400);
}

if (!hash_equals($_SESSION['feedback_csrf'], (string) ($dados['csrf'] ?? ''))) {
    responder(false, 'Sessão de segurança inválida. Atualize a página.', [], 403);
}

$usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
$logado = $usuarioId > 0;
$acao = (string) ($dados['acao'] ?? '');
$anonimo = !empty($dados['anonimo']);

/** O comentário é de quem está pedindo? (conta logada ou anônimo feito nesta sessão) */
function souDono(mysqli $c, int $id, int $usuarioId): bool
{
    $st = $c->prepare("SELECT usuario_id FROM feedbacks WHERE id = ? LIMIT 1");
    $st->bind_param('i', $id);
    $st->execute();
    $l = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$l) return false;
    if ($usuarioId > 0 && (int) $l['usuario_id'] === $usuarioId) return true;
    return $l['usuario_id'] === null && in_array($id, $_SESSION['feedback_anon_ids'] ?? [], true);
}

/* ---------- criar ---------- */
if ($acao === 'criar') {
    if (!$logado && !$anonimo) {
        responder(false, 'Entre na sua conta ou marque "Publicar como anônimo".', [], 401);
    }
    $comentario = trim((string) ($dados['comentario'] ?? ''));
    $rating = (int) ($dados['rating'] ?? 0);
    validarTexto($comentario, $rating);

    $ultimo = (int) ($_SESSION['feedback_ultimo'] ?? 0);
    if (time() - $ultimo < 30) {
        responder(false, 'Aguarde alguns segundos antes de publicar outra avaliação.', [], 429);
    }
    // anti-spam simples para anônimos: poucos links e no máximo 3 por aparelho a cada 10 min
    if (preg_match_all('#https?://|www\.#i', $comentario) > 1) {
        responder(false, 'Comentários com links não são permitidos.', [], 422);
    }
    $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|grapedev-feedback');
    if (!$logado) {
        $st = $conexao->prepare("SELECT COUNT(*) AS n FROM feedbacks WHERE ip_hash = ? AND data_criacao > (NOW() - INTERVAL 10 MINUTE)");
        $st->bind_param('s', $ipHash);
        $st->execute();
        $n = (int) $st->get_result()->fetch_assoc()['n'];
        $st->close();
        if ($n >= 3) responder(false, 'Muitos comentários seguidos. Tente de novo em alguns minutos.', [], 429);
    }

    if ($logado) {
        $nome = trim((string) ($_SESSION['usuario_nome'] ?? ''));
        $email = trim((string) ($_SESSION['usuario_email'] ?? ''));
        if ($nome === '') {
            responder(false, 'Não foi possível identificar sua conta. Entre novamente.', [], 422);
        }
        $dono = $usuarioId;
    } else {
        $nome = 'Anônimo';
        $email = null;
        $dono = null;
    }
    $flagAnon = $anonimo ? 1 : 0;

    $stmt = $conexao->prepare("
        INSERT INTO feedbacks (usuario_id, nome, email, comentario, rating, anonimo, ip_hash, data_criacao)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param('isssiis', $dono, $nome, $email, $comentario, $rating, $flagAnon, $ipHash);
    $stmt->execute();
    $novoId = (int) $stmt->insert_id;
    $stmt->close();

    $_SESSION['feedback_ultimo'] = time();
    if (!$logado) {
        // o visitante anônimo pode editar/excluir o próprio comentário enquanto estiver nesta sessão
        $_SESSION['feedback_anon_ids'] = array_slice(array_merge($_SESSION['feedback_anon_ids'] ?? [], [$novoId]), -20);
    }

    responder(true, $anonimo ? 'Comentário anônimo publicado!' : 'Avaliação publicada com sucesso!', [
        'feedbacks' => listarFeedbacks($conexao)
    ]);
}

/* ---------- editar (só a própria) ---------- */
if ($acao === 'editar') {
    $id = (int) ($dados['id'] ?? 0);
    $comentario = trim((string) ($dados['comentario'] ?? ''));
    $rating = (int) ($dados['rating'] ?? 0);
    if ($id <= 0) {
        responder(false, 'Avaliação inválida.', [], 422);
    }
    validarTexto($comentario, $rating);
    if (!souDono($conexao, $id, $usuarioId)) {
        responder(false, 'Você só pode editar as suas próprias avaliações.', [], 403);
    }

    $stmt = $conexao->prepare("UPDATE feedbacks SET comentario = ?, rating = ?, data_edicao = NOW() WHERE id = ?");
    $stmt->bind_param('sii', $comentario, $rating, $id);
    $stmt->execute();
    $stmt->close();

    responder(true, 'Avaliação atualizada.', [
        'feedbacks' => listarFeedbacks($conexao)
    ]);
}

/* ---------- excluir (só a própria) ---------- */
if ($acao === 'excluir') {
    $id = (int) ($dados['id'] ?? 0);
    if ($id <= 0 || !souDono($conexao, $id, $usuarioId)) {
        responder(false, 'Você só pode excluir as suas próprias avaliações.', [], 403);
    }

    $stmt = $conexao->prepare("DELETE FROM feedbacks WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    responder(true, 'Avaliação excluída.', [
        'feedbacks' => listarFeedbacks($conexao)
    ]);
}

responder(false, 'Ação desconhecida.', [], 400);

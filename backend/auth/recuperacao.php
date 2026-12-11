<?php
/*
=========================================================
RECUPERAÇÃO DE SENHA — regras de segurança
- Link com token aleatório de 256 bits + código de 6 dígitos.
- No banco ficam só os HASHES (sha256), nunca o token puro.
- Validade de 30 minutos, uso único.
- Pedir um novo invalida os anteriores.
- No máximo 3 pedidos por e-mail a cada hora e 5 tentativas
  erradas de código por pedido.
- A tela sempre mostra a mesma mensagem, exista ou não a conta
  (assim ninguém descobre quais e-mails estão cadastrados).
=========================================================
*/

const RECUP_VALIDADE_MIN = 30;
const RECUP_MAX_POR_HORA = 3;
const RECUP_MAX_TENTATIVAS = 5;

function recuperacaoPrepararTabela(mysqli $conexao): void
{
    $conexao->query("
        CREATE TABLE IF NOT EXISTS recuperacao_senha (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            codigo_hash CHAR(64) NOT NULL,
            tentativas TINYINT NOT NULL DEFAULT 0,
            expira_em DATETIME NOT NULL,
            usado_em DATETIME NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip VARCHAR(45) NULL,
            UNIQUE KEY uk_token (token_hash),
            INDEX idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Cria um pedido de recuperação.
 * @return array|null ['token'=>..., 'codigo'=>..., 'nome'=>..., 'email'=>...] ou null (sem conta / limite)
 */
function recuperacaoCriar(mysqli $conexao, string $email): ?array
{
    recuperacaoPrepararTabela($conexao);

    $st = $conexao->prepare("SELECT id, nome, email FROM usuarios WHERE email = ? LIMIT 1");
    $st->bind_param('s', $email);
    $st->execute();
    $usuario = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$usuario) return null;

    $uid = (int) $usuario['id'];

    $st = $conexao->prepare("SELECT COUNT(*) AS n FROM recuperacao_senha WHERE usuario_id = ? AND criado_em > (NOW() - INTERVAL 1 HOUR)");
    $st->bind_param('i', $uid);
    $st->execute();
    $n = (int) $st->get_result()->fetch_assoc()['n'];
    $st->close();
    if ($n >= RECUP_MAX_POR_HORA) return null;

    // invalida pedidos antigos ainda abertos
    $st = $conexao->prepare("UPDATE recuperacao_senha SET usado_em = NOW() WHERE usuario_id = ? AND usado_em IS NULL");
    $st->bind_param('i', $uid);
    $st->execute();
    $st->close();

    $token = bin2hex(random_bytes(32));
    $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $th = hash('sha256', $token);
    $ch = hash('sha256', $uid . ':' . $codigo);
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $min = RECUP_VALIDADE_MIN;

    $st = $conexao->prepare("
        INSERT INTO recuperacao_senha (usuario_id, token_hash, codigo_hash, expira_em, ip)
        VALUES (?, ?, ?, NOW() + INTERVAL $min MINUTE, ?)
    ");
    $st->bind_param('isss', $uid, $th, $ch, $ip);
    $st->execute();
    $st->close();

    return ['token' => $token, 'codigo' => $codigo, 'nome' => $usuario['nome'], 'email' => $usuario['email']];
}

/** Busca um pedido válido pelo token do link. */
function recuperacaoPorToken(mysqli $conexao, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    recuperacaoPrepararTabela($conexao);
    $th = hash('sha256', $token);
    $st = $conexao->prepare("
        SELECT r.id, r.usuario_id, u.email
        FROM recuperacao_senha r JOIN usuarios u ON u.id = r.usuario_id
        WHERE r.token_hash = ? AND r.usado_em IS NULL AND r.expira_em > NOW()
        LIMIT 1
    ");
    $st->bind_param('s', $th);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    return $r ?: null;
}

/**
 * Confere e-mail + código de 6 dígitos.
 * @return array{0: ?array, 1: string} [pedido, erro]
 */
function recuperacaoPorCodigo(mysqli $conexao, string $email, string $codigo): array
{
    recuperacaoPrepararTabela($conexao);
    $erroPadrao = 'Código inválido ou expirado.';
    if (!preg_match('/^\d{6}$/', $codigo)) return [null, $erroPadrao];

    $st = $conexao->prepare("
        SELECT r.id, r.usuario_id, r.codigo_hash, r.tentativas, u.email
        FROM recuperacao_senha r JOIN usuarios u ON u.id = r.usuario_id
        WHERE u.email = ? AND r.usado_em IS NULL AND r.expira_em > NOW()
        ORDER BY r.id DESC LIMIT 1
    ");
    $st->bind_param('s', $email);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$r) return [null, $erroPadrao];

    if ((int) $r['tentativas'] >= RECUP_MAX_TENTATIVAS) {
        return [null, 'Muitas tentativas. Peça um novo código.'];
    }

    if (!hash_equals($r['codigo_hash'], hash('sha256', $r['usuario_id'] . ':' . $codigo))) {
        $id = (int) $r['id'];
        $st = $conexao->prepare("UPDATE recuperacao_senha SET tentativas = tentativas + 1 WHERE id = ?");
        $st->bind_param('i', $id);
        $st->execute();
        $st->close();
        $resta = RECUP_MAX_TENTATIVAS - (int) $r['tentativas'] - 1;
        return [null, $resta > 0 ? "Código incorreto. Restam $resta tentativa(s)." : 'Muitas tentativas. Peça um novo código.'];
    }
    return [$r, ''];
}

/** Grava a nova senha e encerra o pedido (e qualquer outro aberto). */
function recuperacaoConcluir(mysqli $conexao, array $pedido, string $novaSenha): bool
{
    $uid = (int) $pedido['usuario_id'];
    $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
    $conexao->begin_transaction();
    try {
        $st = $conexao->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $st->bind_param('si', $hash, $uid);
        $st->execute();
        $st->close();
        $st = $conexao->prepare("UPDATE recuperacao_senha SET usado_em = NOW() WHERE usuario_id = ? AND usado_em IS NULL");
        $st->bind_param('i', $uid);
        $st->execute();
        $st->close();
        $conexao->commit();
        return true;
    } catch (Throwable $e) {
        $conexao->rollback();
        error_log('Recuperação: ' . $e->getMessage());
        return false;
    }
}

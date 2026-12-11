<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/_layout.php';

iniciarSessao();

$redirect = destinoSeguro(
    $_GET['redirect']
    ?? $_POST['redirect']
    ?? (rtrim((string)preg_replace('#/backend/auth/[^/]*$#', '', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/public/pages/home.php?logou=1')   // depois de criar a conta, continua no site (o atalho do dashboard fica à vista)
);

if (isset($_SESSION['usuario_id'])) {
    header('Location: ' . $redirect);
    exit;
}

$erro = '';
$etapaErro = 1;

$campos = ['nome', 'email', 'cidade', 'telefone', 'tipo_usuario', 'cep', 'endereco', 'numero', 'bairro', 'empresa', 'tipo_estabelecimento'];
$v = array_fill_keys($campos, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($campos as $c) {
        $v[$c] = trim((string) ($_POST[$c] ?? ''));
    }
    $senha = (string) ($_POST['senha'] ?? '');
    $confirmar = (string) ($_POST['confirmar'] ?? '');
    $telefoneNum = preg_replace('/\D/', '', $v['telefone']);
    $cepNum = preg_replace('/\D/', '', $v['cep']);

    if (!in_array($v['tipo_usuario'], ['residencial', 'comercial'], true)) {
        $erro = 'Escolha se o uso é residencial ou comercial.';
        $etapaErro = 1;

    } elseif (mb_strlen($v['nome']) < 3 || !preg_match('/\s/', $v['nome'])) {
        $erro = 'Digite seu nome completo.';
        $etapaErro = 2;

    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Digite um e-mail válido.';
        $etapaErro = 2;

    } elseif (strlen($telefoneNum) < 10 || strlen($telefoneNum) > 11) {
        $erro = 'Digite um telefone com DDD.';
        $etapaErro = 2;

    } elseif (($msg = validarSenhaNova($senha, $confirmar)) !== '') {
        $erro = $msg;
        $etapaErro = 2;

    } elseif (strlen($cepNum) !== 8 || $v['cidade'] === '' || $v['endereco'] === '' || $v['numero'] === '' || $v['bairro'] === '') {
        $erro = 'Preencha o endereço completo (CEP, cidade, rua, número e bairro).';
        $etapaErro = 3;

    } elseif ($v['tipo_usuario'] === 'comercial' && ($v['empresa'] === '' || $v['tipo_estabelecimento'] === '')) {
        $erro = 'Preencha o nome e o tipo do estabelecimento.';
        $etapaErro = 3;

    } elseif (empty($_POST['termos'])) {
        $erro = 'Para criar a conta, aceite os termos de uso.';
        $etapaErro = 3;

    } else {

        if ($v['tipo_usuario'] === 'residencial') {
            $v['empresa'] = '';
            $v['tipo_estabelecimento'] = '';
        }

        $stmt = $conexao->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $v['email']);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existe) {
            $erro = 'Este e-mail já tem cadastro. Faça login ou recupere a senha.';
            $etapaErro = 2;

        } else {

            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $cepFmt = substr($cepNum, 0, 5) . '-' . substr($cepNum, 5);

            $stmt = $conexao->prepare(
                "INSERT INTO usuarios (
                    nome, email, senha, cidade, telefone, tipo_usuario,
                    endereco, numero, bairro, cep, empresa, tipo_estabelecimento
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                'ssssssssssss',
                $v['nome'], $v['email'], $senhaHash, $v['cidade'], $v['telefone'], $v['tipo_usuario'],
                $v['endereco'], $v['numero'], $v['bairro'], $cepFmt, $v['empresa'], $v['tipo_estabelecimento']
            );

            if ($stmt->execute()) {
                $novoUsuarioId = $conexao->insert_id;
                $stmt->close();

                session_regenerate_id(true);

                $_SESSION['usuario_id'] = $novoUsuarioId;
                $_SESSION['usuario_nome'] = $v['nome'];
                $_SESSION['usuario_email'] = $v['email'];
                $_SESSION['usuario_cidade'] = $v['cidade'];
                $_SESSION['usuario_telefone'] = $v['telefone'];
                $_SESSION['usuario_tipo'] = $v['tipo_usuario'];
                $_SESSION['usuario_endereco'] = $v['endereco'];
                $_SESSION['usuario_numero'] = $v['numero'];
                $_SESSION['usuario_bairro'] = $v['bairro'];
                $_SESSION['usuario_cep'] = $cepFmt;
                $_SESSION['usuario_empresa'] = $v['empresa'];
                $_SESSION['usuario_tipo_estabelecimento'] = $v['tipo_estabelecimento'];

                header('Location: ' . $redirect);
                exit;
            }

            $stmt->close();
            $erro = 'Não foi possível realizar o cadastro. Tente novamente.';
        }
    }
}

$etapaInicial = $erro !== '' ? $etapaErro : 1;

authTopo(
    'Criar conta',
    'Nova conta',
    'CRIE SUA',
    'CONTA GRAPE.',
    'Uma conta para tudo: monitorar a água com o AquaFlow, receber alertas de vazamento, controlar a válvula e conversar com o Nex.'
);
?>
    <h2>CRIAR CONTA</h2>
    <p class="au-sub">Leva menos de um minuto, em 3 passos.</p>

    <div class="au-passos" id="passos">
        <div class="au-passo"><b></b><small>1 · USO</small></div>
        <div class="au-passo"><b></b><small>2 · VOCÊ</small></div>
        <div class="au-passo"><b></b><small>3 · ENDEREÇO</small></div>
    </div>

    <?php if ($erro !== ''): ?>
        <div class="au-alerta erro" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($erro) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="" id="formCadastro" data-trava novalidate>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

        <!-- PASSO 1 -->
        <section class="au-etapa" data-etapa="1">
            <p class="au-sub" style="margin-top:0">Onde o AquaFlow vai ser usado?</p>
            <div class="au-tipos">
                <label class="au-tipo">
                    <input type="radio" name="tipo_usuario" value="residencial" <?= $v['tipo_usuario'] === 'residencial' ? 'checked' : '' ?>>
                    <span><i class="bi bi-house-door-fill"></i><strong>Residencial</strong><em>Casa ou apartamento</em></span>
                </label>
                <label class="au-tipo">
                    <input type="radio" name="tipo_usuario" value="comercial" <?= $v['tipo_usuario'] === 'comercial' ? 'checked' : '' ?>>
                    <span><i class="bi bi-building-fill"></i><strong>Comercial</strong><em>Empresa, escola, indústria</em></span>
                </label>
            </div>
            <div class="au-navega"><button type="button" class="au-botao" data-proximo>CONTINUAR</button></div>
        </section>

        <!-- PASSO 2 -->
        <section class="au-etapa" data-etapa="2">
            <div class="au-campo">
                <label for="nome">Nome completo</label>
                <div class="au-input"><i class="bi bi-person"></i>
                    <input id="nome" name="nome" autocomplete="name" placeholder="Seu nome e sobrenome" value="<?= e($v['nome']) ?>" required minlength="3"></div>
            </div>
            <div class="au-linha">
                <div class="au-campo">
                    <label for="email">E-mail</label>
                    <div class="au-input"><i class="bi bi-envelope"></i>
                        <input id="email" name="email" type="email" autocomplete="email" placeholder="seu@email.com" value="<?= e($v['email']) ?>" required></div>
                </div>
                <div class="au-campo">
                    <label for="telefone">Celular</label>
                    <div class="au-input"><i class="bi bi-phone"></i>
                        <input id="telefone" name="telefone" type="tel" autocomplete="tel" placeholder="(11) 90000-0000" value="<?= e($v['telefone']) ?>" required></div>
                </div>
            </div>
            <?php campoSenha('senha', 'senha', 'Senha', 'Mínimo de 8 caracteres', 'new-password', true); ?>
            <?php campoSenha('confirmar', 'confirmar', 'Confirmar senha', 'Digite a senha de novo', 'new-password'); ?>
            <div class="au-navega">
                <button type="button" class="au-botao sec" data-voltar>VOLTAR</button>
                <button type="button" class="au-botao" data-proximo>CONTINUAR</button>
            </div>
        </section>

        <!-- PASSO 3 -->
        <section class="au-etapa" data-etapa="3">
            <div class="au-comercial" id="blocoComercial" hidden>
                <div class="au-linha">
                    <div class="au-campo">
                        <label for="empresa">Nome do estabelecimento</label>
                        <div class="au-input"><i class="bi bi-briefcase"></i>
                            <input id="empresa" name="empresa" autocomplete="organization" placeholder="Ex.: Padaria Central" value="<?= e($v['empresa']) ?>"></div>
                    </div>
                    <div class="au-campo">
                        <label for="tipo_estabelecimento">Tipo</label>
                        <div class="au-input"><i class="bi bi-diagram-3"></i>
                            <select id="tipo_estabelecimento" name="tipo_estabelecimento">
                                <option value="">Selecione</option>
                                <?php foreach (['Empresa' => 'Empresa', 'Industria' => 'Indústria', 'Escola' => 'Escola', 'Fazenda' => 'Fazenda', 'Comercio' => 'Comércio', 'Outro' => 'Outro'] as $val => $rot): ?>
                                    <option value="<?= e($val) ?>" <?= $v['tipo_estabelecimento'] === $val ? 'selected' : '' ?>><?= e($rot) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                    </div>
                </div>
            </div>
            <div class="au-linha">
                <div class="au-campo">
                    <label for="cep">CEP</label>
                    <div class="au-input"><i class="bi bi-mailbox"></i>
                        <input id="cep" name="cep" inputmode="numeric" autocomplete="postal-code" placeholder="00000-000" value="<?= e($v['cep']) ?>" required></div>
                    <div class="au-dica" id="cepDica">O endereço é preenchido sozinho.</div>
                </div>
                <div class="au-campo">
                    <label for="cidade">Cidade</label>
                    <div class="au-input"><i class="bi bi-geo-alt"></i>
                        <input id="cidade" name="cidade" autocomplete="address-level2" placeholder="Cidade - UF" value="<?= e($v['cidade']) ?>" required></div>
                </div>
            </div>
            <div class="au-linha l3">
                <div class="au-campo">
                    <label for="endereco">Rua</label>
                    <div class="au-input"><i class="bi bi-signpost"></i>
                        <input id="endereco" name="endereco" autocomplete="address-line1" placeholder="Rua, avenida..." value="<?= e($v['endereco']) ?>" required></div>
                </div>
                <div class="au-campo">
                    <label for="numero">Número</label>
                    <div class="au-input"><i class="bi bi-123"></i>
                        <input id="numero" name="numero" placeholder="Nº" value="<?= e($v['numero']) ?>" required></div>
                </div>
            </div>
            <div class="au-campo">
                <label for="bairro">Bairro</label>
                <div class="au-input"><i class="bi bi-map"></i>
                    <input id="bairro" name="bairro" placeholder="Bairro" value="<?= e($v['bairro']) ?>" required></div>
            </div>
            <label class="au-check" style="margin:6px 0 18px;">
                <input type="checkbox" name="termos" value="1" <?= !empty($_POST['termos']) ? 'checked' : '' ?>>
                Concordo com o uso dos meus dados para o funcionamento do AquaFlow (LGPD).
            </label>
            <div class="au-navega">
                <button type="button" class="au-botao sec" data-voltar>VOLTAR</button>
                <button type="submit" class="au-botao">CRIAR MINHA CONTA</button>
            </div>
        </section>
    </form>

    <div class="au-rodape-card">
        Já tem conta? <a class="au-link" href="/grapedev/backend/auth/login.php?redirect=<?= urlencode($redirect) ?>">Entrar</a>
    </div>
<?php
$etapaJs = (int) $etapaInicial;
authRodape(<<<JS
<script>
(function () {
    var etapa = {$etapaJs};
    var form = document.getElementById("formCadastro");
    var secoes = form.querySelectorAll(".au-etapa");
    var passos = document.querySelectorAll(".au-passo");
    var comercial = document.getElementById("blocoComercial");

    function tipo() { var r = form.querySelector('input[name=tipo_usuario]:checked'); return r ? r.value : ""; }
    function mostrar(n) {
        etapa = n;
        secoes.forEach(function (s) { s.classList.toggle("ativa", Number(s.dataset.etapa) === n); });
        passos.forEach(function (p, i) { p.classList.toggle("feito", i + 1 < n); p.classList.toggle("atual", i + 1 === n); });
        comercial.hidden = tipo() !== "comercial";
        var primeiro = form.querySelector('.au-etapa.ativa input:not([type=radio]):not([type=hidden]), .au-etapa.ativa input[type=radio]');
        if (primeiro && n > 1) primeiro.focus();
    }
    function erro(campo, msg) {
        var w = campo.closest(".au-input");
        if (w) w.classList.add("invalido");
        campo.focus();
        alertar(msg);
        return false;
    }
    function alertar(msg) {
        var a = document.getElementById("alertaJs");
        if (!a) {
            a = document.createElement("div");
            a.id = "alertaJs";
            a.className = "au-alerta erro";
            a.setAttribute("role", "alert");
            document.getElementById("passos").after(a);
        }
        a.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i><span></span>';
        a.querySelector("span").textContent = msg;
    }
    function limpar() { var a = document.getElementById("alertaJs"); if (a) a.remove(); form.querySelectorAll(".invalido").forEach(function (x) { x.classList.remove("invalido"); }); }
    function valida(n) {
        limpar();
        var f = function (id) { return document.getElementById(id); };
        if (n === 1 && !tipo()) { alertar("Escolha residencial ou comercial."); return false; }
        if (n === 2) {
            if (!/\S+\s+\S+/.test(f("nome").value.trim())) return erro(f("nome"), "Digite seu nome completo.");
            if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(f("email").value.trim())) return erro(f("email"), "Digite um e-mail válido.");
            var tel = f("telefone").value.replace(/\D/g, "");
            if (tel.length < 10 || tel.length > 11) return erro(f("telefone"), "Digite o celular com DDD.");
            var s = f("senha").value;
            if (s.length < 8 || !/[A-Za-z]/.test(s) || !/\d/.test(s)) return erro(f("senha"), "A senha precisa de 8 caracteres, com letras e números.");
            if (s !== f("confirmar").value) return erro(f("confirmar"), "As senhas não conferem.");
        }
        if (n === 3) {
            if (tipo() === "comercial") {
                if (!f("empresa").value.trim()) return erro(f("empresa"), "Digite o nome do estabelecimento.");
                if (!f("tipo_estabelecimento").value) return erro(f("tipo_estabelecimento"), "Escolha o tipo do estabelecimento.");
            }
            if (f("cep").value.replace(/\D/g, "").length !== 8) return erro(f("cep"), "Digite um CEP com 8 números.");
            var ids = ["cidade", "endereco", "numero", "bairro"];
            for (var i = 0; i < ids.length; i++) if (!f(ids[i]).value.trim()) return erro(f(ids[i]), "Preencha o endereço completo.");
            if (!form.querySelector("input[name=termos]").checked) { alertar("Para criar a conta, aceite os termos."); return false; }
        }
        return true;
    }

    form.addEventListener("click", function (e) {
        if (e.target.closest("[data-proximo]")) { if (valida(etapa)) mostrar(etapa + 1); }
        if (e.target.closest("[data-voltar]")) { limpar(); mostrar(etapa - 1); }
    });
    form.querySelectorAll("input[name=tipo_usuario]").forEach(function (r) {
        r.addEventListener("change", function () { comercial.hidden = tipo() !== "comercial"; setTimeout(function () { if (etapa === 1) mostrar(2); }, 220); });
    });
    form.addEventListener("keydown", function (e) {
        if (e.key === "Enter" && etapa < 3 && e.target.tagName === "INPUT") { e.preventDefault(); if (valida(etapa)) mostrar(etapa + 1); }
    });
    form.addEventListener("submit", function (e) {
        for (var n = 1; n <= 3; n++) { if (!valida(n)) { e.preventDefault(); mostrar(n); valida(n); setTimeout(function () { var b = form.querySelector("button[type=submit]"); if (b) b.disabled = false; }, 10); return; } }
    });
    form.addEventListener("input", function (e) { var w = e.target.closest(".au-input"); if (w) w.classList.remove("invalido"); });

    // máscaras
    var tel = document.getElementById("telefone");
    tel.addEventListener("input", function () {
        var d = tel.value.replace(/\D/g, "").slice(0, 11);
        tel.value = d.length > 10 ? d.replace(/(\d{2})(\d{5})(\d{0,4})/, "($1) $2-$3")
            : d.length > 6 ? d.replace(/(\d{2})(\d{4})(\d{0,4})/, "($1) $2-$3")
            : d.length > 2 ? d.replace(/(\d{2})(\d+)/, "($1) $2") : d;
    });
    var cep = document.getElementById("cep"), dica = document.getElementById("cepDica");
    cep.addEventListener("input", function () {
        var d = cep.value.replace(/\D/g, "").slice(0, 8);
        cep.value = d.length > 5 ? d.slice(0, 5) + "-" + d.slice(5) : d;
        if (d.length === 8) buscarCep(d);
    });
    function buscarCep(d) {
        dica.textContent = "Buscando endereço...";
        dica.className = "au-dica";
        fetch("https://viacep.com.br/ws/" + d + "/json/")
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.erro) { dica.textContent = "CEP não encontrado. Preencha à mão."; dica.className = "au-dica erro"; return; }
                document.getElementById("cidade").value = j.localidade + " - " + j.uf;
                if (j.logradouro) document.getElementById("endereco").value = j.logradouro;
                if (j.bairro) document.getElementById("bairro").value = j.bairro;
                dica.textContent = "✓ Endereço encontrado";
                document.getElementById(j.logradouro ? "numero" : "endereco").focus();
            })
            .catch(function () { dica.textContent = "Sem conexão com o serviço de CEP. Preencha à mão."; });
    }

    mostrar(etapa);
})();
</script>
JS);

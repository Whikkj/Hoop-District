<?php
/**
 * auth/cadastro.php — Cadastro de aluno (com responsável legal para menores de 18).
 * Toda validação é feita aqui no servidor; o JavaScript é só conforto de uso.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($u = usuario_logado()) {
    redirecionar(pagina_inicial_perfil($u['perfil']));
}

$titulo = 'Cadastro';
$paginaAtual = 'cadastro';
$bodyClass = 'pagina-auth';
$next = caminho_seguro($_GET['next'] ?? ($_POST['next'] ?? ''));
$erros = [];
$d = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nome', 'data_nascimento', 'email', 'telefone', 'resp_nome', 'resp_parentesco', 'resp_telefone', 'resp_email'] as $c) {
        $d[$c] = trim((string)($_POST[$c] ?? ''));
    }
    $senha = (string)($_POST['senha'] ?? '');
    $confirma = (string)($_POST['senha_confirmacao'] ?? '');
    $aceite = isset($_POST['aceite_termos']);
    $consResp = isset($_POST['consentimento_responsavel']);

    // ----- Validações -----
    if (mb_strlen($d['nome']) < 3 || mb_strlen($d['nome']) > 120) { $erros[] = 'Informe o nome completo.'; }

    $idade = 0;
    $dt = DateTime::createFromFormat('Y-m-d', $d['data_nascimento']);
    if (!$dt || $dt->format('Y-m-d') !== $d['data_nascimento'] || $dt > new DateTime('today')) {
        $erros[] = 'Informe uma data de nascimento válida.';
    } else {
        $idade = idade_em_anos($d['data_nascimento']);
        if ($idade < 4 || $idade > 100) { $erros[] = 'A idade informada está fora do permitido (de 4 a 100 anos).'; }
    }

    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) { $erros[] = 'Informe um e-mail válido.'; }
    $tel = somente_digitos($d['telefone']);
    if (strlen($tel) < 10 || strlen($tel) > 11) { $erros[] = 'Informe um telefone com DDD.'; }

    if ($e = validar_senha($senha)) { $erros[] = $e; }
    if ($senha !== $confirma) { $erros[] = 'A confirmação de senha não confere.'; }
    if (!$aceite) { $erros[] = 'É necessário aceitar os termos de uso e o tratamento de dados.'; }

    $menor = ($idade > 0 && $idade < 18);
    if ($menor) {
        if (mb_strlen($d['resp_nome']) < 3 || mb_strlen($d['resp_nome']) > 120) { $erros[] = 'Informe o nome do responsável legal.'; }
        if ($d['resp_parentesco'] === '' || mb_strlen($d['resp_parentesco']) > 40) { $erros[] = 'Informe o parentesco do responsável.'; }
        $telResp = somente_digitos($d['resp_telefone']);
        if (strlen($telResp) < 10 || strlen($telResp) > 11) { $erros[] = 'Informe o telefone do responsável com DDD.'; }
        if (!filter_var($d['resp_email'], FILTER_VALIDATE_EMAIL)) { $erros[] = 'Informe um e-mail válido para o responsável.'; }
        if (!$consResp) { $erros[] = 'O responsável legal precisa consentir com a matrícula do menor.'; }
    }

    // E-mail já cadastrado?
    if (!$erros) {
        $st = db()->prepare('SELECT 1 FROM usuarios WHERE email = ?');
        $st->execute([mb_strtolower($d['email'])]);
        if ($st->fetch()) { $erros[] = 'Este e-mail já está cadastrado. Tente entrar na sua conta.'; }
    }

    // ----- Gravação (transação: usuário + aluno + responsável juntos) -----
    if (!$erros) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $email = mb_strtolower($d['email']);

            $pdo->prepare('INSERT INTO usuarios (email, senha_hash, perfil) VALUES (?, ?, "aluno")')
                ->execute([$email, password_hash($senha, PASSWORD_DEFAULT)]);
            $usuarioId = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO alunos (usuario_id, nome, data_nascimento, telefone, aceite_termos_em) VALUES (?, ?, ?, ?, NOW())')
                ->execute([$usuarioId, $d['nome'], $d['data_nascimento'], $tel]);
            $alunoId = (int)$pdo->lastInsertId();

            if ($menor) {
                $pdo->prepare('INSERT INTO responsaveis (aluno_id, nome, parentesco, telefone, email, consentimento, consentimento_em) VALUES (?, ?, ?, ?, ?, 1, NOW())')
                    ->execute([$alunoId, $d['resp_nome'], $d['resp_parentesco'], $telResp, mb_strtolower($d['resp_email'])]);
            }
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erros[] = ($ex->getCode() === '23000')
                ? 'Este e-mail já está cadastrado.'
                : 'Não foi possível concluir o cadastro. Tente novamente.' . (APP_DEBUG ? ' (' . $ex->getMessage() . ')' : '');
        }

        if (!$erros) {
            login_usuario(['id' => $usuarioId, 'perfil' => 'aluno', 'email' => $email], $d['nome']);
            flash('sucesso', 'Cadastro concluído! Bem-vindo à Hoop District.');
            redirecionar($next !== '' ? $next : 'aluno/dashboard.php');
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth larga">
  <span class="sobretitulo">Matrícula</span>
  <h1>Crie sua conta</h1>
  <form class="painel-form" method="post" action="<?= e(url('auth/cadastro.php')) ?>" novalidate>
    <?php if ($erros): ?>
      <div class="alerta erro" role="alert"><strong>Confira os dados:</strong><ul><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <div class="form-grade">
      <div class="campo largo"><label for="nome">Nome completo do aluno</label><input type="text" id="nome" name="nome" maxlength="120" required autocomplete="name" value="<?= old($d, 'nome') ?>"></div>
      <div class="campo"><label for="data_nascimento">Data de nascimento</label><input type="date" id="data_nascimento" name="data_nascimento" required value="<?= old($d, 'data_nascimento') ?>"></div>
      <div class="campo"><label for="telefone">Telefone (com DDD)</label><input type="tel" id="telefone" name="telefone" data-mascara="telefone" required autocomplete="tel" value="<?= old($d, 'telefone') ?>"></div>
      <div class="campo largo"><label for="email">E-mail</label><input type="email" id="email" name="email" maxlength="150" required autocomplete="email" value="<?= old($d, 'email') ?>"></div>
      <div class="campo"><label for="senha">Senha</label><input type="password" id="senha" name="senha" required autocomplete="new-password"><small>Mínimo de 8 caracteres, com letras e números.</small></div>
      <div class="campo"><label for="senha_confirmacao">Confirmar senha</label><input type="password" id="senha_confirmacao" name="senha_confirmacao" required autocomplete="new-password"></div>
    </div>

    <fieldset class="grupo" data-responsavel>
      <legend>Responsável legal (obrigatório para menores de 18 anos)</legend>
      <div class="form-grade">
        <div class="campo"><label for="resp_nome">Nome do responsável</label><input type="text" id="resp_nome" name="resp_nome" maxlength="120" value="<?= old($d, 'resp_nome') ?>"></div>
        <div class="campo"><label for="resp_parentesco">Parentesco</label><input type="text" id="resp_parentesco" name="resp_parentesco" maxlength="40" placeholder="Mãe, pai, tutor..." value="<?= old($d, 'resp_parentesco') ?>"></div>
        <div class="campo"><label for="resp_telefone">Telefone do responsável</label><input type="tel" id="resp_telefone" name="resp_telefone" data-mascara="telefone" value="<?= old($d, 'resp_telefone') ?>"></div>
        <div class="campo"><label for="resp_email">E-mail do responsável</label><input type="email" id="resp_email" name="resp_email" maxlength="150" value="<?= old($d, 'resp_email') ?>"></div>
        <label class="campo-check campo largo"><input type="checkbox" name="consentimento_responsavel" value="1"<?= isset($_POST['consentimento_responsavel']) ? ' checked' : '' ?>> <span>Declaro ser o responsável legal e <strong>consinto</strong> com a matrícula e o tratamento dos dados do menor.</span></label>
      </div>
    </fieldset>

    <label class="campo-check" style="margin:20px 0">
      <input type="checkbox" name="aceite_termos" value="1"<?= isset($_POST['aceite_termos']) ? ' checked' : '' ?>>
      <span>Aceito os termos de uso e o tratamento dos meus dados pessoais para fins de matrícula e acompanhamento nas aulas. Coletamos apenas o necessário.</span>
    </label>

    <button class="btn btn-vermelho btn-bloco" type="submit">Criar conta</button>
    <div class="links-auth"><span>Já tem conta? <a href="<?= e(url('auth/login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Entrar</a></span></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

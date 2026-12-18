<?php
/** aluno/perfil.php — Ver e editar dados pessoais, dados do responsável e trocar a senha. */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$alunoId = (int)$aluno['id'];
$pdo = db();

$stR = $pdo->prepare('SELECT * FROM responsaveis WHERE aluno_id = ?');
$stR->execute([$alunoId]);
$resp = $stR->fetch() ?: null;

$erros = [];
$acao = $_POST['acao'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if ($acao === 'dados') {
        $nome = trim((string)($_POST['nome'] ?? ''));
        $tel = somente_digitos((string)($_POST['telefone'] ?? ''));
        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) { $erros[] = 'Informe o nome completo.'; }
        if (strlen($tel) < 10 || strlen($tel) > 11) { $erros[] = 'Informe um telefone com DDD.'; }

        $rn = $rp = $rt = $re = '';
        if ($resp) {
            $rn = trim((string)($_POST['resp_nome'] ?? ''));
            $rp = trim((string)($_POST['resp_parentesco'] ?? ''));
            $rt = somente_digitos((string)($_POST['resp_telefone'] ?? ''));
            $re = mb_strtolower(trim((string)($_POST['resp_email'] ?? '')));
            if (mb_strlen($rn) < 3 || $rp === '' || mb_strlen($rp) > 40) { $erros[] = 'Preencha nome e parentesco do responsável.'; }
            if (strlen($rt) < 10 || strlen($rt) > 11) { $erros[] = 'Telefone do responsável inválido.'; }
            if (!filter_var($re, FILTER_VALIDATE_EMAIL)) { $erros[] = 'E-mail do responsável inválido.'; }
        }
        if (!$erros) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE alunos SET nome = ?, telefone = ? WHERE id = ?')->execute([$nome, $tel, $alunoId]);
            if ($resp) {
                $pdo->prepare('UPDATE responsaveis SET nome = ?, parentesco = ?, telefone = ?, email = ? WHERE aluno_id = ?')->execute([$rn, $rp, $rt, $re, $alunoId]);
            }
            $pdo->commit();
            $_SESSION['usuario']['nome'] = $nome;
            flash('sucesso', 'Dados atualizados.');
            redirecionar('aluno/perfil.php');
        }
        $aluno['nome'] = $nome; $aluno['telefone'] = $tel;
    }

    if ($acao === 'senha') {
        $atual = (string)($_POST['senha_atual'] ?? '');
        $nova = (string)($_POST['senha_nova'] ?? '');
        $st = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
        $st->execute([$_SESSION['usuario']['id']]);
        if (!password_verify($atual, (string)$st->fetchColumn())) { $erros[] = 'A senha atual está incorreta.'; }
        if ($e = validar_senha($nova)) { $erros[] = $e; }
        if ($nova !== (string)($_POST['senha_confirmacao'] ?? '')) { $erros[] = 'A confirmação da nova senha não confere.'; }
        if (!$erros) {
            $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($nova, PASSWORD_DEFAULT), $_SESSION['usuario']['id']]);
            flash('sucesso', 'Senha alterada com sucesso.');
            redirecionar('aluno/perfil.php');
        }
    }
}

$titulo = 'Meu perfil';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('perfil');
?>
<section class="container cabecalho-pagina"><span class="sobretitulo">Área do aluno</span><h1>Meu perfil</h1></section>
<section class="container" style="padding-bottom:60px">
  <?php if ($erros): ?><div class="alerta erro" role="alert"><ul><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <form class="painel-form" method="post" action="<?= e(url('aluno/perfil.php')) ?>" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="dados">
    <h3>Dados pessoais</h3>
    <div class="form-grade">
      <div class="campo largo"><label for="nome">Nome completo</label><input type="text" id="nome" name="nome" maxlength="120" value="<?= e($aluno['nome']) ?>" required></div>
      <div class="campo"><label for="nasc">Data de nascimento</label><input type="text" id="nasc" value="<?= e(data_br($aluno['data_nascimento'])) ?>" disabled><small>Para corrigir, fale com a administração.</small></div>
      <div class="campo"><label for="telefone">Telefone</label><input type="tel" id="telefone" name="telefone" data-mascara="telefone" value="<?= e($aluno['telefone']) ?>" required></div>
      <div class="campo largo"><label for="email">E-mail (login)</label><input type="email" id="email" value="<?= e($_SESSION['usuario']['email']) ?>" disabled></div>
    </div>
    <?php if ($resp): ?>
      <fieldset class="grupo"><legend>Responsável legal</legend>
        <div class="form-grade">
          <div class="campo"><label for="resp_nome">Nome</label><input type="text" id="resp_nome" name="resp_nome" maxlength="120" value="<?= e($_POST['resp_nome'] ?? $resp['nome']) ?>"></div>
          <div class="campo"><label for="resp_parentesco">Parentesco</label><input type="text" id="resp_parentesco" name="resp_parentesco" maxlength="40" value="<?= e($_POST['resp_parentesco'] ?? $resp['parentesco']) ?>"></div>
          <div class="campo"><label for="resp_telefone">Telefone</label><input type="tel" id="resp_telefone" name="resp_telefone" data-mascara="telefone" value="<?= e($_POST['resp_telefone'] ?? $resp['telefone']) ?>"></div>
          <div class="campo"><label for="resp_email">E-mail</label><input type="email" id="resp_email" name="resp_email" maxlength="150" value="<?= e($_POST['resp_email'] ?? $resp['email']) ?>"></div>
        </div>
      </fieldset>
    <?php endif; ?>
    <p style="margin-top:20px"><button class="btn btn-vermelho" type="submit">Salvar dados</button></p>
  </form>

  <form class="painel-form" method="post" action="<?= e(url('aluno/perfil.php')) ?>" style="margin-top:24px" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="senha">
    <h3>Alterar senha</h3>
    <div class="form-grade">
      <div class="campo largo"><label for="senha_atual">Senha atual</label><input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required></div>
      <div class="campo"><label for="senha_nova">Nova senha</label><input type="password" id="senha_nova" name="senha_nova" autocomplete="new-password" required></div>
      <div class="campo"><label for="senha_confirmacao">Confirmar nova senha</label><input type="password" id="senha_confirmacao" name="senha_confirmacao" autocomplete="new-password" required></div>
    </div>
    <p style="margin-top:20px"><button class="btn btn-azul" type="submit">Alterar senha</button></p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

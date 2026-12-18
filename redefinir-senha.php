<?php
/** auth/redefinir-senha.php — Define nova senha a partir do token de recuperação. */
require_once __DIR__ . '/../includes/bootstrap.php';

$titulo = 'Redefinir senha';
$bodyClass = 'pagina-auth';
$token = (string)($_GET['token'] ?? ($_POST['token'] ?? ''));
$erros = [];

// Busca o token (comparando o hash) ainda válido e não usado
$registro = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = db()->prepare('SELECT * FROM recuperacao_senha WHERE token_hash = ? AND usado = 0 AND expira_em > NOW()');
    $st->execute([hash('sha256', $token)]);
    $registro = $st->fetch();
}

if ($registro && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $senha = (string)($_POST['senha'] ?? '');
    if ($e = validar_senha($senha)) { $erros[] = $e; }
    if ($senha !== (string)($_POST['senha_confirmacao'] ?? '')) { $erros[] = 'A confirmação de senha não confere.'; }

    if (!$erros) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $registro['usuario_id']]);
        $pdo->prepare('UPDATE recuperacao_senha SET usado = 1 WHERE id = ?')->execute([$registro['id']]);
        $pdo->commit();
        flash('sucesso', 'Senha alterada com sucesso. Entre com a nova senha.');
        redirecionar('auth/login.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Acesso</span>
  <h1>Nova senha</h1>
  <div class="painel-form">
  <?php if (!$registro): ?>
    <div class="alerta erro">Link inválido ou expirado. Peça uma nova recuperação de senha.</div>
    <a class="btn btn-vermelho" href="<?= e(url('auth/recuperar-senha.php')) ?>">Pedir novo link</a>
  <?php else: ?>
    <?php if ($erros): ?><div class="alerta erro"><ul><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= e(url('auth/redefinir-senha.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="form-grade">
        <div class="campo largo"><label for="senha">Nova senha</label><input type="password" id="senha" name="senha" required autocomplete="new-password"><small>Mínimo de 8 caracteres, com letras e números.</small></div>
        <div class="campo largo"><label for="senha_confirmacao">Confirmar nova senha</label><input type="password" id="senha_confirmacao" name="senha_confirmacao" required autocomplete="new-password"></div>
        <div class="campo largo"><button class="btn btn-vermelho btn-bloco" type="submit">Salvar nova senha</button></div>
      </div>
    </form>
  <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

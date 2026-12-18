<?php
/**
 * auth/recuperar-senha.php — Pedido de recuperação de senha.
 * SIMULAÇÃO LOCAL: não há envio de e-mail; o link é exibido na tela quando
 * RECUPERACAO_SIMULADA = true (config/config.php). A estrutura (token com hash
 * e validade de 1 hora) já está pronta para ligar um envio de e-mail depois.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$titulo = 'Recuperar senha';
$bodyClass = 'pagina-auth';
$linkSimulado = '';
$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $enviado = true; // resposta SEMPRE igual, para não revelar quais e-mails existem

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $st = db()->prepare('SELECT id FROM usuarios WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        if ($usuarioId = $st->fetchColumn()) {
            $token = bin2hex(random_bytes(32));
            db()->prepare('UPDATE recuperacao_senha SET usado = 1 WHERE usuario_id = ?')->execute([$usuarioId]);
            db()->prepare('INSERT INTO recuperacao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$usuarioId, hash('sha256', $token)]);

            if (RECUPERACAO_SIMULADA) {
                $linkSimulado = url('auth/redefinir-senha.php?token=' . $token);
            }
            // FUTURO: enviar e-mail com o link acima (mail()/PHPMailer).
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Acesso</span>
  <h1>Recuperar senha</h1>
  <div class="painel-form">
    <?php if ($enviado): ?>
      <div class="alerta sucesso">Se o e-mail estiver cadastrado, enviaremos as instruções para redefinir a senha.</div>
      <?php if ($linkSimulado): ?>
        <div class="alerta info"><strong>Modo local (simulação):</strong> como o envio de e-mail não está configurado, use este link:<br>
          <a href="<?= e($linkSimulado) ?>">Redefinir minha senha</a></div>
      <?php endif; ?>
    <?php endif; ?>
    <form method="post" action="<?= e(url('auth/recuperar-senha.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="form-grade">
        <div class="campo largo"><label for="email">E-mail da sua conta</label><input type="email" id="email" name="email" required></div>
        <div class="campo largo"><button class="btn btn-vermelho btn-bloco" type="submit">Enviar instruções</button></div>
      </div>
    </form>
    <div class="links-auth"><a href="<?= e(url('auth/login.php')) ?>">Voltar ao login</a></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/** contato.php — Dados de contato (editáveis) e formulário que grava no banco. */
require_once __DIR__ . '/includes/bootstrap.php';

$titulo = 'Contato';
$paginaAtual = 'contato';
$erros = [];
$dados = ['nome' => '', 'email' => '', 'mensagem' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $dados['nome'] = trim((string)($_POST['nome'] ?? ''));
    $dados['email'] = trim((string)($_POST['email'] ?? ''));
    $dados['mensagem'] = trim((string)($_POST['mensagem'] ?? ''));

    if (mb_strlen($dados['nome']) < 2 || mb_strlen($dados['nome']) > 120) { $erros[] = 'Informe seu nome.'; }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($dados['email']) > 150) { $erros[] = 'Informe um e-mail válido.'; }
    if (mb_strlen($dados['mensagem']) < 5 || mb_strlen($dados['mensagem']) > 2000) { $erros[] = 'Escreva uma mensagem (até 2000 caracteres).'; }

    if (!$erros) {
        $st = db()->prepare('INSERT INTO mensagens_contato (nome, email, mensagem) VALUES (?, ?, ?)');
        $st->execute([$dados['nome'], $dados['email'], $dados['mensagem']]);
        flash('sucesso', 'Mensagem enviada! Responderemos em breve.');
        redirecionar('contato.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Contato</span>
      <h1>Fale com a gente</h1>
      <p class="lead">Dados provisórios de demonstração, editáveis pela administração.</p>
    </div>
    <div class="grade-contato">
      <ul class="lista-contato">
        <li><strong>WhatsApp</strong><a href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">Chamar no WhatsApp</a></li>
        <li><strong>Instagram</strong><a href="<?= e(link_instagram()) ?>" target="_blank" rel="noopener">@<?= e(ltrim(config_get('contato_instagram'), '@')) ?></a></li>
        <li><strong>Endereço</strong><?= e(config_get('contato_endereco')) ?></li>
        <li><strong>E-mail</strong><a href="mailto:<?= e(config_get('contato_email')) ?>"><?= e(config_get('contato_email')) ?></a></li>
      </ul>

      <form class="painel-form" method="post" action="<?= e(url('contato.php')) ?>" novalidate>
        <h3>Envie uma mensagem</h3>
        <?php if ($erros): ?>
          <div class="alerta erro"><ul><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?= csrf_field() ?>
        <div class="form-grade">
          <div class="campo"><label for="nome">Nome</label><input type="text" id="nome" name="nome" maxlength="120" required value="<?= old($dados, 'nome') ?>"></div>
          <div class="campo"><label for="email">E-mail</label><input type="email" id="email" name="email" maxlength="150" required value="<?= old($dados, 'email') ?>"></div>
          <div class="campo largo"><label for="mensagem">Mensagem</label><textarea id="mensagem" name="mensagem" rows="5" maxlength="2000" required><?= old($dados, 'mensagem') ?></textarea></div>
          <div class="campo largo"><button class="btn btn-vermelho" type="submit">Enviar mensagem</button></div>
        </div>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

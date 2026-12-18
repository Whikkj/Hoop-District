<?php
/** auth/login.php — Login por e-mail e senha (password_verify + sessão). */
require_once __DIR__ . '/../includes/bootstrap.php';

if ($u = usuario_logado()) {
    redirecionar(pagina_inicial_perfil($u['perfil']));
}

$titulo = 'Login';
$paginaAtual = 'login';
$bodyClass = 'pagina-auth';
$next = caminho_seguro($_GET['next'] ?? ($_POST['next'] ?? ''));
$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $senha = (string)($_POST['senha'] ?? '');

    // Limite simples de tentativas: 5 erros => espera de 60 segundos
    $bloqueadoAte = $_SESSION['login_bloqueio_ate'] ?? 0;
    if ($bloqueadoAte > time()) {
        $erro = 'Muitas tentativas. Aguarde ' . ($bloqueadoAte - time()) . ' segundos e tente de novo.';
    } else {
        $st = db()->prepare('SELECT * FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        $usuario = $st->fetch();

        // Compara sempre com algum hash, para não revelar se o e-mail existe pelo tempo de resposta
        $hash = $usuario['senha_hash'] ?? password_hash('hash-descartavel', PASSWORD_DEFAULT);
        $ok = password_verify($senha, $hash);

        if ($usuario && $ok && (int)$usuario['ativo'] === 1) {
            unset($_SESSION['login_falhas'], $_SESSION['login_bloqueio_ate']);

            // Nome de exibição conforme o perfil
            $tabela = $usuario['perfil'] === 'admin' ? 'administradores' : 'alunos';
            $stn = db()->prepare("SELECT nome FROM $tabela WHERE usuario_id = ?"); // $tabela vem de lista fixa acima
            $stn->execute([$usuario['id']]);
            $nome = $stn->fetchColumn() ?: 'Usuário';

            if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $usuario['id']]);
            }
            db()->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')->execute([$usuario['id']]);

            login_usuario($usuario, $nome);

            // Admin sempre vai ao painel; aluno volta para onde estava indo
            if ($usuario['perfil'] === 'admin') {
                redirecionar('admin/dashboard.php');
            }
            redirecionar($next !== '' ? $next : 'aluno/dashboard.php');
        }

        $_SESSION['login_falhas'] = ($_SESSION['login_falhas'] ?? 0) + 1;
        if ($_SESSION['login_falhas'] >= 5) {
            $_SESSION['login_bloqueio_ate'] = time() + 60;
            $_SESSION['login_falhas'] = 0;
        }
        $erro = 'E-mail ou senha incorretos.';
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Área restrita</span>
  <h1>Entrar</h1>
  <form class="painel-form" method="post" action="<?= e(url('auth/login.php')) ?>" novalidate>
    <?php if ($erro): ?><div class="alerta erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="form-grade">
      <div class="campo largo"><label for="email">E-mail</label><input type="email" id="email" name="email" required autocomplete="username" value="<?= e($email) ?>"></div>
      <div class="campo largo"><label for="senha">Senha</label><input type="password" id="senha" name="senha" required autocomplete="current-password"></div>
      <div class="campo largo"><button class="btn btn-vermelho btn-bloco" type="submit">Entrar</button></div>
    </div>
    <div class="links-auth">
      <a href="<?= e(url('auth/recuperar-senha.php')) ?>">Esqueci minha senha</a>
      <span>Novo por aqui? <a href="<?= e(url('auth/cadastro.php' . ($next !== '' ? '?next=' . urlencode($next) : ''))) ?>">Criar conta</a></span>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

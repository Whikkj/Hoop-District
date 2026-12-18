<?php
/**
 * pagamentos/checkout.php — Contratação do plano e escolha da forma de pagamento.
 *  ?plano=ID       -> detalhes do plano + confirmação (cria a assinatura, em transação)
 *  ?assinatura=ID  -> escolha entre PIX e cartão para pagar a assinatura pendente
 * Regra: um aluno NÃO pode ter dois planos ao mesmo tempo (pendente/ativo/suspenso).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();                       // se não estiver logado, vai para o login e volta aqui
$aluno = aluno_atual();
if (!$aluno) { redirecionar('index.php'); }

$titulo = 'Pagamento';
$bodyClass = 'pagina-auth';

// ---------- MODO 2: escolher forma de pagamento ----------
if (isset($_GET['assinatura'])) {
    $ass = assinatura_do_aluno((int)$_GET['assinatura'], (int)$aluno['id']);
    if (!$ass || $ass['status'] !== 'pendente') {
        flash('info', 'Não há pagamento pendente para esta assinatura.');
        redirecionar('aluno/meu-plano.php');
    }
    require __DIR__ . '/../includes/header.php';
    ?>
<div class="caixa-auth">
  <span class="sobretitulo">Pagamento</span>
  <h1>Como deseja pagar?</h1>
  <div class="painel-form">
    <p>Plano <strong><?= e($ass['plano_nome']) ?></strong> — <strong><?= e(dinheiro($ass['valor_contratado'])) ?></strong>/mês</p>
    <div class="alerta info">Ambiente de demonstração: nenhum pagamento real é feito.</div>
    <div class="metodos">
      <a class="metodo" href="<?= e(url('pagamentos/pix.php?assinatura=' . (int)$ass['id'])) ?>"><strong>PIX</strong><span>QR Code e chave de demonstração</span></a>
      <a class="metodo" href="<?= e(url('pagamentos/cartao.php?assinatura=' . (int)$ass['id'])) ?>"><strong>Cartão de crédito</strong><span>Preencha dados fictícios</span></a>
    </div>
    <div class="links-auth"><a href="<?= e(url('aluno/dashboard.php')) ?>">Pagar depois</a></div>
  </div>
</div>
<?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// ---------- MODO 1: contratar plano ----------
$planoId = (int)($_GET['plano'] ?? ($_POST['plano'] ?? 0));
$st = db()->prepare('SELECT * FROM planos WHERE id = ? AND ativo = 1');
$st->execute([$planoId]);
$plano = $st->fetch();
if (!$plano) {
    flash('erro', 'Plano não encontrado ou indisponível.');
    redirecionar('planos.php');
}

$existente = assinatura_atual((int)$aluno['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existente) {
    csrf_check();
    $pdo = db();
    try {
        $pdo->beginTransaction();
        // Trava a linha do aluno para impedir duas contratações simultâneas (duplo clique)
        $pdo->prepare('SELECT id FROM alunos WHERE id = ? FOR UPDATE')->execute([$aluno['id']]);

        $chk = $pdo->prepare("SELECT COUNT(*) FROM assinaturas WHERE aluno_id = ? AND status IN ('pendente','ativa','suspensa')");
        $chk->execute([$aluno['id']]);
        if ((int)$chk->fetchColumn() > 0) { throw new RuntimeException('já-possui'); }

        // Guarda "foto" do valor e dos dias: mudanças futuras no plano não alteram esta contratação
        $pdo->prepare('INSERT INTO assinaturas (aluno_id, plano_id, valor_contratado, dias_semana_contratados, status) VALUES (?, ?, ?, ?, "pendente")')
            ->execute([$aluno['id'], $plano['id'], $plano['valor'], $plano['dias_semana']]);
        $assinaturaId = (int)$pdo->lastInsertId();
        registrar_historico($assinaturaId, 'contratacao', 'Plano ' . $plano['nome'] . ' contratado por ' . dinheiro($plano['valor']) . '/mês.');

        if ($aluno['status_matricula'] === 'cancelada') {
            $pdo->prepare("UPDATE alunos SET status_matricula = 'pendente' WHERE id = ?")->execute([$aluno['id']]);
        }
        $pdo->commit();

        flash('sucesso', 'Plano ' . $plano['nome'] . ' contratado! Agora escolha a forma de pagamento.');
        redirecionar('pagamentos/checkout.php?assinatura=' . $assinaturaId);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        if ($ex->getMessage() === 'já-possui') {
            flash('erro', 'Você já possui um plano em andamento.');
            redirecionar('aluno/meu-plano.php');
        }
        throw $ex;
    }
}

$titulo = 'Contratar plano';
require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Contratação</span>
  <h1>Confirmar plano</h1>
  <div class="painel-form">
    <?php if ($existente): ?>
      <div class="alerta erro">Você já possui o plano <strong><?= e($existente['plano_nome']) ?></strong> (<?= e(rotulo_status($existente['status'])) ?>).
        Para contratar outro, cancele o plano atual em <em>Meu plano</em> ou fale com a administração.</div>
      <a class="btn btn-vermelho" href="<?= e(url('aluno/meu-plano.php')) ?>">Ir para Meu plano</a>
    <?php else: ?>
      <h3><?= e($plano['nome']) ?></h3>
      <p class="plano-preco"><?= e(dinheiro($plano['valor'])) ?><small>/mês</small></p>
      <p>Até <strong><?= (int)$plano['dias_semana'] ?> dias</strong> de treino por semana.</p>
      <ul class="plano-lista">
        <?php foreach (preg_split('/\R/', (string)$plano['beneficios'], -1, PREG_SPLIT_NO_EMPTY) as $b): ?><li><?= e(trim($b)) ?></li><?php endforeach; ?>
      </ul>
      <form method="post" action="<?= e(url('pagamentos/checkout.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="plano" value="<?= (int)$plano['id'] ?>">
        <button class="btn btn-vermelho btn-bloco" type="submit">Confirmar contratação</button>
      </form>
      <div class="links-auth"><a href="<?= e(url('planos.php')) ?>">← Voltar aos planos</a></div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

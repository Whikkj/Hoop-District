<?php
/** aluno/dashboard.php — Painel inicial do aluno. */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$alunoId = (int)$aluno['id'];

$assinatura = assinatura_atual($alunoId);
if (!$assinatura) {   // se não há atual, mostra a última (ex.: cancelada)
    $st = db()->prepare('SELECT a.*, p.nome AS plano_nome FROM assinaturas a JOIN planos p ON p.id = a.plano_id WHERE a.aluno_id = ? ORDER BY a.id DESC LIMIT 1');
    $st->execute([$alunoId]);
    $assinatura = $st->fetch() ?: null;
}

// Situação financeira
$stP = db()->prepare("SELECT COUNT(*) FROM pagamentos p JOIN assinaturas a ON a.id = p.assinatura_id
                      WHERE a.aluno_id = ? AND p.status = 'pendente'");
$stP->execute([$alunoId]);
$pagPendentes = (int)$stP->fetchColumn();
$precisaPagar = $assinatura && $assinatura['status'] === 'pendente';

// Próximas aulas (somente das turmas escolhidas, com matrícula ativa)
$proximas = [];
if ($aluno['status_matricula'] === 'ativa') {
    $ids = turmas_do_aluno($alunoId);
    if ($ids) {
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stA = db()->prepare("SELECT * FROM aulas WHERE status = 'ativa' AND id IN ($marcas)");
        $stA->execute($ids);
        $proximas = array_slice(proximas_ocorrencias($stA->fetchAll(), 14), 0, 3);
    }
}
$freq = resumo_frequencia($alunoId);
$dias = dias_semana();

$titulo = 'Minha conta';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('dashboard');
?>
<section class="container cabecalho-pagina">
  <span class="sobretitulo">Área do aluno</span>
  <h1>Bem-vindo, <?= e(explode(' ', trim($aluno['nome']))[0]) ?>!</h1>
  <p class="lead">Acompanhe seu plano, suas aulas e seus pagamentos.</p>
</section>

<section class="container grade-cards">
  <div class="card">
    <h3>Plano atual</h3>
    <?php if ($assinatura): ?>
      <p class="valor"><?= e($assinatura['plano_nome']) ?></p>
      <p class="nota"><?= e(dinheiro($assinatura['valor_contratado'])) ?>/mês · até <?= (int)$assinatura['dias_semana_contratados'] ?> dias por semana</p>
      <p class="nota">Assinatura: <span class="selo selo-<?= e($assinatura['status']) ?>"><?= e(rotulo_status($assinatura['status'])) ?></span></p>
    <?php else: ?>
      <p class="valor">Nenhum</p>
      <p class="nota"><a href="<?= e(url('planos.php')) ?>">Escolha um plano</a> para começar a treinar.</p>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Status da matrícula</h3>
    <p class="valor"><span class="selo selo-<?= e($aluno['status_matricula']) ?>"><?= e(rotulo_status($aluno['status_matricula'])) ?></span></p>
    <p class="nota">Fica ativa quando o pagamento é aprovado ou a escola ativa manualmente.</p>
  </div>
  <div class="card">
    <h3>Situação financeira</h3>
    <?php if ($precisaPagar): ?>
      <p class="valor">Pagamento pendente</p>
      <p class="nota"><a class="btn btn-vermelho btn-pequeno" href="<?= e(url('pagamentos/checkout.php?assinatura=' . (int)$assinatura['id'])) ?>">Pagar agora</a></p>
    <?php else: ?>
      <p class="valor"><?= $pagPendentes ? 'Há pendências' : 'Em dia' ?></p>
      <p class="nota"><a href="<?= e(url('aluno/pagamentos.php')) ?>">Ver histórico de pagamentos</a></p>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Resumo de frequência</h3>
    <p class="valor"><?= $freq['presencas'] ?> / <?= $freq['total'] ?></p>
    <p class="nota">presenças em <?= $freq['total'] ?> aulas registradas · <?= $freq['faltas'] ?> faltas.
      <a href="<?= e(url('aluno/frequencia.php')) ?>">Detalhes</a></p>
  </div>
  <div class="card largo-card">
    <h3>Próximas aulas</h3>
    <?php if ($proximas): ?>
      <ul class="lista-simples">
        <?php foreach ($proximas as $a): ?>
          <li><strong><?= e(date('d/m', strtotime($a['data']))) ?> · <?= e($dias[(int)$a['dia_semana']]) ?></strong> — <?= e(hora_curta($a['hora_inicio'])) ?> às <?= e(hora_curta($a['hora_fim'])) ?> · <?= e($a['nome']) ?>
            <?= $a['cancelada'] ? '<span class="selo selo-cancelada">Cancelada</span>' : '' ?></li>
        <?php endforeach; ?>
      </ul>
    <?php elseif ($aluno['status_matricula'] !== 'ativa'): ?>
      <p class="nota">Suas aulas aparecem aqui assim que a matrícula estiver ativa.</p>
    <?php else: ?>
      <p class="nota">Você ainda não escolheu seus dias. <a href="<?= e(url('aluno/minhas-aulas.php')) ?>">Escolher agora</a>.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

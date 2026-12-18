<?php
/** aluno/meu-plano.php — Detalhes da assinatura, histórico de alterações e cancelamento. */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$alunoId = (int)$aluno['id'];

$ass = assinatura_atual($alunoId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['acao'] ?? '') === 'cancelar' && $ass && (int)($_POST['assinatura'] ?? 0) === (int)$ass['id']) {
        cancelar_assinatura((int)$ass['id'], 'aluno');
        flash('info', 'Assinatura cancelada. Você pode contratar um novo plano quando quiser.');
    }
    redirecionar('aluno/meu-plano.php');
}

// Sem assinatura em andamento: mostra a mais recente (se houver)
$mostrar = $ass;
if (!$mostrar) {
    $st = db()->prepare('SELECT a.*, p.nome AS plano_nome FROM assinaturas a JOIN planos p ON p.id = a.plano_id WHERE a.aluno_id = ? ORDER BY a.id DESC LIMIT 1');
    $st->execute([$alunoId]);
    $mostrar = $st->fetch() ?: null;
}
$historico = [];
if ($mostrar) {
    $stH = db()->prepare('SELECT h.* FROM assinatura_historico h JOIN assinaturas a ON a.id = h.assinatura_id WHERE a.aluno_id = ? ORDER BY h.id DESC LIMIT 50');
    $stH->execute([$alunoId]);
    $historico = $stH->fetchAll();
}

$titulo = 'Meu plano';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('plano');
?>
<section class="container cabecalho-pagina"><span class="sobretitulo">Área do aluno</span><h1>Meu plano</h1></section>
<section class="container" style="padding-bottom:60px">
<?php if (!$mostrar): ?>
  <div class="vazio">Você ainda não contratou nenhum plano. <a href="<?= e(url('planos.php')) ?>">Ver planos</a></div>
<?php else: ?>
  <div class="painel-form">
    <h3><?= e($mostrar['plano_nome']) ?> <span class="selo selo-<?= e($mostrar['status']) ?>"><?= e(rotulo_status($mostrar['status'])) ?></span></h3>
    <div class="dados-lista">
      <div><small>Mensalidade</small><strong><?= e(dinheiro($mostrar['valor_contratado'])) ?></strong></div>
      <div><small>Dias de treino por semana</small><strong>até <?= (int)$mostrar['dias_semana_contratados'] ?></strong></div>
      <div><small>Contratado em</small><strong><?= e(data_br($mostrar['data_contratacao'])) ?></strong></div>
      <div><small>Ativado em</small><strong><?= e(data_br($mostrar['data_ativacao'])) ?></strong></div>
    </div>
    <div class="acoes-form">
      <?php if ($ass && $ass['status'] === 'pendente'): ?>
        <a class="btn btn-vermelho" href="<?= e(url('pagamentos/checkout.php?assinatura=' . (int)$ass['id'])) ?>">Pagar agora</a>
      <?php endif; ?>
      <?php if ($ass): ?>
        <form method="post" action="<?= e(url('aluno/meu-plano.php')) ?>" class="form-inline" onsubmit="return confirm('Cancelar esta assinatura? Os dias de aula escolhidos serão liberados.');">
          <?= csrf_field() ?><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="assinatura" value="<?= (int)$ass['id'] ?>">
          <button class="btn btn-contorno" type="submit">Cancelar assinatura</button>
        </form>
      <?php else: ?>
        <a class="btn btn-vermelho" href="<?= e(url('planos.php')) ?>">Contratar novo plano</a>
      <?php endif; ?>
    </div>
    <p class="nota-pequena">O valor e os dias acima são os da data da contratação: se a escola mudar o plano depois, esta assinatura não é alterada. Para trocar de plano, cancele o atual e contrate outro (ou fale com a administração).</p>
  </div>

  <div class="painel-form" style="margin-top:24px">
    <h3>Histórico de alterações</h3>
    <?php if (!$historico): ?><p class="vazio">Sem registros.</p><?php else: ?>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Data</th><th>Evento</th><th>Detalhes</th></tr></thead>
      <tbody><?php foreach ($historico as $h): ?>
        <tr><td><?= e(date('d/m/Y H:i', strtotime($h['criado_em']))) ?></td><td><?= e(ucfirst(str_replace('_', ' ', $h['evento']))) ?></td><td><?= e($h['detalhes']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

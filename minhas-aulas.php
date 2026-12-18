<?php
/**
 * aluno/minhas-aulas.php — Turmas disponíveis e escolha dos dias de treino.
 * As turmas cadastradas pelo professor aparecem automaticamente para alunos com matrícula ativa.
 * O aluno marca em quais dias vai treinar, respeitando o limite de dias do plano.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$alunoId = (int)$aluno['id'];
$ass = assinatura_atual($alunoId);
$ativo = ($aluno['status_matricula'] === 'ativa' && $ass && $ass['status'] === 'ativa');
$limite = $ass ? (int)$ass['dias_semana_contratados'] : 0;

$aulas = db()->query("SELECT * FROM aulas WHERE status = 'ativa' ORDER BY dia_semana, hora_inicio")->fetchAll();
$porId = [];
foreach ($aulas as $a) { $porId[(int)$a['id']] = $a; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$ativo) {
        flash('erro', 'Sua matrícula precisa estar ativa para escolher os dias.');
        redirecionar('aluno/minhas-aulas.php');
    }
    $escolhidas = array_unique(array_map('intval', (array)($_POST['aulas'] ?? [])));
    $diasDistintos = [];
    $valido = true;
    foreach ($escolhidas as $id) {
        if (!isset($porId[$id])) { $valido = false; break; }
        $diasDistintos[(int)$porId[$id]['dia_semana']] = true;
    }
    if (!$valido) {
        flash('erro', 'Seleção inválida.');
    } elseif (count($diasDistintos) > $limite) {
        flash('erro', 'Seu plano permite até ' . $limite . ' dias de treino por semana. Você marcou ' . count($diasDistintos) . ' dias.');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM aluno_dias WHERE aluno_id = ?')->execute([$alunoId]);
        $ins = $pdo->prepare('INSERT INTO aluno_dias (aluno_id, aula_id) VALUES (?, ?)');
        foreach ($escolhidas as $id) { $ins->execute([$alunoId, $id]); }
        $pdo->commit();
        flash('sucesso', 'Seus dias de treino foram salvos.');
    }
    redirecionar('aluno/minhas-aulas.php');
}

$minhas = turmas_do_aluno($alunoId);
$dias = dias_semana();
$meusObjs = array_values(array_filter($aulas, fn($a) => in_array((int)$a['id'], $minhas, true)));
$proximas = $ativo ? proximas_ocorrencias($meusObjs, 14) : [];

$titulo = 'Minhas aulas';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('aulas');
?>
<section class="container cabecalho-pagina">
  <span class="sobretitulo">Área do aluno</span><h1>Minhas aulas</h1>
  <?php if ($ativo): ?>
    <p class="lead">Seu plano <strong><?= e($ass['plano_nome']) ?></strong> permite até <strong><?= $limite ?> dias</strong> de treino por semana. Marque as turmas que quer frequentar.</p>
  <?php else: ?>
    <div class="alerta info">Você pode ver a programação, mas só escolhe seus dias com a <strong>matrícula ativa</strong> (plano pago e aprovado).
      <?php if ($ass && $ass['status'] === 'pendente'): ?><a href="<?= e(url('pagamentos/checkout.php?assinatura=' . (int)$ass['id'])) ?>">Pagar agora</a><?php elseif (!$ass): ?><a href="<?= e(url('planos.php')) ?>">Ver planos</a><?php endif; ?></div>
  <?php endif; ?>
</section>

<section class="container" style="padding-bottom:60px">
<?php if (!$aulas): ?>
  <div class="vazio">Nenhuma aula cadastrada no momento.</div>
<?php else: ?>
  <form method="post" action="<?= e(url('aluno/minhas-aulas.php')) ?>">
    <?= csrf_field() ?>
    <div class="grade-horarios">
      <?php
      $agrupado = [];
      foreach ($aulas as $a) { $agrupado[(int)$a['dia_semana']][] = $a; }
      foreach ($agrupado as $dia => $lista): ?>
        <div class="horario-dia"><h3><?= e($dias[$dia]) ?></h3>
          <?php foreach ($lista as $a): ?>
            <label class="horario-item escolha">
              <span class="horario-hora"><?= e(hora_curta($a['hora_inicio'])) ?> – <?= e(hora_curta($a['hora_fim'])) ?></span>
              <strong><?= e($a['nome']) ?></strong>
              <span class="horario-local"><?= e($a['local']) ?> · <?= e($a['professor']) ?></span>
              <span class="campo-check"><input type="checkbox" name="aulas[]" value="<?= (int)$a['id'] ?>" <?= in_array((int)$a['id'], $minhas, true) ? 'checked' : '' ?> <?= $ativo ? '' : 'disabled' ?>> Vou frequentar</span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($ativo): ?><p style="margin-top:20px"><button class="btn btn-vermelho" type="submit">Salvar meus dias</button></p><?php endif; ?>
  </form>

  <?php if ($ativo): ?>
    <div class="painel-form" style="margin-top:32px">
      <h3>Minhas próximas aulas (14 dias)</h3>
      <?php if (!$proximas): ?><p class="vazio">Escolha suas turmas acima para ver o calendário.</p><?php else: ?>
        <div class="tabela-rolagem"><table class="tabela">
          <thead><tr><th>Data</th><th>Horário</th><th>Turma</th><th>Local</th></tr></thead>
          <tbody><?php foreach ($proximas as $a): ?>
            <tr><td><?= e(date('d/m', strtotime($a['data']))) ?> · <?= e($dias[(int)$a['dia_semana']]) ?></td>
                <td><?= e(hora_curta($a['hora_inicio'])) ?>–<?= e(hora_curta($a['hora_fim'])) ?></td>
                <td><?= e($a['nome']) ?> <?= $a['cancelada'] ? '<span class="selo selo-cancelada">Cancelada</span>' : '' ?></td>
                <td><?= e($a['local']) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

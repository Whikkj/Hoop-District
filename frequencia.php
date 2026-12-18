<?php
/** aluno/frequencia.php — Total de aulas, presenças, faltas e histórico (registrados pelo professor). */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$alunoId = (int)$aluno['id'];
$freq = resumo_frequencia($alunoId);
$perc = $freq['total'] > 0 ? round($freq['presencas'] * 100 / $freq['total']) : 0;

$st = db()->prepare('SELECT s.data_aula, a.nome, a.hora_inicio, a.hora_fim, p.presente
                     FROM presencas p
                     JOIN aula_sessoes s ON s.id = p.sessao_id
                     JOIN aulas a ON a.id = s.aula_id
                     WHERE p.aluno_id = ? ORDER BY s.data_aula DESC, a.hora_inicio DESC LIMIT 200');
$st->execute([$alunoId]);
$historico = $st->fetchAll();

$titulo = 'Minha frequência';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('frequencia');
?>
<section class="container cabecalho-pagina"><span class="sobretitulo">Área do aluno</span><h1>Minha frequência</h1></section>
<section class="container" style="padding-bottom:60px">
  <div class="grade-cards" style="padding-bottom:24px">
    <div class="card"><h3>Aulas realizadas</h3><p class="valor"><?= $freq['total'] ?></p></div>
    <div class="card"><h3>Presenças</h3><p class="valor"><?= $freq['presencas'] ?></p><p class="nota"><?= $perc ?>% de presença</p></div>
    <div class="card"><h3>Faltas</h3><p class="valor"><?= $freq['faltas'] ?></p></div>
  </div>
  <div class="painel-form">
    <h3>Histórico</h3>
    <?php if (!$historico): ?>
      <p class="vazio">Ainda não há registros. A presença é marcada pelo professor ao final de cada aula.</p>
    <?php else: ?>
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Data</th><th>Aula</th><th>Horário</th><th>Situação</th></tr></thead>
        <tbody><?php foreach ($historico as $h): ?>
          <tr><td><?= e(data_br($h['data_aula'])) ?></td><td><?= e($h['nome']) ?></td>
              <td><?= e(hora_curta($h['hora_inicio'])) ?>–<?= e(hora_curta($h['hora_fim'])) ?></td>
              <td><span class="selo <?= $h['presente'] ? 'selo-ativa' : 'selo-cancelada' ?>"><?= $h['presente'] ? 'Presente' : 'Falta' ?></span></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

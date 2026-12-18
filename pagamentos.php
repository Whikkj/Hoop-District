<?php
/** aluno/pagamentos.php — Histórico de pagamentos (simulados) do aluno. */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();

$st = db()->prepare('SELECT p.*, pl.nome AS plano_nome FROM pagamentos p
                     JOIN assinaturas a ON a.id = p.assinatura_id
                     JOIN planos pl ON pl.id = a.plano_id
                     WHERE a.aluno_id = ? ORDER BY p.id DESC');
$st->execute([$aluno['id']]);
$pagamentos = $st->fetchAll();

$titulo = 'Pagamentos';
$bodyClass = 'area-aluno';
require __DIR__ . '/../includes/header.php';
aluno_subnav('pagamentos');
?>
<section class="container cabecalho-pagina"><span class="sobretitulo">Área do aluno</span><h1>Pagamentos</h1></section>
<section class="container" style="padding-bottom:60px">
  <div class="painel-form">
    <?php if (!$pagamentos): ?>
      <p class="vazio">Nenhum pagamento registrado ainda.</p>
    <?php else: ?>
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Data</th><th>Plano</th><th>Valor</th><th>Forma</th><th>Referência</th><th>Status</th><th></th></tr></thead>
        <tbody><?php foreach ($pagamentos as $p): ?>
          <tr>
            <td><?= e(date('d/m/Y H:i', strtotime($p['criado_em']))) ?></td>
            <td><?= e($p['plano_nome']) ?></td>
            <td><?= e(dinheiro($p['valor'])) ?></td>
            <td><?= $p['metodo'] === 'pix' ? 'PIX' : 'Cartão ' . e($p['cartao_bandeira']) . ' •••• ' . e($p['cartao_ultimos4']) ?></td>
            <td><code><?= e($p['referencia']) ?></code></td>
            <td><span class="selo selo-<?= e($p['status']) ?>"><?= e(rotulo_status($p['status'])) ?></span></td>
            <td><?php if ($p['status'] === 'pendente' && $p['metodo'] === 'pix'): ?><a class="btn btn-vermelho btn-pequeno" href="<?= e(url('pagamentos/pix.php?assinatura=' . (int)$p['assinatura_id'])) ?>">Pagar</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
    <p class="nota-pequena">Pagamentos simulados para demonstração — nenhum valor real é cobrado.</p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

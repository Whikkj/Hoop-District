<?php
/**
 * pagamentos/pix.php — Pagamento por PIX SIMULADO.
 * Mostra um QR Code ilustrativo e uma chave de demonstração. O botão
 * "Simular confirmação" aprova o pagamento e ativa a assinatura.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$ass = $aluno ? assinatura_do_aluno((int)($_GET['assinatura'] ?? ($_POST['assinatura'] ?? 0)), (int)$aluno['id']) : null;
if (!$ass || $ass['status'] !== 'pendente') {
    flash('info', 'Não há pagamento pendente para esta assinatura.');
    redirecionar('aluno/meu-plano.php');
}

$pag = pagamento_pix_pendente($ass);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'confirmar') {
        if (definir_status_pagamento((int)$pag['id'], 'aprovado', 'aluno-simulacao')) {
            flash('sucesso', 'Pagamento PIX aprovado (simulação)! Sua matrícula está ativa.');
            redirecionar('aluno/dashboard.php');
        }
        flash('erro', 'Este pagamento não está mais pendente.');
    } elseif ($acao === 'cancelar') {
        definir_status_pagamento((int)$pag['id'], 'cancelado', 'aluno');
        flash('info', 'Pagamento cancelado. Você pode gerar outro quando quiser.');
        redirecionar('aluno/pagamentos.php');
    }
    redirecionar('aluno/pagamentos.php');
}

$chave = config_get('pix_chave_demo', 'chave-demo@pix.exemplo');
$copiaCola = 'DEMO|' . $pag['referencia'] . '|' . number_format((float)$pag['valor'], 2, '.', '') . '|' . $chave;

$titulo = 'Pagamento PIX';
$bodyClass = 'pagina-auth';
require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Pagamento por PIX</span>
  <h1>Pague com PIX</h1>
  <div class="painel-form">
    <div class="alerta info"><strong>Simulação:</strong> este QR Code e esta chave são fictícios. Nenhum valor real é cobrado.</div>
    <p>Plano <strong><?= e($ass['plano_nome']) ?></strong> — <strong><?= e(dinheiro($pag['valor'])) ?></strong><br>
       Referência: <code><?= e($pag['referencia']) ?></code></p>
    <div class="pix-caixa">
      <?= qr_ilustrativo_svg($pag['referencia']) ?>
      <div>
        <label for="chave">Chave PIX (demonstração)</label>
        <input type="text" id="chave" value="<?= e($chave) ?>" readonly>
        <label for="cc" style="margin-top:10px;display:block">PIX copia e cola (fictício)</label>
        <input type="text" id="cc" value="<?= e($copiaCola) ?>" readonly>
      </div>
    </div>
    <form method="post" action="<?= e(url('pagamentos/pix.php')) ?>" class="acoes-form">
      <?= csrf_field() ?>
      <input type="hidden" name="assinatura" value="<?= (int)$ass['id'] ?>">
      <button class="btn btn-vermelho" type="submit" name="acao" value="confirmar">Simular confirmação do pagamento</button>
      <button class="btn btn-contorno" type="submit" name="acao" value="cancelar">Cancelar pagamento</button>
    </form>
    <div class="links-auth"><a href="<?= e(url('pagamentos/checkout.php?assinatura=' . (int)$ass['id'])) ?>">← Escolher outra forma</a></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * pagamentos/cartao.php — Pagamento com cartão SIMULADO.
 * O aluno preenche dados FICTÍCIOS. O número completo e o CVV NUNCA são gravados:
 * guardamos apenas a bandeira e os 4 últimos dígitos.
 * Regra da demonstração: número terminado em 0000 => pagamento RECUSADO; qualquer outro => APROVADO.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

exigir_aluno();
$aluno = aluno_atual();
$ass = $aluno ? assinatura_do_aluno((int)($_GET['assinatura'] ?? ($_POST['assinatura'] ?? 0)), (int)$aluno['id']) : null;
if (!$ass || $ass['status'] !== 'pendente') {
    flash('info', 'Não há pagamento pendente para esta assinatura.');
    redirecionar('aluno/meu-plano.php');
}

$erros = [];
$nomeCartao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nomeCartao = trim((string)($_POST['nome_cartao'] ?? ''));
    $numero = somente_digitos((string)($_POST['numero'] ?? ''));
    $validade = trim((string)($_POST['validade'] ?? ''));
    $cvv = somente_digitos((string)($_POST['cvv'] ?? ''));

    if (mb_strlen($nomeCartao) < 3 || mb_strlen($nomeCartao) > 60) { $erros[] = 'Informe o nome impresso no cartão.'; }
    if (strlen($numero) < 13 || strlen($numero) > 19) { $erros[] = 'O número do cartão deve ter de 13 a 19 dígitos.'; }
    if (!preg_match('#^(0[1-9]|1[0-2])/(\d{2})$#', $validade, $m)) {
        $erros[] = 'Informe a validade no formato MM/AA.';
    } elseif ((int)('20' . $m[2]) * 100 + (int)$m[1] < (int)date('Ym')) {
        $erros[] = 'Cartão com validade vencida.';
    }
    if (strlen($cvv) < 3 || strlen($cvv) > 4) { $erros[] = 'Informe o CVV (3 ou 4 dígitos).'; }

    if (!$erros) {
        $bandeira = match ($numero[0]) { '4' => 'Visa', '5' => 'Mastercard', '3' => 'Amex', default => 'Outra' };
        $ultimos4 = substr($numero, -4);
        $aprovar = ($ultimos4 !== '0000');
        // $numero e $cvv NÃO são gravados em lugar nenhum.
        unset($numero, $cvv);

        $pdo = db();
        $pdo->prepare("INSERT INTO pagamentos (assinatura_id, valor, metodo, status, referencia, cartao_bandeira, cartao_ultimos4)
                       VALUES (?, ?, 'cartao', 'pendente', ?, ?, ?)")
            ->execute([$ass['id'], $ass['valor_contratado'], gerar_referencia(), $bandeira, $ultimos4]);
        $pagId = (int)$pdo->lastInsertId();

        if (definir_status_pagamento($pagId, $aprovar ? 'aprovado' : 'recusado', 'aluno-simulacao')) {
            if ($aprovar) {
                flash('sucesso', 'Pagamento aprovado (simulação)! Sua matrícula está ativa.');
                redirecionar('aluno/dashboard.php');
            }
            flash('erro', 'Pagamento recusado (simulação). Tente outro cartão fictício.');
            redirecionar('pagamentos/cartao.php?assinatura=' . (int)$ass['id']);
        }
        flash('erro', 'Não foi possível processar o pagamento.');
        redirecionar('aluno/pagamentos.php');
    }
}

$titulo = 'Pagamento com cartão';
$bodyClass = 'pagina-auth';
require __DIR__ . '/../includes/header.php';
?>
<div class="caixa-auth">
  <span class="sobretitulo">Pagamento com cartão</span>
  <h1>Cartão de crédito</h1>
  <form class="painel-form" method="post" action="<?= e(url('pagamentos/cartao.php')) ?>" autocomplete="off" novalidate>
    <div class="alerta info"><strong>Simulação:</strong> use apenas dados FICTÍCIOS (ex.: 4111 1111 1111 1111). Número terminado em <strong>0000</strong> é recusado de propósito. Número completo e CVV não são guardados.</div>
    <?php if ($erros): ?><div class="alerta erro" role="alert"><ul><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <p>Plano <strong><?= e($ass['plano_nome']) ?></strong> — <strong><?= e(dinheiro($ass['valor_contratado'])) ?></strong></p>
    <?= csrf_field() ?>
    <input type="hidden" name="assinatura" value="<?= (int)$ass['id'] ?>">
    <div class="form-grade">
      <div class="campo largo"><label for="nome_cartao">Nome no cartão</label><input type="text" id="nome_cartao" name="nome_cartao" maxlength="60" value="<?= e($nomeCartao) ?>" required></div>
      <div class="campo largo"><label for="numero">Número do cartão</label><input type="text" id="numero" name="numero" inputmode="numeric" maxlength="23" placeholder="0000 0000 0000 0000" required></div>
      <div class="campo"><label for="validade">Validade (MM/AA)</label><input type="text" id="validade" name="validade" maxlength="5" placeholder="12/30" required></div>
      <div class="campo"><label for="cvv">CVV</label><input type="password" id="cvv" name="cvv" inputmode="numeric" maxlength="4" required></div>
      <div class="campo largo"><button class="btn btn-vermelho btn-bloco" type="submit">Finalizar pagamento (simulado)</button></div>
    </div>
    <div class="links-auth"><a href="<?= e(url('pagamentos/checkout.php?assinatura=' . (int)$ass['id'])) ?>">← Escolher outra forma</a></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

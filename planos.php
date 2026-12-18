<?php
/** planos.php — Apresentação dos planos (valores vêm do banco, editáveis pelo admin). */
require_once __DIR__ . '/includes/bootstrap.php';

$titulo = 'Planos';
$paginaAtual = 'planos';
require __DIR__ . '/includes/header.php';
?>
<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Planos e matrícula</span>
      <h1>Escolha o seu plano</h1>
      <p class="lead">Valores de demonstração. A mensalidade é definida pela administração da escola.</p>
    </div>
    <?php render_planos(planos_ativos()); ?>
  </div>
</section>

<section class="secao secao-escura">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Passo a passo</span>
      <h2>Como funciona a matrícula</h2>
    </div>
    <ol class="passos">
      <li><strong>Escolha o plano</strong><br>Clique em "Contratar" no plano desejado.</li>
      <li><strong>Entre ou cadastre-se</strong><br>Se ainda não tiver conta, o cadastro é rápido.</li>
      <li><strong>Confirme a contratação</strong><br>Confira os detalhes do plano e confirme.</li>
      <li><strong>Pagamento</strong><br>O plano fica ativo quando o pagamento é aprovado (ou ativado pela escola).</li>
    </ol>
    <p class="vazio" style="margin-top:24px">Só é possível ter <strong>um plano ativo por vez</strong>. Para trocar de plano, cancele o atual ou fale com a administração.</p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

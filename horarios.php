<?php
/** horarios.php — Aulas cadastradas pelo administrador, agrupadas por dia. */
require_once __DIR__ . '/includes/bootstrap.php';

$titulo = 'Horários';
$paginaAtual = 'horarios';
require __DIR__ . '/includes/header.php';
?>
<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Horários</span>
      <h1>Programação semanal</h1>
      <p class="lead">Dias e horários das turmas. O limite de dias por semana depende do seu plano.</p>
    </div>
    <?php render_horarios(); ?>
    <p style="margin-top:28px"><a class="btn btn-vermelho" href="<?= e(url('planos.php')) ?>">Ver planos</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

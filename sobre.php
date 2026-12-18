<?php
/** sobre.php — Textos vindos da tabela "configuracoes" (editáveis pelo admin). */
require_once __DIR__ . '/includes/bootstrap.php';

$titulo = 'Sobre nós';
$paginaAtual = 'sobre';
require __DIR__ . '/includes/header.php';
?>
<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Sobre nós</span>
      <h1>Hoop District</h1>
      <p class="lead">Uma escola de formação e desenvolvimento de jogadores de basquete.</p>
    </div>
    <div class="grade-sobre">
      <article class="cartao-texto"><h3>Nossa história</h3><p><?= texto_html(config_get('sobre_historia')) ?></p></article>
      <article class="cartao-texto"><h3>Nossa missão</h3><p><?= texto_html(config_get('sobre_missao')) ?></p></article>
      <article class="cartao-texto"><h3>Nossa metodologia</h3><p><?= texto_html(config_get('sobre_metodologia')) ?></p></article>
      <article class="cartao-texto"><h3>Nossos objetivos</h3><p><?= texto_html(config_get('sobre_objetivos')) ?></p></article>
      <article class="cartao-texto" style="grid-column:1/-1"><h3>A importância do esporte na formação</h3><p><?= texto_html(config_get('sobre_esporte')) ?></p></article>
    </div>
  </div>
</section>
<section class="faixa-cta">
  <div class="container">
    <h2>Faça parte do distrito</h2>
    <a class="btn btn-contorno" href="<?= e(url('planos.php')) ?>">Ver planos</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

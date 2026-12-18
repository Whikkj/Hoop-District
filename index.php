<?php
/** index.php — Página inicial do site institucional. */
require_once __DIR__ . '/includes/bootstrap.php';

$titulo = 'Início';
$paginaAtual = 'inicio';

// Se você colocar uma foto em assets/images/hero.jpg, ela vira o fundo do destaque.
$heroEstilo = '';
if (file_exists(__DIR__ . '/assets/images/hero.jpg')) {
    $heroEstilo = ' style="--hero-imagem: url(\'' . e(url('assets/images/hero.jpg')) . '\')"';
}

$beneficios = [
    ['Desenvolvimento técnico', 'Evolução constante de drible, passe, arremesso e leitura de jogo.'],
    ['Fundamentos do basquete', 'Base sólida: posicionamento, movimentação e domínio de bola.'],
    ['Trabalho em equipe', 'Aprender a jogar junto, confiar no parceiro e vencer em grupo.'],
    ['Disciplina', 'Compromisso com horários, respeito e foco nos treinos.'],
    ['Condicionamento físico', 'Força, agilidade e resistência trabalhadas de forma progressiva.'],
    ['Desenvolvimento esportivo', 'Acompanhamento da evolução de cada aluno, do iniciante ao avançado.'],
];

require __DIR__ . '/includes/header.php';
?>
<section class="hero"<?= $heroEstilo ?>>
  <div class="container">
    <span class="hero-selo">Basketball Academy</span>
    <h1>Your game.<br>Your court.<br><em>Your district.</em></h1>
    <p class="lead">Desenvolva suas habilidades, evolua dentro de quadra e faça parte da nossa comunidade.</p>
    <div class="hero-botoes">
      <a class="btn btn-vermelho" href="<?= e(url('planos.php')) ?>">Conheça os planos</a>
      <a class="btn btn-contorno" href="<?= e(url('auth/cadastro.php')) ?>">Fazer matrícula</a>
    </div>
  </div>
</section>
<div class="listra" aria-hidden="true"></div>

<section class="secao">
  <div class="container grade-2">
    <div>
      <span class="sobretitulo">Sobre nós</span>
      <h2>Formando jogadores. Construindo comunidade.</h2>
      <p class="lead"><?= e(config_get('sobre_missao')) ?></p>
      <a class="btn btn-contorno" href="<?= e(url('sobre.php')) ?>">Conheça a Hoop District</a>
    </div>
    <div class="cartao-texto">
      <h3>Nossa história</h3>
      <p><?= texto_html(config_get('sobre_historia')) ?></p>
    </div>
  </div>
</section>

<section class="secao secao-escura">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Diferenciais</span>
      <h2>O que você treina aqui</h2>
    </div>
    <div class="grade-beneficios">
      <?php foreach ($beneficios as $i => $b): ?>
        <article class="beneficio">
          <span class="num" aria-hidden="true"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($b[0]) ?></h3>
          <p><?= e($b[1]) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Planos</span>
      <h2>Escolha o seu ritmo</h2>
    </div>
    <?php render_planos(planos_ativos()); ?>
  </div>
</section>

<section class="secao secao-escura">
  <div class="container">
    <div class="secao-titulo">
      <span class="sobretitulo">Horários</span>
      <h2>Programação semanal</h2>
    </div>
    <?php render_horarios(); ?>
  </div>
</section>

<section class="faixa-cta">
  <div class="container">
    <h2>Pronto para entrar em quadra?</h2>
    <a class="btn btn-contorno" href="<?= e(url('auth/cadastro.php')) ?>">Quero me matricular</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

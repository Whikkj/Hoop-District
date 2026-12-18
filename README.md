# HOOP DISTRICT BASKETBALL ACADEMY

Site institucional + sistema de gestão de uma escolinha de basquete.
Stack: **HTML5, CSS3, JavaScript, PHP (PDO) e MySQL** — sem frameworks.

## Status do projeto

| Etapa | Conteúdo | Situação |
|---|---|---|
| 1 | Planejamento e arquitetura | ✅ |
| 2 | Identidade visual e site público (início, sobre, planos, horários, contato) | ✅ |
| 3 | Banco de dados, cadastro, login, sessões, recuperação de senha | ✅ |
| 4 | Área do aluno completa, pagamentos PIX/cartão simulados, frequência | ✅ |
| 5 | Painel admin completo (alunos, planos, pagamentos, aulas, chamada) | ⏳ |
| 6 | Testes finais e ajustes | ⏳ |

**O que já funciona nesta entrega:** site público lendo do banco; cadastro de aluno
(com responsável legal e consentimento para menores); login/logout; recuperação de senha
(simulada); contratação de plano (uma assinatura por aluno, em transação); dashboard do aluno;
dashboard do administrador com indicadores reais; formulário de contato gravando no banco;
criação segura do primeiro administrador.
**Etapa 4 (nova):** checkout com PIX (QR e chave fictícios) e cartão (dados fictícios; final 0000 = recusado),
status Pendente/Aprovado/Recusado/Cancelado gravados no MySQL, ativação automática da assinatura/matrícula ao aprovar,
histórico de pagamentos, Meu perfil (dados, responsável e troca de senha), Meu plano (detalhes, histórico e cancelamento),
Minhas aulas (escolha de dias respeitando o limite do plano) e Minha frequência.
Itens do menu do painel admin marcados "Etapa 5" ainda não existem (por isso estão desativados).

## 1. Instalar e iniciar o XAMPP (Windows)
1. Baixe o XAMPP em https://www.apachefriends.org e instale (basta Apache, MySQL e PHP; use PHP 8.1 ou superior).
2. Abra o **XAMPP Control Panel**.

## 2. Onde colocar o projeto
Copie a pasta `hoop-district` inteira para `C:\xampp\htdocs\`.
Ficará `C:\xampp\htdocs\hoop-district\index.php`.

## 3. Iniciar Apache e MySQL
No XAMPP Control Panel clique em **Start** em **Apache** e em **MySQL** (devem ficar verdes).

## 4. Importar o banco
**MySQL Workbench:** conecte em `localhost` (usuário `root`, senha vazia) →
menu **Server → Data Import** → *Import from Self-Contained File* →
escolha `hoop-district\database\database.sql` → **Start Import**.
(Alternativa: http://localhost/phpmyadmin → aba *Importar* → selecione o arquivo.)

> O script cria o banco `hoop_district` e **apaga e recria** as tabelas. Reimportar = voltar ao estado inicial.

## 5. Conexão PHP ↔ MySQL
Arquivo `config/database.php`. O padrão do XAMPP já funciona (usuário `root`, senha vazia, porta 3306).
Se você definiu senha para o MySQL, altere `DB_PASS`. Se renomear a pasta do projeto,
altere `BASE_URL` em `config/config.php`.

## 6. Acessar
http://localhost/hoop-district/

## 7. Cadastrar o primeiro administrador
Acesse **http://localhost/hoop-district/database/criar_admin.php**, preencha nome, e-mail e senha.
Segurança: só funciona no próprio computador, só enquanto não houver administrador, e se bloqueia depois.
Apague o arquivo `database/criar_admin.php` ao terminar. Depois faça login em `/auth/login.php`
(o admin é levado automaticamente ao painel).

## 8. Testar o cadastro de alunos
- Conta de teste fictícia já importada: `aluno@teste.local` / `Teste@123`.
- Ou clique em **Matrícula** e crie uma conta. Se a data de nascimento indicar menos de 18 anos,
  os dados do responsável e o consentimento são obrigatórios (validado no servidor).
- Em **Planos**, clique em *Contratar*: se não estiver logado você é levado ao login e volta ao plano.
  Confirme a contratação e veja o plano em **Minha conta** (status *Pendente*). Tentar contratar um
  segundo plano é bloqueado.
- Recuperação de senha: em *Esqueci minha senha* o link de redefinição aparece na tela (simulação local).

## 9. Pagamentos simulados
Depois de confirmar o plano você escolhe a forma de pagamento:
- **PIX:** mostra QR Code ilustrativo e chave de demonstração. *Simular confirmação* aprova; *Cancelar* cancela.
- **Cartão:** preencha dados FICTÍCIOS (ex.: `4111 1111 1111 1111`, validade futura, CVV qualquer). Número terminado em `0000` é recusado de propósito.
  Só a bandeira e os 4 últimos dígitos são gravados; número completo e CVV nunca.
- Pagamento aprovado => assinatura e matrícula ficam **ativas**. Veja o histórico em *Pagamentos*.
- Só depois de ativa o aluno escolhe seus dias em *Minhas aulas* (limite = dias do plano).
- A frequência aparece quando o professor fizer a chamada (Etapa 5).

## 10. Painel administrativo
Hoje: dashboard com totais de alunos, planos ativos, matrículas/pagamentos pendentes, aulas e próximas aulas.
Na Etapa 5: alunos, planos, pagamentos, aulas, calendário e chamada.

## Imagens
Para usar uma foto de basquete no destaque da página inicial, salve-a como
`assets/images/hero.jpg`. Sem ela o site usa um fundo gráfico (linhas de quadra) — nada fica quebrado.
O logotipo é um SVG próprio (`assets/images/logo.svg`). Não há uso de marcas ou logotipos de times.

## Textos, contatos e valores editáveis
Textos do "Sobre", WhatsApp, Instagram, endereço e e-mail estão na tabela `configuracoes`;
planos e valores na tabela `planos`. Todos são **dados fictícios de demonstração**.
(A tela administrativa para editá-los vem na Etapa 5; por enquanto edite pelo MySQL Workbench.)

## Estrutura
```
hoop-district/
├── index.php, sobre.php, planos.php, horarios.php, contato.php
├── auth/        login, cadastro, logout, recuperar-senha, redefinir-senha
├── aluno/       dashboard, perfil, meu-plano, minhas-aulas, frequencia, pagamentos
├── admin/       dashboard (demais páginas na Etapa 5)
├── pagamentos/  checkout (contratação), pix, cartao
├── config/      config.php, database.php
├── includes/    bootstrap, functions, csrf, auth, components, pagamentos_lib, aluno_lib, header, navbar, footer, layout_admin
├── assets/      css, js, images
└── database/    database.sql, criar_admin.php
```

## Segurança implementada
PDO com prepared statements; `password_hash`/`password_verify`; sessão com cookie HttpOnly + SameSite,
`session_regenerate_id` no login; token CSRF em todos os formulários POST (inclusive logout);
escape de saída (`e()`) contra XSS; validação no servidor; checagem de perfil (`exigir_aluno`/`exigir_admin`);
limite de tentativas de login; redirecionamento `next` restrito a caminhos internos; `.htaccess` protegendo
`config/`, `includes/` e o `.sql`.

# KickOff — Entrega 3: Interatividade e estruturas de dados

Plataforma académica para consultar e reservar campos de futsal, futebol de 7 e futebol de 11 em Coimbra.
Projeto da UC de Desenvolvimento para a Web, Licenciatura em Ciência de Dados para a Gestão, ISCAC, 2026/2027.

> Os espaços desportivos mencionados existem, mas o KickOff não tem ligação a eles.
> As reservas e mensagens ficam registadas na base de dados do protótipo, sem efetuar reservas reais nem enviar e-mails. Os preços, exceto os apresentados como publicados pelo N10 no trabalho anterior, são indicativos.

## Atualizar uma instalação anterior

1. Parar o servidor com **Ctrl+C** e guardar uma cópia da pasta atual.
2. Extrair o ZIP para uma pasta nova. Na pasta `KickOff-main` devem estar `index.php` e `servidor.php`.
3. Para conservar as contas, as reservas e os contactos, copiar apenas o ficheiro antigo `database/kickoff.sqlite3` para a pasta `database` da nova versão antes de a abrir pela primeira vez. A primeira ligação atualiza o esquema em transação e mantém as referências anteriores.
4. Se estiveres a atualizar uma cópia do repositório, conserva a pasta `.git` e a base de dados local. Substitui as quatro páginas HTML anteriores pelas páginas PHP, copia as restantes alterações e inclui a nova pasta `inc`. O servidor redireciona as ligações antigas, mesmo sem os ficheiros HTML.

## Execução local no Windows

1. Abrir no Visual Studio Code a pasta do projeto que contém `servidor.php`. Se o projeto estiver num ZIP, extrair primeiro o conteúdo.
2. No menu Terminal > New Terminal, verificar se o PHP está disponível.

    ```powershell
    php -v
    php -m
    ```

    Deve aparecer PHP 8.x e a extensão `pdo_sqlite` na lista. O SQLite não precisa de servidor MySQL.
    Se o comando `php` não for reconhecido, abrir o terminal do Laragon, onde o PHP está normalmente
    configurado, ou adicionar ao PATH a pasta da versão instalada em `C:\laragon\bin\php\`.
    Se a extensão não aparecer, executar `php --ini`, abrir o ficheiro php.ini indicado e ativar
    `extension=pdo_sqlite` e, se existir nessa configuração, `extension=sqlite3`. Reabrir o terminal.
3. Criar ou atualizar a base de dados a partir do terminal.

    ```powershell
    php database/inicializar.php
    ```

    O esquema cria seis tabelas. A aplicação insere oito campos e três torneios de demonstração. O comando de inicialização pode ser repetido. Para conservar uma instalação anterior, segue as instruções de atualização antes de arrancar o servidor.
4. Iniciar o servidor integrado do PHP e manter o terminal aberto.

    ```powershell
    php -S localhost:8000 servidor.php
    ```

5. Abrir **http://localhost:8000/** no navegador. Se a porta estiver ocupada, escolher outra
   (por exemplo, `php -S localhost:8080 servidor.php`) e abrir http://localhost:8080/.
   A API requer o servidor PHP com o ficheiro `servidor.php`.
6. Para parar o servidor, premir Ctrl+C.

A primeira ligação ao SQLite cria ou atualiza automaticamente a base de dados. O ficheiro SQLite fica em
`database/kickoff.sqlite3`, conserva os registos entre reinícios e é ignorado pelo Git, para não publicar
dados pessoais. A inicialização pelo terminal é opcional.

Se pretenderes consultar a base no terminal com o comando `sqlite3`, quando estiver instalado,
usa `sqlite3 database/kickoff.sqlite3` e depois `.tables`, `.schema` ou `SELECT * FROM campos;`.
Alternativamente, podes abrir o ficheiro com uma extensão de SQLite do VS Code.

### Arranque direto no PowerShell com o PHP do Laragon

Com a versão 8.3.30 instalada na pasta abaixo, podes iniciar o site sem alterar o PATH.

```powershell
& "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" -S localhost:8000 servidor.php
```

Se usares outra versão, ajusta a pasta no comando. Para correr os testes, substitui `-S localhost:8000 servidor.php` por `testar.php`.

## Organização dos ficheiros

| Ficheiro | Função |
|---|---|
| `index.php` | Página inicial, torneios, espaços, contacto |
| `campos.php` | Oito campos, pesquisa, ordenação, favoritos, horários e preços |
| `reservas.php` | Formulário, calendário, resumo e histórico local |
| `conta.php` | Registo, início de sessão, perfil, estatísticas e histórico individual |
| `campo.php`, `torneio.php` | Detalhes do campo e inscrição no torneio selecionado |
| `inc/espacos.php`, `inc/galeria.php`, `inc/torneios.php` | Mapa, galeria, fontes das fotografias e eventos |
| `inc/gestao.php`, `js/gestao.js`, `api/gestao.php` | Gestão de perfil, reservas e operações da API |
| `js/novidades.js`, `css/novidades.css` | Interações no mapa, galeria, torneios e apresentação |
| `inc/cabecalho.php` | Título, descrição e navegação com indicação da página atual |
| `inc/rodape.php` | Rodapé e scripts de cada página |
| `inc/ficha.php` | Janela de horários comum ao Início e aos Campos |
| `inc/catalogo.php` | Ilustrações, descrições e funções de apresentação de preços |
| `js/explorar.js` | Pesquisa de horários, carrossel, favoritos e pedidos sobre torneios |
| `js/tema.js` | Escolha de tema claro ou escuro |
| `css/interacao.css` | Pesquisa, cartões, janelas, temas e animações |
| `js/conta.js` | Alternância dos formulários e apresentação das reservas |
| `api/conta.php` | Contas, sessões PHP e consulta do histórico |
| `css/estilo.css` | Estilos responsivos do website |
| `js/script.js` | Eventos, DOM, validação, pedidos HTTP e localStorage |
| `servidor.php` | Router HTTP e respostas JSON |
| `api/funcoes.php` | Validação, consultas e gravação em SQLite |
| `database/ligacao.php` | Ligação à base com PDO |
| `database/inicializar.php` | Criação da base através do terminal |
| `database/esquema.sql` | Criação das tabelas e inserção do catálogo inicial |
| `testar.php` | Testes de integração PHP/SQLite numa base de dados em memória |
| `img/` | Ilustrações SVG, ícones e imagem de abertura gerada com o ChatGPT para ilustrar o projeto |
| `esquemas/` | Esquemas e protótipos da Entrega 1 |

## Como funcionam as páginas PHP

As seis páginas incluem o mesmo cabeçalho e rodapé com `require`. O PHP gera o HTML que o navegador apresenta. O CSS define o aspeto e o JavaScript reage aos cliques, valida formulários e atualiza os horários através da API.

Em `campos.php`, a função `consultar_campos(ligar_bd())` obtém do SQLite o nome, o espaço, a modalidade e as três tarifas de cada campo. Um ciclo `foreach` gera os cartões. A função `resumir_espacos` reúne os mesmos valores por espaço para calcular os preços da tabela. As ilustrações e descrições estão associadas ao identificador do campo em `inc/catalogo.php`.

## Interatividade

- Menu móvel com `click`, atributos ARIA e alteração de classes.
- Filtro por modalidade com `click`, `hashchange`, `dataset`, atributo `hidden` e contagem de resultados.
- Pesquisa na página inicial com horários e preços vindos de `GET /api/pesquisa?data=AAAA-MM-DD`. A modalidade e a hora filtram os resultados no momento. Ao mudar a data ou carregar em **Procurar campos**, a página volta a consultar a base de dados.
- Quando uma reserva é registada noutro separador do mesmo navegador, o carrossel e a janela de horários voltam a consultar a disponibilidade através de um aviso por `BroadcastChannel`.
- Carrossel com setas e deslocamento por toque. O botão **+N** ou **Ver dia** abre uma janela com todos os horários livres e preços. Permite avançar e recuar entre dias.
- Na página Campos é possível procurar por nome ou zona, ordenar por nome ou preço mínimo e mostrar apenas os favoritos. O coração e o tema claro ou escuro são guardados no navegador através de `localStorage`, independentemente da conta utilizada.
- Ao escolher uma hora, a página de reserva recebe o campo, a data e a hora pela ligação. A disponibilidade é verificada de novo antes de confirmar.
- Os botões – e + alteram o número de jogadores e atualizam a divisão do preço.
- O atalho dos torneios preenche o assunto e sugere uma mensagem de contacto editável.
- A interface respeita a preferência de movimento reduzido do dispositivo.
- Carregamento de campos e preços através de `GET /api/campos`.
- Calendário de sete dias, com contagem de horários livres por dia.
- Consulta da disponibilidade através de `GET /api/disponibilidade?campo=4&data=AAAA-MM-DD`.
- Seleção de um horário e cálculo automático do preço e valor por jogador (diurno, noturno ou fim de semana).
- Validação de reservas no JavaScript e novamente no servidor.
- Confirmação através de `POST /api/reservas`, com referência e atualização do horário e do preço.
- Validação e registo de mensagens através de `POST /api/contactos`.
- Histórico de até 20 confirmações de visitante neste navegador (`localStorage`). Apenas contém referência, campo, data, hora e preço, não nome, e-mail ou telefone.
- Limpar o histórico local **não** cancela nem apaga reservas da base de dados.

## Espaços e torneios

- O mapa é esquemático. Seleciona um dos cinco marcadores para consultar os campos, ver horários ou abrir uma pesquisa do espaço no Google Maps.
- A galeria permite avançar e recuar com as setas, usar o teclado e ampliar a imagem. As nove fotografias são carregadas de N10, zerozero e Brucki. Os créditos e as ligações estão na galeria e em `inc/galeria.php`. O ZIP não inclui cópias dessas fotografias. Em caso de falha ou sem internet, aparecem as ilustrações locais. O Pavilhão do CF Santa Clara e o campo exterior de 5 do N10 têm ilustrações próprias.
- Os três torneios são exemplos académicos. A aplicação calcula as datas na primeira inicialização e guarda-as. As fichas mostram a contagem decrescente, o formato e as vagas disponíveis. Para experimentar, abre **Inscrever equipa** e usa dados fictícios.
- A inscrição por `POST /api/inscricoes` consome uma vaga. A API recusa o mesmo nome de equipa ou e-mail no mesmo torneio, inscrições fora de prazo e lotação esgotada. A atualização periódica usa `GET /api/torneios`.

## Área de cliente

1. Abrir http://localhost:8000/conta.php e escolher **Criar conta**. Usar dados fictícios e uma palavra-passe de teste com pelo menos oito caracteres. A sessão começa após o registo.
2. Escolher um campo e uma hora livre. O nome e o e-mail vêm da conta. Preencher o telemóvel e o número de jogadores e confirmar.
3. Voltar à área de cliente para consultar os jogos em curso, os próximos jogos e os jogos anteriores. Terminar a sessão e voltar a entrar para verificar que a reserva se mantém.
4. Em **Voltar a reservar**, o site propõe a próxima ocorrência do mesmo dia da semana após o jogo e a data atual. Preenche o campo, a hora e o número de jogadores. Se a hora estiver ocupada, pede outra escolha. Só guarda uma nova reserva depois de a confirmares.
5. Ainda é possível reservar sem conta. Uma reserva de visitante não aparece no histórico de uma conta criada posteriormente, mesmo quando o e-mail coincide.

O perfil permite atualizar nome, e-mail e imagem. Para alterar o e-mail é preciso confirmar a palavra-passe atual. Os pedidos de atualização usam `POST /api/perfil`.

As reservas futuras da conta podem ser remarcadas ou canceladas. A remarcação recalcula o preço, conserva a referência e mantém a reserva original em caso de conflito. O cancelamento liberta o horário e conserva a reserva no histórico. As estatísticas separam os cancelamentos e somam apenas os preços dos jogos terminados. A conta usa `POST /api/reagendar` e `POST /api/cancelar`. Na confirmação da reserva, a janela de impressão do navegador permite guardar um comprovativo em PDF.

O JavaScript envia pedidos POST para `/api/registo`, `/api/entrar` e `/api/sair`. A consulta da sessão e do histórico usa pedidos GET para `/api/sessao` e `/api/minhas-reservas`. O PHP identifica a conta pela sessão e usa `password_hash` e `password_verify` para guardar o hash da palavra-passe e verificar o acesso.

## Base de dados

O ficheiro SQLite contém as tabelas `campos`, `utilizadores`, `reservas`, `contactos`, `torneios` e `inscricoes`. Cada torneio tem um campo e pode receber várias inscrições. O diagrama encontra-se em `database/modelo.png`.
Cada reserva tem um campo obrigatório (`campo_id`) e uma conta opcional (`utilizador_id`). Um índice único parcial sobre campo, data e horário impede a sobreposição de reservas ativas. Os contactos são independentes. O servidor calcula os preços e valida os dados antes de os gravar.

Usar sempre o comando de arranque com `servidor.php` para encaminhar os pedidos à API e manter a base de dados fora das rotas públicas. O projeto destina-se a demonstração académica local.

## Testar

```powershell
php testar.php
```

As 64 verificações usam SQLite em memória. Abrangem o catálogo em PHP, os preços por espaço, a pesquisa de horários, as reservas, o preço, os horários, as mensagens, o registo de contas, a autenticação, a separação de históricos, a gestão de reservas e perfis, as inscrições nos torneios e a integridade dos dados.

## GitHub

O repositório de entrega mantém-se em https://github.com/tiagorodrigues04/KickOff.
O repositório contém o esquema e os dados iniciais dos campos. O ficheiro SQLite com dados de utilização é local e está excluído do controlo de versões pelo `.gitignore`.

## Funcionalidades futuras

Os resultados e classificações dos torneios e os descontos de estudante ou sócio ficam previstos para uma versão futura.

## Autores

- Tiago Simões Rodrigues — 2022138676
- Rodrigo Almeida Pedro — 2023129724

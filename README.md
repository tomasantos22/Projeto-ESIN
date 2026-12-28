## Autores e Responsabilidades

O projeto foi desenvolvido por três membros (Grupo A7), com a seguinte divisão de responsabilidades:

### Tomás Santos (202610133)
**Base de dados e autenticação**

- Criação e estruturação da base de dados SQLite.
- Implementação da ligação PHP à base de dados através de PDO.
- Implementação do registo, login e logout.
- Implementação da gestão de passwords com `password_hash()` e `password_verify()`.
- Implementação do controlo de sessões e permissões.
- Desenvolvimento dos componentes comuns do website: header, footer e navegação.
- Implementação de funções de validação e regras de integridade.
- Preparação do README e configuração Docker, em colaboração com o grupo.

### Vasco Silva (202603386)
**Área dos membros**

- Desenvolvimento do dashboard dos membros.
- Consulta de aulas disponíveis, sessões e horários.
- Inscrição e cancelamento de inscrições em sessões.
- Verificação da capacidade máxima das sessões.
- Consulta dos perfis de treinadores e nutricionistas.
- Consulta de equipamentos.
- Marcação de treinos personalizados e consultas de nutrição.
- Implementação do sistema de avaliações e comentários.

### Mariana Valente (202603387)
**Gestão e administração**

- Desenvolvimento do dashboard do administrador.
- Gestão de utilizadores.
- Criação, edição e eliminação de aulas.
- Criação e gestão de sessões.
- Atribuição de treinadores às aulas.
- Gestão de equipamentos e respetiva disponibilidade.
- Consulta de inscrições dos membros.
- Gestão dos perfis de treinadores e nutricionistas.
- Consulta de treinos e consultas agendadas.
- Desenvolvimento das funcionalidades dos dashboards de treinadores e nutricionistas.

## Estrutura do Projeto

A estrutura principal do projeto está organizada da seguinte forma:

- `admin/` - funcionalidades da área de administração.
- `member/` - funcionalidades da área dos membros.
- `trainer/` - funcionalidades da área dos treinadores.
- `nutritionist/` - funcionalidades da área dos nutricionistas.
- `database/` - ficheiros relacionados com a base de dados SQLite e o respetivo script SQL.
- `includes/` - ficheiros PHP comuns, ligação à base de dados, autenticação, sessões, CSRF e validações.
- `templates/` - componentes comuns do website, incluindo header, footer e navegação.
- `css/` - ficheiros de estilos.
- `images/` - imagens utilizadas no website.
- `index.php` - página principal do website.
- `login.php` - página de autenticação.
- `register.php` - página de registo.
- `logout.php` - processo de encerramento da sessão.

## Utilizadores de teste

Todos os utilizadores de teste têm a palavra-passe: password

- Administrador: ana.ribeiro@gym.pt
- Treinador: diogo.ferreira@gym.pt
- Nutricionista: eva.martins@gym.pt
- Membro: goncalo.almeida@gym.pt

## Como Executar o Website

### Passo 1 – Extrair o projeto

Extrair o ficheiro ZIP submetido para uma pasta local do computador.

### Passo 2 – Abrir o PowerShell

Abrir o PowerShell e executar o comando seguinte, substituindo "caminho_projeto" pelo caminho da pasta onde o projeto foi extraído.

### Passo 3 – Executar o Docker

docker run -d -p 9001:8080 -it --name=grind -v caminho_projeto:/var/www/html gfcg/vesica-php73:dev

Exemplo:

docker run -d -p 9001:8080 -it --name=grind -v C:\Projeto-ESIN:/var/www/html gfcg/vesica-php73:dev

### Passo 4 – Aceder ao website

Depois de iniciar o container, abrir um navegador e aceder ao seguinte endereço:

http://localhost:9001
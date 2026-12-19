## Autores e Responsabilidades

O projeto foi desenvolvido por três membros (Grupo A7), com a seguinte divisão de responsabilidades:

### Tomás Santos 202610133
**Base de dados e autenticação**

- Criação e estruturação da base de dados SQLite.
- Implementação da ligação PHP à base de dados através de PDO.
- Implementação do registo, login e logout.
- Implementação da gestão de passwords com password_hash() e password_verify().
- Implementação do controlo de sessões e permissões.
- Desenvolvimento dos componentes comuns do website: header, footer e navegação.
- Implementação de funções de validação e regras de integridade.
- Preparação do README e configuração Docker, em colaboração com o grupo.

### Vasco Silva 202603386
**Área dos membros**

- Desenvolvimento do dashboard dos membros.
- Consulta de aulas disponíveis, sessões e horários.
- Inscrição e cancelamento de inscrições em sessões.
- Verificação da capacidade máxima das sessões.
- Consulta dos perfis de treinadores e nutricionistas.
- Consulta de equipamentos.
- Marcação de treinos personalizados e consultas de nutrição.
- Implementação do sistema de avaliações e comentários.

### Mariana Valente 202603387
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

## Requisitos

Para executar o website são necessários:

- Docker Desktop ou Docker Engine.
- Um navegador web.

A imagem Docker utilizada é `php:8.2-apache`, que disponibiliza o servidor Apache e o PHP 8.2.

A extensão `pdo_sqlite`, necessária para a comunicação com a base de dados SQLite, encontra-se disponível no ambiente utilizado.

## 6. Como Executar o Website

### Passo 1 – Extrair o projeto

Extrair o ficheiro ZIP submetido para uma pasta local do computador.

### Passo 2 – Abrir o PowerShell

Abrir o PowerShell e executar o comando seguinte, substituindo `CAMINHO_COMPLETO_DO_PROJETO` pelo caminho absoluto da pasta onde o projeto foi extraído.

### Passo 3 – Executar o Docker

```powershell
docker run -d -p 9001:80 --name=grind -v "CAMINHO_COMPLETO_DO_PROJETO:/var/www/html" php:8.2-apache
```

Exemplo:

```powershell
docker run -d -p 9001:80 --name=grind -v "C:\Projects\Projeto-ESIN:/var/www/html" php:8.2-apache
```

### Passo 4 – Aceder ao website

Depois de iniciar o container, abrir um navegador e aceder ao seguinte endereço:

http://localhost:9001

### Passo 5 – Parar ou reiniciar o container

Para parar o container:

```powershell
docker stop grind
```

Para voltar a iniciar o container:

```powershell
docker start grind
```

Para eliminar o container:

```powershell
docker rm -f grind
```


docker run -d -p 9001:80 --name=grind -v "C:\Users\thoma\OneDrive\Documentos\GitHub\Projeto-ESIN:/var/www/html" php:8.2-apache
docker run -d -p 9001:8080 -it --name=grind -v C:\Users\thoma\OneDrive\Documentos\GitHub\Projeto-ESIN:/var/www/html gfcg/vesica-php73:dev
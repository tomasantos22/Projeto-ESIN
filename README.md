Membro 1 - Base de dados e autenticação (Tomás)
Infraestrutura

Responsável por estabelecer a estrutura principal do projeto.
- Criar a base de dados SQLite (database.sql).
- Criar a ligação PHP à base de dados.
- Implementar registo de utilizadores.
- Implementar login e logout.
- Implementar passwords com password_hash() e password_verify().
- Implementar controlo de sessões e permissões.
- Criar estrutura comum: header, footer e navegação.
- README e configuração Docker, em colaboração com o grupo.
  Entidades principais: User, Member, Trainer, Nutritionist, Administrator.


Membro 2 - Área dos membros (Vasco)
Member

Responsável pelas funcionalidades utilizadas pelos clientes do ginásio.
- Dashboard dos membros.
- Consultar aulas disponíveis.
- Consultar sessões e horários.
- Inscrição em sessões.
- Cancelamento de inscrições.
- Verificação da capacidade máxima.
- Consultar perfis de treinadores e nutricionistas.
- Consultar equipamentos.
- Marcar treinos pessoais.
- Marcar consultas nutricionais.
- Avaliar aulas e escrever comentários.
  Entidades principais: Class_Session, Class_Enrollment, Review, Personal_Training_Session, Nutrition_Consultation, Fitness_Class.


Membro 3 - Gestão e administração (Mariana)
Staff/Admin

Responsável pelas funcionalidades internas do ginásio.
- Dashboard do administrador.
- Gerir utilizadores.
- Criar, editar e eliminar aulas.
- Criar e gerir sessões.
- Atribuir treinadores às aulas.
- Gerir equipamentos e disponibilidade.
- Consultar inscrições dos membros.
- Gerir perfis de treinadores e nutricionistas.
- Consultar treinos e consultas agendadas.
- Implementar funcionalidades dos dashboards de treinadores e nutricionistas.
  Entidades principais: Fitness_Class, Trainer_Assignment, Equipment, Trainer, Nutritionist, Administrator.
  

1	Ana Ribeiro	      ana.ribeiro@gym.pt	     Administrator
2	Bruno Costa	      bruno.costa@gym.pt	     Administrator, Trainer
3	Carla Mendes	    carla.mendes@gym.pt	     Trainer, Member
4	Diogo Ferreira	  diogo.ferreira@gym.pt    Trainer
5	Eva Martins	      eva.martins@gym.pt	     Nutritionist
6	Filipe Sousa	    filipe.sousa@gym.pt	     Nutritionist
7	Gonçalo Almeida	  goncalo.almeida@gym.pt	 Member
8	Helena Rocha	    helena.rocha@gym.pt	     Member
9	Inês Carvalho	    ines.carvalho@gym.pt	   Member
10 João Pinto	      joao.pinto@gym.pt	       Member
11 Laura Gomes	    laura.gomes@gym.pt	     Member
12 Miguel Lopes	    miguel.lopes@gym.pt	     Member

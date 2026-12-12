-- =====================================================================
-- Gym Management Website - Script da base de dados (SQLite)
-- Turma A - Grupo A7
-- Segue o modelo relacional da "Entrega 1".
-- As datas guardam-se como TEXT 'AAAA-MM-DD' e as horas como TEXT 'HH:MM'.
-- =====================================================================

-- Liga a verificação das chaves estrangeiras (FOREIGN KEY)
PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- Apaga as tabelas (pela ordem inversa das dependências) para o script
-- poder ser corrido várias vezes
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS Session_Equipment;
DROP TABLE IF EXISTS Review;
DROP TABLE IF EXISTS Equipment;
DROP TABLE IF EXISTS Nutrition_Consultation;
DROP TABLE IF EXISTS Personal_Training_Session;
DROP TABLE IF EXISTS Class_Enrollment;
DROP TABLE IF EXISTS Class_Session;
DROP TABLE IF EXISTS Trainer_Assignment;
DROP TABLE IF EXISTS Fitness_Class;
DROP TABLE IF EXISTS Administrator;
DROP TABLE IF EXISTS Nutritionist;
DROP TABLE IF EXISTS Trainer;
DROP TABLE IF EXISTS Member;
DROP TABLE IF EXISTS User;

-- ---------------------------------------------------------------------
-- Utilizadores e papéis (generalização {overlapping, complete}):
-- cada papel usa o mesmo id do User e é apagado quando o User é apagado
-- ---------------------------------------------------------------------
-- Dados comuns a todos os utilizadores (email único, password guardada como hash)
CREATE TABLE User (
    id            INTEGER PRIMARY KEY,
    name          TEXT NOT NULL,
    phone         TEXT,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
);

-- Membro do ginásio
CREATE TABLE Member (
    id                INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    registration_date TEXT NOT NULL
);

-- Treinador (dá aulas de grupo e treino personalizado)
CREATE TABLE Trainer (
    id             INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT NOT NULL,
    biography      TEXT NOT NULL
);

-- Nutricionista (dá consultas de nutrição)
CREATE TABLE Nutritionist (
    id             INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT NOT NULL,
    biography      TEXT NOT NULL
);

-- Administrador (gere as aulas e as atribuições de treinadores)
CREATE TABLE Administrator (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- Aulas de grupo, treinadores atribuídos, sessões e inscrições
-- ---------------------------------------------------------------------
-- Aula de grupo (ex.: Yoga), criada por um administrador
CREATE TABLE Fitness_Class (
    class_id      INTEGER PRIMARY KEY,
    name          TEXT NOT NULL,
    description   TEXT,
    administrator INTEGER NOT NULL REFERENCES Administrator(id)
);

-- Que treinador dá que aula (um par treinador/aula só aparece uma vez)
CREATE TABLE Trainer_Assignment (
    trainer       INTEGER REFERENCES Trainer(id) ON DELETE CASCADE,
    fitness_class INTEGER REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    start_date    TEXT NOT NULL,
    administrator INTEGER NOT NULL REFERENCES Administrator(id),
    PRIMARY KEY (trainer, fitness_class)
);

-- Sessão concreta de uma aula (dia e hora); a hora de fim tem de ser depois da
-- de início, o estado só pode ter estes 3 valores e a capacidade tem de ser > 0
CREATE TABLE Class_Session (
    session_id    INTEGER PRIMARY KEY,
    date          TEXT NOT NULL,
    start_time    TEXT NOT NULL,
    end_time      TEXT NOT NULL,
    capacity      INTEGER NOT NULL,
    status        TEXT NOT NULL,
    fitness_class INTEGER NOT NULL REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status = 'Scheduled' OR status = 'Completed' OR status = 'Cancelled'),
    CHECK (capacity > 0)
);

-- Inscrição de um membro numa sessão (um membro só se inscreve uma vez por sessão)
CREATE TABLE Class_Enrollment (
    member          INTEGER REFERENCES Member(id) ON DELETE CASCADE,
    class_session   INTEGER REFERENCES Class_Session(session_id) ON DELETE CASCADE,
    enrollment_date TEXT NOT NULL,
    status          TEXT NOT NULL,
    PRIMARY KEY (member, class_session),
    CHECK (status = 'Active' OR status = 'Cancelled')
);

-- ---------------------------------------------------------------------
-- Treino personalizado e consultas de nutrição
-- ---------------------------------------------------------------------
-- Sessão de treino personalizado entre um membro e um treinador
CREATE TABLE Personal_Training_Session (
    personal_session_id INTEGER PRIMARY KEY,
    date                TEXT NOT NULL,
    start_time          TEXT NOT NULL,
    end_time            TEXT NOT NULL,
    status              TEXT NOT NULL,
    member              INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    trainer             INTEGER NOT NULL REFERENCES Trainer(id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status = 'Scheduled' OR status = 'Completed' OR status = 'Cancelled')
);

-- Consulta de nutrição entre um membro e um nutricionista
CREATE TABLE Nutrition_Consultation (
    consultation_id INTEGER PRIMARY KEY,
    date            TEXT NOT NULL,
    start_time      TEXT NOT NULL,
    end_time        TEXT NOT NULL,
    status          TEXT NOT NULL,
    member          INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    nutritionist    INTEGER NOT NULL REFERENCES Nutritionist(id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status = 'Scheduled' OR status = 'Completed' OR status = 'Cancelled')
);

-- ---------------------------------------------------------------------
-- Equipamento e avaliações
-- ---------------------------------------------------------------------
-- Equipamento do ginásio e o seu estado
CREATE TABLE Equipment (
    equipment_id INTEGER PRIMARY KEY,
    name         TEXT NOT NULL,
    type         TEXT NOT NULL,
    availability TEXT NOT NULL,
    CHECK (availability = 'Available' OR availability = 'In use' OR availability = 'Maintenance')
);

-- Avaliação de 1 a 5 de uma aula (cada membro só avalia cada aula uma vez)
CREATE TABLE Review (
    review_id     INTEGER PRIMARY KEY,
    comment       TEXT,
    date          TEXT NOT NULL,
    rating        INTEGER NOT NULL,
    member        INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    fitness_class INTEGER NOT NULL REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    CHECK (rating >= 1 AND rating <= 5),
    UNIQUE (member, fitness_class)
);

-- Equipamento usado em cada sessão de treino personalizado
CREATE TABLE Session_Equipment (
    personal_training_session INTEGER REFERENCES Personal_Training_Session(personal_session_id) ON DELETE CASCADE,
    equipment                 INTEGER REFERENCES Equipment(equipment_id) ON DELETE CASCADE,
    PRIMARY KEY (personal_training_session, equipment)
);

-- =====================================================================
-- Regras que um CHECK não consegue garantir são validadas no PHP antes
-- de cada INSERT/UPDATE (com consultas SELECT):
--   1) as inscrições ativas de uma sessão não podem passar a capacidade;
--   2) as sessões de treino personalizado e as consultas de nutrição do
--      mesmo membro / treinador / nutricionista não se podem sobrepor;
--   3) um membro só pode avaliar uma aula em que esteve inscrito.
-- =====================================================================

-- =====================================================================
-- DADOS DE EXEMPLO
-- Todos os utilizadores de exemplo têm a password: password
-- (guardada como hash, gerado com password_hash do PHP)
-- =====================================================================

INSERT INTO User (id, name, phone, email, password_hash) VALUES (1,  'Ana Ribeiro',     '912345671', 'ana.ribeiro@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (2,  'Bruno Costa',     '912345672', 'bruno.costa@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (3,  'Carla Mendes',    '912345673', 'carla.mendes@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (4,  'Diogo Ferreira',  '912345674', 'diogo.ferreira@gym.pt',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (5,  'Eva Martins',     '912345675', 'eva.martins@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (6,  'Filipe Sousa',    '912345676', 'filipe.sousa@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (7,  'Gonçalo Almeida', '912345677', 'goncalo.almeida@gym.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (8,  'Helena Rocha',    '912345678', 'helena.rocha@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (9,  'Inês Carvalho',   '912345679', 'ines.carvalho@gym.pt',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (10, 'João Pinto',      '912345680', 'joao.pinto@gym.pt',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (11, 'Laura Gomes',     NULL,        'laura.gomes@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
INSERT INTO User (id, name, phone, email, password_hash) VALUES (12, 'Miguel Lopes',    NULL,        'miguel.lopes@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Um utilizador pode ter vários papéis (ex.: o Bruno é administrador e treinador,
-- a Carla é treinadora e membro)
INSERT INTO Administrator (id) VALUES (1);
INSERT INTO Administrator (id) VALUES (2);

INSERT INTO Trainer (id, specialization, biography) VALUES (2, 'Strength Training', 'Certified strength coach with 8 years of experience in powerlifting and functional strength.');
INSERT INTO Trainer (id, specialization, biography) VALUES (3, 'Yoga and Pilates',  'Yoga instructor focused on mobility, flexibility and posture.');
INSERT INTO Trainer (id, specialization, biography) VALUES (4, 'HIIT and Cardio',   'Former athlete specialised in high-intensity interval training and endurance.');

INSERT INTO Nutritionist (id, specialization, biography) VALUES (5, 'Sports Nutrition',  'Nutritionist working with athletes on performance and recovery diets.');
INSERT INTO Nutritionist (id, specialization, biography) VALUES (6, 'Weight Management', 'Helps members build sustainable eating habits for healthy weight loss.');

INSERT INTO Member (id, registration_date) VALUES (3,  '2026-09-01');
INSERT INTO Member (id, registration_date) VALUES (7,  '2026-09-05');
INSERT INTO Member (id, registration_date) VALUES (8,  '2026-09-12');
INSERT INTO Member (id, registration_date) VALUES (9,  '2026-10-01');
INSERT INTO Member (id, registration_date) VALUES (10, '2026-10-03');
INSERT INTO Member (id, registration_date) VALUES (11, '2026-10-20');
INSERT INTO Member (id, registration_date) VALUES (12, '2026-11-02');

INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES (1, 'Yoga',                'Relaxing session focused on breathing, balance and flexibility.', 1);
INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES (2, 'HIIT',                'Short, intense intervals to improve cardiovascular fitness.',      1);
INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES (3, 'Spinning',            'Indoor cycling class set to music.',                               2);
INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES (4, 'Pilates',             'Core strengthening and posture work.',                             1);
INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES (5, 'Functional Training', 'Full-body exercises based on everyday movements.',                 2);

INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (3, 1, '2026-09-01', 1);
INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (3, 4, '2026-09-01', 1);
INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (4, 2, '2026-09-15', 1);
INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (4, 3, '2026-10-01', 2);
INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (2, 5, '2026-09-01', 1);
INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES (2, 2, '2026-11-01', 2);

INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (1, '2026-11-20', '09:00', '10:00', 15, 'Completed', 1);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (2, '2026-12-10', '09:00', '10:00', 15, 'Scheduled', 1);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (3, '2026-11-25', '18:00', '18:45', 12, 'Completed', 2);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (4, '2026-12-09', '18:00', '18:45',  2, 'Scheduled', 2);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (5, '2026-12-11', '19:00', '20:00', 20, 'Scheduled', 3);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (6, '2026-11-27', '10:00', '11:00', 10, 'Completed', 4);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (7, '2026-12-12', '10:00', '11:00', 10, 'Scheduled', 4);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (8, '2026-12-15', '17:00', '18:00',  8, 'Scheduled', 5);
INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES (9, '2026-12-05', '19:00', '20:00', 20, 'Cancelled', 3);

-- A sessão 4 tem capacidade 2 e fica cheia (serve para testar a regra da capacidade)
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (7,  1, '2026-11-15', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (8,  1, '2026-11-16', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (9,  3, '2026-11-20', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (7,  3, '2026-11-21', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (10, 6, '2026-11-22', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (11, 6, '2026-11-22', 'Cancelled');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (8,  4, '2026-12-01', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (9,  4, '2026-12-02', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (12, 2, '2026-12-01', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (3,  5, '2026-12-02', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (11, 7, '2026-12-02', 'Active');
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES (7,  8, '2026-12-03', 'Active');

INSERT INTO Review (review_id, comment, date, rating, member, fitness_class) VALUES (1, 'Great way to start the day, very calm atmosphere.', '2026-11-20', 5, 7,  1);
INSERT INTO Review (review_id, comment, date, rating, member, fitness_class) VALUES (2, 'Good class, but the room was a bit crowded.',       '2026-11-21', 4, 8,  1);
INSERT INTO Review (review_id, comment, date, rating, member, fitness_class) VALUES (3, 'Exhausting but worth it!',                          '2026-11-25', 5, 9,  2);
INSERT INTO Review (review_id, comment, date, rating, member, fitness_class) VALUES (4, NULL,                                                '2026-11-26', 3, 7,  2);
INSERT INTO Review (review_id, comment, date, rating, member, fitness_class) VALUES (5, 'Helped a lot with my back pain.',                   '2026-11-28', 4, 10, 4);

INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (1, 'Treadmill',            'Cardio',       'Available');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (2, 'Rowing Machine',       'Cardio',       'Available');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (3, 'Bench Press',          'Strength',     'In use');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (4, 'Dumbbell Set 2-30 kg', 'Free Weights', 'Available');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (5, 'Kettlebell Set',       'Free Weights', 'Available');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (6, 'Spin Bike',            'Cardio',       'Maintenance');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (7, 'Squat Rack',           'Strength',     'Available');
INSERT INTO Equipment (equipment_id, name, type, availability) VALUES (8, 'Yoga Mats',            'Accessories',  'Available');

INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (1, '2026-11-18', '10:00', '11:00', 'Completed', 7,  2);
INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (2, '2026-11-26', '15:00', '16:00', 'Completed', 8,  4);
INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (3, '2026-12-08', '10:00', '11:00', 'Scheduled', 7,  2);
INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (4, '2026-12-08', '11:00', '12:00', 'Scheduled', 9,  2);
INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (5, '2026-12-10', '17:00', '18:00', 'Scheduled', 10, 3);
INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES (6, '2026-12-04', '09:00', '10:00', 'Cancelled', 11, 4);

INSERT INTO Nutrition_Consultation (consultation_id, date, start_time, end_time, status, member, nutritionist) VALUES (1, '2026-11-19', '14:00', '14:45', 'Completed', 7,  5);
INSERT INTO Nutrition_Consultation (consultation_id, date, start_time, end_time, status, member, nutritionist) VALUES (2, '2026-12-08', '11:00', '11:45', 'Scheduled', 7,  5);
INSERT INTO Nutrition_Consultation (consultation_id, date, start_time, end_time, status, member, nutritionist) VALUES (3, '2026-12-09', '16:00', '16:45', 'Scheduled', 8,  6);
INSERT INTO Nutrition_Consultation (consultation_id, date, start_time, end_time, status, member, nutritionist) VALUES (4, '2026-12-11', '09:30', '10:15', 'Scheduled', 12, 6);

INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (1, 3);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (1, 4);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (2, 1);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (2, 5);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (3, 7);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (3, 4);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (4, 5);
INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (5, 2);

-- =====================================================================
-- Gym Management Website - Database script (SQLite)
-- Turma A - Grupo A7
-- Follows the relational model from "Entrega 1".
-- Dates are stored as TEXT 'YYYY-MM-DD' and times as TEXT 'HH:MM'.
-- =====================================================================

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- Drop tables (reverse dependency order) so the script can be re-run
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
-- Users and roles ({overlapping and complete} generalization)
-- ---------------------------------------------------------------------
CREATE TABLE User (
    id            INTEGER PRIMARY KEY,
    name          TEXT NOT NULL,
    phone         TEXT,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
);

CREATE TABLE Member (
    id                INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    registration_date TEXT NOT NULL
);

-- REFERENCES User(id) estabelece a relação Member -> User
-- ON DELETE CASCADE significa que, se um utilizador for eliminado,
-- o respetivo registo de membro também é eliminado automaticamente.

CREATE TABLE Trainer (
    id             INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT NOT NULL,
    biography      TEXT NOT NULL
);

CREATE TABLE Nutritionist (
    id             INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT NOT NULL,
    biography      TEXT NOT NULL
);

CREATE TABLE Administrator (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- Fitness classes
-- ---------------------------------------------------------------------
CREATE TABLE Fitness_Class (
    class_id      INTEGER PRIMARY KEY,
    name          TEXT NOT NULL,
    description   TEXT,
    administrator INTEGER NOT NULL REFERENCES Administrator(id)
);

CREATE TABLE Trainer_Assignment (
    trainer       INTEGER REFERENCES Trainer(id) ON DELETE CASCADE,
    fitness_class INTEGER REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    start_date    TEXT NOT NULL,
    administrator INTEGER NOT NULL REFERENCES Administrator(id),
    PRIMARY KEY (trainer, fitness_class)
);

CREATE TABLE Class_Session (
    session_id    INTEGER PRIMARY KEY,
    date          TEXT NOT NULL,
    start_time    TEXT NOT NULL,
    end_time      TEXT NOT NULL,
    capacity      INTEGER NOT NULL,
    status        TEXT NOT NULL,
    fitness_class INTEGER NOT NULL REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status IN ('Scheduled', 'Completed', 'Cancelled')),
    CHECK (capacity > 0)
);

CREATE TABLE Class_Enrollment (
    member          INTEGER REFERENCES Member(id) ON DELETE CASCADE,
    class_session   INTEGER REFERENCES Class_Session(session_id) ON DELETE CASCADE,
    enrollment_date TEXT NOT NULL,
    status          TEXT NOT NULL,
    PRIMARY KEY (member, class_session),
    CHECK (status IN ('Active', 'Cancelled'))
);

-- ---------------------------------------------------------------------
-- Personal training and nutrition
-- ---------------------------------------------------------------------
CREATE TABLE Personal_Training_Session (
    personal_session_id INTEGER PRIMARY KEY,
    date                TEXT NOT NULL,
    start_time          TEXT NOT NULL,
    end_time            TEXT NOT NULL,
    status              TEXT NOT NULL,
    member              INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    trainer             INTEGER NOT NULL REFERENCES Trainer(id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status IN ('Scheduled', 'Completed', 'Cancelled'))
);

CREATE TABLE Nutrition_Consultation (
    consultation_id INTEGER PRIMARY KEY,
    date            TEXT NOT NULL,
    start_time      TEXT NOT NULL,
    end_time        TEXT NOT NULL,
    status          TEXT NOT NULL,
    member          INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    nutritionist    INTEGER NOT NULL REFERENCES Nutritionist(id) ON DELETE CASCADE,
    CHECK (end_time > start_time),
    CHECK (status IN ('Scheduled', 'Completed', 'Cancelled'))
);

-- ---------------------------------------------------------------------
-- Equipment and reviews
-- ---------------------------------------------------------------------
CREATE TABLE Equipment (
    equipment_id INTEGER PRIMARY KEY,
    name         TEXT NOT NULL,
    type         TEXT NOT NULL,
    availability TEXT NOT NULL,
    CHECK (availability IN ('Available', 'In use', 'Maintenance'))
);

CREATE TABLE Review (
    review_id       INTEGER PRIMARY KEY,
    comment         TEXT,
    date            TEXT NOT NULL,
    rating          INTEGER NOT NULL,
    member          INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,

    fitness_class   INTEGER REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    personal_session INTEGER REFERENCES Personal_Training_Session(personal_session_id) ON DELETE CASCADE,
    consultation    INTEGER REFERENCES Nutrition_Consultation(consultation_id) ON DELETE CASCADE,

    CHECK (rating >= 1 AND rating <= 5),

    -- A review só pode pertencer a um serviço
    CHECK (
        (fitness_class IS NOT NULL) +
        (personal_session IS NOT NULL) +
        (consultation IS NOT NULL) = 1
    ),

    -- Um membro só pode avaliar cada serviço uma vez
    UNIQUE (member, fitness_class),
    UNIQUE (member, personal_session),
    UNIQUE (member, consultation)
);

CREATE TABLE Session_Equipment (
    personal_training_session INTEGER REFERENCES Personal_Training_Session(personal_session_id) ON DELETE CASCADE,
    equipment                 INTEGER REFERENCES Equipment(equipment_id) ON DELETE CASCADE,
    PRIMARY KEY (personal_training_session, equipment)
);

-- =====================================================================
-- SAMPLE DATA
-- Every sample user has the password: password
-- =====================================================================

INSERT INTO User (id, name, phone, email, password_hash) VALUES
(1,  'Ana Ribeiro',     '912345671', 'ana.ribeiro@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2,  'Bruno Costa',     '912345672', 'bruno.costa@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(3,  'Carla Mendes',    '912345673', 'carla.mendes@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(4,  'Diogo Ferreira',  '912345674', 'diogo.ferreira@gym.pt',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(5,  'Eva Martins',     '912345675', 'eva.martins@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(6,  'Filipe Sousa',    '912345676', 'filipe.sousa@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(7,  'Gonçalo Almeida', '912345677', 'goncalo.almeida@gym.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(8,  'Helena Rocha',    '912345678', 'helena.rocha@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(9,  'Inês Carvalho',   '912345679', 'ines.carvalho@gym.pt',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(10, 'João Pinto',      '912345680', 'joao.pinto@gym.pt',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(11, 'Laura Gomes',     NULL,        'laura.gomes@gym.pt',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(12, 'Miguel Lopes',    NULL,        'miguel.lopes@gym.pt',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Users can have several roles (e.g. Bruno is admin + trainer, Carla is trainer + member)
INSERT INTO Administrator (id) VALUES (1), (2);

INSERT INTO Trainer (id, specialization, biography) VALUES
(2, 'Strength Training', 'Certified strength coach with 8 years of experience in powerlifting and functional strength.'),
(3, 'Yoga and Pilates',  'Yoga instructor focused on mobility, flexibility and posture.'),
(4, 'HIIT and Cardio',   'Former athlete specialised in high-intensity interval training and endurance.');

INSERT INTO Nutritionist (id, specialization, biography) VALUES
(5, 'Sports Nutrition',  'Nutritionist working with athletes on performance and recovery diets.'),
(6, 'Weight Management', 'Helps members build sustainable eating habits for healthy weight loss.');

INSERT INTO Member (id, registration_date) VALUES
(3,  '2026-09-01'),
(7,  '2026-09-05'),
(8,  '2026-09-12'),
(9,  '2026-10-01'),
(10, '2026-10-03'),
(11, '2026-10-20'),
(12, '2026-11-02');

INSERT INTO Fitness_Class (class_id, name, description, administrator) VALUES
(1, 'Yoga',                'Relaxing session focused on breathing, balance and flexibility.', 1),
(2, 'HIIT',                'Short, intense intervals to improve cardiovascular fitness.',      1),
(3, 'Spinning',            'Indoor cycling class set to music.',                               2),
(4, 'Pilates',             'Core strengthening and posture work.',                             1),
(5, 'Functional Training', 'Full-body exercises based on everyday movements.',                 2);

INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator) VALUES
(3, 1, '2026-09-01', 1),
(3, 4, '2026-09-01', 1),
(4, 2, '2026-09-15', 1),
(4, 3, '2026-10-01', 2),
(2, 5, '2026-09-01', 1),
(2, 2, '2026-11-01', 2);

INSERT INTO Class_Session (session_id, date, start_time, end_time, capacity, status, fitness_class) VALUES
(1, '2026-11-20', '09:00', '10:00', 15, 'Completed', 1),
(2, '2026-12-10', '09:00', '10:00', 15, 'Scheduled', 1),
(3, '2026-11-25', '18:00', '18:45', 12, 'Completed', 2),
(4, '2026-12-09', '18:00', '18:45',  2, 'Scheduled', 2),
(5, '2026-12-11', '19:00', '20:00', 20, 'Scheduled', 3),
(6, '2026-11-27', '10:00', '11:00', 10, 'Completed', 4),
(7, '2026-12-12', '10:00', '11:00', 10, 'Scheduled', 4),
(8, '2026-12-15', '17:00', '18:00',  8, 'Scheduled', 5),
(9, '2026-12-05', '19:00', '20:00', 20, 'Cancelled', 3);

-- Session 4 has capacity 2 and ends up full (useful to test the capacity rule)
INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status) VALUES
(7,  1, '2026-11-15', 'Active'),
(8,  1, '2026-11-16', 'Active'),
(9,  3, '2026-11-20', 'Active'),
(7,  3, '2026-11-21', 'Active'),
(10, 6, '2026-11-22', 'Active'),
(11, 6, '2026-11-22', 'Cancelled'),
(8,  4, '2026-12-01', 'Active'),
(9,  4, '2026-12-02', 'Active'),
(12, 2, '2026-12-01', 'Active'),
(3,  5, '2026-12-02', 'Active'),
(11, 7, '2026-12-02', 'Active'),
(7,  8, '2026-12-03', 'Active');

INSERT INTO Review (review_id, comment, date, rating, member, fitness_class, personal_session, consultation) VALUES
(1, 'Great way to start the day, very calm atmosphere.', '2026-11-20', 5, 7,  1, NULL, NULL),
(2, 'Good class, but the room was a bit crowded.',       '2026-11-21', 4, 8,  1, NULL, NULL),
(3, 'Exhausting but worth it!',                          '2026-11-25', 5, 9,  2, NULL, NULL),
(4, NULL,                                                '2026-11-26', 3, 7,  2, NULL, NULL),
(5, 'Helped a lot with my back pain.',                   '2026-11-28', 4, 10, 4, NULL, NULL),

INSERT INTO Review
(review_id, comment, date, rating, member, fitness_class, personal_session, consultation) VALUES
(1, 'Great way to start the day, very calm atmosphere.','2026-11-20', 5, 7, 1, NULL, NULL),
(2, 'Good class, but the room was a bit crowded.','2026-11-21', 4, 8, 1, NULL, NULL),
(3, 'Exhausting but worth it!','2026-11-25', 5, 9, 2, NULL, NULL),
(4, NULL, '2026-11-26', 3, 7, 2, NULL, NULL),
(5, 'Helped a lot with my back pain.','2026-11-28', 4, 10, 4, NULL, NULL),
(6, 'Excellent training session. The trainer was very helpful.','2026-11-19', 5, 7, NULL, 1, NULL),
(7, 'Great workout. The trainer helped me improve my technique.','2026-11-27', 5, 8, NULL, 2, NULL),
(8, 'I learned a lot about nutrition and meal planning.','2026-11-20', 5, 7, NULL, NULL, 1);

INSERT INTO Equipment (equipment_id, name, type, availability) VALUES
(1, 'Treadmill',            'Cardio',       'Available'),
(2, 'Rowing Machine',       'Cardio',       'Available'),
(3, 'Bench Press',          'Strength',     'In use'),
(4, 'Dumbbell Set 2-30 kg', 'Free Weights', 'Available'),
(5, 'Kettlebell Set',       'Free Weights', 'Available'),
(6, 'Spin Bike',            'Cardio',       'Maintenance'),
(7, 'Squat Rack',           'Strength',     'Available'),
(8, 'Yoga Mats',            'Accessories',  'Available');

INSERT INTO Personal_Training_Session (personal_session_id, date, start_time, end_time, status, member, trainer) VALUES
(1, '2026-11-18', '10:00', '11:00', 'Completed', 7,  2),
(2, '2026-11-26', '15:00', '16:00', 'Completed', 8,  4),
(3, '2026-12-08', '10:00', '11:00', 'Scheduled', 7,  2),
(4, '2026-12-08', '11:00', '12:00', 'Scheduled', 9,  2),
(5, '2026-12-10', '17:00', '18:00', 'Scheduled', 10, 3),
(6, '2026-12-04', '09:00', '10:00', 'Cancelled', 11, 4);

INSERT INTO Nutrition_Consultation (consultation_id, date, start_time, end_time, status, member, nutritionist) VALUES
(1, '2026-11-19', '14:00', '14:45', 'Completed', 7,  5),
(2, '2026-12-08', '11:00', '11:45', 'Scheduled', 7,  5),
(3, '2026-12-09', '16:00', '16:45', 'Scheduled', 8,  6),
(4, '2026-12-11', '09:30', '10:15', 'Scheduled', 12, 6);

INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES
(1, 3), (1, 4),
(2, 1), (2, 5),
(3, 7), (3, 4),
(4, 5),
(5, 2);
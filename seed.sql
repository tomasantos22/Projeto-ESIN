PRAGMA foreign_keys = ON;

-- All demo accounts use the password: demo1234
INSERT INTO User(id, name, phone, email, password) VALUES
(1, 'Carla Nunes',   '912000001', 'admin@gym.pt',  '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa'),
(2, 'Rita Moreira',  '912000002', 'rita@gym.pt',   '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa'),
(3, 'Miguel Costa',  '912000003', 'miguel@gym.pt', '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa'),
(4, 'Sofia Almeida', '912000004', 'sofia@gym.pt',  '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa'),
(5, 'João Ferreira', '912000005', 'joao@gym.pt',   '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa'),
(6, 'Ana Ribeiro',   '912000006', 'ana@gym.pt',    '$2b$12$OEBTVOE2Gfw.XFTcfLWn4.hHKdStvlyYl4N1RZrNuOWQkH88P57Oa');

INSERT INTO Member(id) VALUES (1),(2),(3),(4),(5),(6);
INSERT INTO Administrator(id) VALUES (1);
INSERT INTO Trainer(id, specialization, biography) VALUES
(1, 'Functional training', 'Carla manages the gym and also coaches functional training.'),
(2, 'Yoga and Pilates', 'Rita has 8 years of experience in mind-body classes.'),
(3, 'Cycling and HIIT', 'Miguel is a former athlete focused on high-intensity workouts.');
INSERT INTO Nutritionist(id, specialization, biography) VALUES
(4, 'Sports nutrition', 'Sofia helps members reach their goals with sustainable eating plans.');

INSERT INTO Fitness_Class(class_id, name, description, administrator) VALUES
(1, 'Yoga Flow', 'A gentle class to improve flexibility and balance.', 1),
(2, 'Spinning', 'Indoor cycling with music and intervals.', 1),
(3, 'HIIT', 'Short, intense circuits for strength and endurance.', 1),
(4, 'Pilates', 'Core strength and posture control.', 1);

INSERT INTO Trainer_Assignment(trainer, fitness_class, start_date, administrator) VALUES
(2, 1, '2026-09-01', 1), (2, 4, '2026-09-01', 1),
(3, 2, '2026-09-15', 1), (3, 3, '2026-09-15', 1), (1, 3, '2026-10-01', 1);

INSERT INTO Class_Session(session_id, date, start_time, end_time, status, fitness_class) VALUES
(1, '2026-11-20', '18:00', '19:00', 'Completed', 1),
(2, '2026-12-01', '18:00', '19:00', 'Scheduled', 1),
(3, '2026-12-03', '18:00', '19:00', 'Scheduled', 1),
(4, '2026-12-02', '07:30', '08:15', 'Scheduled', 2),
(5, '2026-12-04', '19:00', '19:45', 'Scheduled', 3),
(6, '2026-12-05', '10:00', '11:00', 'Scheduled', 4);

INSERT INTO Class_Enrollment(member, class_session, enrollment_date, status) VALUES
(5, 1, '2026-11-15', 'Active'), (6, 1, '2026-11-16', 'Active'),
(5, 2, '2026-11-25', 'Active'), (6, 4, '2026-11-25', 'Active'),
(6, 3, '2026-11-24', 'Cancelled');

INSERT INTO Review(comment, date, rating, member, fitness_class) VALUES
('Very relaxing, great instructor!', '2026-11-21', 5, 5, 1),
('Good class, a bit crowded.', '2026-11-21', 4, 6, 1);

INSERT INTO Equipment(equipment_id, name, type, availability) VALUES
(1, 'Treadmill', 'Cardio', 1), (2, 'Dumbbell set', 'Free weights', 1),
(3, 'Kettlebells', 'Free weights', 1), (4, 'Rowing machine', 'Cardio', 0),
(5, 'Bench press', 'Strength', 1);

INSERT INTO Personal_Training_Session(personal_session_id, date, start_time, end_time, status, member, trainer) VALUES
(1, '2026-12-02', '10:00', '11:00', 'Scheduled', 5, 3);
INSERT INTO Session_Equipment(personal_training_session, equipment) VALUES (1, 2), (1, 3);

INSERT INTO Nutrition_Consultation(date, start_time, end_time, status, member, nutritionist) VALUES
('2026-12-03', '15:00', '15:45', 'Scheduled', 6, 4);

PRAGMA foreign_keys = ON;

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

CREATE TABLE User (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    phone TEXT,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL
);

CREATE TABLE Member (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    registration_date TEXT NOT NULL DEFAULT (date('now'))
);

CREATE TABLE Trainer (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT,
    biography TEXT
);

CREATE TABLE Nutritionist (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE,
    specialization TEXT,
    biography TEXT
);

CREATE TABLE Administrator (
    id INTEGER PRIMARY KEY REFERENCES User(id) ON DELETE CASCADE
);

CREATE TABLE Fitness_Class (
    class_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    administrator INTEGER NOT NULL REFERENCES Administrator(id)
);

CREATE TABLE Trainer_Assignment (
    trainer INTEGER REFERENCES Trainer(id) ON DELETE CASCADE,
    fitness_class INTEGER REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    start_date TEXT NOT NULL,
    administrator INTEGER NOT NULL REFERENCES Administrator(id),
    PRIMARY KEY (trainer, fitness_class)
);

CREATE TABLE Class_Session (
    session_id INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Scheduled' CHECK (status IN ('Scheduled', 'Completed', 'Cancelled')),
    fitness_class INTEGER NOT NULL REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    CHECK (end_time > start_time)
);

CREATE TABLE Class_Enrollment (
    member INTEGER REFERENCES Member(id) ON DELETE CASCADE,
    class_session INTEGER REFERENCES Class_Session(session_id) ON DELETE CASCADE,
    enrollment_date TEXT NOT NULL DEFAULT (date('now')),
    status TEXT NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Cancelled')),
    PRIMARY KEY (member, class_session)
);

CREATE TABLE Personal_Training_Session (
    personal_session_id INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Scheduled' CHECK (status IN ('Scheduled', 'Completed', 'Cancelled')),
    member INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    trainer INTEGER NOT NULL REFERENCES Trainer(id) ON DELETE CASCADE,
    CHECK (end_time > start_time)
);

CREATE TABLE Nutrition_Consultation (
    consultation_id INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Scheduled' CHECK (status IN ('Scheduled', 'Completed', 'Cancelled')),
    member INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    nutritionist INTEGER NOT NULL REFERENCES Nutritionist(id) ON DELETE CASCADE,
    CHECK (end_time > start_time)
);

CREATE TABLE Equipment (
    equipment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    type TEXT NOT NULL,
    availability INTEGER NOT NULL DEFAULT 1 CHECK (availability IN (0, 1))
);

CREATE TABLE Review (
    review_id INTEGER PRIMARY KEY AUTOINCREMENT,
    comment TEXT,
    date TEXT NOT NULL DEFAULT (date('now')),
    rating INTEGER NOT NULL CHECK (rating >= 1 AND rating <= 5),
    member INTEGER NOT NULL REFERENCES Member(id) ON DELETE CASCADE,
    fitness_class INTEGER NOT NULL REFERENCES Fitness_Class(class_id) ON DELETE CASCADE,
    UNIQUE (member, fitness_class)
);

CREATE TABLE Session_Equipment (
    personal_training_session INTEGER REFERENCES Personal_Training_Session(personal_session_id) ON DELETE CASCADE,
    equipment INTEGER REFERENCES Equipment(equipment_id),
    PRIMARY KEY (personal_training_session, equipment)
);

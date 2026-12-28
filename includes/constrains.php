<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Função validateEnrollmentCapacityInsert verifica se uma sessão de aula tem capacidade disponível antes de inserir uma nova inscrição ativa

function validateEnrollmentCapacityInsert(
    PDO $pdo,
    int $classSession,
    string $status
): void {

// validateEnrollmentCapacityInsert = declarar função
// $pdo = ligação à base de dados
// $classSession = identificador da sessão em que queremos inscrever o membro
// $status = estado da inscrição (ex: 'Active', 'Cancelled')
// $stmt = statement ou instrução utilizada para preparar e executar consultas SQL

    // Só as inscrições ativas contam para a capacidade
    if ($status !== 'Active') {
        return;
    }

    // Consultar a capacidade máxima da sessão
    $stmt = $pdo->prepare(
        'SELECT capacity
         FROM Class_Session
         WHERE session_id = :session' // :session é um placeholder para o valor que será passado na execução da consulta
    );

    $stmt->execute([
        ':session' => $classSession
    ]);

    $capacity = $stmt->fetchColumn();

    // Verificar se a sessão existe
    if ($capacity === false) {
        throw new RuntimeException('A sessão da aula não foi encontrada.');
    }

    // Contar as inscrições ativas existentes
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM Class_Enrollment
         WHERE class_session = :session
         AND status = 'Active'"
    );

    $stmt->execute([
        ':session' => $classSession
    ]);

    $activeEnrollments = (int) $stmt->fetchColumn();

    // Verificar se a sessão atingiu a capacidade máxima
    if ($activeEnrollments >= (int) $capacity) {
        throw new RuntimeException('A sessão está cheia.');
    }
}

// Função validatePersonalTrainingOverlapInsert verifica se uma nova sessão de treino personalizado tem sobreposição com outras marcações

function validatePersonalTrainingOverlapInsert(
    PDO $pdo,
    string $date,
    string $startTime,
    string $endTime,
    int $member,
    int $trainer,
    string $status
): void {

    // As sessões canceladas não ocupam horários
    if ($status === 'Cancelled') {
        return;
    }

    // Verificar se existe sobreposição com outro treino personalizado do mesmo membro ou treinador
    // Só consideramos sessões que não estejam canceladas. O operador <> significa diferente de
    // Verificar se existe sobreposição com uma consulta de nutrição do mesmo membro
    // p é um alias para a tabela Personal_Training_Session, usado para simplificar a referência à tabela na consulta SQL
    // c substitui a tabela Nutrition_Consultation

    $stmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1
            FROM Personal_Training_Session p
            WHERE p.status <> 'Cancelled'
            AND p.date = :datePT
            AND (p.member = :member OR p.trainer = :trainer)
            AND :startTimePT < p.end_time
            AND :endTimePT > p.start_time
        )

        OR EXISTS (
            SELECT 1
            FROM Nutrition_Consultation c
            WHERE c.status <> 'Cancelled'
            AND c.date = :dateConsultation
            AND c.member = :memberConsultation
            AND :startTimeConsultation < c.end_time
            AND :endTimeConsultation > c.start_time
        )"
    );

    // Executa a consulta com os parâmetros fornecidos na base de dados
    $stmt->execute([
        ':datePT' => $date,
        ':member' => $member,
        ':trainer' => $trainer,
        ':startTimePT' => $startTime,
        ':endTimePT' => $endTime,

        ':dateConsultation' => $date,
        ':memberConsultation' => $member,
        ':startTimeConsultation' => $startTime,
        ':endTimeConsultation' => $endTime
    ]);

    // A consulta SQL retorna 1 se houver sobreposição e 0 caso contrário. O resultado é convertido para inteiro e armazenado na variável $hasOverlap
    $hasOverlap = (int) $stmt->fetchColumn();

    // Se existir uma sobreposição, impedir a marcação
    if ($hasOverlap === 1) {
        throw new RuntimeException(
            'Esta sessão de treino personalizado tem sobreposição com outra marcação.'
        );
    }
}

// Função validateConsultationOverlapUpdate verifica se há sobreposição antes de atualizar uma consulta de nutrição

function validateConsultationOverlapUpdate(
    PDO $pdo,
    int $consultationId,
    string $date,
    string $startTime,
    string $endTime,
    int $member,
    int $nutritionist,
    string $status
): void {

    // As consultas canceladas não ocupam horários
    if ($status === 'Cancelled') {
        return;
    }

    // Verificar sobreposição com outras consultas de nutrição do mesmo membro ou nutricionista
    // Excluir a própria consulta que está a ser atualizada
    // Verificar sobreposição com outros treinos personalizados do mesmo membro

    $stmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1
            FROM Nutrition_Consultation c
            WHERE c.consultation_id <> :currentConsultation
            AND c.status <> 'Cancelled'
            AND c.date = :dateConsultation
            AND (c.member = :memberConsultation
                 OR c.nutritionist = :nutritionist)
            AND :startTimeConsultation < c.end_time
            AND :endTimeConsultation > c.start_time
        )

        OR EXISTS (
            SELECT 1
            FROM Personal_Training_Session p
            WHERE p.status <> 'Cancelled'
            AND p.date = :datePT
            AND p.member = :memberPT
            AND :startTimePT < p.end_time
            AND :endTimePT > p.start_time
        )"
    );

    // Enviar os valores para a consulta SQL
    $stmt->execute([
        ':currentConsultation' => $consultationId,

        ':dateConsultation' => $date,
        ':memberConsultation' => $member,
        ':nutritionist' => $nutritionist,
        ':startTimeConsultation' => $startTime,
        ':endTimeConsultation' => $endTime,

        ':datePT' => $date,
        ':memberPT' => $member,
        ':startTimePT' => $startTime,
        ':endTimePT' => $endTime
    ]);

    // Obter o resultado da verificação
    $hasOverlap = (int) $stmt->fetchColumn();

    // Se existir uma sobreposição, impedir a atualização
    if ($hasOverlap === 1) {
        throw new RuntimeException(
            'Esta consulta de nutrição tem sobreposição com outra marcação .'
        );
    }
}

// Função validateReviewRequiresEnrollment verifica se um membro tem uma inscrição concluída numa aula de fitness antes de permitir que faça uma avaliação
function validateReviewRequiresEnrollment(
    PDO $pdo,
    int $member,
    int $fitnessClass
): void {

    // Verificar se o membro frequentou uma sessão concluída
    // pertencente à aula que pretende avaliar
    $stmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1
            FROM Class_Enrollment e
            JOIN Class_Session s
                ON s.session_id = e.class_session
            WHERE e.member = :member
            AND e.status = 'Completed'
            AND s.status = 'Completed'
            AND s.fitness_class = :fitnessClass
        )"
    );

    // Enviar os valores para a consulta SQL
    $stmt->execute([
        ':member' => $member,
        ':fitnessClass' => $fitnessClass
    ]);

    // Obter o resultado da verificação
    $hasEnrollment = (int) $stmt->fetchColumn();

    // Se não existir inscrição concluída, impedir a avaliação
    if ($hasEnrollment === 0) {
        throw new RuntimeException(
            'Só pode avaliar uma aula que tenha concluído.'
        );
    }
}

// Função validateReviewRequiresPersonalTraining verifica se um membro concluiu uma sessão de treino personalizado antes de permitir que faça uma avaliação
function validateReviewRequiresPersonalTraining(
    PDO $pdo,
    int $member,
    int $personalSession
): void {

    // Verificar se a sessão de treino personalizado pertence ao membro e está concluída
    $stmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1
            FROM Personal_Training_Session
            WHERE personal_session_id = :personalSession
            AND member = :member
            AND status = 'Completed'
        )"
    );

    // Enviar os valores para a consulta SQL
    $stmt->execute([
        ':personalSession' => $personalSession,
        ':member' => $member
    ]);

    // Obter o resultado da verificação
    $hasSession = (int) $stmt->fetchColumn();

    // Se não existir uma sessão concluída, impedir a avaliação
    if ($hasSession === 0) {
        throw new RuntimeException(
            'Só pode avaliar uma sessão de treino personalizado que tenha concluído.'
        );
    }
}

// Função validateReviewRequiresConsultation verifica se um membro concluiu uma consulta de nutrição antes de permitir que faça uma avaliação
function validateReviewRequiresConsultation(
    PDO $pdo,
    int $member,
    int $consultation
): void {

    // Verificar se a consulta de nutrição pertence ao membro e está concluída
    $stmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1
            FROM Nutrition_Consultation
            WHERE consultation_id = :consultation
            AND member = :member
            AND status = 'Completed'
        )"
    );

    // Enviar os valores para a consulta SQL
    $stmt->execute([
        ':consultation' => $consultation,
        ':member' => $member
    ]);

    // Obter o resultado da verificação
    $hasConsultation = (int) $stmt->fetchColumn();

    // Se não existir uma consulta concluída, impedir a avaliação
    if ($hasConsultation === 0) {
        throw new RuntimeException(
            'Só pode avaliar uma consulta de nutrição que tenha concluído.'
        );
    }
}
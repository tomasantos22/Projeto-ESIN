<?php
declare(strict_types=1);

function getDatabaseConnection(): PDO
{
    static $pdo = null; // Uma variável static dentro de uma função mantém o seu valor entre 
                        // diferentes chamadas dessa mesma função

    if ($pdo === null) { // Se a ligação à base de dados ainda não foi criada
        $dbPath = __DIR__ . '/../database/gym.db';

        if (!file_exists($dbPath)) {
            throw new RuntimeException(
                'O ficheiro da base de dados não foi encontrado: ' . $dbPath
            );
        }

        $pdo = new PDO('sqlite:' . $dbPath); // O operador . serve para juntar strings

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE, // Define o modo de erro para exceções
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE, // Define o modo de busca padrão para arrays associativos
            PDO::FETCH_ASSOC
        );

        $pdo->exec('PRAGMA foreign_keys = ON'); // Ativa a verificação de chaves estrangeiras
    }

    return $pdo;
}

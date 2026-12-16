<?php
declare(strict_types=1);

// A função e() serve para proteger os dados antes de os apresentar numa página HTML, 
// evitando que um utilizador malicioso insira código HTML ou JavaScript no site (XSS).
// Devemos usar esta função em todos os valores que vêm da base de dados ou do utilizador
//  <p><?= e($user['name'])

function e(?string $text): string // ?string significa que o parâmetro pode ser uma string 
                                  // ou null e retornar uma string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// A função redirect() serve para redirecionar o utilizador para outra página 
// e interromper a execução do ficheiro PHP atual

function redirect(string $url): void // Recebe o endereço da página para onde queremos redirecionar
{
    header('Location: ' . $url); // header() envia um cabeçalho HTTP para o navegador
    exit;
}
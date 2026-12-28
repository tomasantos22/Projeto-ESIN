<?php
  // Função para validar a data e as horas de uma marcação (treino ou consulta).
  // Está num ficheiro à parte porque é usada pelas duas ações de marcar
  // (action_book_training.php e action_book_consultation.php).

  // Verifica se a data é válida e é de hoje em diante, e se as horas são válidas
  // e a hora de fim é depois da hora de início. Devolve true ou false.
  // Usa as funções date() e time() do SQLite (slides de SQL DDL, funções de datas):
  // se o texto não for uma data ou hora válida, elas devolvem NULL e a comparação também dá NULL.
  // Impacto no site: não se consegue marcar no passado, com o fim antes do início
  // ou com datas/horas inventadas (ex.: "abcdefghij" ou "ab:cd").
  function isValidBookingTime($date, $start, $end) {
    global $dbh;
    // Este SELECT não lê nenhuma tabela: só faz as duas comparações e devolve 1 (verdade) ou 0 (falso)
    $stmt = $dbh->prepare(
      "SELECT date(?) >= date('now') AS date_ok,
              time(?) < time(?) AS times_ok"
    );
    $stmt->execute(array($date, $start, $end));
    $row = $stmt->fetch();
    // Só é válido se as duas comparações derem 1 (verdadeiro)
    if ($row['date_ok'] == 1 && $row['times_ok'] == 1) {
      return true;
    }
    return false;
  }
?>

<?php
  // Função para validar a data e as horas de uma marcação (treino ou consulta).

  // Verifica se a data é válida e é de hoje em diante, e se as horas são válidas
  // e a hora de fim é depois da hora de início. Devolve true ou false.
  // Usa as funções date() e time() do SQLite (slides de SQL DDL, funções de datas):
  // se o texto não for uma data ou hora válida, elas devolvem NULL e a comparação também dá NULL.
  function isValidBookingTime($date, $start, $end) {
    global $dbh;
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

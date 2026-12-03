<?php


///    $opcao_maiusc ="çubstituir";


function semAcento(string $texto): string
{
    $texto = transliterator_transliterate('Any-Latin; Latin-ASCII', $texto);
   ///    return strtoupper(trim($texto));

    return  trim($texto);


}



$opcao_maiusc ="AÇÃO";   
$opcao_maiusc ="AÇao";   


$opcao_maiusc =  semAcento("$opcao_maiusc");   



if( preg_match('/\A(?:DESCARREGAR|SUBSTITUIR|ACAO)\z/ui', $opcao_maiusc) === 1 ) {
    // Seu código aqu   

      echo "<p style=\"color:#FF00FF;font-weight:bold;\">-->>  DEU CERTO  $opcao_maiusc   <<-- </p> ";

} else {
  
      echo " NÃO ACEITOU ISSO  ERRO <b>FALHA</b> $opcao_maiusc  ";
}

?>






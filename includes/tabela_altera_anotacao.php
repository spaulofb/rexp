<?php
//
/**   Verificando se session_start - ativado ou desativado   */
if(!isset($_SESSION)) {
   session_start();
}
//
/**   Conexao com o banco:  alterar Anotacao de um Projeto - 20261207    */
//
/**  Conexao/Mysqli   */
$conex = $_SESSION["conex"];
//
//
/****  Verificando essa SESSAO importante 
///       Caso NAO exista criar - alterado em 20171031
****/
if( ! isset($_SESSION["url_central"]) ) {
    echo  mb_convert_encoding("ERRO: falha grave sessão url_central não existe.", 'ISO-8859-1', 'UTF-8');
    exit();
}
$url_central = $_SESSION["url_central"];
//
//  Mensagens para enviar
$msg_erro = "<span class='texto_normal' style='color: #000; text-align: center; ' >";
$msg_erro .= "ERRO:&nbsp;<span style='color: #FF0000; text-align: center; ' >";

$msg_ok = "<span class='texto_normal' style='color: #000; text-align: center;' >";
$msg_ok .= "<span style='color: #FF0000; padding: 4px;' >";

$msg_final="</span></span>";
//  Final - Mensagens para enviar
//
$campos_query = "*";
//
// Declaracao da pagina inicial
$pagina = $_SESSION["pagina"];
$incluir_arq="";
if( isset($_SESSION["incluir_arq"]) ) {
    $incluir_arq=$_SESSION["incluir_arq"];  
} else {
    echo "ERRO: SESSION incluir_arq desativada.";
    exit();
}
//
//  functions/PHP
require_once("{$incluir_arq}includes/functions.php");  
//
// Declaracao da pagina inicial
//  $pagina = $_SESSION["pagina"];
//
// Verificando pagina menor que 1
if( intval($pagina)<1 ) {
    $pagina="1";
}
//  Maximo de registros por pagina
//  $maximo = 16;
$maximo=10;
//
// Calculando o registro inicial
$inicio = $pagina - 1;
$inicio = $maximo * $inicio;
//
/**   Verifica se existe quantidade de registros informada na sessão.   */
if (isset($_SESSION["num_rows"])) {
    //
    if (intval($_SESSION["num_rows"]) >= 1) {  
        //
        // Confirma que o SELECT produziu um resultado válido.
        if( !($resultado_outro instanceof mysqli_result) ) {
            throw new RuntimeException(
                "O SELECT não produziu um resultado mysqli válido."
            );
        }
        //
        // Confirma que a quantidade de registros por página é válida.
        if (!isset($maximo) || !is_numeric($maximo)) {
            throw new RuntimeException(
                "A variável \$maximo deve conter um número inteiro positivo."
            );
        }
        //
        $maximo = (int) $maximo;
        //
        if ($maximo <= 0) {
            throw new RuntimeException(
                "A variável \$maximo deve ser maior que zero."
            );
        }
        // 
        unset($_SESSION["num_rows"]);
        //
        // Conta os registros retornados pelo SELECT.
        $total_regs = mysqli_num_rows($resultado_outro);
        //
        $_SESSION["total_regs"] = $total_regs;
        //
        // Mantém a leitura de uma linha, como no código original.
        // Atenção: essa chamada avança o cursor do resultado.
        $_SESSION["row"] = mysqli_fetch_array($resultado_outro);
        //
        $_SESSION["passou"] = 1;
        //
        // Calcula o número da última página.
        $_SESSION["pagina_final"] = (int) ceil(
            $total_regs / $maximo
        );  
        //
    }
    //
}
//
//  Total  de registros encontrados
$row=$_SESSION["row"]; 
$total_regs = $_SESSION["total_regs"];
//
$usuario_conectado = $_SESSION["usuario_conectado"];  
//
/**   Verificando a variavel total_regs menor ou igual a 0 (Zero)  */
if( intval($total_regs)<=0 ) {
    echo "<p class='titulo_usp' >Nenhum registro encontrado.</p>";
} else {
    // 
    //  $strQuery   = "SELECT $campos_query $final_query ORDER BY RAND($seed) LIMIT $inicio,$maximo";  
	//  $strQuery   = "SELECT $campos_query from  $temp_usuario ORDER BY RAND($seed) LIMIT $inicio,$maximo";  
    //  Tabela temporaria
    /***
           Verificando SESSION  table_temp_editar  -  20180615
    ***/   
    if( ! isset($_SESSION["table_alterar_anotacao"]) ) {
        //
        $terr="Falha SESSION table_alterar_projeto não definida.";
        echo $funcoes->mostra_msg_erro(mb_convert_encoding("$terr", 'ISO-8859-1', 'UTF-8'));
        exit();
    }
    ///  Tabela Temporaria
    $table_alterar_anotacao=$_SESSION["table_alterar_anotacao"];    
    ///
    $num_fields=0; $m_ordenar="nome";    
    /**  
    *      Selecionando os campos da Tabela Temporaria
    *      Executando Select/MySQL
    *     Utilizado pelo Mysql/PHP - IMPORTANTE 20180614      
    *    mysqli_query($conex,"SET NAMES 'utf8'");
    *    mysqli_query($conex,'SET character_set_connection=utf8');
    *    mysqli_query($conex,'SET character_set_client=utf8');
    *     mysqli_query($conex,'SET character_set_results=utf8');    
    */
    //
    /** IMPORTANTE:  mysqli_set_charset palavras com acento   */
    mysqli_set_charset($_SESSION["conex"], "utf8mb4");
    //                         
	$strQuery="SELECT $campos_query FROM  $table_alterar_anotacao  LIMIT $inicio,$maximo";  
	$query      = mysqli_query($_SESSION["conex"],$strQuery);
    if( ! $query ) {
        /**  die('ERRO: Sem resultado - Select - falha: '.mysqli_error($_SESSION["conex"]));    */
        $terr="&nbsp;Sem resultado - Select - falha:&nbsp;db/mysqli&nbsp;"; 
        $msg_erro .= "$terr".mysqli_error($_SESSION["conex"]).$msg_final;
         echo $msg_erro;  
         exit();          
    }
    // Nr. de registros
    $num_rows = mysqli_num_rows($query);
    //
    //   Pegando os nomes dos campos  do primeiro Select
    $num_fields=mysqli_num_fields($query);  ///  Obtem o numero de campos do resultado
    $td_menu = $num_fields+1;                
    // 
    /**   Parte tentando pegar o tamanho maior da coluna (campo)    */
    //
    // Confirma que $query contém um resultado válido.
    if( !($query instanceof mysqli_result)) {
        throw new RuntimeException(
            "A variável \$query não contém um resultado válido do SELECT."
        );
    }
    /**  Final -  if( !($query instanceof mysqli_result)) {  */
    //
    $max_length = "";
    $fields = [];
    $num_fields = mysqli_num_fields($query);
    for( $i = 0; $i < $num_fields; $i++) {  
        //
        // Pega as informações e o nome do campo.
        $campo = mysqli_fetch_field_direct($query, $i);
        $fields[$i] = $campo->name;
        //
        // Protege o nome da coluna com crases.
        $nome_campo = "`" . str_replace("`", "``", $fields[$i]) . "`";
        //
        // Monta o cálculo do maior tamanho de cada campo.
        $max_length .= " MAX(LENGTH(TRIM($nome_campo))) AS campo$i ";
        //
        if ($i < ($num_fields - 1)) {
            $max_length .= ", ";
        }
        //
        if ($fields[$i] == "codautor") {
            $ncodautor = $fields[$i];
        }  
        //
    }   
    /**   Final - for( $i = 0; $i < $num_fields; $i++) {  */
    //
    //   Selecionando o maximo espaco ocupado em cada campo da tabela
    $sqlcmd="SELECT $max_length FROM  $table_alterar_anotacao   ";
    $result_max_length = mysqli_query($_SESSION["conex"],$sqlcmd);          
    //
    if( ! $result_max_length ) {  
        //
        /**   die('ERRO: Select maximo tamanho dos campos da tb  $table_alterar_anotacao - falha: '.mysqli_error($_SESSION["conex"]));  */
        $terr="&nbsp;Select maximo tamanho dos campos da tabela  $table_alterar_anotacao - falha:&nbsp;db/mysqli&nbsp;";
        $msg_erro .= "$terr".mysqli_error($_SESSION["conex"]);
        echo $msg_erro.$msg_final;  
        //
        exit();          
        //
    }    
    //
    $num_rows = (int) strlen(trim($num_rows)); 
    $campo_n=2;
    /***  Como repetir uma string ou caractere 
              um numero determinado de vezes    
    **/
    $n_simbolo = "&nbsp;"; 
    $n_simbolo = str_repeat($n_simbolo,$num_rows);
    if( intval($num_rows)<=1 ) $n_simbolo = "";
    //  FINAL do tamanho do campo
    //
    // Iniciando TABELA de dados
    /**   opcionalmente, imprimir um cabe?alho em negrito na parte superior da tabela   */
    //  $m_function="enviando_dados";    
    $m_function=$_SESSION["m_function"];
    ///  Alterado 20261207
    ///  $campos_fora = array("ARQUIVO","DATA","PROJETO_TITULO","AUTOR","PROJETO_AUTOR");
    //// $campos_fora = array("ARQUIVO","PROJETO_TITULO","AUTOR","PROJETO_AUTOR","DETALHES");
    $campos_fora = array("ARQUIVO","PROJETO_TITULO","AUTOR","PROJETO_AUTOR","ALTERA","ALTERADA","DETALHES");    
    ////  $cabecalho_array = array("DATA");
    $cabecalho_array = array("DATA","DETALHES");
    $align_right_array=array("CIA","NR","NUMPROJETO","NA");
    ///    
    echo "<div id='div_pagina' class='div_pagina' style='margin-left: 1px;width: 99%;height: 100%;'>";
    echo $_SESSION["titulo"];
    echo "<table class='div_pagina' style='margin-left: 3px;' cellpadding='1' cellspacing='2' >";
    echo "<tr>";
    for( $column_num = 0; $column_num < $num_fields; $column_num++ ) {
          //
          $field_name = $fields[$column_num]; $text_align="left";
          $field_name_upper=strtoupper(trim($field_name));
          /**   if( $field_name_upper=='ARQUIVO' or $field_name_upper=='DATA' or $field_name_upper=='DETALHES' ) $text_align="center";  */
          //  
          if( in_array($field_name_upper,$campos_fora) ) continue;
          //
          if( $field_name_upper=='NR' ) $field_name="Nr";
          // if( $field_name_upper=='DETALHES' ) $text_align="center"; 
          if( $field_name_upper=='NA' ) $field_name="NA";
          if(  in_array($field_name_upper,$cabecalho_array) ) $text_align="center";
          $campo_nome=mb_convert_encoding(ucfirst($field_name), 'ISO-8859-1', 'UTF-8');
          //
          if( preg_match("/^Nr{1}$|^N$|^NA$|^Np{1}$|^NUM$|^CIP$/i",$field_name) ) {
              echo "<th  class='font_size_family' style='text-align: $text_align; background-color: #00FF00; border: 1px solid #000000;' >"
                    ."$campo_nome</th>";
          } else {
              echo "<th class='font_size_family' style='text-align: $text_align; background-color: #00FF00; border: 1px solid #000000;' >"
                    ."$campo_nome</th>";
          }    
          //    
    }
    echo "</tr>";
    //
    // print the body of the table
    $conjunto = $_SESSION["conjunto"];
    $conta_linha=0; $sem_link=0;
    while( $linha = mysqli_fetch_row($query) ) {
          //
          // Atualizado em 20180911 - cia por na (Numero da Anotacao no Projeto)       
          // $m_nr=$valor=htmlentities(trim(mysql_result($query,$conta_linha,"cia")));
          //  $m_nr=$valor=htmlentities(trim(mysqli_result($query,$conta_linha,"na")));
          //  $m_nr=$valor=mysqli_result($query,$conta_linha,"na");
          $m_nr=$valor=mysqli_result($query,$conta_linha,"NA"); 
          //
       ?>       
       <tr align="left"  class="font_size" >
       <?php
        //
        $a_link = "$usuario_conectado#anotacao#$cip#$m_nr";
        for( $column_num=0; $column_num<$num_fields; $column_num++ ) {
             // 
             $text_align="left";  
             $field_name_upper = strtoupper(trim($fields[$column_num]));             
             if( in_array($field_name_upper,$campos_fora) ) continue;
             //
             //  if( strtoupper($field_name)=='RELATEXT' ) {
             if( $column_num<1 ) $selecionado=$linha[$column_num];
             //   if( strtoupper($field_name)=='ARQUIVADO_COMO' ) {           
             if( $field_name_upper=='DETALHES' ) {
                 //
                 $valor=$linha[$column_num]; 
                 $text_align="center";
                 $detalhes="<img src='../imagens/enviar.gif' alt='Mostrar detalhes dessa Anotação'  style='text-align: center; vertical-align:text-bottom;'  >";  
              ?>                        
                <td id="tr_itemOn" class="itemOn" onmouseover="javascript: mouse_over_menu(this);"  onmouseout="javascript: mouse_out_menu(this);" 
                     style="text-align: <?php echo $text_align;?>; white-space:nowrap; font-weight: bold; border: 1px solid #000000;">
              <?php
                 //
                  $cmdhtml2 = "<a href='#' onclick='javascript: {$m_function}(\"DETALHES\",\"$m_nr\",\"$a_link\");return true;'  "
                        ."  id='detalhes'  class='linkum'   "
                        ."  title='Clicar'  style='color:#000000; text-align: center; vertical-align:top; line-height:normal;' >";  
                  $cmdhtml2 .=$detalhes."</a>";
                  $cmdhtml2 .="</td>";
                  echo $cmdhtml2;                  
                 //
             } else if( preg_match("/ITULO|TÍTULO/i",$field_name_upper) ) {
                 //
                 //  $valor=htmlentities(trim(mysql_result($query,$conta_linha,"relatext")));                   
                 $valor=htmlentities(trim(mysqli_result($query,$conta_linha,"nr")));                                   
                 $titulo=$linha[$column_num];
                ?>                        
                <td id="tr_itemOn" class="itemOn" onmouseover="javascript: mouse_over_menu(this);"  onmouseout="javascript: mouse_out_menu(this);"   style="text-align: left; white-space: nowrap; padding: .3em; font-weight: bold; border: 1px solid #000000;" >
              <?php
                 //
                 $cmdhtml = "<a href='#' onclick='javascript: {$m_function}(\"DESCARREGAR\",\"$m_nr\",\"$a_link\");return true;'  "
                        ."  id='relattext'  class='linkum'   "
                        ."  title='Clicar'  style='color:#000000; text-align: center; vertical-align:top; line-height:normal;' >";  
                 $cmdhtml .=$titulo."</a>";
                 $cmdhtml .="</td>";
                 echo $cmdhtml;
                 //
             } else {
                //
                if( $field_name_upper=='DATA' ) $text_align="center";
                //
                // Encontrar campo nesse array
                if( in_array("$field_name_upper",$align_right_array) ) $text_align="right";
                // 
                //  $valor=$linha[$column_num];    
                $valor=$linha[$column_num];    
                ?>                        
                <td style="text-align: <?php echo $text_align;?>; white-space: nowrap; padding: .3em; font-weight: bold; border: 1px solid #000000;" >
                <?php
                  $cmdhtml = "<a href='#' onclick='javascript: {$m_function}(\"DESCARREGAR\",\"$m_nr\",\"$a_link\");return true;'  "
                        ."  id='relattext'  class='link_href'   title='Clicar'  "
                        ."  style='color:#000000; text-align: center; vertical-align:top; line-height:normal;' >";  
                  $cmdhtml .=$valor."</a>";
                  $cmdhtml .="</td>";
                  echo $cmdhtml;
             }
             //   
        } 
        /**   Final - for( $column_num=0; $column_num<$num_fields; $column_num++ )      */ 
        //
        ?>
        </tr>
       <?php
       $conta_linha++;
       //
    }  
    /**   Final -  while( $linha = mysql_fetch_row($query) )   */
    // 


/**  
 *    echo  "ERRO: tabela_altera_anotacao/368  -->> TODOS   \$total_regs = $total_regs <br>  "
 *         ."   \$projeto_autor = <b>$projeto_autor</b>  \$total_regs = $total_regs -->>  \$alterar = $alterar  <br>"
 *           ." -->> \$num_fields = $num_fields <<-->> \$projeto_titulo = $projeto_titulo <<-->>   \$opcao_maiusc = $opcao_maiusc <<---  "
 *            ."  ->>  \$row = ".count($row)."  <<<---<br>  -->>  \$num_rows = <b>$num_rows</b>  -->>  \$num_fields = $num_fields ";
 *   exit(); 
 * 
 */    
  




   /// Calculando pagina anterior
    $menos = $pagina - 1;

    // Calculando pagina posterior
    $mais = $pagina + 1;

    $pgs = ceil($total_regs/$maximo);
    
    /// $pgs = 10;
    if( intval($pgs)>10 ) $pgs=10;
    //
    //  Total de paginas
    $_SESSION["numero_de_pags"] = (int) ($total_regs/$maximo);
    $_SESSION["valor_com_pags"] = (int) ($_SESSION["numero_de_pags"]*$maximo);
    if( $_SESSION["valor_com_pags"]<$total_regs ) $_SESSION["numero_de_pags"]++;
    ///
    if( intval($pgs)>1 ) {
        //
        $td_menu=$td_menu*2;
        $font_size_family="font-size: small; font-family: Arial, Helvetica, Times, Courier, Georgia, monospace;"; 
        echo "<tr style='width: 100%; text-align: center;  margin-bottom: 0px;  padding-bottom: 0px; '  >";
        echo  "<td class='table_td' colspan=".$td_menu." style='text-align: center;' align='center'>";
        echo  '<table border="0"  cellpadding="1"  cellspacing="0"  align="center" style="margin-top: 0px; padding-top: 0px; " >';    
        echo "<tr  style='padding: 0px;' >";
        echo  "<td style='".$font_size_family."' >";  
        //
        // Mostragem de pagina
        //  Pagina inicial
        if( intval($total_regs)>0 && intval($menos)>0 ) {  
             //
             $iniciando="0";
             echo "&nbsp;<a href='javascript: $m_function(\"Lista\",\"$iniciando\");'  "
                ." class='texto_paginacao' style='cursor: pointer;' alt='Clicar' >in&iacute;cio</a>&nbsp;";
         }  
         //
         //  Pagina anterior
        if( intval($menos)>0 ) {
            //
            // echo "<a href=\"?pagina=$menos&seed=$seed\" class='texto_paginacao'>anterior</a> ";
            // echo "<a href=\"$pagina_atual?pagina=$menos\" class='texto_paginacao'>anterior</a>&nbsp;";
            // echo "<a href=\"?pagina=$menos\" class='texto_paginacao'>anterior</a>&nbsp;";
            echo  "<a href='javascript: $m_function(\"Lista\",\"$menos\");' "
                      ." class='texto_paginacao'  title='Clicar' >anterior</a>&nbsp;";
            //
        }
        //
        // Listando as paginas
        $n_pags=8;
        if( $_SESSION["valor_com_pags"]==$pagina ) {
             $pag_id=$pagina-$n_pags;
             if( intval($pag_id)<1 ) $pag_id=1;
        } else {
             $pag_id=$pagina;   
        }
        //
        for( $i=1;$i <= $n_pags; $i++ ) {
             $pag_id++;
             if( $pag_id<=$_SESSION["numero_de_pags"] ) {
                 if( $pag_id != $pagina) {
                       echo  "<a href='javascript: $m_function(\"Lista\",\"$pag_id\");' "
                                 ." class='texto_paginacao'  title='Clicar' >"
                                 ."$pag_id</a>&nbsp;";
                 } else {
                      echo "&nbsp;<span class='texto_paginacao_pgatual'>".$pag_id."</span>&nbsp;";  
                 } 
             }     
        }
        /**    Final - for( $i=1;$i <= $n_pags; $i++ ) { */
        //
        // Proxima pagina
        //  if($mais <= $pgs) {
        if( $mais<=$_SESSION["numero_de_pags"] || ($inicio+$maximo)<$total_regs ) {
             echo  "<a href='javascript: $m_function(\"Lista\",\"$mais\");'   "
                   ." class='texto_paginacao'  title='Clicar'  >pr&oacute;xima</a>&nbsp;";
        }
        //
        //  Ultima pagina
        $ultima_pagina = (int) $_SESSION["pagina_final"];
        if( $ultima_pagina!=$pagina && ($inicio+$maximo)<$total_regs ) {
             echo  "&nbsp;<a href='javascript: $m_function(\"Lista\",\"$ultima_pagina\");' "
                   ." class='texto_paginacao'   title='Clicar'  >final</a>";
        }
        echo "</td></tr></table>";
        echo "</td></tr>";
        //
    }  
    /// Final - if \$pgs
    echo "</TABLE>"; 
    echo "</div>";
    //
    /// <!--  FINAL da Tabela de dados  -->
    //
}   
//
?>
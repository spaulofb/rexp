<?php
//
//  AJAX da opcao Alterar  - Servidor PHP para alterar Anotacao do PROJETO
//
//  LAFB&SPFB110908.1151
#
ob_start(); /* Evitando warning */
///
///  Verificando se session_start - ativado ou desativado
if(!isset($_SESSION)) {
   session_start();
}
//
// set IE read from page only not read from cache
//  header ("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // sempre modificada
header("Pragma: no-cache"); // HTTP/1.0
header("Cache: no-cache");
//  header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
// For?a a recarregamento do site toda vez que o navegador entrar na p?gina
//  header("http-equiv='Cache-Control' content='no-store, no-cache, must-revalidate'");   
header("Cache-Control: no-store, no-cache, must-revalidate");
/// IMPORTANTE: para acentuacao php
header("Content-type: text/html; charset=utf-8");
//
//  header("Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0")
//   Colocar as datas do Cadastro do Usuario e a validade
date_default_timezone_set('America/Sao_Paulo');
///
ini_set('default_charset','UTF-8');
//
//  $_POST = array_map(utf8_decode, $_POST);
///  extract: Importa variáveis para a tabela de símbolos a partir de um array 
extract($_POST, EXTR_OVERWRITE);  
//
///  Mensagens para enviar
$msg_erro = "<span class='texto_normal' style='color: #000; text-align: center; ' >";
$msg_erro .= "ERRO:&nbsp;<span style='color: #FF0000; text-align: center; ' >";

$msg_ok = "<span class='texto_normal' style='color: #000; text-align: center;' >";
$msg_ok .= "<span style='color: #FF0000; padding: 4px;' >";

$msg_final="</span></span>";
// Final - Mensagens para enviar 

//
//  Verificando SESSION incluir_arq
if( ! isset($_SESSION["incluir_arq"]) ) {
     $msg_erro .= mb_convert_encoding("Sessão incluir_arq não está ativa.", 'ISO-8859-1', 'UTF-8').$msg_final;  
     echo $msg_erro;
     exit();
}
$incluir_arq=$_SESSION["incluir_arq"];

///   Colocar as datas do Cadastro do Usuario e a validade
date_default_timezone_set('America/Sao_Paulo');
$_SESSION["data_de_hoje"]=date("d/m/Y");
$data_de_hoje = $_SESSION["data_de_hoje"];
///
///  Par?metros de controle para esse processo:
if( isset($_POST['cip']) ) $cip = $_POST['cip'];
if( isset($_SESSION["usuario_conectado"]) ) {
     $anotador = $_SESSION["usuario_conectado"];
     $usuario_conectado = $_SESSION["usuario_conectado"];      
} elseif( ! isset($_SESSION["usuario_conectado"]) ) {
     $anotador = "";
     $usuario_conectado = "";          
}
//
$opcao="" ; 
if( isset($_POST['grupoanot']) ) {
   $opcao = $_POST['grupoanot'];   
}
//
$op_selcpoid="" ;   
if( isset($_POST['op_selcpoid']) ) {
   $op_selcpoid = $_POST['op_selcpoid'];   
} 
//
$op_selcpoval="" ;  
if( isset($_POST['op_selcpoval']) ) {
   $op_selcpoval = $_POST['op_selcpoval'];   
}
//
/**  IMPORTANTE: atualizado em 20261203   */
//          Conectando
//   $elemento=5; $elemento2=6;
//  include("/var/www/cgi-bin/php_include/ajax/includes/conectar.php");     
//  include("php_include/ajax/includes/conectar.php");          
//    require("{$incluir_arq}includes/conectar.php");  
//

/***
*     Caso NAO houve ERRO  
*      INICIANDO CONEXAO - PRINCIPAL
***/
require_once("{$_SESSION["incluir_arq"]}inicia_conexao.php");
//
/**  Conexao/Mysqli   */
$conex = $_SESSION["conex"];
//
//   require_once("php_include/ajax/includes/tabela_pa.php");
include_once("{$_SESSION["incluir_arq"]}includes/tabela_pa.php");
//
if( isset($_SESSION["array_pa"]) ) $array_pa=$_SESSION["array_pa"];        
//
//  INCLUINDO CLASS - 
require_once("{$incluir_arq}includes/autoload_class.php");  
$funcoes=new funcoes();
//  
function semAcento(string $texto): string
{
    $texto = transliterator_transliterate('Any-Latin; Latin-ASCII', $texto);
    return strtoupper(trim($texto));
}
//
//  $opcao_maiusc =strtoupper(trim($opcao)); 
$opcao_maiusc =  semAcento("$opcao");
//
/**   Arquivo da tabela de consulta projeto - Importante   */
$arq_tab_altera_anotacao="{$incluir_arq}includes/tabela_altera_anotacao.php";
//
if( preg_match('/\A(DESCARREGAR|SUBSTITUIR)\z/iu', $opcao_maiusc) === 1 ) { 
    //
  //  if( $opcao_maiusc=="DESCARREGAR" or $opcao_maiusc=="SUBSTITUIR" )  {
    //
    /**   Define o tempo m?ximo de execu??o em 0 para as conex?es lentas  */
    // 
    set_time_limit(0);
    $post_array = array("grupoanot","val","m_array");   
    for( $i=0; $i<count($post_array); $i++ ) {
        //
        $xyz = $post_array[$i];
        //
        /**   Verificar strings com simbolos: # ou ,   para transformar em array PHP   */
        if (isset($_POST[$xyz]) && is_string($_POST[$xyz])) {
            $div_array_por = ($xyz === 'm_array') ? '#' : ',';
            $raw = trim($_POST[$xyz]);

            // Exemplo: se a entrada chega em UTF-8 e o sistema/banco usa ISO-8859-1:
            // $raw = mb_convert_encoding($raw, 'ISO-8859-1', 'UTF-8');

            if (stripos($raw, $div_array_por) === false) {
                $$xyz = $raw;
            } else {
                $$xyz = array_map('trim', explode($div_array_por, $raw));
            }
        }
        //
    }    
    /**  Final - for( $i=0; $i<count($post_array); $i++ ) { */
    //  
    //  UPLOAD -  do Servidor para maquina local
    if( $opcao_maiusc=="DESCARREGAR" )  {
        //
        /**   Garanta que $conex seja uma instância válida de mysqli (evite depender de conexão aberta em $_SESSION)  */
        // 
        $conex->set_charset("utf8mb4");
        //  Projeto
        $cip = $m_array[2];
        //  Anotacao
        $n_anotacao = $val;
        //
        /**  Selecionando os dados da Anotacao do Projeto escolhida  */
        $sql = "
            SELECT
                a.numero, a.alteraant, a.alteradapn, a.autor,
                a.titulo AS titulo_anotacao,
                a.testemunha1,
                a.testemunha2,
                CONCAT(?, '#', a.numero) AS Detalhes,
                b.nome AS Anotador,
                DATE_FORMAT(a.data, '%d/%m/%Y') AS Data,
                a.relatext
            FROM `{$bd_2}`.anotacao AS a
            INNER JOIN `{$bd_1}`.pessoa AS b ON a.autor = b.codigousp
            INNER JOIN `{$bd_2}`.projeto AS c ON a.projeto = c.cip
            WHERE a.projeto = ?
            AND a.numero = ?
        ";
        $stmt = $conex->prepare($sql);
        if( !$stmt ) {
            throw new RuntimeException('Erro ao preparar consulta: ' . $conex->error);
        }
        $stmt->bind_param('sii', $cip, $cip, $n_anotacao);
        $stmt->execute();
        $result = $stmt->get_result();
        //  $rows = $result->fetch_all(MYSQLI_ASSOC);
        $rows = $result->fetch_array();
        $n_regs = $result->num_rows;
        //
        //  Verifica variavel 
        if( intval($n_regs)>0 ) {
            //
            //$array_nome0=$result->fetch_array();
            // foreach( $array_nome0 as $cpo_nome => $cpo_valor ) {
            foreach( $rows as $cpo_nome => $cpo_valor ) {
                 $$cpo_nome=$cpo_valor;
            }
            //  unset($array_nome0);
            unset($rows);

        }  
        /**  Final - if( intval($n_regs)>0 ) {  */
        //
        //  Anotador da Anotacao do Projeto
        if( isset($autor) ) {
            $_SESSION["anotador_codigousp"]=$autor;
        } 
        //
        //  Nome do arquivo da Anotacao
        if( isset($relatext) ) {
            $_SESSION["arquivado_como"]=$arquivado_como=$relatext;
        } 
        //
        /**  Select/Mysqli - Projeto  */
        $sqlcmd1 = "SELECT autor as autor_projeto, titulo as projeto_titulo,  
                  fonterec, fonteprojid, numprojeto FROM $bd_2.projeto 
                   WHERE cip=?  ";
        $stmt = $conex->prepare($sqlcmd1);
        if( !$stmt ) {
            throw new RuntimeException('Erro ao preparar consulta: '.$conex->error);
        }
        $stmt->bind_param('i', $cip);
        $stmt->execute();
        $sqlcmd2 = $stmt->get_result();
        //
        //  $autor_projeto=mysql_result($sqlcmd2,0,"autor_projeto");
        $autor_projeto=mysqli_result($sqlcmd2,0,"autor_projeto");
        $_SESSION["autor_projeto"]=$autor_projeto;
        $_SESSION["numprojeto"]=mysqli_result($sqlcmd2,0,"numprojeto");
        $projeto_titulo=mysqli_result($sqlcmd2,0,"projeto_titulo");
        $fonterec=mysqli_result($sqlcmd2,0,"fonterec");
        $fonteprojid=mysqli_result($sqlcmd2,0,"fonteprojid");   
        $_SESSION["projeto_cip"]=$cip;
        //
        // Numero da Anotacao do Projeto
        if( isset($n_anotacao) ) $_SESSION["n_anotacao"]=$n_anotacao;
        if( isset($relatext) ) $_SESSION["relatext_orig"]=$relatext;    
        //
        /** IMPORTANTE:  PARTES do Titulo do Projeto - dividindo em sete partes       */
        $partes_antes=6;
        $projeto_titulo_parte="";
        $wordstit = explode(" ",trim($projeto_titulo));
        $sum_words=count($wordstit);
        for( $i=0; $i<$sum_words; $i++ ) {  
             //
             $projeto_titulo_parte .="{$wordstit[$i]} ";
             if( $i==$partes_antes and $sum_words>$partes_antes ) {
                  $projeto_titulo_parte=trim($projeto_titulo_parte);
                  $tamanho_campo=strlen($projeto_titulo_parte);
                  if( $tamanho_campo>40  ) $projeto_titulo_parte.="...";
                  /**  
                   *    $projeto_titulo_parte .="<span style='font-weight: bold;font-size: large;' >...</span>";
                   */
                   break;
                   //
             }
             //
        }   
        /** Final - for( $i=0; $i<$sum_words; $i++  ) {  */
        //   
        $titulo_projeto="";
        if( strlen(trim($fonterec))>=1  ) {
            $titulo_projeto.= $fonterec."/";
        }
        if( strlen(trim($fonteprojid))>=1  ) {
            $titulo_projeto.= $fonteprojid.": ";
        }
        $titulo_projeto .= trim($projeto_titulo_parte);
        //
        //  Select/Mysqli - Tabela pessoa
        $cmdsql= "Select 
                    nome as nome_autor_projeto 
                    FROM $bd_1.pessoa 
                    WHERE codigousp=?  ";
        $stmt=$conex->prepare($cmdsql);
        if( !$stmt ) {
            throw new RuntimeException('Erro ao preparar consulta: '.$conex->error);  
        } 
        /**  Final - if( !$stmt ) { */
        //
        $stmt->bind_param('i',$autor_projeto);
        $stmt->execute();
        $res_cmdsql=$stmt->get_result();
        //
        //  Nr. de Registros 
        $n_registros=$res_cmdsql->num_rows;  
        //


        /**
         *   echo  "ERRO: srv_alteraranotacao/305   -->>  \$autor_projeto = $autor_projeto  -->>  \$n_registros = <strong><b> $n_registros </b></strong> <<--<br>"
         *             ."   \$opcao_maiusc = $opcao_maiusc <<-->>  $arq_tab_altera_anotacao  <<<---<br>"  
         *                ."  --->>>  \$grupoanot = $grupoanot  ==  \$val = <b>$val</b>  <<-- "
         *             ." <br> \$_SESSION[numprojeto] = {$_SESSION["numprojeto"]} <-> \$projeto_titulo = $projeto_titulo  <br> "
         *            ." -->> \$fonterec = $fonterec <->  \$_SESSION[projeto_cip] = {$_SESSION["projeto_cip"]}    ";
         */

        
        
        //  Nome do Autor do Projeto dessa Anotacao
        if( $n_registros==1  ) {
            $_SESSION["nome_autor_projeto"]=mysqli_result($res_cmdsql,0,"nome_autor_projeto");    
        }   
        //  Data e Hora de hoje
        $_SESSION["datetime"]=date('Y-m-d H:i:s');
        //
        /**  IMPORTANTE:  FORM --->>>  accept-charset='utf-8' <<<---  Utilizado pelo Mysql/PHP  */
        // 
    ?>
    <form accept-charset="utf-8"  name="form_alterar_anotacao" id="form_alterar_anotacao"  enctype="multipart/form-data"  method="post" > 

<!-- div - ate antes do Cancelar e  Remover -->            
  <div class="parte_inicial" >
    
    
<!-- ANOTADOR ANTERIOR -->
      <div class="div_nova" >
         <span>
            <label title="Anotador" >Anotador anterior:&nbsp;</label>
         </span>
         <span class="span_div_nova" >
                 <?php echo $Anotador;?>
           </span>
          <input type="hidden" name="autor" id="autor" size="80" maxlength="86" value="<?php echo $usuario_conectado;?>" />
           <?php
             //
            if( $_SESSION["permit_pa"]==$array_pa['orientador'] ) {
                if( $autor!=$usuario_conectado ) {
                    echo  "&nbsp;&nbsp;&nbsp;<button  type=\"button\" name=\"substituir\" id=\"substituir\"  class=\"botao3d\"  onClick=\"javascript: consulta_alteraranot('SUBSTITUIR','ANOTADOR',$usuario_conectado);\"  style=\"cursor: pointer; width: 140px; \"  title=\"Substituir Anotador\"  acesskey=\"S\" >";    
                    echo  "Substituir&nbsp;Anotador</button>";
                }
            }  
            //
           ?>

      </div>
   <!-- Final - ANOTADOR ANTERIOR -->

    <!-- Titulo do Projeto -->
      <div class="div_nova" >
         <div style="overflow: auto; width: 98%; padding: .3em;">
             <label class="titulo_pequeno"  style=" vertical-align: top;" >
                 T&iacute;tulo do Projeto:&nbsp;
             </label>
             <textarea rows="3" disabled="disabled"  name="projeto_titulo"  ><?php echo nl2br($projeto_titulo);?></textarea>
         </div>                    
      </div>
   <!-- Final - Titulo do Projeto -->
    



       <table class="table_inicio" cols="<?php echo $cols;?>" align="center"   cellpadding="2"  cellspacing="2" style="font-weight:normal;color: #000000; "  >
        <tr class="td_inicio1" >
         <td class="td_inicio1"  colspan="2" style="text-align: right; background-color:#FFFFFF; color:#000000;" >Anota&ccedil;&atilde;o#</td>
         <!--  Nr. Anotacao 
            <td id="nr_anotacao" class="td_inicio1"  style="vertical-align:middle; text-align: left;  background-color:#FFFFFF; color:#000000; " >&nbsp; 
            </td>
         -->
         <td id="nr_anotacao" class="td_inicio1" style="text-align: left; background-color:#FFFFFF; color:#000000;"  >
             <?php echo $n_anotacao?>
         </td>
         <!--  Data da Anotacao  -->
           <td class="td_inicio1" style="text-align: left; color:#000000; vertical-align: middle; "  >&nbsp;Data anterior:&nbsp;<span style="vertical-align: middle; background-color: #FFFFFF; color: #000000; ">&nbsp;<?php echo $Data;?>&nbsp;</span>&nbsp;&nbsp;<img align="middle" src="../imagens/seta1_direita.gif" style="vertical-align: middle;" >&nbsp;&nbsp;Data de hoje:&nbsp;<span style="vertical-align: middle; background-color: #FFFFFF; color: #000000;">&nbsp;<?php echo $_SESSION["data_de_hoje"];?>&nbsp;</span></td>
        </tr>
       </table>

    <!-- Titulo da Anotacao -->
      <div class="div_nova" >
         <div style="overflow: auto; width: 98%; padding: .3em;">
             <label class="titulo_pequeno"  style=" vertical-align: top;" >
                  T&iacute;tulo da Anota&ccedil;&atilde;o:&nbsp;
              </label>
              <textarea rows="3" cols="90" name="titulo" id="titulo" onKeyPress="javascript: limita_textarea('titulo');"  title="Digitar T&iacute;tulo da Anota&ccedil;&atilde;o" style="vertical-align: top;cursor: pointer; overflow:auto;" onblur="javascript: alinhar_texto(this.id,this.value)"  ><?php  echo $titulo_anotacao;?></textarea>     
         </div>                    
      </div>
   <!-- Final - Titulo da Anotacao -->

    <!-- Arquivo da Anotacao -->
    <div class="div_nova" style="margin: .2em 0 .2em 0;" >
       <span>
          <label>Arquivo da Anota&ccedil;&atilde;o:&nbsp;</label>
       </span>
        <span class="arquivado_como" >
             <?php echo $arquivado_como;?>
        </span>           
    </div>
    <!-- Final - Arquivo da Anotacao -->    
    
   <hr class="hr_new" >    

<!--  TESTEMUNHAS - 1 e 2  -->   
    <div class="div_nova" >
      <span>
      <label title="Testemunha (1)" >Testemunha (1):&nbsp;</label>   
      </span>
            <!-- Codigo da Testemunha (1) da realizacao  -->
            <?php 
                //
                // Select para a Testemunha 1   
                $proc="SELECT codigousp,nome,categoria FROM  $bd_1.pessoa order by nome ";   
                $result2=mysqli_query($conex,"$proc");
                if( ! $result2 ) {
                    /* $msg_erro .= "SELECT Tabela pessoa -  db/mysql: ".mysqli_error($_SESSION["conex"]).$msg_final;
                    echo $msg_erro;  */  
                    $terr="SELECT Tabela pessoa -&nbsp;db/mysqli:&nbsp;";
                    echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));                
                    exit();  
                }   
                //
            ?>
            <select  class="td_select" name="testemunha1" id="testemunha1"  onfocus="document.getElementById('label_msg_erro').style.display='none';" title="Código da Testemunha (1) da realização" >
            <?php
                 //
                 //  Código da Testemunha (1) 
                 if( isset($testemunha1) ) {
                      $testemunha_selec=$testemunha1;
                 } 
                 $testemunhas_result = $result2;
                 include("{$_SESSION["incluir_arq"]}includes/testemunhas.php"); 
                 //
              ?>
              </select>
              <!-- Final - Codigo da Testemunha (1) -->
       </div>
       
       <div class="div_nova" >
          <span>
              <label title="Testemunha (2)" >Testemunha (2):&nbsp;</label>   
          </span>    
            <!-- Codigo da Testemunha (2) da realizacao  -->
              <?php 
                 //
                 //  mysql_db_query -  essa funcao esta desativada usar mysql_query
                 /**   $result=mysql_db_query($db_array[$elemento],"SELECT codigousp,nome,categoria FROM pessoa order by nome "); */
                 //  
                 // Select para a Testemunha 2                
                 $proc="SELECT codigousp,nome,categoria FROM $bd_1.pessoa order by nome ";
                 $result=mysqli_query($conex,"$proc");
                 if( ! $result ) {
                     /**   $msg_erro .= "SELECT Tabela pessoa -  db/mysql: ".mysqli_error($_SESSION["conex"]).$msg_final;  
                      *    echo $msg_erro; 
                     */
                     $terr="SELECT Tabela pessoa -&nbsp;db/mysqli:&nbsp;";   
                     echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));                
                     exit();  
                }  
                //
            ?>
            <select name="testemunha2" id="testemunha2" class="td_select" title="Código da Testemunha (2) da realização" >
            <?php  
                 //
                 //  Código da Testemunha (2) da realizacao 
                 if( isset($testemunha2) ) {
                      $testemunha_selec=$testemunha2; 
                 } 
                 $testemunhas_result = $result;
                 include("{$_SESSION["incluir_arq"]}includes/testemunhas.php"); 
                 //
              ?>
              </select>
              <!-- Final - Codigo da Testemunha (2) -->
              <input type="hidden" id="data" name="data" value="<?php echo $_SESSION["datetime"];?>"/>
       </div>
       
       
<!-- Final - TESTEMUNHAS - 1 e 2  -->       
      
 
 </div>
<!-- Final - div - ate antes do Cancelar e  Remover -->  
      

   <!--  BUTTON - Cancelar e Alterar  -->    
        <div class="reset_button"  >    
           <!-- Cancelar -->                  
            <span>
               <button  type="button" name="cancelar" id="cancelar"  class="botao3d"   
                   onClick="javascript: consulta_alteraranot('CANCELAR','LIMPAR');" 
                  title="Cancelar"  acesskey="C"  >    
                    Cancelar&nbsp;<img src="../imagens/limpar.gif" alt="Cancelar" >
               </button>
           </span>
           <!-- Final - Cancelar -->
           <!-- Alterar -->                  
             <span>
                 <button type="button" name="alterar" id="alterar"  class="botao3d" 
                   onClick="javascript: consulta_alteraranot('SUBMETER','ANOTACAO',this.form);"     title="Alterar"  acesskey="A" >    
                    Alterar&nbsp;<img src="../imagens/enviar.gif" alt="Alterar" >
                </button>
             </span>
            <!-- Final - Alterar -->
        </div>
        <!--  FINAL - BUTTON - Cancelar e Alterar  -->
      </form>
    <?php  
     /**    
      *   $msg_erro .= "  srv_alteraranot.php/53 -- \$numero = $numero - \$autor = $autor - \$grupoanot = $grupoanot -  \$val =  $val  - <br>"
       *      ." \m_array = $m_array - \$m_array[0] = ".$m_array[0]." - \$m_array[1] = ".$m_array[1]." - \$m_array[2] = {$m_array[2]} "
      *       ."<br> \$n_regs = $n_regs   ";
      *   echo $msg_erro;
      **/  
      //
      exit();   
      //  
   }  
   /**   Final  - if( $opcao_maiusc=="DESCARREGAR" )  {   */
   //
}
/***   Final  -- if( $opcao_maiusc=="DESCARREGAR" or $opcao_maiusc=="SUBSTITUIR"  )   **/
//
//  Botao Busca Projeto
//  if( $opcao_maiusc=="BUSCA_PROJ" )  {
if( preg_match('/\A(BUSCA_PROJ)\z/iu', $opcao_maiusc)===1 )  { 
      //
      //  Verifica se existe ANOTACOES para o PROJETO escolhido
      $sqlcmd = "SELECT sum(anotacao) as nanotacoes FROM  $bd_2.projeto  ";
      $sqlcmd .= " WHERE cip=$val  ";
      $result_consult_anotacao = mysqli_query($_SESSION["conex"],$sqlcmd);
      if( ! $result_consult_anotacao ) {
           $terr="Selecionando Anotação na tabela  -&nbsp;db/mysqli:&nbsp;";        
            echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));            
           exit();        
      }
      // 
      /**  IMPORTANTE: atualizado em 20261203   */
      //  $nanotacoes=mysql_result($result_consult_anotacao,0,0);     
      $nanotacoes=mysqli_result($result_consult_anotacao,0,"nanotacoes");     
      if( intval($nanotacoes)<1 ) {
            echo $funcoes->mostra_msg_erro("Nenhuma Anotação desse Projeto.");
      } 
      //
      exit();        
      //
}
/*****   Final - if( $opcao_maiusc=="BUSCA_PROJ" )  *****/
//
//  SUBSTITUIR O ANOTADOR PELO ORIENTADOR
//  if( $opcao_maiusc=="SUBSTITUIR"  )  {
if( preg_match('/\A(SUBSTITUIR)\z/iu', $opcao_maiusc)===1 )  {     
      //



echo "ERRO: srv_alteraranotacao/474  -->> Substituir  -->>  \$opcao_maiusc = $opcao_maiusc <<-->>  $arq_tab_altera_anotacao  <<<--->>>     count \$array_pa  =  <b>".count($array_pa)."</b>";
exit();




     // variaveis que recebidas   grupoanot,val,m_array
     //  SESSAO para salvar o codigousp do Anotador Substituto
     $_SESSION["anotador_substituto_codigousp"]=$m_array;    
     //  Selecionando os dados da Anotacao do Projeto escolhida
     $sqlcmd1 = "SELECT nome as anotador_substituto_nome "
                 ." FROM $bd_1.pessoa  WHERE codigousp={$_SESSION["anotador_substituto_codigousp"]}  ";

     //
     $resultado_anotador_nome = mysqli_query($sqlcmd1);
     if( ! $resultado_anotador_nome ) {
        /* $msg_erro .= "Consultando a tabela pessoa nome do anotador  - Falha: ".mysqli_error($_SESSION["conex"]).$msg_final;
        echo $msg_erro;  */
        
        echo $funcoes->mostra_msg_erro("&nbsp;Consultando a Tabela pessoa campo nome do anotador  - db/mysql:&nbsp; "
                                         .mysqli_error($_SESSION["conex"]));
        exit();        
     } 
     //  Definindo os nomes dos campos recebidos do MYSQL SELECT - mysql_fetch_array
     $array_nome_anotador=mysqli_fetch_array($resultado_anotador_nome);
     foreach( $array_nome_anotador as $anotador_chave => $anotador_valor ) {
              $$anotador_chave=$anotador_valor;
     }             
     if( isset($anotador_substituto_nome) ) $_SESSION["anotador_substituto_nome"]=$anotador_substituto_nome;
     if( ! isset($anotador_substituto_nome) ) $_SESSION["anotador_substituto_nome"]="";
     //
     echo $_SESSION["anotador_substituto_codigousp"]."#".$_SESSION["anotador_substituto_nome"];         
     exit();    
}
/*********  Final - SUBSTITUIR O ANOTADOR PELO ORIENTADOR   ****/
//
//  Mostrar todas as anotacoes de um Projeto
//  if( preg_match("/^TODOS|ordenar/ui",$opcao_maiusc) )  {
if( preg_match('/^TODOS|ordenar/iu', $opcao_maiusc)===1 )  { 
        //
        /**   ANTERIOR SENDO ALTERADA EM 20261204
        *        $sqlcmd = "SELECT numero as n, alteraant as altera_n, autor as anotador, data, testemunha1, testemunha2, "
        *                    ."titulo, relatext as arquivado_em FROM $bd_2.anotacao  ";
        *        $where_cond = " WHERE projeto=".$cip." and autor=".$anotador;
        *        switch ($opcao) 
        *            {
        *            case "TODOS":
        *                $where_cond .= "";
        *                break;
        *            default:
        *                $where_cond .= "";
        *        }
        *        //  $sqlcmd .= $where_cond." order by titulo";
        *        $sqlcmd .= $where_cond." order by numero";
        *        $result = mysqli_query($_SESSION["conex"],$sqlcmd);
        */
        //
        /**   Criando uma tabela Temporaria para consultar ANOTACOES de um Projeto    */
        $table_alterar_anotacao = $_SESSION["table_alterar_anotacao"] = "$bd_2.temp_alterar_anotacao";
        //
        /**    Removendo uma tabela temporaria  caso exista   */
        $sql_temp = "DROP TABLE IF EXISTS  $table_alterar_anotacao  ";  
        $drop_result = mysqli_query($_SESSION["conex"],$sql_temp); 
        if( ! $drop_result  ) {
            //
            //  NAO USAR DIE  TEM  FALHA  
            /**   die('ERRO: Falha consultando a tabela '.$_SESSION["table_alterar_anotacao"].' - '.mysqli_error($_SESSION["conex"]));  
             *   $msg_erro .= "Consultando a tabela ".$_SESSION["table_alterar_anotacao"]." - Falha: ".mysqli_error($_SESSION["conex"]).$msg_final;
             *    echo $msg_erro;
             */
            $terr="&nbsp;Removendo a Tabela $table_alterar_anotacao -&nbsp;db/mysqli:&nbsp;";
            echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));
            exit();        
            //
        }
        /**  Final - if( ! $drop_result  ) {   */     
        //
        $_SESSION["selecionados"]="";
        //
        /**   Numero do CIP - Codigo de Identificacao do Projeto  */
        $alterar=FALSE;
        if( ! isset($cip) ) {
            $alterar=TRUE;
        } elseif( intval($cip)<1 ) {
            $alterar=TRUE;
        }    
        //
        if($alterar) {
            if (isset($val)) {
                $cip = $val;
            } else {
                $terr="Variável val não definida. Corrigir.";
                echo $funcoes->mostra_msg_erro("$terr");
                exit();
            }
        }
        //
        //  Selecionar os usuarios de acordo com a opcao
        /**   $sqlcmd ="CREATE TABLE  IF NOT EXISTS ".$_SESSION["table_alterar_anotacao"]." ";  */
        /*  Alterado 2012/07/20
        $sqlcmd .= "SELECT a.numero as nr, a.alteraant as Altera, alteradapn as Alterada, "
                 ." a.titulo as T?tulo, b.nome as Autor, c.titulo as projeto_titulo,  "
                 ." concat($cip,'#',a.numero) as Detalhes, "
                 ." concat(substr(a.data,9,2),'/',substr(a.data,6,2),'/',substr(a.data,1,4)) as Data, "
                 ." a.relatext as Arquivo, c.autor as projeto_autor FROM $bd_2.anotacao a, $bd_1.pessoa b, $bd_2.projeto c "
                 ." WHERE a.autor=b.codigousp and  c.cip=$cip and ";
       */  
       /***
       $sqlcmd .= "SELECT a.numero as nr, a.alteraant as Altera, a.alteradapn as Alterada, "
                 ." a.titulo as T?tulo, c.titulo as projeto_titulo,  "
                 ." concat($cip,'#',a.numero) as Detalhes, b.nome as Anotador, "
                 ." concat(substr(a.data,9,2),'/',substr(a.data,6,2),'/',substr(a.data,1,4)) as Data, "
                 ." a.relatext as Arquivo, c.autor as projeto_autor FROM $bd_2.anotacao a, $bd_1.pessoa b, $bd_2.projeto c "
                 ." WHERE a.autor=b.codigousp and  c.cip=$cip and ";
        ****/         
        //
        // Contador de linhas - resultado do Select/Mysql
        mysqli_query($_SESSION["conex"], "SET @xnr:=0");
        $sqlcmd ="CREATE TABLE  IF NOT EXISTS $table_alterar_anotacao  ";
        $sqlcmd .= "SELECT @xnr:=@xnr+1 as nr, a.numero as NA, a.titulo as titulo, ";
        $sqlcmd .="  b.nome as Autor, c.titulo as projeto_titulo,  ";
        $sqlcmd .=" concat(substr(a.data,9,2),'/',substr(a.data,6,2),'/',substr(a.data,1,4)) as data, ";
        $sqlcmd .=" concat($cip,'#',a.numero) as Detalhes, ";
        $sqlcmd .=" a.relatext as Arquivo, c.autor as projeto_autor FROM $bd_2.anotacao a, $bd_1.pessoa b, $bd_2.projeto c ";
        $sqlcmd .=" WHERE a.autor=b.codigousp and  c.cip=$cip and ";
        //        
        if( $_SESSION["permit_pa"]==$array_pa['orientador'] )  {
            $where_cond = "  a.projeto=$cip   ";    
        } else {
            //
            $where_cond = "  a.projeto=".$cip." and a.autor=".$anotador;         
        }  
        //
        if( ! isset($m_array) ) {
             $sqlcmd .= $where_cond." order by a.numero desc";            
        } else {
             if( strlen(trim($m_array))>0 ) {
                  $m_array=str_replace("Data","data",$m_array);
                  $m_array=str_replace("Titulo","titulo",$m_array);
                  $sqlcmd .= $where_cond." order by $m_array";               
             }
        }
        //
        //  Executando Criando uma Tabela Temporaria
        $result_consult_anotacao = mysqli_query($_SESSION["conex"],$sqlcmd);
        if( ! $result_consult_anotacao ) {
             /*  $msg_erro .= "Consultando a tabela anota&ccedil;&atilde;o  - Falha: ".mysqli_error($_SESSION["conex"]).$msg_final;
                echo $msg_erro;  */               
             $terr="Consultando as Tabelas anota&ccedil;&atilde;o, pessoa e projeto  -&nbsp;db/mysqli:&nbsp;";   
              echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));
              exit();        
        }
        /**  Final - if( ! $result_consult_anotacao ) { */
        // 
        /**   Selecionando todos os registros da Tabela temporaria de consulta Anotacoes 
         *     IMPORTANTE:  mysqli_set_charset palavras com acento
        */
        mysqli_set_charset($conex, "utf8mb4");
        //
        $query2 = "SELECT * FROM  $table_alterar_anotacao  ";
        $resultado_outro = mysqli_query($_SESSION["conex"],$query2);                                    
        if( ! $resultado_outro ) {
             /*  $msg_erro .= "Selecionando as Anota&ccedil;&otilde;es do Projeto  - Falha: ".mysqli_error($_SESSION["conex"]).$msg_final;
             echo $msg_erro;        */     
             $terr="Selecionando as Anota&ccedil;&otilde;es do Projeto -&nbsp;db/mysqli:&nbsp;";        
             echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));
             exit();
        }    
        //     
        //  Total de registros
        $total_regs = mysqli_num_rows($resultado_outro);
        $_SESSION["total_regs"] = $total_regs ; 
        if( intval($total_regs)<1 ) {
            /* $msg_erro .= "&nbsp;Nenhuma Anota&ccedil;&atilde;o para esse Projeto.".$msg_final;
            echo $msg_erro; */            
             echo $funcoes->mostra_msg_erro("Nenhuma Anota&ccedil;&atilde;o para esse Projeto.");
             exit();
        }   
        //
        //  Pegando os nomes dos campos do primeiro Select
        $num_fields=mysqli_num_fields($resultado_outro);  ///  Obtem o numero de campos do resultado
        $projeto_titulo = mysqli_result($resultado_outro,0,"projeto_titulo");


/**  
 *    echo  "ERRO: srv_alteraranotacao/649  -->> TODOS   \$total_regs = $total_regs -->>  \$alterar = $alterar  <br>"
*            ." -->> \$num_fields = $num_fields <<-->> \$projeto_titulo = $projeto_titulo <<-->>   \$opcao_maiusc = $opcao_maiusc <<---  "
*             ."  ->>  $arq_tab_altera_anotacao  <<<---<br>"
*             ."  ->>>     count \$array_pa  =  <b>".count($array_pa)."</b>";
*   exit();
*/
 



        $projeto_autor = mysqli_result($resultado_outro,0,"projeto_autor");                         
        $_SESSION["projeto_autor"] = $projeto_autor; 
        //
        $td_menu = $num_fields+1;   
        $_SESSION['total_regs']==1 ? $lista_usuario=" <b>1</b> Anota&ccedil;&atilde;o " : $lista_usuario="<b>".$_SESSION['total_regs']."</b> Anota&ccedil;&otilde;es ";     
        $_SESSION["titulo"]= "<p class='titulo'  style='text-align: left; margin: 0px 0px 0px 4px; padding: 0px; line-height: normal; '  >";
        $_SESSION["titulo"].= "Lista de $lista_usuario ".$_SESSION['selecionados']."</p>";   
        //
        //  Buscando a pagina para listar os registros        
        $_SESSION["num_rows"]=$_SESSION["total_regs"];  
        $_SESSION["name_c_id0"]="codigousp";    
        //
        if( isset($titulo_pag) ) $_SESSION["ucfirst_data"]=$titulo_pag;
        $_SESSION["pagina"]=0;
        $_SESSION["m_function"]="consulta_alteraranot" ;  
        // 
        $_SESSION["conjunto"]="Anotacao#@=".$usuario_conectado."#@=".$cip;
        $_SESSION["opcoes_lista"] = "{$arq_tab_altera_anotacao}?pagina=";


/**
 *     echo  "ERRO: srv_alteraranotacao/649  -->> TODOS   \$arq_tab_altera_anotacao = $arq_tab_altera_anotacao <br>  "
 *          ."   \$projeto_autor = <b>$projeto_autor</b>  \$total_regs = $total_regs -->>  \$alterar = $alterar  <br>"
 *         ." -->> \$num_fields = $num_fields <<-->> \$projeto_titulo = $projeto_titulo <<-->>   \$opcao_maiusc = $opcao_maiusc <<---  "
 *         ."  ->>  $arq_tab_altera_anotacao  <<<---<br>"
 *                      ."  ->>>     count \$array_pa  =  <b>".count($array_pa)."</b>"; 
 *       exit();
 */
   

        require_once("{$arq_tab_altera_anotacao}");                      
        //
        exit();
        //
}
/*****  Final -  Mostrar todas as anotacoes de um Projeto   ****/
//
//  ANOTACAO ESCOLHIDA -  DETALHES
//  if( $opcao_maiusc=="DETALHES" )  {  
if( preg_match('/\A(DETALHES)\z/iu', $opcao_maiusc)===1 )  {     
    //



echo "ERRO: srv_alteraranotacao/675  -->> DETALHES  -->>  \$opcao_maiusc = $opcao_maiusc <<-->>  $arq_tab_altera_anotacao  <<<--->>>     count \$array_pa  =  <b>".count($array_pa)."</b>";
exit();


    //
    //  ANOTACAO A VARIAVEL val = array 
    if( strpos($val,"#")!==false ) $array_proj_anot = explode("#",$val);
    if( isset($array_proj_anot) ) {
         $cip=$array_proj_anot[0];
         $anotacao=$array_proj_anot[1];        
    }
    //
    //  Selecionando Projeto
     $sqlcmd  = "SELECT a.numprojeto, a.titulo as  titulo_projeto, b.nome as autor_projeto,  "
                ." concat(substr(a.datainicio,9,2),'/',substr(a.datainicio,6,2),'/',substr(a.datainicio,1,4)) as data_projeto "
                ." FROM $bd_2.projeto a, $bd_1.pessoa b WHERE a.cip=$cip and a.autor=b.codigousp  ";
     //
     $resultado_projeto = mysqli_query($_SESSION["conex"],$sqlcmd);
     if( ! $resultado_projeto ) {
          /// die("ERRO: Selecionando Projeto: cip = ".$cip." - ".mysqli_error($_SESSION["conex"]));  
          echo $funcoes->mostra_msg_erro("Select Tabelas projeto e pessoa campos cip e autor - db/mysql:&nbsp;".mysqli_error($_SESSION["conex"]));
          exit();
     }         
     ///  Definindo os nomes dos campos recebidos do MYSQL SELECT - mysql_fetch_array
     $array_nome=mysqli_fetch_array($resultado_projeto);
     foreach( $array_nome as $key => $value ) {
              $$key=$value;
     }             
     ////  Desativando variavel mysql
     if( isset($resultado_projeto) ) mysqli_free_result($resultado_projeto); 
     /*    
      a.numero as nr, a.alteraant as Altera, alteradapn as Alterada, "
                 ." a.titulo as T?tulo, b.nome as Autor, c.titulo as projeto_titulo,  "
                 ." concat($cip,'#',a.numero) as Detalhes, "
                 ." concat(substr(a.data,9,2),'/',substr(a.data,6,2),'/',substr(a.data,1,4)) as Data, "
                 ." a.relatext as Arquivo FROM $bd_2.anotacao a, $bd_1.pessoa b, $bd_2.projeto c "
                 ." WHERE a.autor=b.codigousp and  c.cip=$cip and ";
         
     CAMPOS ABAIXO DO PROJETO: 
    $campos = "&nbsp; srv_alteraranotacao/192 -   \$numprojeto = $numprojeto -- \$titulo_projeto  = $titulo_projeto <br> ";
    $campos .= "\$autor_projeto =  $autor_projeto - \$data_projeto = $data_projeto  -- \$anotacao = $anotacao ";       
        //
         
        */
     //  Selecionando a ANOTACAO do Projeto        
    $sqlcmd = "SELECT  a.numero as numero_anotacao, a.alteraant as altera, a.alteradapn as alterada, "
              ." a.titulo as titulo_anotacao, a.testemunha1, a.testemunha2, b.nome as autor_anotacao, "
              ." concat(substr(a.data,9,2),'/',substr(a.data,6,2),'/',substr(a.data,1,4)) as data_anotacao, "
              ." a.relatext as Arquivo FROM $bd_2.anotacao a, $bd_1.pessoa b "
              ."  WHERE a.autor=b.codigousp and a.projeto=$cip and a.numero=$anotacao  ";           
      ////     
     $resultado_anotacao = mysqli_query($_SESSION["conex"],$sqlcmd);
     if( ! $resultado_anotacao ) {
         /* $msg_erro .= "Selecionando Anota&ccedil;&atilde;o $anotacao do  Projeto: ".$numprojeto." - ".mysqli_error($_SESSION["conex"]).$msg_final;  
          echo $msg_erro;  */
         echo $funcoes->mostra_msg_erro("Select Tabelas anotacao e pessoa -&nbsp;db/mysql:&nbsp;".mysqli_error($_SESSION["conex"]));          
         exit();
     }         
     ///  Definindo os nomes dos campos recebidos do MYSQL SELECT - mysql_fetch_array
     if( isset($array_nome) ) unset($array_nome);
     $array_nome=mysqli_fetch_array($resultado_anotacao);
     foreach( $array_nome as $key => $value ) {
              $$key=$value;
     }             
     if( isset($resultado_anotacao) ) mysqli_free_result($resultado_anotacao);
     //  Selecionando os Nomes das Testemunhas da ANOTACAO
     if( strlen(trim($testemunha1))>=1 or strlen(trim($testemunha2))>=1  ) {
         if( strlen(trim($testemunha1))>=1 and strlen(trim($testemunha2))>=1 ) {
             $in = " in($testemunha1,$testemunha2)";
         } elseif( strlen(trim($testemunha1))>=1 and strlen(trim($testemunha2))<1 ) {
             $in = " in($testemunha1)";
         } elseif( strlen(trim($testemunha1))<1 and strlen(trim($testemunha2))>=1 ) {
               $in = " in($testemunha2)";
         } 
         ///  Selecionando as Testemunhas da Anotacao          
         $cmd_sql = "SELECT codigousp as cod_testemunha, nome as nome_testemunha  FROM  $bd_1.pessoa "
                   ."  WHERE  codigousp $in ";
          ///         
         $res_testemunhas = mysqli_query($_SESSION["conex"],$cmd_sql);
         if( ! $res_testemunhas ) {
             /* $msg_erro .= "Selecionando testesmunhas da  Anota&ccedil;&atilde;o. mysql = ".mysqli_error($_SESSION["conex"]).$msg_final;  
             echo $msg_erro;  */       
             echo $funcoes->mostra_msg_erro("Selecionando testemunhas da Anota&ccedil;&atilde;o -&nbsp;db/mysql:&nbsp;".mysqli_error($_SESSION["conex"]));
             exit();
         }        
         $num_regs = mysqli_num_rows($res_testemunhas); $testemunhas="";
         for( $ntest=0 ; $ntest<$num_regs ; $ntest++ ) {
              $nome_testemunha[$ntest]= mysql_result($res_testemunhas,$ntest,"nome_testemunha");              
              $x_testemunha = (int) $ntest+1;
              $testemunhas .="<p style='text-align:center;font-size: medium;'>"
                    ."<b>Testemunha$x_testemunha</b>:&nbsp;".$nome_testemunha[$ntest]."</p>";              
         }
     }
     //   Projeto
     $confirmar0 ="<p style='text-align:center;font-size: medium;'>"
                     ."<b>Anota&ccedil;&atilde;o $numero_anotacao do Projeto $numprojeto </b><br>"
                     ."<b>Autor do Projeto</b>: $autor_projeto</p>";
     $confirmar0 .="<div style='text-align:center;font-size: medium; overflow: auto;'>"
                 ."<b>T&iacute;tulo do Projeto</b>:<br>"                
                 ."$titulo_projeto </div>";
     $confirmar0 .="<p style='text-align:center;font-size: medium;'>"
                    ."<b>Data in&iacute;cio do Projeto</b>:&nbsp;$data_projeto </p>";
     // Anotacao do Projeto                    
     $confirmar0 .="<p style='text-align:center;font-size: medium;'>"
                 ."<b>Anota&ccedil;&atilde;o</b>: $numero_anotacao<br>"
                 ."<b>Anotador</b>: $autor_anotacao  </p>";
     $confirmar0 .="<div style='text-align:center;font-size: medium; overflow: auto;'>"
                 ."<b>T&iacute;tulo da Anota&ccedil;&atilde;o</b>:<br>"                
                 ."$titulo_anotacao</div>";                                     
     $confirmar0 .="<p style='text-align:center;font-size: medium;'>"
                    ."<b>Data da Anota&ccedil;&atilde;o</b>:&nbsp;$data_anotacao </p>";                 
     $confirmar0 .= $testemunhas;                    
     $confirmar1 =$confirmar0."<div style='width: 100%; text-align: center;'>";                                         
     $confirmar1 .="<button  class='botao3d_menu_vert' style='text-align:center; cursor: pointer;'  " 
                  ." onclick='javascript: limpar_form();' >Ok";                                  
     $confirmar1 .="</button></div>";                                         
     echo $confirmar1;
     ///               
     exit();
     //
}
/*****  Final -  ANOTACAO ESCOLHIDA -  DETALHES   ***/
//
/**   RECEBENDO OS DADOS E ALTERANDO A ANOTACAO DO PROJETO - Fase Final   */
//  if( $opcao_maiusc=="SUBMETER" )  {
if( preg_match('/\A(SUBMETER)\z/iu',$opcao_maiusc)===1 ) {     
     // 
     $m_erro=0;
     if( isset($array_temp) ) unset($array_temp); 
     if( isset($array_t_value) ) unset($array_t_value);
     if( isset($count_array_temp) ) unset($count_array_temp);
     if( isset($arr_nome_val) ) unset($arr_nome_val);
     //
     $cpo_final="cancelar";
     //  include("../includes/dados_campos_alterar_anotacao.php");
     // 
     /**   Selecionando todos os registros da Tabela temporaria de consulta Anotacoes 
      *     IMPORTANTE:  mysqli_set_charset palavras com acento
     */
     mysqli_set_charset($_SESSION["conex"],"utf8mb4");
     //
     include("{$incluir_arq}includes/dados_campos_alterar_anotacao.php");
     //
     //  Definindo os nomes dos campos recebidos do FORM - variavel arr_nome_val - IMPORTANTE
     foreach( $arr_nome_val as $key => $value )  $$key=$value;  
     //
     $titulo=trim($titulo);
     //
//      $titulo = mb_convert_encoding($titulo, 'UTF-8', 'ISO-8859-1');      
      ///    
     $result_alt_anot = mysqli_query($conex,"SELECT * FROM  $bd_2.anotacao  "
                 ." WHERE projeto={$_SESSION["projeto_cip"]} and "
                 ." numero!={$_SESSION["n_anotacao"]} and trim(titulo)=\"$titulo\"   ");
     //
     if( ! $result_alt_anot  ) {
        $terr="Select Tabela anotacao - db/mysqli:&nbsp;";
          echo $funcoes->mostra_msg_erro("$terr".mysqli_error($_SESSION["conex"]));
          exit();
     }
     //
     /**   Verificar se tem outra Anotacao desse mesmo Projeto com campos duplicados    */
     $n_registros=mysqli_num_rows($result_alt_anot);
     //


/**
 *    echo "ERRO: srv_alteraranotacao/949 -->> SUBMETER  -->>  \$opcao_maiusc = $opcao_maiusc <<---  \$titulo = $titulo  <br> "
 *        ."  --->>  $arq_tab_altera_anotacao  <<<--->>>     count \$array_pa  =  <b>".count($array_pa)."</b>"
 *              ." <br>  \$n_registros = $n_registros   " ;
 *    exit();  
 */

         
    //
    /** Verifica Nr. de Registros   */
     if( intval($n_registros)>=1  ) {
          $terr="Duplicata:&nbsp;Outra Anota&ccedil;&atilde;o com o mesmo T&iacute;tulo";
          echo $funcoes->mostra_msg_erro("$terr");
          exit();          
     }
     //
     //  Continuacao Tabela anotacao para ALTERAR
     /**   MELHOR jeito de acertar a acentuacao - html_entity_decode    
      *  Essa variavel arq_pdf veio do FORM igual ao campo da tabela anotacao ->  relatext           
     */    
     //
     // Continuação: tabela anotacao para ALTERAR
     //
     $n_erro = 0;
     $numero_registros = 0;
     $success = false;
     $stmt = null;
     $transacao_iniciada = false;
     //
     // Faz os erros do MySQLi gerarem exceções.
     /**   Preferencialmente, configure isso uma vez no arquivo de conexão.  */
     mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
     //
     $texto = "Anota&ccedil;&atilde;o {$_SESSION["n_anotacao"]} do "
          . "Projeto {$_SESSION["numprojeto"]} do "
          . "Autor {$_SESSION["nome_autor_projeto"]} "
          . "<b>N&Atilde;O</b> foi alterada.";
     //
     try {
         //
         // Inicia a transação.
         //
         mysqli_begin_transaction($_SESSION["conex"]);
         $transacao_iniciada = true;
         //
         // O nome do banco não pode ser passado como parâmetro ?.
         // $bd_2 deve vir da configuração do sistema, não do formulário.
         //
         // $banco_sql = "`" . str_replace("`", "``", $bd_2) . "`";
         $banco_sql = "$bd_2";
         $sqlcmd = "UPDATE $banco_sql.`anotacao`
                SET autor = ?,
                    titulo = ?,
                    testemunha1 = ?,
                    testemunha2 = ?,
                    data = ?
                WHERE projeto = ?
                    AND numero = ?";
         //
         $stmt = mysqli_prepare($_SESSION["conex"], $sqlcmd);
         if( !$stmt ) {
            $terr='Erro ao preparar consulta: ';
            throw new RuntimeException('Erro ao preparar consulta: '.$_SESSION["conex"]->error);
         }   
         /**  Final - if( !$stmt ) {  */
         //
         // Considerando que autor, testemunhas, projeto e numero
         // são campos numéricos inteiros.
         //
         $projeto_cip = $_SESSION["projeto_cip"];
         $n_anotacao = $_SESSION["n_anotacao"];
         //
         /** IMPORTANTE: mysqli_stmt - dois modos
          *      mysqli_stmt = $stmt
         *  $stmt->bind_param('isiisii', $autor, $titulo, $testemunha1, $testemunha2, $data, $projeto_cip, $n_anotacao);
         */
         mysqli_stmt_bind_param(
             $stmt,
             "isiisii",
             $autor,
             $titulo,
             $testemunha1,
             $testemunha2,
             $data,
             $projeto_cip,
             $n_anotacao
         );
         //
         $success = mysqli_stmt_execute($stmt);
         //
         /**   Consultar imediatamente após o UPDATE, antes do COMMIT.  */
         //
         $numero_registros = mysqli_affected_rows($_SESSION["conex"]);
         //
         // Zero registros alterados não é, por si só, erro de SQL.
         //
         mysqli_commit($_SESSION["conex"]);
         $transacao_iniciada = false;
         //
    } catch (mysqli_sql_exception $e) {
        //
        $n_erro = 1;
        $success = false;
        //
        if( $transacao_iniciada ) {
            try {
                mysqli_rollback($_SESSION["conex"]);
            } catch (mysqli_sql_exception $erro_rollback) {
                error_log(
                    "Erro no rollback da anotacao: "
                    . $erro_rollback->getMessage()
                );
            }
            //
        }
        /**  Final - if( $transacao_iniciada ) {  */
        //
        // Registra os detalhes no log, sem expor o banco ao usuário.
        error_log("Erro ao atualizar anotacao: " . $e->getMessage());  
        //
        echo $funcoes->mostra_msg_erro($texto);
        //
    } finally {   
        //
        if( $stmt instanceof mysqli_stmt ) {
             mysqli_stmt_close($stmt);
        }
        //
    }
    //
    // Exibe a mensagem somente se não houve erro.
    //
    if( $n_erro == 0 && $success ) {
        //
        // Data de hoje e horário.
        //
        $data_atual = date("Y-m-d H:i:s");
        //
        if( $numero_registros > 0) {
            //
            $texto_ok = "<p class='titulo_alterar'>"
                    . "Anota&ccedil;&atilde;o {$_SESSION["n_anotacao"]} do "
                    . "Projeto {$_SESSION["numprojeto"]} do "
                    . "autor {$_SESSION["nome_autor_projeto"]} "
                    . "foi alterada.<br><br>";  
            //
        } else {
            //
            $texto_ok = "<p class='titulo_alterar'>"
                    . "O UPDATE da anota&ccedil;&atilde;o "
                    . "{$_SESSION["n_anotacao"]} do "
                    . "Projeto {$_SESSION["numprojeto"]} "
                    . "foi executado sem erro, mas nenhum registro "
                    . "foi modificado.<br>"
                    . "Os dados podem ser iguais aos j&aacute; gravados "
                    . "ou a anota&ccedil;&atilde;o pode n&atilde;o ter "
                    . "sido encontrada.<br><br>";
            //
        }
        //
        $texto_ok .= "Arquivo:&nbsp; {$_SESSION["relatext_orig"]} "
                . "original em formato PDF (Substituir?)</p>";  
        //
        /**   Mantém o marcador utilizado pelo seu sistema.  */
        $texto_ok .= "falta_arquivo_pdf"
                . $_SESSION["projeto_cip"] . "&"
                . $_SESSION["autor_projeto"] . "&"
                . $_SESSION["relatext_orig"] . "&"
                . $_SESSION["n_anotacao"];
        //
        echo $funcoes->mostra_msg_ok($texto_ok);
        //
    }
    //   
}   
/**  Final - if( preg_match('/\A(SUBMETER)\z/iu',$opcao_maiusc)===1 ) {  */
//
#
ob_end_flush(); 
#
?>
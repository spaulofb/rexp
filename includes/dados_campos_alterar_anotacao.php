<?php
/**
 *    Parte de outro arquivo - v20261210
 */
//
// Dados vindos de um formulário, em UTF-8.
set_time_limit(0);
//
// Deve ser executado antes de qualquer saída HTML.
if (session_status() === PHP_SESSION_NONE) {
    if (!session_start()) {
        throw new RuntimeException('Não foi possível iniciar a sessão.');
    }
}
//
// Estas variáveis devem estar definidas antes deste trecho.
if (
    !isset($campo_nome, $campo_value, $cpo_final) ||
    !is_string($campo_nome) ||
    !is_string($campo_value) ||
    !is_string($cpo_final) ||
    $cpo_final === ''
) {
    throw new InvalidArgumentException(
        'Os nomes dos campos, os valores e o campo final devem ser informados.'
    );
}
//
// Não converter para ISO-8859-1.
// Não aplicar htmlentities() ou html_entity_decode() aos dados brutos.
//
// Localiza o marcador final na lista de nomes.
$pos_final = strpos($campo_nome, ',' . $cpo_final);
if ($pos_final === false) {
    throw new InvalidArgumentException(
        'O marcador final não foi encontrado na lista de campos.'
    );
}
$campo_nome = substr($campo_nome, 0, $pos_final);
if (trim($campo_nome) === '') {
    throw new InvalidArgumentException('A lista de campos está vazia.');
}
//
// Nomes e valores separados por vírgula:
// formato mantido para compatibilidade com o código existente.
$array_temp = array_map('trim', explode(',', $campo_nome));
$array_value = explode(',', $campo_value);
$count_array_temp = count($array_temp);
//
// Evita acessar posições inexistentes.
// Valores adicionais são ignorados, como no código original.
if (count($array_value) < $count_array_temp) {
    throw new InvalidArgumentException(
        'A quantidade de valores é menor que a quantidade de campos.'
    );
}
$array_t_value = [];
$arr_nome_val = [];
//
$lista_campos_nome = [];
$lista_campos_value = [];
//
$i_codigousp = -1;
//
for ($i = 0; $i < $count_array_temp; $i++) {
    $nome_campo = $array_temp[$i];
    //
    if ($nome_campo === '') {
        throw new InvalidArgumentException(
            'Foi encontrado um nome de campo vazio.'
        );
    }
    //
    // Mantém os caracteres acentuados em UTF-8.
    $val_incluir = trim($array_value[$i]);
    //
    // CPF: remove pontos e traços.
    if (strtoupper($nome_campo) === 'CPF') {
        $val_incluir = str_replace(['.', '-'], '', $val_incluir);

    } elseif (preg_match('/data/i', $nome_campo) === 1) {
        // Converte DD/MM/AAAA, DD.MM.AAAA ou DD-MM-AAAA
        // para AAAA-MM-DD. Datas já em AAAA-MM-DD ficam intactas.
        if (
            preg_match(
                '~\A(\d{2})([./-])(\d{2})\2(\d{4})\z~',
                $val_incluir,
                $partes_data
            ) === 1
        ) {
            $dia = (int) $partes_data[1];
            $mes = (int) $partes_data[3];
            $ano = (int) $partes_data[4];

            if (!checkdate($mes, $dia, $ano)) {
                throw new InvalidArgumentException(
                    'Data inválida no campo: ' . $nome_campo
                );
            }
            //
            $val_incluir = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);  
            //
        }
        //
    }
    $array_t_value[$i] = $val_incluir;
    $arr_nome_val[$nome_campo] = $val_incluir;
    //
    // Guarda a posição do campo CODIGOUSP.
    if (strtoupper($nome_campo) === 'CODIGOUSP') {
        $i_codigousp = $i;
    }
    $lista_campos_nome[] = $nome_campo;
    $lista_campos_value[] = $val_incluir;  
    //
}
//
// Compatibilidade com o outro arquivo PHP existente.
$campos_nome = implode(',', $lista_campos_nome);
$campos_value = implode(',', $lista_campos_value);
//
$_SESSION['campos_nome'] = $campos_nome;
$_SESSION['campos_value'] = $campos_value;
$_SESSION['i_codigousp'] = $i_codigousp;
//
// Forma recomendada para recuperar os dados no outro arquivo PHP.
$_SESSION['arr_nome_val'] = $arr_nome_val;
//
?>


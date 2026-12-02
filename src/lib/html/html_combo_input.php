<?php

#[\AllowDynamicProperties]

class html_combo_input extends html_input
{

private $itens = array();

public function get_itens()
{
    if (!isset($this->itens))
        $this->itens = array();

    return $this->itens;
}

public function preencher($pa_filtro_listagem, $pa_parametros_campo)
{
    if (isset($pa_parametros_campo["valores"]))
    {
        foreach($pa_parametros_campo["valores"] as $vs_key_item => $vs_item)
        {
            $this->adicionar_item($vs_key_item, $vs_item);
        }
    }

    if (isset($pa_parametros_campo["objeto"]))
    {
        $va_itens = array();
        $va_filtro = array();
        if(isset($pa_filtro_listagem['termo']) && strpos($pa_filtro_listagem['termo'], '>'))
        {
            $vo_transliterator = Transliterator::createFromRules(':: Lower; :: Any-Latin; :: Latin-ASCII; :: NFD; :: [:Nonspacing Mark:] Remove; :: NFC;', Transliterator::FORWARD);
        }

        if (isset($pa_parametros_campo["dependencia"]))
        {
            if (isset($pa_parametros_campo["dependencia"]["campo"]))
                $va_dependencias = array($pa_parametros_campo["dependencia"]);
            else
                $va_dependencias = $pa_parametros_campo["dependencia"];

            $vb_nao_achou_dependencia_obrigatoria = false;

            foreach ($va_dependencias as $va_dependencia)
            {
                // Vou verificar antes se eu posso aplicar a dependência
                // Não posso aplicar a dependência se o campo estiver sendo construído para uma busca combinada
                // e a dependência é originada de outro campo do mesmo conjunto de filtro

                $vb_busca_combinada = isset($pa_parametros_campo["busca_combinada"]) ? true : false;

                $vb_dependencia_campo_interface = false;
                if (!isset($va_dependencia["tipo"]) || (isset($va_dependencia["tipo"]) && $va_dependencia["tipo"] == "interface"))
                    $vb_dependencia_campo_interface = true;

                if (!$vb_busca_combinada || ($vb_busca_combinada && !$vb_dependencia_campo_interface))
                {
                    if (isset($pa_filtro_listagem[$va_dependencia["campo"]]) && $pa_filtro_listagem[$va_dependencia["campo"]] != "")
                    {
                        $va_filtro[$va_dependencia["atributo"]] = $pa_filtro_listagem[$va_dependencia["campo"]];
                    }
                    elseif (isset($pa_filtro_listagem[$va_dependencia["atributo"]]))
                    {
                        $va_filtro[$va_dependencia["atributo"]] = $pa_filtro_listagem[$va_dependencia["atributo"]];
                    }
                    else
                    {
                        // Se a dependência "obrigatória" existe e nenhum valor é passado, não gera a lista
                        ///////////////////////////////////////////////////////////////////////////////////

                        if (isset($va_dependencia["obrigatoria"]) && $va_dependencia["obrigatoria"])
                            return false;
                    }
                }
            }
        }

        if (isset($pa_parametros_campo["filtro"]))
        {
            foreach ($pa_parametros_campo["filtro"] as $va_filtro_combo)
            {
                if (isset($va_filtro_combo["operador"]))
                    $va_filtro[$va_filtro_combo["atributo"]] = [$va_filtro_combo["valor"], $va_filtro_combo["operador"]];
                else
                    $va_filtro[$va_filtro_combo["atributo"]] = $va_filtro_combo["valor"];
            }
        }

        if (isset($pa_parametros_campo["parametros_inicializacao"]))
        {
            $vo_objeto = new $pa_parametros_campo["objeto"]($pa_parametros_campo["parametros_inicializacao"]);
        }
        else
        {
            $vs_id_objeto = $pa_parametros_campo["objeto"];
            $vo_objeto = new $vs_id_objeto($vs_id_objeto);
        }
        
        if (isset($pa_parametros_campo["prevenir_circularidade"]) && $pa_parametros_campo["prevenir_circularidade"] != "")
        {
            $va_codigos_proibidos = $vo_objeto->ler_codigos_ramo_inferior($pa_parametros_campo["prevenir_circularidade"], $vo_objeto->get_campo_hierarquico());
            $va_codigos_proibidos[] = $pa_parametros_campo["prevenir_circularidade"];

            $va_filtro[$vo_objeto->get_chave_primaria()[0]] = [implode("|", $va_codigos_proibidos), "NOT IN"];
        }

        if (isset($pa_parametros_campo["visualizacao"]))
            $vs_visualizacao = $pa_parametros_campo["visualizacao"];
        else
            $vs_visualizacao = "lista";

        $va_visualizacao = $vo_objeto->get_visualizacao($vs_visualizacao);

        $vn_primeiro_registro = 0;
        $vn_numero_maximo_itens = 0;
        if (isset($pa_parametros_campo["numero_maximo_itens"]))
        {
            $vn_primeiro_registro = 1;
            $vn_numero_maximo_itens = $pa_parametros_campo["numero_maximo_itens"];
        }

        $va_itens_prefixo = $this->ler_itens_iniciados_pelo_termo($vo_objeto, $va_filtro, $pa_filtro_listagem, $vs_visualizacao, $vn_numero_maximo_itens);

        $va_itens = $vo_objeto->ler_lista($va_filtro, $vs_visualizacao, $vn_primeiro_registro, $vn_numero_maximo_itens);

        if (count($va_itens_prefixo))
            $va_itens = $this->mesclar_itens_prefixo($va_itens_prefixo, $va_itens);

        foreach($va_itens as $va_item)
        {
            if (isset($pa_parametros_campo["atributos"]))
            {
                $va_keys_atributos = array_keys($pa_parametros_campo["atributos"]);

                if (!is_array($pa_parametros_campo["atributos"][$va_keys_atributos[0]]))
                    $vn_item_lista_option = $va_item[$pa_parametros_campo["atributos"][$va_keys_atributos[0]]];
                else
                    $vn_item_lista_option = $va_item[$va_keys_atributos[0]];

                $vs_campo_hierarquia = "";
                $vb_ler_hierarquia = true;

                if (!is_array($pa_parametros_campo["atributos"][$va_keys_atributos[1]]) || (!isset($pa_parametros_campo["atributos"][$va_keys_atributos[1]]["hierarquia"])) )
                    $vs_campo_item_lista_value = $pa_parametros_campo["atributos"][$va_keys_atributos[1]];
                else
                {
                    $vs_campo_item_lista_value = $va_keys_atributos[1];
                    $vs_campo_hierarquia = $pa_parametros_campo["atributos"][$va_keys_atributos[1]]["hierarquia"];
                }

                // Temos que generalizar essa montagem numa função
                $va_item_lista_value = array();

                while ($vb_ler_hierarquia)
                {
                    //$vs_valor_item_lista = $this->ler_valor_textual($va_item, $vs_campo_item_lista_value);

                    if (is_array($vs_campo_item_lista_value))
                        $vs_campo_item_lista_value = $va_keys_atributos[1];
                        
                    $vs_valor_item_lista = ler_valor1($vs_campo_item_lista_value, $va_item, $pa_parametros_campo["atributos"][$va_keys_atributos[1]]);

                    if (isset($pa_parametros_campo["atributos"][$va_keys_atributos[1]]["sentido"]))
                        $va_item_lista_value[] = $vs_valor_item_lista;
                    else
                        array_unshift($va_item_lista_value, $vs_valor_item_lista);

                    if (isset($va_item[$vs_campo_hierarquia]))
                    {
                        $va_item = $va_item[$vs_campo_hierarquia];
                        $vs_valor_item_lista = $va_item;
                    }
                    else
                        $vb_ler_hierarquia = false;
                }

                $vs_item_lista_value = join(" >  ", $va_item_lista_value);
                // Temos que generalizar essa montagem numa função

                if(isset($pa_filtro_listagem['termo']) && strpos($pa_filtro_listagem['termo'], '>'))
                {
                    $vb_todos_termos_encontrados = true;
                    
                    $va_termos_procurados_normalizado = $vo_transliterator->transliterate($pa_filtro_listagem['termo']);    // Remove acentos para a comparação
                    $va_termos_procurados_normalizado = preg_replace('/\s+/', '', $va_termos_procurados_normalizado);       // Remove whitespaces para a comparação    
                    $va_termos_procurados_normalizado = explode('>', $va_termos_procurados_normalizado);

                    $vs_item_lista_value_normalizado = $vo_transliterator->transliterate($vs_item_lista_value);     // Remove acentos para a comparação
                    $vs_item_lista_value_normalizado = preg_replace('/\s+/', '', $vs_item_lista_value_normalizado); // Remove whitespaces para a comparação
                    
                    foreach($va_termos_procurados_normalizado as $vs_termo_procurado)
                    {
                        if(!str_contains($vs_item_lista_value_normalizado, $vs_termo_procurado))
                        {
                            $vb_todos_termos_encontrados = false;
                            break;
                        }
                    }
                    if(!$vb_todos_termos_encontrados)
                    {
                        continue;
                    }
                }
            }
            else
            {
                $contador = 1;
                foreach ($va_visualizacao["campos"] as $va_campos_visualizacao)
                {
                    if ($contador == 1)
                    {
                        // O primeiro campo da visualização é, por conveniência, o código do item
                        $vn_item_lista_option = $va_item[$va_campos_visualizacao["nome"]];
                    }
                    else
                    {
                        // O último campo da visualização será, por conveniência, o valor a ser exibido do item
                        $vs_item_lista_value = $va_item[$va_campos_visualizacao["nome"]];
                    }

                    $contador++;
                }
            }

            $this->adicionar_item($vn_item_lista_option, $vs_item_lista_value);
        }
    }

    // Vou reoordenar obrigatoriamente se for 
    // um campo com hierarquias sendo exibidas

    if ($vs_campo_hierarquia ?? false)
        asort($this->itens);
}

public function adicionar_item($ps_key, $ps_valor)
{
    if (!isset($this->itens))
        $this->itens = array();

    $this->itens[$ps_key] = $ps_valor;
}

// Em uma lista de sugestões, os itens cujo valor começa pelo termo buscado têm
// prioridade sobre os demais. Sem isso, quando existe grande quantidade de
// correspondências parciais (ex.: "São Paulo" no nome de todos os municípios
// paulistas), o item procurado pode ficar fora do limite de itens exibidos.
private function ler_itens_iniciados_pelo_termo($po_objeto, $pa_filtro, $pa_filtro_listagem, $ps_visualizacao, $pn_numero_maximo_itens)
{
    if (!$pn_numero_maximo_itens)
        return array();

    $vs_termo = $pa_filtro_listagem["termo"] ?? "";
    $vs_termo = is_string($vs_termo) ? trim($vs_termo) : "";
    $vs_termo_normalizado = function_exists("mb_strtolower") ? mb_strtolower($vs_termo, "UTF-8") : strtolower($vs_termo);

    if ($vs_termo === "")
        return array();

    // Termos compostos por hierarquia (">") ou por lote (";") têm tratamento
    // próprio na montagem da lista e não seguem a busca por prefixo.
    if ((strpos($vs_termo, ">") !== false) || (strpos($vs_termo, ";") !== false))
        return array();

    $va_filtro_prefixo = $pa_filtro;
    $vb_termo_localizado = false;
    $vs_atributo_termo = "";

    foreach ($va_filtro_prefixo as $vs_atributo => $va_valor_filtro)
    {
        if (is_array($va_valor_filtro) && (count($va_valor_filtro) > 1) &&
            ($va_valor_filtro[1] === "LIKE") && ($va_valor_filtro[0] === $vs_termo))
        {
            $va_filtro_prefixo[$vs_atributo] = [$va_valor_filtro[0], "LIKERIGHT"];
            $vb_termo_localizado = true;
            $vs_atributo_termo = $vs_atributo;
            break;
        }
    }

    if (!$vb_termo_localizado)
        return array();

    $va_itens = $po_objeto->ler_lista($va_filtro_prefixo, $ps_visualizacao, 1, $pn_numero_maximo_itens);

    // Dentro os itens iniciados pelo termo, o que casa exatamente com o termo
    // vem primeiro e depois o que começa pela expressão completa digitada
    // (ex.: "São Paulo" antes de "São Bernardo").
    usort($va_itens, function ($va_item_a, $va_item_b) use ($vs_atributo_termo, $vs_termo_normalizado)
    {
        $vn_prioridade_a = $this->get_prioridade_prefixo($va_item_a, $vs_atributo_termo, $vs_termo_normalizado);
        $vn_prioridade_b = $this->get_prioridade_prefixo($va_item_b, $vs_atributo_termo, $vs_termo_normalizado);

        return $vn_prioridade_a <=> $vn_prioridade_b;
    });

    // Os itens iniciados pelo termo não podem ocupar toda a lista, mas também
    // não podem excluir as correspondências parciais que já apareciam antes.
    // Por isso, apenas metade do limite é usada como prefixo e todos os itens
    // da busca original continuam sendo exibidos depois deles.
    $vn_maximo_itens_prefixo = max(1, intdiv($pn_numero_maximo_itens, 2));

    return array_slice($va_itens, 0, $vn_maximo_itens_prefixo);
}

private function get_prioridade_prefixo($pa_item, $ps_atributo, $ps_termo_normalizado)
{
    if (!isset($pa_item[$ps_atributo]) || !is_string($pa_item[$ps_atributo]))
        return 2;

    $vs_valor_normalizado = function_exists("mb_strtolower") ? mb_strtolower($pa_item[$ps_atributo], "UTF-8") : strtolower($pa_item[$ps_atributo]);

    if ($vs_valor_normalizado === $ps_termo_normalizado)
        return 0;

    if (strpos($vs_valor_normalizado, $ps_termo_normalizado) === 0)
        return 1;

    return 2;
}

private function mesclar_itens_prefixo($pa_itens_prefixo, $pa_itens)
{
    $va_itens = $pa_itens_prefixo;
    $va_itens_serializados = array();

    foreach ($pa_itens_prefixo as $va_item)
        $va_itens_serializados[] = serialize($va_item);

    // As correspondências parciais são mantidas integralmente para que nenhum
    // item que já era exibido antes deixe de aparecer por causa dos prefixos.
    foreach ($pa_itens as $va_item)
    {
        $vs_item_serializado = serialize($va_item);

        if (in_array($vs_item_serializado, $va_itens_serializados, true))
            continue;

        $va_itens[] = $va_item;
        $va_itens_serializados[] = $vs_item_serializado;
    }

    return $va_itens;
}

public function build(&$pa_valores_form=null, $pa_parametros_campo=array())
{
    $vs_tela = $this->get_tela();
    $vs_modo = $this->get_modo_form();
    $vs_ui_element = $this->get_ui_element();

    $vb_marcar_sem_valor = false;
    $vb_marcar_com_valor = false;

    $vs_sufixo_nome_campo = "";
    if (isset($pa_parametros_campo["sufixo_nome"]))
        $vs_sufixo_nome_campo = $pa_parametros_campo["sufixo_nome"];

    $this->preencher($pa_valores_form, $pa_parametros_campo);

    $va_itens_campo = $this->get_itens();

    $vs_valor_campo = "";
    if (isset($pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo]))
    {
        if (isset($pa_parametros_campo["atributo"]))
        {
            if (is_array($pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo]))
            {
                if ( count($pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo]) && (isset($pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo][$pa_parametros_campo["atributo"]])) )
                    $vs_valor_campo = $pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo][$pa_parametros_campo["atributo"]];
            }
            else
                $vs_valor_campo = $pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo];
        }
        else
            $vs_valor_campo = $pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo];
    }

    if ( isset($pa_parametros_campo["valor_padrao"]) && ($vs_valor_campo == "") )
        $vs_valor_campo = $pa_parametros_campo["valor_padrao"];

    if ( ($vs_valor_campo == "") && isset($pa_parametros_campo["sem_valor"]) && !$pa_parametros_campo["sem_valor"] && count($va_itens_campo))
        $vs_valor_campo = array_keys($va_itens_campo)[0];

    if (isset($pa_valores_form[$pa_parametros_campo["nome"] . "_sem_valor"]))
        $vb_marcar_sem_valor = true;
    elseif (isset($pa_valores_form[$pa_parametros_campo["nome"] . "_com_valor"]))
        $vb_marcar_com_valor = true;
    
    if ($vb_marcar_sem_valor || $vb_marcar_com_valor)
        $pa_parametros_campo["desabilitar"] = true;
    
    $vb_pode_exibir = true;
    if (isset($pa_parametros_campo["nao_exibir"]) && $pa_parametros_campo["nao_exibir"])
        $vb_pode_exibir = !$pa_parametros_campo["nao_exibir"];

    $vb_pode_exibir = $vb_pode_exibir && $this->verificar_exibicao($pa_valores_form, $pa_parametros_campo);

    if (isset($pa_parametros_campo["exibir_quando_preenchido"]))
        $vb_pode_exibir = $vb_pode_exibir && ((trim($vs_valor_campo) != "") || $vb_marcar_sem_valor || $vb_marcar_com_valor) && $pa_parametros_campo["exibir_quando_preenchido"];

    if ($vs_ui_element == "linha")
        require dirname(__FILE__) . "/../../../app/components/campo_combo_linha.php";
    elseif ($vs_ui_element == "autocomplete")
        require dirname(__FILE__) . "/../../../app/components/campo_lista_selecao.php";
    elseif ($vs_ui_element == "radio")
        require dirname(__FILE__) . "/../../../app/components/campo_options.php";
    elseif ($vs_ui_element == "multi_selecao")
        require dirname(__FILE__) . "/../../../app/components/campo_multi_selecao.php";
    elseif ($vs_ui_element == "header")
        require dirname(__FILE__) . "/../../../app/components/campo_combo_header.php";
    else
    {
        $va_valor_campo = $pa_valores_form;
        require dirname(__FILE__) . "/../../../app/components/campo_combo_form.php";
    }

    if ($vs_valor_campo != "")
    {
        if (isset($pa_parametros_campo["conectar"]))
        {
            foreach($pa_parametros_campo["conectar"] as $v_conectar)
            {
                $pa_valores_form[$v_conectar["atributo"]] = [$vs_valor_campo, "="];
            }
        }

        $pa_valores_form[$pa_parametros_campo["nome"] . $vs_sufixo_nome_campo] = $vs_valor_campo;
    }

    return true;
}

}
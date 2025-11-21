<?php
/**
 * Tabular report
 *
 * Exemplo de relatório tabular utilizando dados do banco.
 * Este exemplo faz parte do pacote "samples" do Adianti.
 */
class TabularReport extends TPage
{
    private $form; // formulário principal
    
    /**
     * Construtor da classe
     * Aqui montamos a interface do formulário
     */
    function __construct()
    {
        parent::__construct();
        
        // Criação do formulário principal
        $this->form = new BootstrapFormBuilder('form_Customer_report');
        $this->form->setFormTitle(_t('Tabular report')); // título
        
        // Campos do formulário -------------------------------------------
        
        // Campo texto simples
        $name = new TEntry('name');
        
        // Campo de busca (auto-complete) que busca dados no banco 'samples'
        $city_id = new TDBUniqueSearch('city_id', 'samples', 'City', 'id', 'name');
        
        // Combo carregado direto do banco
        $category_id = new TDBCombo('category_id', 'samples', 'Category', 'id', 'name');
        
        // Botões tipo radio para escolher formato de saída
        $output_type = new TRadioGroup('output_type');
        
        // Inserindo os campos no formulário
        $this->form->addFields([new TLabel('Customer')], [$name]);
        $this->form->addFields([new TLabel('City')],     [$city_id]);
        $this->form->addFields([new TLabel('Category')], [$category_id]);
        $this->form->addFields([new TLabel('Output')],   [$output_type]);
        
        // Ajustes visuais
        $name->setSize('80%');
        $city_id->setSize('80%');
        $category_id->setSize('80%');

        // TRadioGroup como botões
        $output_type->setUseButton();

        // TDBUniqueSearch: número mínimo de caracteres p/ buscar
        $city_id->setMinLength(1);

        // Itens de formato possíveis
        $options = [
            'html' => 'HTML',
            'pdf'  => 'PDF',
            'rtf'  => 'RTF',
            'xls'  => 'XLS'
        ];
        $output_type->addItems($options);  // adiciona opções
        $output_type->setValue('pdf');     // valor padrão
        $output_type->setLayout('horizontal'); // botões lado a lado

        // Ação do botão “Generate”
        $this->form->addAction('Generate', new TAction([$this, 'onGenerate']), 'fa:download blue');

        // Box vertical para manter o layout
        $vbox = new TVBox;
        $vbox->style = 'width: 100%';

        // Breadcrumb (caminho da navegação)
        $vbox->add(new TXMLBreadCrumb('menu.xml', __CLASS__));

        // Adiciona o formulário dentro do box
        $vbox->add($this->form);
        
        // Adiciona tudo na página
        parent::add($vbox);
    }

    /**
     * Método acionado ao clicar no botão "Generate"
     */
    function onGenerate()
    {
        try
        {
            // Abre transação
            TTransaction::open('samples');
            
            // Obtém os valores do formulário
            $data = $this->form->getData();
            
            // Prepara repositório do Active Record Customer
            $repository = new TRepository('Customer');
            $criteria   = new TCriteria;

            // Filtros conforme valores fornecidos
            if ($data->name)
            {
                // LIKE nome
                $criteria->add(new TFilter('name', 'like', "%{$data->name}%"));
            }
            
            if ($data->city_id)
            {
                // Filtra por cidade
                $criteria->add(new TFilter('city_id', '=', $data->city_id));
            }
            
            if ($data->category_id)
            {
                // Filtra por categoria
                $criteria->add(new TFilter('category_id', '=', $data->category_id));
            }
           
            // Busca os clientes de acordo com os filtros
            $customers = $repository->load($criteria);
            $format    = $data->output_type; // formato escolhido
            
            if ($customers)
            {
                // largura das colunas
                $widths = [40, 200, 80, 120, 80];
                
                // Escolhe o tipo de writer baseado no formato
                switch ($format)
                {
                    case 'html':
                        $table = new TTableWriterHTML($widths);
                        break;
                    case 'pdf':
                        $table = new TTableWriterPDF($widths);
                        break;
                    case 'rtf':
                        $table = new TTableWriterRTF($widths);
                        break;
                    case 'xls':
                        $table = new TTableWriterXLS($widths);
                        break;
                }
                
                if (!empty($table))
                {
                    // Estilos usados no documento --------------------------
                    $table->addStyle('header', 'Helvetica', '16', 'B', '#ffffff', '#4B5D8E');
                    $table->addStyle('title',  'Helvetica', '10', 'B', '#ffffff', '#617FC3');
                    $table->addStyle('datap',  'Helvetica', '10', '',  '#000000', '#E3E3E3', 'LR');
                    $table->addStyle('datai',  'Helvetica', '10', '',  '#000000', '#ffffff', 'LR');
                    $table->addStyle('footer', 'Helvetica', '10', '',  '#2B2B2B', '#B4CAFF');

                    // Cabeçalho superior
                    $table->setHeaderCallback(function($table) {

                        // Linha com título geral
                        $table->addRow();
                        $table->addCell('Customers', 'center', 'header', 5);

                        // Linha de nomes das colunas
                        $table->addRow();
                        $table->addCell('Code',      'center', 'title');
                        $table->addCell('Name',      'left',   'title');
                        $table->addCell('Category',  'center', 'title');
                        $table->addCell('Email',     'left',   'title');
                        $table->addCell('Birthdate', 'center', 'title');
                    });
                    
                    // Rodapé do documento
                    $table->setFooterCallback(function($table) {
                        $table->addRow();
                        $table->addCell(date('Y-m-d h:i:s'), 'center', 'footer', 5);
                    });
                    
                    // Alternância das cores das linhas de dados
                    $colour = FALSE;
                    
                    // Corpo do relatório (dados do banco)
                    foreach ($customers as $customer)
                    {
                        // Alterna estilo entre cinza e branco
                        $style = $colour ? 'datap' : 'datai';

                        $table->addRow();
                        $table->addCell($customer->id,            'center', $style);
                        $table->addCell($customer->name,          'left',   $style);
                        $table->addCell($customer->category_name, 'center', $style);
                        $table->addCell($customer->email,         'left',   $style);
                        $table->addCell($customer->birthdate,     'center', $style);
                        
                        $colour = !$colour; // alterna cor
                    }
                    
                    // Nome do arquivo final
                    $output = "app/output/tabular.{$format}";
                    
                    // Salva arquivo
                    if (!file_exists($output) OR is_writable($output))
                    {
                        $table->save($output);

                        // abre o arquivo no navegador
                        parent::openFile($output);
                    }
                    else
                    {
                        throw new Exception("Sem permissão para escrever: $output");
                    }
                    
                    // Mensagem final
                    new TMessage('info', "Relatório gerado! <br> <a href='$output'>Clique aqui para baixar</a>");
                }
            }
            else
            {
                new TMessage('error', 'Nenhum registro encontrado');
            }
    
            // devolve valores ao formulário
            $this->form->setData($data);
            
            // fecha transação
            TTransaction::close();
        }
        catch (Exception $e)
        {
            // Em caso de erro, mostra a mensagem e desfaz transações
            new TMessage('error', $e->getMessage());
            TTransaction::rollback();
        }
    }
}

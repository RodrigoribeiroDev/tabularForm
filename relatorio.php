<?php
class ProjetoForm extends TPage
{
    private $form;

    public function __construct()
    {
        parent::__construct();

        // ---------------------------------------------------
        // FORMULÁRIO PRINCIPAL
        // ---------------------------------------------------
        $this->form = new BootstrapFormBuilder('form_relatorio');
        $this->form->setFormTitle('Gerar Relatório');

        // Campo que permite o usuário escolher o formato do arquivo
        $format = new TCombo('format');
        $format->addItems([
            'html' => 'HTML',
            'pdf'  => 'PDF',
            'rtf'  => 'RTF',
            'xls'  => 'XLS'
        ]);

        // Valor inicial do combo
        $format->setValue('html');

        // Adiciona o campo ao formulário
        $this->form->addFields([new TLabel('Formato')], [$format]);

        // Botão que chama o método onGenerate
        $this->form->addAction('Gerar', new TAction([$this, 'onGenerate']), 'fa:feed green');

        parent::add($this->form);
    }

    public function onGenerate($param)
    {
        try {
            // ---------------------------------------------------
            // PEGA OS DADOS DO FORMULÁRIO
            // ---------------------------------------------------
            $data = $this->form->getData(); // captura dados enviados
            $this->form->setData($data);    // devolve pro formulário (mantém preenchido)

            // Obtém o formato escolhido pelo usuário
            $format = $data->format;

            // ---------------------------------------------------
            // DADOS DE EXEMPLO (sem banco)
            // ---------------------------------------------------
            $customers = [
                (object) ['id' => 1, 'name' => 'João',  'city' => 'Fortaleza', 'status' => 'A'],
                (object) ['id' => 2, 'name' => 'Maria', 'city' => 'Sobral',    'status' => 'I'],
                (object) ['id' => 3, 'name' => 'Pedro', 'city' => 'Juazeiro',   'status' => 'A'],
            ];

            // Largura das colunas do relatório
            $widths = [50, 150, 150, 80];

            // ---------------------------------------------------
            // CRIA O TIPO DE RELATÓRIO CONFORME O FORMATO
            // ---------------------------------------------------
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

                default:
                    throw new Exception("Formato inválido");
            }

            // ---------------------------------------------------
            // ESTILOS DO RELATÓRIO
            // ---------------------------------------------------
            // Estilo do cabeçalho
            $table->addStyle('header', 'Arial', 12, 'B', '#ffffff', '#444444');

            // Estilo das células de conteúdo
            $table->addStyle('body',   'Arial', 10, '',   '#000000', '#ffffff');

            // ---------------------------------------------------
            // CABEÇALHO DO RELATÓRIO
            // ---------------------------------------------------
            $table->addRow();
            $table->addCell('ID',     'center', 'header');
            $table->addCell('Nome',   'left',   'header');
            $table->addCell('Cidade', 'left',   'header');
            $table->addCell('Status', 'center', 'header');

            // ---------------------------------------------------
            // CONTEÚDO DO RELATÓRIO (LINHAS)
            // ---------------------------------------------------
            foreach ($customers as $c)
            {
                $table->addRow();
                $table->addCell($c->id,   'center', 'body');
                $table->addCell($c->name, 'left',   'body');
                $table->addCell($c->city, 'left',   'body');
                
                // Converte status A/I
                $table->addCell(
                    $c->status == 'A' ? 'Ativo' : 'Inativo',
                    'center',
                    'body'
                );
            }

            // ---------------------------------------------------
            // SALVAR ARQUIVO
            // ---------------------------------------------------
            // Nome do arquivo final
            $filename = "relatorio_simples.{$format}";

            // Gera e salva
            $table->save($filename);

            // Abre o arquivo gerado
            parent::openFile($filename);

            new TMessage('info', 'Relatório gerado!');
        }
        catch (Exception $e)
        {
            new TMessage('error', $e->getMessage());
        }
    }
}

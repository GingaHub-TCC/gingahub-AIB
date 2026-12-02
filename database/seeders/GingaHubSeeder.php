<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Assinatura;
use App\Models\Endereco;
use App\Models\Matricula;
use App\Models\Pedido;
use App\Models\Pessoa;
use App\Models\PessoaFisica;
use App\Models\PessoaJuridica;
use Illuminate\Support\Facades\Hash;

class GingaHubSeeder extends Seeder
{
    public function run(): void
    {
        // 1. CRIAR UMA ACADEMIA DE TESTE
        $endAcademia = Endereco::create([
            'cep' => '29700000', 'logradouro' => 'Rua das Acacias', 'numero' => '100',
            'bairro' => 'Centro', 'cidade' => 'Colatina', 'estado' => 'ES'
        ]);

        $pessoaAcademia = Pessoa::create([
            'nome' => 'Ricardo Gestor',
            'email' => 'academia@teste.com',
            'senha' => Hash::make('123456'),
            'contato' => '2799999999',
            'endereco_id' => $endAcademia->id,
        ]);

        $academia = PessoaJuridica::create([
            'nome_fantasia' => 'Ginga Capoeira Unidade 1',
            'razao_social' => 'Ginga Capoeira LTDA',
            'cnpj' => '12345678000100',
            'pessoa_id' => $pessoaAcademia->id
        ]);

        // 2. CRIAR UM ALUNO DE TESTE
        $endAluno = Endereco::create([
            'cep' => '29700111', 'logradouro' => 'Av Central', 'numero' => '50',
            'bairro' => 'Bela Vista', 'cidade' => 'Colatina', 'estado' => 'ES'
        ]);

        $pessoaAluno = Pessoa::create([
            'nome' => 'Bernardo',
            'email' => 'aluno@teste.com',
            'senha' => Hash::make('123456'),
            'contato' => '2788888888',
            'endereco_id' => $endAluno->id
        ]);

        $aluno = PessoaFisica::create([
            'sobrenome' => 'Schmiedel',
            'cpf' => '12345678901',
            'role' => 'aluno',
            'pessoa_id' => $pessoaAluno->id
        ]);

        // 3. REALIZAR A MATRÍCULA AUTOMÁTICA
        $aluno->academias()->attach($academia->id);

        // 4. ESTRUTURA DA ACADEMIA: locais, instrutores, treinos e planos
        $sede = $academia->locais()->make(['nome' => 'Sede Centro']);
        $sede->endereco_id = $endAcademia->id;
        $sede->save();

        $praca = $academia->locais()->make(['nome' => 'Praça Municipal']);
        $praca->endereco_id = Endereco::create([
            'cep' => '29700010', 'logradouro' => 'Praça Municipal', 'numero' => 's/n',
            'bairro' => 'Centro', 'cidade' => 'Colatina', 'estado' => 'ES'
        ])->id;
        $praca->save();

        $professor = $academia->instrutores()->create(['nome' => 'Professor Carlos', 'graduacao' => 'Contramestre', 'contato' => '27991112222']);
        $prof = $academia->instrutores()->create(['nome' => 'Professora Ana', 'graduacao' => 'Corda azul', 'contato' => '27993334444']);

        $treinos = [];
        foreach ([
            ['Capoeira Regional', $professor, $sede, 1, '19:00', '20:30'],
            ['Capoeira Regional', $professor, $sede, 3, '19:00', '20:30'],
            ['Capoeira Angola', $prof, $sede, 2, '18:30', '20:00'],
            ['Capoeira Infantil', $prof, $sede, 4, '17:00', '18:00'],
            ['Treino de demonstração', $professor, $praca, 6, '09:00', '11:00'],
        ] as [$tema, $instrutor, $local, $dia, $inicio, $fim]) {
            $treinos[] = $academia->treinos()->create([
                'tema' => $tema, 'instrutor_id' => $instrutor->id, 'local_id' => $local->id,
                'dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fim' => $fim,
            ]);
        }

        $regional2x = $academia->planos()->create(['nome' => 'Regional 2x', 'descricao' => 'Duas aulas de Capoeira Regional por semana', 'valor' => 120, 'periodicidade' => 'mensal']);
        $regional2x->treinos()->sync([$treinos[0]->id, $treinos[1]->id]);

        $completo = $academia->planos()->create(['nome' => 'Completo', 'descricao' => 'Todas as aulas adultas e a turma de sábado', 'valor' => 189.90, 'periodicidade' => 'mensal']);
        $completo->treinos()->sync([$treinos[0]->id, $treinos[1]->id, $treinos[2]->id, $treinos[4]->id]);

        $kids = $academia->planos()->create(['nome' => 'Kids', 'descricao' => 'Para crianças de 6 a 12 anos', 'valor' => 90, 'periodicidade' => 'mensal']);
        $kids->treinos()->sync([$treinos[3]->id]);

        $sabado = $academia->planos()->create(['nome' => 'Turma de sábado', 'valor' => 240, 'periodicidade' => 'semestral']);
        $sabado->treinos()->sync([$treinos[4]->id]);

        // 5. PEDIDO JÁ CONCLUÍDO: o aluno de teste assina o plano Regional 2x
        $matricula = Matricula::where('pessoa_fisica_id', $aluno->id)->where('pessoa_juridica_id', $academia->id)->first();
        $pedido = Pedido::create(['matricula_id' => $matricula->id, 'valor_total' => $regional2x->valor, 'status' => 'pago']);
        Assinatura::create(['matricula_id' => $matricula->id, 'plano_id' => $regional2x->id, 'pedido_id' => $pedido->id, 'valor' => $regional2x->valor, 'status' => 'ativa']);

        // 6. SEGUNDA ACADEMIA (outro grupo) para testar várias matrículas
        $endBeiraRio = Endereco::create([
            'cep' => '29700200', 'logradouro' => 'Rua Sete de Setembro', 'numero' => '321',
            'bairro' => 'Esplanada', 'cidade' => 'Colatina', 'estado' => 'ES'
        ]);

        $beiraRio = PessoaJuridica::create([
            'nome_fantasia' => 'Grupo Capoeira Beira-Rio',
            'razao_social' => 'Beira-Rio Capoeira LTDA',
            'cnpj' => '98765432000199',
            'pessoa_id' => Pessoa::create([
                'nome' => 'Paulo Gestor', 'email' => 'grupo@teste.com', 'senha' => Hash::make('123456'),
                'contato' => '2733334444', 'endereco_id' => $endBeiraRio->id,
            ])->id,
        ]);

        $salao = $beiraRio->locais()->make(['nome' => 'Salão principal']);
        $salao->endereco_id = $endBeiraRio->id;
        $salao->save();

        $mestre = $beiraRio->instrutores()->create(['nome' => 'Mestre Paulo', 'graduacao' => 'Mestre']);

        $regional1 = $beiraRio->treinos()->create(['tema' => 'Capoeira Regional', 'instrutor_id' => $mestre->id, 'local_id' => $salao->id, 'dia_semana' => 2, 'hora_inicio' => '20:00', 'hora_fim' => '21:30']);
        $regional2 = $beiraRio->treinos()->create(['tema' => 'Capoeira Regional', 'instrutor_id' => $mestre->id, 'local_id' => $salao->id, 'dia_semana' => 4, 'hora_inicio' => '20:00', 'hora_fim' => '21:30']);
        $musicalidade = $beiraRio->treinos()->create(['tema' => 'Musicalidade (berimbau)', 'instrutor_id' => $mestre->id, 'local_id' => $salao->id, 'dia_semana' => 5, 'hora_inicio' => '19:00', 'hora_fim' => '20:00']);

        $beiraRio->planos()->create(['nome' => 'Regional Mensal', 'valor' => 150, 'periodicidade' => 'mensal'])->treinos()->sync([$regional1->id, $regional2->id]);
        $beiraRio->planos()->create(['nome' => 'Musicalidade Mensal', 'valor' => 110, 'periodicidade' => 'mensal'])->treinos()->sync([$musicalidade->id]);
        $beiraRio->planos()->create(['nome' => 'Combo Anual', 'descricao' => 'Regional + Musicalidade com desconto', 'valor' => 2400, 'periodicidade' => 'anual'])->treinos()->sync([$regional1->id, $regional2->id, $musicalidade->id]);

        // 7. ALUNO NOVO (sem matrícula), para testar o fluxo do zero
        $pessoaNovo = Pessoa::create([
            'nome' => 'Isabela', 'email' => 'aluno2@teste.com', 'senha' => Hash::make('123456'),
            'contato' => '27977776666', 'endereco_id' => $endAluno->id,
        ]);
        PessoaFisica::create(['sobrenome' => 'Garcia', 'cpf' => '98765432100', 'role' => 'aluno', 'pessoa_id' => $pessoaNovo->id]);
    }
}

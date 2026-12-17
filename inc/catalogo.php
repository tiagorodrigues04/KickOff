<?php
declare(strict_types=1);

// Texto e ilustrações da segunda entrega, associados ao ID do campo.
// Os nomes, as modalidades, os preços e os espaços são lidos do SQLite.
const MODALIDADES = ['futsal' => 'Futsal', 'futebol7' => 'Futebol de 7', 'futebol11' => 'Futebol de 11'];
const DETALHES_CAMPOS = [
    1 => [
        'imagem' => 'img/n10-indoor.svg', 'piso' => 'Relva sintética',
        'ambiente' => 'Coberto', 'zona' => 'Coimbra',
        'descricao' => 'Campo coberto de futebol de 5 com relva sintética.'
    ],
    2 => [
        'imagem' => 'img/n10-exterior-5.svg', 'piso' => 'Relva sintética',
        'ambiente' => 'Exterior', 'zona' => 'Coimbra',
        'descricao' => 'Campo exterior de futebol de 5, em relva sintética, com rede de proteção.'
    ],
    3 => [
        'imagem' => 'img/santa-clara-pavilhao.svg', 'piso' => 'Sintético',
        'ambiente' => 'Coberto', 'zona' => 'Santa Clara',
        'descricao' => 'Pavilhão gimnodesportivo com piso sintético e bancada.'
    ],
    4 => [
        'imagem' => 'img/n10-exterior-7.svg', 'piso' => 'Relva sintética',
        'ambiente' => 'Exterior', 'zona' => 'Coimbra',
        'descricao' => 'Campo de futebol de 7 em relva sintética, com iluminação para jogos à noite.'
    ],
    5 => [
        'imagem' => 'img/euc-sintetico.svg', 'piso' => 'Relva sintética',
        'ambiente' => 'Exterior', 'zona' => 'Universidade',
        'descricao' => 'Relvado sintético do complexo desportivo da Universidade de Coimbra.'
    ],
    6 => [
        'imagem' => 'img/euc-natural.svg', 'piso' => 'Relva natural',
        'ambiente' => 'Exterior', 'zona' => 'Universidade',
        'descricao' => 'Relvado natural de dimensões oficiais, rodeado pela pista de atletismo.'
    ],
    7 => [
        'imagem' => 'img/briosa-sintetico.svg', 'piso' => 'Relva sintética',
        'ambiente' => 'Exterior', 'zona' => 'Académica / OAF',
        'descricao' => 'Relvado sintético da academia da Associação Académica de Coimbra.'
    ],
    8 => [
        'imagem' => 'img/casaense-principal.svg', 'piso' => 'Relvado',
        'ambiente' => 'Exterior', 'zona' => 'Casaense',
        'descricao' => 'Campo principal do Complexo Desportivo do Casaense, com bancada.'
    ],
];

function detalhes_campo(int $id): array
{
    return DETALHES_CAMPOS[$id] ?? [
        'imagem' => 'img/hero.svg', 'piso' => 'A confirmar',
        'ambiente' => 'A confirmar', 'zona' => 'Coimbra', 'descricao' => ''
    ];
}

function desporto(array $campo): string
{
    // O catálogo agrupa os campos de cinco do N10 no filtro de futsal.
    if ($campo['modalidade'] === 'futsal' && $campo['espaco'] === 'N10') {
        return 'Futebol de 5';
    }
    return MODALIDADES[$campo['modalidade']];
}

function tarifas(array $campo): array
{
    return [$campo['diurno'], $campo['noturno'], $campo['fim_semana']];
}

function preco_cartao(array $campo): string
{
    $valores = tarifas($campo);
    if ($campo['preco_publicado'] || min($valores) === max($valores)) {
        return $campo['diurno'] . ' € / hora';
    }
    return min($valores) . ' – ' . max($valores) . ' € / hora';
}

function nota_tarifas(array $campo): string
{
    [$dia, $noite, $fimSemana] = tarifas($campo);
    if (!$campo['preco_publicado'] || ($dia === $noite && $dia === $fimSemana)) {
        return '';
    }
    if ($noite === $fimSemana) {
        return $noite . ' € a partir das 18h00 e ao fim de semana';
    }
    return $noite . ' € a partir das 18h00 e ' . $fimSemana . ' € ao fim de semana';
}

// Os cartões e a tabela usam as mesmas tarifas, agrupadas aqui por espaço.
function resumir_espacos(array $campos): array
{
    $espacos = [];
    foreach ($campos as $campo) {
        $nome = $campo['espaco'];
        $espacos[$nome]['desportos'][] = desporto($campo);
        $espacos[$nome]['pisos'][] = detalhes_campo($campo['id'])['piso'];
        $espacos[$nome]['precos'][] = min(tarifas($campo));
        $espacos[$nome]['precos'][] = max(tarifas($campo));
        $espacos[$nome]['publicados'][] = $campo['preco_publicado'];
    }
    return $espacos;
}

function origem_precos(array $publicados, string $nome): string
{
    if (min($publicados) === 1) {
        return 'Publicado pelo ' . $nome;
    }
    return max($publicados) === 0 ? 'Indicativo' : 'Publicado e indicativo';
}

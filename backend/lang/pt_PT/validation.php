<?php

/*
|--------------------------------------------------------------------------
| Mensagens de validação (português de Portugal)
|--------------------------------------------------------------------------
|
| Só estão traduzidas as regras mais comuns. Qualquer regra que falte aqui
| usa a mensagem em inglês (APP_FALLBACK_LOCALE=en).
|
*/

return [

    'after' => 'O campo :attribute deve ser uma data posterior a :date.',
    'after_or_equal' => 'O campo :attribute deve ser uma data igual ou posterior a :date.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'before' => 'O campo :attribute deve ser uma data anterior a :date.',
    'before_or_equal' => 'O campo :attribute deve ser uma data igual ou anterior a :date.',
    'between' => [
        'array' => 'O campo :attribute deve ter entre :min e :max elementos.',
        'numeric' => 'O campo :attribute deve estar entre :min e :max.',
        'string' => 'O campo :attribute deve ter entre :min e :max caracteres.',
    ],
    'boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação do campo :attribute não coincide.',
    'date' => 'O campo :attribute deve ser uma data válida.',
    'date_format' => 'O campo :attribute deve ter o formato :format.',
    'email' => 'O campo :attribute deve ser um endereço de e-mail válido.',
    'enum' => 'O valor escolhido para :attribute é inválido.',
    'exists' => 'O valor escolhido para :attribute é inválido.',
    'in' => 'O valor escolhido para :attribute é inválido.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'lowercase' => 'O campo :attribute deve estar em minúsculas.',
    'max' => [
        'array' => 'O campo :attribute não pode ter mais de :max elementos.',
        'numeric' => 'O campo :attribute não pode ser superior a :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'array' => 'O campo :attribute deve ter pelo menos :min elementos.',
        'numeric' => 'O campo :attribute deve ser pelo menos :min.',
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute deve ser um número.',
    'password' => [
        'letters' => 'O campo :attribute deve conter pelo menos uma letra.',
        'mixed' => 'O campo :attribute deve conter pelo menos uma letra maiúscula e uma minúscula.',
        'numbers' => 'O campo :attribute deve conter pelo menos um número.',
        'symbols' => 'O campo :attribute deve conter pelo menos um símbolo.',
        'uncompromised' => 'Esta :attribute apareceu numa fuga de dados. Escolha outra :attribute.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser texto.',
    'unique' => 'Este :attribute já está a ser utilizado.',

    /*
    |--------------------------------------------------------------------------
    | Mensagens próprias para um campo + regra
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'spent_on' => [
            'before_or_equal' => 'A data não pode ser no futuro.',
            'after_or_equal' => 'A data não pode ser anterior a 2000.',
            'date_format' => 'Indique uma data válida.',
        ],
        'amount_cents' => [
            'min' => 'O valor tem de ser maior que zero.',
            'max' => 'O valor não pode ser superior a 1 000 000 €.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nomes dos campos
    |--------------------------------------------------------------------------
    |
    | Substituem o ":attribute" nas mensagens acima, para aparecer
    | "O campo palavra-passe é obrigatório" em vez de "O campo password...".
    |
    */

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'palavra-passe',
        'token' => 'código',
        'description' => 'descrição',
        'amount_cents' => 'valor',
        'spent_on' => 'data',
        'category' => 'categoria',
        'category_id' => 'categoria',
        'search' => 'pesquisa',
        'month' => 'mês',
    ],

];

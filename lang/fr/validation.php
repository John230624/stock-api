<?php

/*
|--------------------------------------------------------------------------
| Messages de validation en français
|--------------------------------------------------------------------------
|
| Couvre les règles utilisées par l'API et les plus courantes. Une règle absente
| d'ici retombe sur le message anglais de Laravel (fallback_locale).
|
*/

return [

    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'array' => 'Le champ :attribute doit être un tableau.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'date' => 'Le champ :attribute doit être une date valide.',
    'different' => 'Les champs :attribute et :other doivent être différents.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'enum' => 'La valeur du champ :attribute est invalide.',
    'exists' => 'Le champ :attribute ne correspond à aucun enregistrement.',
    'gte' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
        'string' => 'Le champ :attribute doit contenir au moins :value caractères.',
    ],
    'in' => 'La valeur du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce :attribute est apparu dans une fuite de données. Choisissez-en un autre.',
    ],
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être une chaîne de caractères.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',

    /*
    | Noms lisibles des champs, utilisés à la place de :attribute.
    */
    'attributes' => [
        'address' => 'adresse',
        'article_id' => 'article',
        'code' => 'code',
        'description' => 'description',
        'destination_store_id' => 'magasin de destination',
        'email' => 'e-mail',
        'first_name' => 'prénom',
        'from' => 'date de début',
        'is_active' => 'actif',
        'last_name' => 'nom',
        'low_stock' => 'stock bas',
        'low_stock_threshold' => "seuil d'alerte",
        'max_price' => 'prix maximum',
        'min_price' => 'prix minimum',
        'name' => 'nom',
        'operation_type' => "type d'opération",
        'order' => 'ordre',
        'page' => 'page',
        'password' => 'mot de passe',
        'per_page' => 'nombre par page',
        'price' => 'prix',
        'quantity' => 'quantité',
        'reason' => 'motif',
        'search' => 'recherche',
        'sku' => 'SKU',
        'source_store_id' => 'magasin source',
        'store_id' => 'magasin',
        'to' => 'date de fin',
        'type' => 'type de mouvement',
    ],

];

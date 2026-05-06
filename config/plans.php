<?php

return [
    'enabled' => filter_var(env('PLANS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'currency' => 'BRL',

    'plans' => [
        'free' => [
            'slug' => 'free',
            'name' => 'Free',
            'description' => 'Para começar a vender online sem custo.',
            'price_monthly' => 0,
            'price_yearly' => 0,
            'limits' => [
                'max_products' => 1,
                'max_sales_30d' => 10,
            ],
            'features' => [
                'Até 1 produto',
                'Até 10 vendas a cada 30 dias',
                'Checkout completo',
                'Área de membros',
            ],
        ],
        'pro' => [
            'slug' => 'pro',
            'name' => 'Pro',
            'description' => 'Para vender sem limites e escalar seu negócio.',
            'price_monthly' => 9700,
            'price_yearly' => 99700,
            'limits' => [
                'max_products' => null,
                'max_sales_30d' => null,
            ],
            'features' => [
                'Produtos ilimitados',
                'Vendas ilimitadas',
                'Todos os recursos',
                'Suporte prioritário',
            ],
        ],
    ],

    'stripe' => [
        'secret_key' => env('PLANS_STRIPE_SECRET_KEY'),
        'publishable_key' => env('PLANS_STRIPE_PUBLISHABLE_KEY'),
        'webhook_secret' => env('PLANS_STRIPE_WEBHOOK_SECRET'),
        'price_monthly_id' => env('PLANS_STRIPE_PRICE_MONTHLY'),
        'price_yearly_id' => env('PLANS_STRIPE_PRICE_YEARLY'),
    ],

    'sales_window_days' => 30,
];

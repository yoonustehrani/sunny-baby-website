<?php

return [
    'columns' => [
        'log_name' => [
            'label' => 'نوع',
        ],
        'event' => [
            'label' => 'رویداد',
        ],
        'subject_type' => [
            'label'        => 'اعمال بر روی',
            'soft_deleted' => ' (حذف نرم شده)',
            'deleted'      => ' (حذف شده)',
        ],
        'causer' => [
            'label' => 'توسط',
        ],
        'properties' => [
            'label' => 'تغییرات',
        ],
        'created_at' => [
            'label' => 'تاریخ ثبت در سیستم',
        ],
    ],
    'filters' => [
        'created_at' => [
            'label'                   => 'تاریخ ثبت در سیستم',
            'created_from'            => 'ایجاد شده از ',
            'created_from_indicator'  => 'ایجاد شده از تاریخ : :created_from',
            'created_until'           => 'ایجاد شده تا ',
            'created_until_indicator' => 'ایجاد شده تا تاریخ : :created_until',
        ],
        'event' => [
            'label' => 'رویداد',
        ],
    ],
];

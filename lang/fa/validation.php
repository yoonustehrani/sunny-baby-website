<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':attribute باید پذیرفته شود.',
    'accepted_if' => 'وقتی :other برابر با :value است، :attribute باید پذیرفته شود.',
    'active_url' => ':attribute باید یک آدرس URL معتبر باشد.',
    'after' => ':attribute باید تاریخی بعد از :date باشد.',
    'after_or_equal' => ':attribute باید تاریخی بعد یا برابر با :date باشد.',
    'alpha' => ':attribute می بایست فقط شامل حروف باشد.',
    'alpha_dash' => ':attribute می بایست فقط شامل حروف لاتین, اعداد لاتین, خط فاصله, و خط زیر باشد.',
    'alpha_num' => ':attribute می بایست فقط شامل حروف و اعداد باشد.',
    'any_of' => ':attribute معتبر نیست.',
    'array' => ':attribute باید آرایه باشد.',
    'ascii' => ':attribute می بایست فقط شامل کاراکترهای تک بایتی حروف و اعداد و نمادها باشد.',
    'before' => ':attribute باید تاریخی قبل از :date باشد.',
    'before_or_equal' => ':attribute باید تاریخی قبل یا برابر با :date باشد.',
    'between' => [
        'array' => ':attribute باید بین :min و :max آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید بین :min و :max کیلوبایت باشد.',
        'numeric' => ':attribute باید بین :min و :max باشد.',
        'string' => ':attribute باید بین :min و :max کاراکتر باشد.',
    ],
    'boolean' => ':attribute باید درست یا نادرست باشد.',
    'can' => ':attribute شامل مقداری غیرمجاز است.',
    'confirmed' => 'تکرار :attribute با مقدار آن مطابقت ندارد.',
    'contains' => ':attribute فاقد مقدار مورد نیاز است.',
    'current_password' => 'رمز عبور مطابقت ندارد.',
    'date' => ':attribute باید یک تاریخ معتبر باشد.',
    'date_equals' => ':attribute باید برابر با تاریخ :date باشد.',
    'date_format' => 'فرمت :attribute باید مطابق با :format باشد.',
    'decimal' => ':attribute باید دارای :decimal رقم اعشار باشد.',
    'declined' => ':attribute باید رد شود.',
    'declined_if' => 'وقتی :other برابر با :value است، :attribute باید رد شود.',
    'different' => ':attribute و :other باید متفاوت باشند.',
    'digits' => ':attribute باید :digits رقم باشد.',
    'digits_between' => ':attribute باید بین :min و :max رقم باشد.',
    'dimensions' => 'ابعاد تصویر :attribute معتبر نیست.',
    'distinct' => ':attribute دارای مقدار تکراری است.',
    'doesnt_end_with' => ':attribute نباید به یکی از مقادیر زیر ختم شود: :values.',
    'doesnt_start_with' => ':attribute نباید با یکی از مقادیر زیر شروع شود: :values.',
    'email' => ':attribute باید یک آدرس ایمیل معتبر باشد.',
    'ends_with' => ':attribute باید به یکی از مقادیر زیر ختم شود: :values.',
    'enum' => 'مقدار انتخاب شده برای :attribute معتبر نیست.',
    'exists' => 'مقدار انتخاب شده برای :attribute معتبر نیست.',
    'extensions' => 'پسوند فایل :attribute باید یکی از موارد زیر باشد: :values.',
    'file' => ':attribute باید یک فایل باشد.',
    'filled' => ':attribute باید دارای مقدار باشد.',
    'gt' => [
        'array' => ':attribute باید بیش از :value آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید بیشتر از :value کیلوبایت باشد.',
        'numeric' => ':attribute باید بیشتر از :value باشد.',
        'string' => ':attribute باید بیش از :value کاراکتر داشته باشد.',
    ],
    'gte' => [
        'array' => ':attribute باید حداقل :value آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید بیشتر یا برابر با :value کیلوبایت باشد.',
        'numeric' => ':attribute باید بزرگتر یا برابر با :value باشد.',
        'string' => ':attribute باید حداقل :value کاراکتر داشته باشد.',
    ],
    'hex_color' => ':attribute باید یک کد رنگ هگزادسیمال معتبر باشد.',
    'image' => ':attribute باید یک تصویر باشد.',
    'in' => 'مقدار انتخاب شده برای :attribute معتبر نیست.',
    'in_array' => 'مقدار :attribute باید در :other وجود داشته باشد.',
    'integer' => ':attribute باید یک عدد صحیح باشد.',
    'ip' => ':attribute باید یک آدرس IP معتبر باشد.',
    'ipv4' => ':attribute باید یک آدرس IPv4 معتبر باشد.',
    'ipv6' => ':attribute باید یک آدرس IPv6 معتبر باشد.',
    'json' => ':attribute باید یک رشته JSON معتبر باشد.',
    'list' => ':attribute باید یک لیست باشد.',
    'lowercase' => ':attribute باید با حروف کوچک نوشته شده باشد.',
    'lt' => [
        'array' => ':attribute باید کمتر از :value آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید کمتر از :value کیلوبایت باشد.',
        'numeric' => ':attribute باید کمتر از :value باشد.',
        'string' => ':attribute باید کمتر از :value کاراکتر داشته باشد.',
    ],
    'lte' => [
        'array' => ':attribute نباید بیش از :value آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید کمتر یا برابر با :value کیلوبایت باشد.',
        'numeric' => ':attribute باید کمتر یا برابر با :value باشد.',
        'string' => ':attribute نباید بیش از :value کاراکتر داشته باشد.',
    ],
    'mac_address' => ':attribute باید یک آدرس MAC معتبر باشد.',
    'max' => [
        'array' => ':attribute نباید بیش از :max آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute نباید بیشتر از :max کیلوبایت باشد.',
        'numeric' => ':attribute نباید بیشتر از :max باشد.',
        'string' => ':attribute نباید بیش از :max کاراکتر داشته باشد.',
    ],
    'max_digits' => ':attribute نباید بیش از :max رقم داشته باشد.',
    'mimes' => 'فرمت فایل :attribute باید یکی از موارد زیر باشد: :values.',
    'mimetypes' => 'نوع MIME فایل :attribute باید یکی از موارد زیر باشد: :values.',
    'min' => [
        'array' => ':attribute باید حداقل :min آیتم داشته باشد.',
        'file' => 'حجم فایل :attribute باید حداقل :min کیلوبایت باشد.',
        'numeric' => ':attribute باید حداقل :min باشد.',
        'string' => ':attribute می بایست حداقل :min حرف باشد.',
    ],
    'min_digits' => ':attribute باید حداقل :min رقم داشته باشد.',
    'missing' => ':attribute نباید وجود داشته باشد.',
    'missing_if' => 'وقتی :other برابر با :value است، :attribute نباید وجود داشته باشد.',
    'missing_unless' => ':attribute نباید وجود داشته باشد، مگر اینکه :other برابر با :value باشد.',
    'missing_with' => 'وقتی :values مشخص شده اند، :attribute نباید وجود داشته باشد.',
    'missing_with_all' => 'وقتی تمام مقادیر :values مشخص شده اند، :attribute نباید وجود داشته باشد.',
    'multiple_of' => ':attribute باید مضربی از :value باشد.',
    'not_in' => 'مقدار انتخاب شده برای :attribute معتبر نیست.',
    'not_regex' => 'فرمت :attribute معتبر نیست.',
    'numeric' => ':attribute باید یک عدد باشد.',
    'password' => [
        'letters' => ':attribute باید حداقل شامل یک حرف باشد.',
        'mixed' => ':attribute باید حداقل شامل یک حرف بزرگ و یک حرف کوچک باشد.',
        'numbers' => ':attribute باید حداقل شامل یک عدد باشد.',
        'symbols' => ':attribute باید حداقل شامل یک نماد باشد.',
        'uncompromised' => ':attribute در یک نشت اطلاعاتی افشا شده است. لطفاً از مقدار دیگری برای :attribute استفاده کنید.',
    ],
    'present' => ':attribute باید وجود داشته باشد.',
    'present_if' => 'وقتی :other برابر با :value است، :attribute باید وجود داشته باشد.',
    'present_unless' => ':attribute باید وجود داشته باشد، مگر اینکه :other برابر با :value باشد.',
    'present_with' => 'وقتی :values مشخص شده است، :attribute باید وجود داشته باشد.',
    'present_with_all' => 'وقتی تمام مقادیر :values مشخص شده اند، :attribute باید وجود داشته باشد.',
    'prohibited' => 'وارد کردن :attribute مجاز نیست.',
    'prohibited_if' => 'وقتی :other برابر با :value است، وارد کردن :attribute مجاز نیست.',
    'prohibited_if_accepted' => 'وقتی :other پذیرفته شده است، وارد کردن :attribute مجاز نیست.',
    'prohibited_if_declined' => 'وقتی :other رد شده است، وارد کردن :attribute مجاز نیست.',
    'prohibited_unless' => 'وارد کردن :attribute مجاز نیست، مگر اینکه :other یکی از مقادیر :values باشد.',
    'prohibits' => 'با وارد کردن :attribute، وارد کردن :other مجاز نیست.',
    'regex' => ':attribute معتبر نیست.',
    'required' => ':attribute اجباری است.',
    'required_array_keys' => ':attribute باید شامل کلیدهای زیر باشد: :values.',
    'required_if' => 'وقتی :other برابر با :value است، وارد کردن :attribute اجباری است.',
    'required_if_accepted' => 'وقتی :other پذیرفته شده است، وارد کردن :attribute اجباری است.',
    'required_if_declined' => 'وقتی :other رد شده است، وارد کردن :attribute اجباری است.',
    'required_unless' => 'وارد کردن :attribute اجباری است، مگر اینکه :other یکی از مقادیر :values باشد.',
    'required_with' => 'وقتی :values مشخص شده است، وارد کردن :attribute اجباری است.',
    'required_with_all' => 'وقتی مقادیر :values مشخص شده اند، :attribute اجباری است.',
    'required_without' => 'وقتی :values مشخص نشده است، وارد کردن :attribute اجباری است.',
    'required_without_all' => 'وقتی هیچ یک از مقادیر :values مشخص نشده اند، وارد کردن :attribute اجباری است.',
    'same' => ':attribute باید با :other مطابقت داشته باشد.',
    'size' => [
        'array' => ':attribute باید شامل :size آیتم باشد.',
        'file' => 'حجم فایل :attribute باید :size کیلوبایت باشد.',
        'numeric' => ':attribute باید برابر با :size باشد.',
        'string' => ':attribute باید :size کاراکتر داشته باشد.',
    ],
    'starts_with' => ':attribute باید با یکی از مقادیر زیر شروع شود: :values.',
    'string' => ':attribute باید یک رشته متنی باشد.',
    'timezone' => ':attribute باید یک منطقه زمانی معتبر باشد.',
    'unique' => 'مقدار وارد شده برای :attribute قبلاً استفاده شده است.',
    'uploaded' => 'بارگذاری :attribute با خطا مواجه شد.',
    'uppercase' => ':attribute باید با حروف بزرگ نوشته شده باشد.',
    'url' => ':attribute باید یک آدرس URL معتبر باشد.',
    'ulid' => ':attribute باید یک ULID معتبر باشد.',
    'uuid' => ':attribute باید یک UUID معتبر باشد.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [
        'phone_number' => 'شماره تلفن',
        'code' => 'کد',
        'phone' => 'شماره تلفن',
        'fullname' => 'نام و نام خانوادگی',
        'provinceId' => 'استان',
        'cityId' => 'شهر',
        'province_id' => 'استان',
        'city_id' => 'شهر',
        'zip' => 'کد پستی',
        'carrier_class' => 'شیوه ارسال محصول',
        'mutable_order_id' => 'انتخاب سبد خرید قبلی',
        'address' => 'آدرس',
        'image' => 'تصویر',
        'brand_name' => 'نام برند',
        'support_phone_number' => 'شماره تلفن پشتیبانی',
        'discount_code' => 'کد تخفیف',
        'payment_gateway' => 'شیوه پرداخت',
        'name' => 'نام',
        'comment' => 'متن کامنت',
        'rating' => 'امتیازدهی'
    ],

];

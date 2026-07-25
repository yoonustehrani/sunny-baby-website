<?php

namespace App\Enums;

use App\Attributes\TitleFa;

enum FileType: string
{
    #[TitleFa('عکس')]
    case Image = 'image';

    #[TitleFa('ویدئو')]
    case VIDEO = 'video';

    #[TitleFa('فایل متنی')]
    case DOCUMENT = 'document';
}

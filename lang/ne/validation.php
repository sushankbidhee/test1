<?php

// Messages for the rules used so far. Add a line when you introduce a new rule.
return [
    'required' => ':attribute अनिवार्य छ।',
    'string' => ':attribute अक्षरमा हुनुपर्छ।',
    'max' => [
        'string' => ':attribute :max अक्षरभन्दा लामो हुन सक्दैन।',
        'numeric' => ':attribute :max भन्दा बढी हुन सक्दैन।',
        'array' => ':attribute मा :max भन्दा बढी हुन सक्दैन।',
    ],
    'between' => ['numeric' => ':attribute :min र :max बीच हुनुपर्छ।'],
    'unique' => 'यो :attribute पहिले नै प्रयोग भइसकेको छ।',
    'exists' => 'छानिएको :attribute मान्य छैन।',
    'enum' => 'छानिएको :attribute मान्य छैन।',
    'in' => 'छानिएको :attribute मान्य छैन।',
    'uuid' => ':attribute मान्य छैन।',
    'regex' => ':attribute को ढाँचा मिलेन।',
    'integer' => ':attribute पूर्णाङ्क हुनुपर्छ।',
    'numeric' => ':attribute अंक हुनुपर्छ।',
    'decimal' => ':attribute मा बढीमा :decimal दशमलव स्थान हुन सक्छ।',
    'boolean' => ':attribute हो वा होइन हुनुपर्छ।',
    'date_format' => ':attribute को मिति ढाँचा :format हुनुपर्छ।',
    'array' => ':attribute सूची हुनुपर्छ।',
    'distinct' => ':attribute दोहोरिएको छ।',
    'email' => ':attribute मान्य इमेल होइन।',

    'attributes' => [
        'code' => 'कोड',
        'name' => 'नाम',
        'name_ne' => 'नाम (नेपाली)',
        'parent_id' => 'माथिल्लो विभाग',
        'status' => 'स्थिति',
        'description' => 'विवरण',
    ],
];

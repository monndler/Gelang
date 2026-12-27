<?php

return [
    'required' => ':Attribute wajib diisi.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'unique' => ':Attribute sudah terdaftar.',
    'confirmed' => 'Ulangan :attribute tidak sama.',
    'string' => ':Attribute harus berupa teks.',
    'min' => ['string' => ':Attribute minimal :min karakter.'],
    'max' => ['string' => ':Attribute maksimal :max karakter.'],
    'accepted' => 'Kamu harus menyetujui :attribute.',
    'regex' => 'Format :attribute tidak benar.',
    'attributes' => [
        'name' => 'nama',
        'pic_name' => 'penanggung jawab',
        'contact_email' => 'email panitia',
        'contact_phone' => 'nomor WhatsApp',
        'agree' => 'kewajiban refund',
    ],
];
